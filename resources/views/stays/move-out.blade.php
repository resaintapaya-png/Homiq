@php
    $tenant = $stay->tenant;
    $owes = \App\Support\Money::cents($owed) > 0;
    $defaultOutcome = old('deposit_status', $owes ? 'applied' : 'refunded');
    $descriptions = [
        'refunded' => 'The '.\App\Support\Money::format($stay->deposit_amount).' deposit is returned to '.$tenant->firstName().'.',
        'applied' => $owes ? 'The deposit pays what '.$tenant->firstName().' still owes.' : 'Nothing is owed right now, so there is nothing to apply it to.',
        'held' => 'Keep the deposit for now, for example until the room is inspected.',
    ];
@endphp

<x-layouts.staff :title="'Move out '.$tenant->full_name">
    <a href="{{ route('tenants.show', $tenant) }}" class="mb-4 inline-flex items-center gap-1 text-sm text-muted transition-colors hover:text-ink">
        <x-heroicon-m-chevron-left class="size-4" aria-hidden="true" /> {{ $tenant->full_name }}
    </a>
    <x-page-header :title="'Move out '.$tenant->full_name"
        :description="'Room '.$stay->room->code.', since '.$stay->move_in_date->isoFormat('D MMM YYYY').'.'" />

    <form method="POST" action="{{ route('stays.move-out.store', $stay) }}" class="mt-8 max-w-3xl space-y-6" novalidate>
        @csrf

        @if ($owes)
            <div class="flex gap-3 rounded-lg border border-amber/25 bg-amber-soft px-4 py-3 text-sm text-amber" role="alert">
                <x-heroicon-m-exclamation-triangle class="mt-px size-5 shrink-0" aria-hidden="true" />
                <div>
                    <p><span class="font-semibold">{{ $tenant->firstName() }} still owes <x-money :amount="$owed" />.</span>
                        Collect it before they leave, or apply the deposit to the balance.</p>
                    <ul class="mt-2 space-y-0.5">
                        @foreach ($unpaidBills as $unpaid)
                            <li><a href="{{ route('bills.show', $unpaid) }}" class="font-medium underline underline-offset-4">{{ $unpaid->number }}</a>,
                                {{ $unpaid->periodLabel() }}: <x-money :amount="$unpaid->balance()" /></li>
                        @endforeach
                    </ul>
                    @if (\App\Support\Money::cents($stay->deposit_amount) < \App\Support\Money::cents($owed))
                        <p class="mt-2">The <x-money :amount="$stay->deposit_amount" /> deposit doesn’t cover it all; collect the difference first.</p>
                    @endif
                </div>
            </div>
        @else
            <div class="flex gap-3 rounded-lg border border-moss/25 bg-moss-soft px-4 py-3 text-sm text-moss">
                <x-heroicon-m-check-circle class="mt-px size-5 shrink-0" aria-hidden="true" />
                <p class="font-medium">No unpaid bills. {{ $tenant->firstName() }} is clear to move out.</p>
            </div>
        @endif

        <x-card>
            <div class="space-y-6">
                <x-field label="Move-out date" name="move_out_date" type="date" required class="sm:max-w-xs"
                    :value="now()->toDateString()" :min="$stay->move_in_date->toDateString()" :max="now()->toDateString()" />

                <fieldset>
                    <legend class="text-sm font-medium text-ink">Deposit of <x-money :amount="$stay->deposit_amount" /></legend>
                    <div class="mt-2 grid gap-2">
                        @foreach ($outcomes as $outcome)
                            <x-radio-card name="deposit_status" :value="$outcome->value" :checked="$defaultOutcome === $outcome->value"
                                :disabled="$outcome === \App\Enums\DepositStatus::Applied && ! $owes"
                                :label="$outcome === \App\Enums\DepositStatus::Held ? 'Still held' : $outcome->label()">
                                {{ $descriptions[$outcome->value] }}
                            </x-radio-card>
                        @endforeach
                    </div>
                    @error('deposit_status')
                        <p class="mt-1.5 text-[0.8125rem] font-medium text-brick">{{ $message }}</p>
                    @enderror
                </fieldset>

                <x-field label="Notes" name="notes" type="textarea" maxlength="2000" hint="For example, the room’s condition or a forwarding address." />
            </div>
        </x-card>

        @if ($tenant->user?->is_active)
            <p class="text-sm text-muted">{{ $tenant->firstName() }}’s portal login will be turned off.</p>
        @endif

        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <x-button variant="ghost" :href="route('tenants.show', $tenant)">Cancel</x-button>
            <x-button type="submit" icon="heroicon-m-arrow-right-start-on-rectangle">Move out</x-button>
        </div>
    </form>
</x-layouts.staff>
