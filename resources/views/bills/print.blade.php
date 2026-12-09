{{-- Printable bill, shared by staff and the tenant portal. --}}
<x-layouts.guest :title="$bill->number">
    <div class="no-print sticky top-0 border-b border-line bg-paper">
        <div class="mx-auto flex max-w-3xl items-center justify-between gap-3 px-5 py-3">
            <a href="{{ $backUrl ?? route('bills.show', $bill) }}" class="inline-flex items-center gap-1 text-sm text-muted hover:text-ink">
                <x-heroicon-m-chevron-left class="size-4" aria-hidden="true" /> Back
            </a>
            <x-button onclick="window.print()" icon="heroicon-m-printer">Print</x-button>
        </div>
    </div>

    <main class="mx-auto max-w-3xl bg-white px-6 py-10 sm:my-8 sm:rounded-lg sm:border sm:border-line sm:px-12 sm:py-12 print:my-0 print:border-0 print:p-0">
        <header class="flex flex-wrap items-start justify-between gap-6 border-b border-ink pb-6">
            <div>
                <x-wordmark />
                <p class="mt-3 text-sm text-muted">Boarding house bill</p>
            </div>
            <dl class="text-right text-sm">
                <dt class="text-muted">Bill</dt>
                <dd class="font-semibold tabular">{{ $bill->number }}</dd>
                <dt class="mt-2 text-muted">Issued</dt>
                <dd><x-date :value="$bill->created_at->toImmutable()" /></dd>
            </dl>
        </header>

        <section class="grid gap-6 py-6 sm:grid-cols-3">
            <div>
                <p class="text-sm text-muted">Billed to</p>
                <p class="mt-0.5 font-semibold">{{ $bill->tenant->full_name }}</p>
                <p class="text-sm">Room {{ $bill->stay->room->code }}</p>
            </div>
            <div>
                <p class="text-sm text-muted">For</p>
                <p class="mt-0.5 font-semibold">{{ $bill->periodLabel() }}</p>
            </div>
            <div>
                <p class="text-sm text-muted">Due</p>
                <p class="mt-0.5 font-semibold"><x-date :value="$bill->due_date" format="D MMMM YYYY" /></p>
            </div>
        </section>

        <table class="w-full border-collapse text-sm">
            <thead>
                <tr class="border-y border-line text-left text-muted">
                    <th class="py-2 font-medium">Charge</th>
                    <th class="py-2 text-right font-medium">Amount</th>
                </tr>
            </thead>
            <tbody class="[&_td]:border-b [&_td]:border-line [&_td]:py-2.5">
                <tr><td>Rent</td><td class="text-right"><x-money :amount="$bill->rent_amount" /></td></tr>
                @if (\App\Support\Money::cents($bill->electricity_amount))<tr><td>Electricity</td><td class="text-right"><x-money :amount="$bill->electricity_amount" /></td></tr>@endif
                @if (\App\Support\Money::cents($bill->water_amount))<tr><td>Water</td><td class="text-right"><x-money :amount="$bill->water_amount" /></td></tr>@endif
                @if (\App\Support\Money::cents($bill->other_amount))<tr><td>{{ $bill->other_description ?: 'Other' }}</td><td class="text-right"><x-money :amount="$bill->other_amount" /></td></tr>@endif
                <tr class="font-semibold"><td>Total</td><td class="text-right"><x-money :amount="$bill->total_amount" /></td></tr>
                @foreach ($bill->payments as $payment)
                    <tr class="text-muted">
                        <td>Paid <x-date :value="$payment->paid_at" />, {{ $payment->method->label() }}{{ $payment->reference ? ' ('.$payment->reference.')' : '' }}</td>
                        <td class="text-right">−<x-money :amount="$payment->amount" /></td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="mt-6 flex items-baseline justify-between border-t-2 border-ink pt-4">
            <p class="font-semibold">Balance due</p>
            <p class="font-display text-3xl font-medium"><x-money :amount="$bill->balance()" /></p>
        </div>

        @if ($bill->notes)
            <p class="mt-8 text-sm whitespace-pre-line text-muted">{{ $bill->notes }}</p>
        @endif

        <footer class="mt-12 border-t border-line pt-4 text-xs text-muted">
            {{ config('app.name') }}. Please keep this bill for your records.
        </footer>
    </main>
</x-layouts.guest>
