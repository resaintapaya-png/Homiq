<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\DepositStatus;
use App\Exceptions\StayException;
use App\Models\Room;
use App\Models\Stay;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Move-ins, move-outs and room transfers. Every change runs in a transaction that
 * locks the affected room rows first, so two move-ins cannot take the last bed.
 */
class StayService
{
    public function __construct(private readonly PaymentService $payments) {}

    /**
     * @param  array{move_in_date: string, deposit_amount: string|float, notes?: ?string}  $data
     *
     * @throws StayException
     */
    public function moveIn(Tenant $tenant, Room $room, array $data): Stay
    {
        return DB::transaction(function () use ($tenant, $room, $data) {
            $room = Room::lockForUpdate()->findOrFail($room->id);
            $tenant = Tenant::lockForUpdate()->findOrFail($tenant->id);
            $date = CarbonImmutable::parse($data['move_in_date']);

            $this->ensureHasNoCurrentStay($tenant);
            $this->ensureNotBeforeLastMoveOut($tenant, $date);
            $this->ensureNotInFuture($date, 'move-in');
            $this->ensureRoomHasFreeBed($room);

            $stay = $tenant->stays()->create([
                'room_id' => $room->id,
                'move_in_date' => $date->toDateString(),
                'monthly_rate' => $room->monthly_rate, // snapshot: later rate changes never touch this stay
                'deposit_amount' => $data['deposit_amount'],
                'deposit_status' => DepositStatus::Held,
                'notes' => $data['notes'] ?? null,
            ]);

            // A returning tenant gets their portal access back.
            $tenant->user?->update(['is_active' => true]);

            return $stay;
        });
    }

    /**
     * @param  array{move_out_date: string, deposit_status: DepositStatus|string, notes?: ?string}  $data
     *
     * @throws StayException
     */
    public function moveOut(Stay $stay, array $data, User $by): Stay
    {
        return DB::transaction(function () use ($stay, $data, $by) {
            Room::lockForUpdate()->findOrFail($stay->room_id);
            $stay = Stay::lockForUpdate()->with('tenant.user')->findOrFail($stay->id);
            $date = CarbonImmutable::parse($data['move_out_date']);
            $outcome = DepositStatus::from($data['deposit_status'] instanceof DepositStatus ? $data['deposit_status']->value : $data['deposit_status']);

            $this->ensureCurrent($stay);
            $this->ensureNotBeforeMoveIn($stay, $date, 'move-out');
            $this->ensureNotInFuture($date, 'move-out');

            $owed = $this->unpaidBalance($stay->tenant);
            $owedCents = Money::cents($owed);

            if ($outcome === DepositStatus::Applied) {
                if ($owedCents <= 0) {
                    throw new StayException('Nothing is owed, so there is nothing to apply the deposit to. Choose Refunded or Still held.');
                }

                if (Money::cents($stay->deposit_amount) < $owedCents) {
                    throw new StayException(sprintf(
                        '%s owes %s, which is more than the %s deposit. Collect the difference first.',
                        $stay->tenant->full_name, Money::format($owed), Money::format($stay->deposit_amount),
                    ));
                }
            } elseif ($owedCents > 0) {
                throw new StayException(sprintf(
                    '%s still owes %s. Collect it first, or apply the deposit to the balance.',
                    $stay->tenant->full_name, Money::format($owed),
                ));
            }

            $notes = $this->appendNote($stay->notes, $data['notes'] ?? null);

            if ($outcome === DepositStatus::Applied) {
                $applied = $this->payments->applyDeposit($stay->tenant, $by, $date);
                $left = Money::cents($stay->deposit_amount) - $applied;
                $notes = $this->appendNote($notes, sprintf(
                    '%s of the deposit paid the remaining bills.%s',
                    Money::format($applied / 100),
                    $left > 0 ? ' '.Money::format($left / 100).' is to be returned to the tenant.' : '',
                ));
            }

            $stay->update([
                'move_out_date' => $date->toDateString(),
                'deposit_status' => $outcome,
                'notes' => $notes,
            ]);

            $stay->tenant->user?->update(['is_active' => false]);

            return $stay;
        });
    }

    /**
     * Moves the tenant out of their current room and into another on the same date.
     * The deposit carries over to the new stay; the new room's rate is snapshotted.
     *
     * @param  array{transfer_date: string, notes?: ?string}  $data
     *
     * @throws StayException
     */
    public function transfer(Stay $stay, Room $toRoom, array $data): Stay
    {
        return DB::transaction(function () use ($stay, $toRoom, $data) {
            // Lock both rooms in a fixed order so concurrent transfers cannot deadlock.
            $rooms = Room::lockForUpdate()->whereKey([$stay->room_id, $toRoom->id])->orderBy('id')->get()->keyBy('id');
            $stay = Stay::lockForUpdate()->with(['tenant', 'room'])->findOrFail($stay->id);
            $toRoom = $rooms->get($toRoom->id) ?? throw new StayException('That room no longer exists.');
            $date = CarbonImmutable::parse($data['transfer_date']);

            $this->ensureCurrent($stay);

            if ($toRoom->id === $stay->room_id) {
                throw new StayException("{$stay->tenant->full_name} is already in room {$toRoom->code}. Choose a different room.");
            }

            $this->ensureNotBeforeMoveIn($stay, $date, 'transfer');
            $this->ensureNotInFuture($date, 'transfer');
            $this->ensureRoomHasFreeBed($toRoom);

            $stay->update([
                'move_out_date' => $date->toDateString(),
                'deposit_status' => DepositStatus::Transferred,
                'notes' => $this->appendNote($stay->notes, "Transferred to room {$toRoom->code}."),
            ]);

            return $stay->tenant->stays()->create([
                'room_id' => $toRoom->id,
                'move_in_date' => $date->toDateString(),
                'monthly_rate' => $toRoom->monthly_rate,
                'deposit_amount' => $stay->deposit_amount,
                'deposit_status' => DepositStatus::Held,
                'notes' => $this->appendNote("Transferred from room {$stay->room->code}.", $data['notes'] ?? null),
            ]);
        });
    }

    /**
     * What the tenant still owes across all their bills, e.g. "1250.00".
     */
    public function unpaidBalance(Tenant $tenant): string
    {
        return number_format($tenant->outstandingCents() / 100, 2, '.', '');
    }

    // ---------------------------------------------------------------- checks

    private function ensureHasNoCurrentStay(Tenant $tenant): void
    {
        $current = $tenant->currentStay()->with('room')->first();

        if ($current !== null) {
            throw new StayException("{$tenant->full_name} is already staying in room {$current->room->code}. Use Transfer room to move them.");
        }
    }

    private function ensureNotBeforeLastMoveOut(Tenant $tenant, CarbonImmutable $date): void
    {
        $lastMoveOut = $tenant->stays()->max('move_out_date');

        if ($lastMoveOut !== null && $date->lt(CarbonImmutable::parse($lastMoveOut))) {
            throw new StayException(sprintf(
                '%s moved out on %s, so the move-in date can’t be earlier than that.',
                $tenant->full_name, CarbonImmutable::parse($lastMoveOut)->isoFormat('D MMM YYYY'),
            ));
        }
    }

    private function ensureRoomHasFreeBed(Room $room): void
    {
        if (! $room->isOpen()) {
            throw new StayException("Room {$room->code} is closed. Choose an open room.");
        }

        if ($room->currentStays()->count() >= $room->capacity) {
            throw new StayException("Room {$room->code} is full. Choose a room with a free bed.");
        }
    }

    private function ensureCurrent(Stay $stay): void
    {
        if (! $stay->isCurrent()) {
            throw new StayException("{$stay->tenant->full_name} already moved out of this room.");
        }
    }

    private function ensureNotBeforeMoveIn(Stay $stay, CarbonImmutable $date, string $what): void
    {
        if ($date->lt($stay->move_in_date)) {
            throw new StayException(sprintf(
                'The %s date can’t be before the move-in date, %s.',
                $what, $stay->move_in_date->isoFormat('D MMM YYYY'),
            ));
        }
    }

    private function ensureNotInFuture(CarbonImmutable $date, string $what): void
    {
        if ($date->gt(CarbonImmutable::today())) {
            throw new StayException("The {$what} date can’t be in the future. Record it on the day it happens.");
        }
    }

    private function appendNote(?string $existing, ?string $note): ?string
    {
        $note = trim((string) $note);

        if ($note === '') {
            return $existing;
        }

        return $existing ? $existing."\n".$note : $note;
    }
}
