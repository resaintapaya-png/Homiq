@php
    $hour = now()->hour;
    $greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
@endphp

<x-layouts.portal title="Home">
    <h1 class="font-display text-[2rem] leading-tight font-medium text-ink sm:text-[2.5rem]">
        {{ $greeting }}, {{ auth()->user()->firstName() }}
    </h1>
    <p class="mt-1.5 text-[0.9375rem] text-muted tabular">
        <time datetime="{{ now()->toDateString() }}">{{ now()->isoFormat('dddd, D MMMM YYYY') }}</time>
    </p>

    @if (! $tenant)
        <section class="mt-8 rounded-lg border border-line bg-white p-6 shadow-card">
            <h2 class="font-semibold text-ink">Your account isn’t linked to a room yet</h2>
            <p class="mt-1 text-sm text-muted">Ask the office to finish setting up your account. Your room, bills and requests will show here.</p>
        </section>
    @else
        <div class="mt-8 grid gap-4 sm:grid-cols-2">
            {{-- Balance --}}
            <section class="rounded-lg border border-line bg-white p-6 shadow-card">
                <h2 class="text-sm font-medium text-muted">Current balance</h2>
                @if (! $hasBills)
                    <p class="mt-3 font-display text-[1.75rem] leading-tight font-medium text-ink">No bills yet</p>
                    <p class="mt-2 text-sm text-muted">Your first bill shows here as soon as the office issues it.</p>
                @else
                    <p class="mt-3 font-display text-[2.5rem] leading-none font-medium text-ink"><x-money :amount="$balanceCents / 100" /></p>
                    <p @class(['mt-3 text-sm', 'font-medium text-brick' => $overdueCount > 0, 'text-muted' => $overdueCount === 0])>
                        @if ($balanceCents === 0)
                            All paid up. Thank you.
                        @elseif ($overdueCount > 0)
                            {{ $overdueCount }} {{ \Illuminate\Support\Str::plural('bill', $overdueCount) }} past due. Please settle with the office.
                        @else
                            On {{ $unpaidCount }} {{ \Illuminate\Support\Str::plural('bill', $unpaidCount) }} not yet fully paid.
                        @endif
                    </p>
                @endif
            </section>

            {{-- Next due --}}
            <section class="rounded-lg border border-line bg-white p-6 shadow-card">
                <h2 class="text-sm font-medium text-muted">{{ $nextBill?->isOverdue() ? 'Was due' : 'Next due' }}</h2>
                @if ($nextBill)
                    <p @class(['mt-3 font-display text-[2.5rem] leading-none font-medium', 'text-brick' => $nextBill->isOverdue(), 'text-ink' => ! $nextBill->isOverdue()])>
                        <x-date :value="$nextBill->due_date" format="D MMM" />
                    </p>
                    <p class="mt-3 text-sm text-muted">
                        <x-money :amount="$nextBill->balance()" /> left on
                        <a href="{{ route('portal.bills.show', $nextBill) }}" class="font-medium text-ink underline underline-offset-4">{{ $nextBill->periodLabel() }}</a>
                    </p>
                @else
                    <p class="mt-3 font-display text-[1.75rem] leading-tight font-medium text-ink">Nothing due</p>
                    <p class="mt-2 text-sm text-muted">Bills are due on the {{ now()->startOfMonth()->day(min(config('homiq.bill_due_day'), 28))->isoFormat('Do') }} of each month.</p>
                @endif
            </section>
        </div>

        {{-- Room --}}
        <section class="mt-4 rounded-lg border border-line bg-white p-6 shadow-card">
            @if ($stay)
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h2 class="text-sm font-medium text-muted">Your room</h2>
                        <p class="mt-2 font-display text-[1.75rem] leading-tight font-medium text-ink">Room {{ $stay->room->code }}</p>
                        <p class="mt-1 text-sm text-muted">
                            {{ collect([$stay->room->name, $stay->room->floorLabel()])->filter()->implode(', ') }}
                        </p>
                    </div>
                    <x-bed-dots :occupied="$stay->room->occupied_beds" :capacity="$stay->room->capacity" size="lg" class="mt-1" />
                </div>
                <p class="mt-4 border-t border-line pt-4 text-sm text-ink">
                    @if ($roommates === 0)
                        You have the room to yourself for now.
                    @else
                        You share it with {{ $roommates }} {{ \Illuminate\Support\Str::plural('roommate', $roommates) }}.
                    @endif
                    <span class="text-muted">Since <x-date :value="$stay->move_in_date" format="D MMMM YYYY" />, at <x-money :amount="$stay->monthly_rate" /> a month.</span>
                </p>
            @else
                <h2 class="text-sm font-medium text-muted">Your room</h2>
                <p class="mt-2 text-ink">You’re not staying in a room right now.</p>
            @endif
        </section>

        @if ($stay)
            <div class="mt-6">
                <x-button :href="route('portal.requests.create')" size="lg" icon="heroicon-m-wrench-screwdriver" class="w-full sm:w-auto">Report a problem</x-button>
            </div>
        @endif

        {{-- Latest bills --}}
        <section class="mt-10">
            <div class="flex items-baseline justify-between gap-3">
                <h2 class="font-display text-xl font-medium text-ink">Latest bills</h2>
                @if ($latestBills->isNotEmpty())
                    <a href="{{ route('portal.bills.index') }}" class="text-sm font-medium text-ink underline-offset-4 hover:underline">All bills</a>
                @endif
            </div>
            @if ($latestBills->isEmpty())
                <p class="mt-3 rounded-lg border border-dashed border-line px-5 py-6 text-sm text-muted">No bills yet.</p>
            @else
                <ul class="mt-3 divide-y divide-line rounded-lg border border-line bg-white shadow-card">
                    @foreach ($latestBills as $bill)
                        <li>
                            <a href="{{ route('portal.bills.show', $bill) }}" class="flex min-h-16 items-center justify-between gap-4 px-5 py-3 transition-colors hover:bg-paper">
                                <span class="min-w-0">
                                    <span class="block font-medium text-ink">{{ $bill->periodLabel() }}</span>
                                    <span class="block text-sm text-muted">Due <x-date :value="$bill->due_date" /></span>
                                </span>
                                <span class="flex shrink-0 flex-col items-end gap-1">
                                    <x-money :amount="$bill->total_amount" class="font-medium text-ink" />
                                    <x-bill-status :bill="$bill" />
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
                <p class="mt-3 text-sm">
                    <a href="{{ route('portal.statement') }}" class="inline-flex items-center gap-1.5 font-medium text-ink underline-offset-4 hover:underline">
                        <x-heroicon-m-document-text class="size-4 text-muted" aria-hidden="true" /> Statement of account
                    </a>
                </p>
            @endif
        </section>

        {{-- Open requests --}}
        @if ($openRequests->isNotEmpty())
            <section class="mt-10">
                <div class="flex items-baseline justify-between gap-3">
                    <h2 class="font-display text-xl font-medium text-ink">Open requests</h2>
                    <a href="{{ route('portal.requests.index') }}" class="text-sm font-medium text-ink underline-offset-4 hover:underline">All requests</a>
                </div>
                <ul class="mt-3 divide-y divide-line rounded-lg border border-line bg-white shadow-card">
                    @foreach ($openRequests as $item)
                        <li>
                            <a href="{{ route('portal.requests.show', $item) }}" class="flex min-h-16 items-center justify-between gap-4 px-5 py-3 transition-colors hover:bg-paper">
                                <span class="min-w-0">
                                    <span class="block truncate font-medium text-ink">{{ $item->title }}</span>
                                    <span class="block text-sm text-muted">Reported <x-date :value="$item->created_at" /></span>
                                </span>
                                <x-request-status :status="$item->status" class="shrink-0" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    @endif
</x-layouts.portal>
