@use('App\Support\Money')
<x-layouts.portal :title="$bill->periodLabel().' bill'">
    <a href="{{ route('portal.bills.index') }}" class="mb-4 inline-flex min-h-11 items-center gap-1 text-sm text-muted transition-colors hover:text-ink">
        <x-heroicon-m-chevron-left class="size-4" aria-hidden="true" /> Bills
    </a>

    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="font-display text-[2rem] leading-tight font-medium text-ink">{{ $bill->periodLabel() }}</h1>
            <p class="mt-1 text-[0.9375rem] text-muted">{{ $bill->number }}, room {{ $bill->stay->room->code }}</p>
        </div>
        <x-button variant="secondary" :href="route('portal.bills.print', $bill)" icon="heroicon-m-printer">Print</x-button>
    </div>

    <section class="mt-6 rounded-lg border border-line bg-white p-6 shadow-card">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h2 class="text-sm font-medium text-muted">{{ $bill->balanceCents() > 0 ? 'Left to pay' : 'Total' }}</h2>
                <p class="mt-2 font-display text-[2.5rem] leading-none font-medium text-ink">
                    <x-money :amount="$bill->balanceCents() > 0 ? $bill->balance() : $bill->total_amount" />
                </p>
            </div>
            <div class="text-right">
                <x-bill-status :bill="$bill" />
                <p class="mt-2 text-sm text-muted">Due <x-date :value="$bill->due_date" format="D MMMM YYYY" class="text-ink" /></p>
            </div>
        </div>

        <dl class="mt-6 divide-y divide-line border-t border-line text-[0.9375rem]">
            <div class="flex justify-between gap-4 py-3"><dt class="text-muted">Rent</dt><dd><x-money :amount="$bill->rent_amount" /></dd></div>
            @if (Money::cents($bill->electricity_amount))<div class="flex justify-between gap-4 py-3"><dt class="text-muted">Electricity</dt><dd><x-money :amount="$bill->electricity_amount" /></dd></div>@endif
            @if (Money::cents($bill->water_amount))<div class="flex justify-between gap-4 py-3"><dt class="text-muted">Water</dt><dd><x-money :amount="$bill->water_amount" /></dd></div>@endif
            @if (Money::cents($bill->other_amount))<div class="flex justify-between gap-4 py-3"><dt class="text-muted">{{ $bill->other_description ?: 'Other' }}</dt><dd><x-money :amount="$bill->other_amount" /></dd></div>@endif
            <div class="flex justify-between gap-4 py-3 font-semibold text-ink"><dt>Total</dt><dd><x-money :amount="$bill->total_amount" /></dd></div>
            @foreach ($bill->payments as $payment)
                <div class="flex justify-between gap-4 py-3 text-muted">
                    <dt>Paid <x-date :value="$payment->paid_at" />, {{ $payment->method->label() }}</dt>
                    <dd>−<x-money :amount="$payment->amount" /></dd>
                </div>
            @endforeach
        </dl>

        @if ($bill->notes)
            <p class="mt-4 border-t border-line pt-4 text-sm whitespace-pre-line text-muted">{{ $bill->notes }}</p>
        @endif
    </section>

    @if ($bill->balanceCents() > 0)
        <p class="mt-4 text-sm text-muted">Pay at the office in cash, by GCash or by bank transfer. Payments show here once the office records them.</p>
    @endif
</x-layouts.portal>
