@php $filtered = collect($filters)->filter(fn ($v) => filled($v))->isNotEmpty(); @endphp

<x-layouts.staff title="Payments">
    <x-page-header title="Payments" description="Every payment received, newest first." />

    <div class="mt-8 flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
        <x-stat-tile :label="$filtered ? 'Total for these filters' : 'Total received'" class="lg:min-w-72">
            <x-money :amount="$total" />
        </x-stat-tile>

        <x-filter-bar :action="route('payments.index')" :active="$filtered">
            <x-filter-control type="date" label="From" name="from" :value="$filters['from'] ?? ''" />
            <span class="text-sm text-muted" aria-hidden="true">to</span>
            <x-filter-control type="date" label="To" name="to" :value="$filters['to'] ?? ''" />
            <x-filter-control label="Method" name="method" placeholder="Any method" :value="$filters['method'] ?? ''"
                :options="collect($methods)->mapWithKeys(fn ($m) => [$m->value => $m->label()])->all()" />
        </x-filter-bar>
    </div>

    <div class="mt-6">
        @if ($payments->isEmpty())
            <x-card :padded="false">
                <x-empty-state :title="$filtered ? 'No payments match' : 'No payments yet'" icon="heroicon-o-banknotes">
                    {{ $filtered ? 'Try a wider date range or another method.' : 'Payments recorded on bills show up here.' }}
                </x-empty-state>
            </x-card>
        @else
            <x-table caption="Payments">
                <x-slot:head>
                    <th>Date</th><th>Bill</th><th>Tenant</th><th>Method</th><th>Reference</th><th>Received by</th><th class="num">Amount</th>
                </x-slot:head>
                @foreach ($payments as $payment)
                    <tr>
                        <td><x-date :value="$payment->paid_at" /></td>
                        <td class="whitespace-nowrap"><a href="{{ route('bills.show', $payment->bill) }}" class="font-medium text-ink tabular underline-offset-4 hover:underline">{{ $payment->bill->number }}</a></td>
                        <td>{{ $payment->bill->tenant->full_name }}</td>
                        <td>{{ $payment->method->label() }}</td>
                        <td class="text-muted">{{ $payment->reference ?: '—' }}</td>
                        <td class="text-muted">{{ $payment->receiver?->name ?? '—' }}</td>
                        <td class="num font-medium"><x-money :amount="$payment->amount" /></td>
                    </tr>
                @endforeach
                <x-slot:footer>{{ $payments->links() }}</x-slot:footer>
            </x-table>
        @endif
    </div>
</x-layouts.staff>
