@props([
    'caption' => null,
])

{{--
    Data table shell. Usage:
    <x-table caption="Rooms">
        <x-slot:head><th>Room</th>…</x-slot:head>
        <tr><td>101</td>…</tr>
        <x-slot:footer>{{ $rooms->links() }}</x-slot:footer>
    </x-table>
    Add class="num" to th/td for right-aligned tabular figures.
--}}
<div {{ $attributes->class(['overflow-hidden rounded-lg border border-line bg-white shadow-card']) }}>
    <div class="overflow-x-auto">
        <table class="w-full min-w-[36rem] border-collapse text-left text-sm
            [&_thead_th]:border-b [&_thead_th]:border-line [&_thead_th]:bg-paper/60 [&_thead_th]:px-5 [&_thead_th]:py-3 [&_thead_th]:text-[0.8125rem] [&_thead_th]:font-semibold [&_thead_th]:text-muted
            [&_tbody_td]:border-b [&_tbody_td]:border-line/70 [&_tbody_td]:px-5 [&_tbody_td]:py-3.5 [&_tbody_td]:align-middle
            [&_tbody_tr:last-child_td]:border-b-0 [&_tbody_tr]:transition-colors [&_tbody_tr:hover]:bg-paper/70
            [&_.num]:text-right [&_.num]:tabular">
            @if ($caption)<caption class="sr-only">{{ $caption }}</caption>@endif
            @isset($head)
                <thead><tr>{{ $head }}</tr></thead>
            @endisset
            <tbody>{{ $slot }}</tbody>
        </table>
    </div>
    @isset($footer)
        @if ($footer->isNotEmpty())
            <div class="border-t border-line px-5 py-3">{{ $footer }}</div>
        @endif
    @endisset
</div>
