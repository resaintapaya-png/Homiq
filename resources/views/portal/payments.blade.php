<x-layouts.portal title="Payments">
    <h1 class="font-display text-[2rem] leading-tight font-medium text-ink">Payments</h1>
    <p class="mt-1 text-[0.9375rem] text-muted">Every payment the office has recorded for you.</p>

    @if ($payments->isEmpty())
        <div class="mt-8 rounded-lg border border-line bg-white shadow-card">
            <x-empty-state title="No payments yet" icon="heroicon-o-banknotes">Payments show here once the office records them.</x-empty-state>
        </div>
    @else
        <section class="mt-6 rounded-lg border border-line bg-white p-6 shadow-card">
            <h2 class="text-sm font-medium text-muted">Paid so far</h2>
            <p class="mt-2 font-display text-[2rem] leading-none font-medium text-ink"><x-money :amount="$total" /></p>
        </section>

        <ul class="mt-4 divide-y divide-line rounded-lg border border-line bg-white shadow-card">
            @foreach ($payments as $payment)
                <li class="flex min-h-16 items-center justify-between gap-4 px-5 py-3">
                    <span class="min-w-0">
                        <span class="block font-medium text-ink"><x-date :value="$payment->paid_at" format="D MMMM YYYY" /></span>
                        <span class="block text-sm text-muted">
                            {{ $payment->method->label() }} for
                            <a href="{{ route('portal.bills.show', $payment->bill) }}" class="text-ink underline underline-offset-4">{{ $payment->bill->periodLabel() }}</a>{{ $payment->reference ? ', ref. '.$payment->reference : '' }}
                        </span>
                    </span>
                    <x-money :amount="$payment->amount" class="shrink-0 font-medium text-ink" />
                </li>
            @endforeach
        </ul>
        @if ($payments->hasPages())<div class="mt-4">{{ $payments->links() }}</div>@endif
    @endif
</x-layouts.portal>
