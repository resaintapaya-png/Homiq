@php $range = $from->isoFormat('D MMM YYYY').' to '.$to->isoFormat('D MMM YYYY'); @endphp

<x-layouts.staff title="Collections report">
    <a href="{{ route('reports.index') }}" class="no-print mb-4 inline-flex items-center gap-1 text-sm text-muted transition-colors hover:text-ink">
        <x-heroicon-m-chevron-left class="size-4" aria-hidden="true" /> Reports
    </a>

    <x-page-header title="Collections" :description="'Payments received, '.$range.'.'">
        <x-slot:actions>
            <x-button variant="secondary" onclick="window.print()" icon="heroicon-m-printer" class="no-print">Print</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="no-print mt-8">
        <x-filter-bar :action="route('reports.collections')" :active="request()->hasAny(['from', 'to'])">
            <x-filter-control type="date" label="From" name="from" :value="$from->toDateString()" />
            <span class="text-sm text-muted" aria-hidden="true">to</span>
            <x-filter-control type="date" label="To" name="to" :value="$to->toDateString()" />
        </x-filter-bar>
        @if ($errors->any())
            <p class="mt-2 text-[0.8125rem] font-medium text-brick">{{ $errors->first() }}</p>
        @endif
    </div>

    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat-tile label="Total received" :hint="$report['count'].' '.\Illuminate\Support\Str::plural('payment', $report['count'])">
            <x-money :amount="$report['total'] / 100" />
        </x-stat-tile>
        @foreach ($report['methods'] as $method)
            <x-stat-tile :label="$method->label()"><x-money :amount="$report['totals'][$method->value] / 100" /></x-stat-tile>
        @endforeach
    </div>

    @if ($report['deposits_applied'] > 0)
        <p class="mt-4 text-sm text-muted">
            Also in this range, <x-money :amount="$report['deposits_applied'] / 100" class="text-ink" /> of deposits were applied to bills at move-out.
            That isn’t money received, so it’s not counted above.
        </p>
    @endif

    <div class="mt-6">
        @if ($report['days']->isEmpty())
            <x-card :padded="false">
                <x-empty-state title="No payments in this range" icon="heroicon-o-banknotes">Choose a wider range of dates.</x-empty-state>
            </x-card>
        @else
            <x-table caption="Collections by day, {{ $range }}">
                <x-slot:head>
                    <th>Date</th>
                    @foreach ($report['methods'] as $method)<th class="num">{{ $method->label() }}</th>@endforeach
                    <th class="num">Total</th>
                </x-slot:head>
                @foreach ($report['days'] as $day)
                    <tr>
                        <td>
                            <a href="{{ route('payments.index', ['from' => $day['date']->toDateString(), 'to' => $day['date']->toDateString()]) }}" class="text-ink underline-offset-4 hover:underline">
                                <x-date :value="$day['date']" format="ddd D MMM YYYY" />
                            </a>
                        </td>
                        @foreach ($report['methods'] as $method)
                            <td class="num">@if ($day['methods'][$method->value])<x-money :amount="$day['methods'][$method->value] / 100" />@else<span class="text-muted">—</span>@endif</td>
                        @endforeach
                        <td class="num font-semibold"><x-money :amount="$day['total'] / 100" /></td>
                    </tr>
                @endforeach
                <tr class="border-t-2 border-ink font-semibold">
                    <td>Total</td>
                    @foreach ($report['methods'] as $method)<td class="num"><x-money :amount="$report['totals'][$method->value] / 100" /></td>@endforeach
                    <td class="num"><x-money :amount="$report['total'] / 100" /></td>
                </tr>
            </x-table>
        @endif
    </div>

    <p class="mt-6 hidden text-xs text-muted print:block">{{ config('app.name') }}. Printed {{ now()->isoFormat('D MMMM YYYY, h:mm A') }}.</p>
</x-layouts.staff>
