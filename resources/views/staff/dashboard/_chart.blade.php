{{--
    A chart card: title, optional legend, the canvas (sized to include its axes), and a table view
    so every value is readable without the chart or its tooltips.
    Expects: $id, $title, $description, $chart, $rows, $columns (key => heading), optional $legend, $height.
--}}
<x-card :title="$title" :description="$description" class="h-full">
    @isset($legend)
        <ul class="mb-4 flex flex-wrap gap-x-5 gap-y-1 text-sm text-ink" aria-label="Legend">
            @foreach ($legend as $item)
                <li class="flex items-center gap-2">
                    <span class="size-2.5 rounded-sm" style="background: {{ $item['color'] }}" aria-hidden="true"></span>{{ $item['label'] }}
                </li>
            @endforeach
        </ul>
    @endisset

    <div class="relative {{ $height ?? 'h-64' }}">
        <canvas data-chart="{{ $chart }}" data-source="{{ $id }}-data" role="img" aria-label="{{ $title }}. The same figures are in the table below."></canvas>
    </div>
    <script type="application/json" id="{{ $id }}-data">@json($rows)</script>

    <details class="group mt-4 border-t border-line pt-3 text-sm">
        <summary class="inline-flex min-h-9 cursor-pointer list-none items-center gap-1.5 font-medium text-muted transition-colors hover:text-ink">
            <x-heroicon-m-table-cells class="size-4" aria-hidden="true" /> Show as table
        </summary>
        <div class="mt-3 max-h-72 overflow-auto">
            <table class="w-full text-left">
                <thead class="text-muted">
                    <tr>@foreach ($columns as $key => $heading)<th @class(['py-1.5 font-medium', 'text-right' => ! $loop->first])>{{ $heading }}</th>@endforeach</tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($rows as $row)
                        <tr>
                            @foreach ($columns as $key => $heading)
                                <td @class(['py-1.5 tabular', 'text-right' => ! $loop->first])>
                                    @if (in_array($key, ['collected', 'billed', 'amount'], true))
                                        <x-money :amount="$row[$key] / 100" />
                                    @elseif ($key === 'rate')
                                        {{ $row[$key] === null ? '—' : $row[$key].'%' }}
                                    @else
                                        {{ $row[$key] }}
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </details>
</x-card>
