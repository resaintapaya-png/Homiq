<x-layouts.portal title="Bills">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="font-display text-[2rem] leading-tight font-medium text-ink">Bills</h1>
            <p class="mt-1 text-[0.9375rem] text-muted">Every bill for your stay, newest first.</p>
        </div>
        @if ($bills->isNotEmpty())
            <x-button variant="secondary" :href="route('portal.statement')" icon="heroicon-m-document-text">Statement of account</x-button>
        @endif
    </div>

    @if ($bills->isEmpty())
        <div class="mt-8 rounded-lg border border-line bg-white shadow-card">
            <x-empty-state title="No bills yet" icon="heroicon-o-document-text">Your first bill shows here as soon as the office issues it.</x-empty-state>
        </div>
    @else
        <ul class="mt-8 divide-y divide-line rounded-lg border border-line bg-white shadow-card">
            @foreach ($bills as $bill)
                <li>
                    <a href="{{ route('portal.bills.show', $bill) }}" class="flex min-h-18 items-center justify-between gap-4 px-5 py-4 transition-colors hover:bg-paper">
                        <span class="min-w-0">
                            <span class="block font-medium text-ink">{{ $bill->periodLabel() }}</span>
                            <span class="block text-sm text-muted">{{ $bill->number }}, due <x-date :value="$bill->due_date" /></span>
                        </span>
                        <span class="flex shrink-0 flex-col items-end gap-1">
                            <x-money :amount="$bill->balanceCents() > 0 ? $bill->balance() : $bill->total_amount" class="font-medium text-ink" />
                            <x-bill-status :bill="$bill" />
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
        @if ($bills->hasPages())<div class="mt-4">{{ $bills->links() }}</div>@endif
    @endif
</x-layouts.portal>
