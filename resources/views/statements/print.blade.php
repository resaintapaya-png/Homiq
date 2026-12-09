{{-- Statement of account, printable. Shared by the tenant portal and staff. --}}
<x-layouts.guest :title="'Statement of account, '.$tenant->full_name">
    <div class="no-print sticky top-0 border-b border-line bg-paper">
        <div class="mx-auto flex max-w-3xl items-center justify-between gap-3 px-5 py-3">
            <a href="{{ $backUrl }}" class="inline-flex min-h-11 items-center gap-1 text-sm text-muted hover:text-ink">
                <x-heroicon-m-chevron-left class="size-4" aria-hidden="true" /> Back
            </a>
            <x-button onclick="window.print()" icon="heroicon-m-printer">Print</x-button>
        </div>
    </div>

    <main class="mx-auto max-w-3xl bg-white px-5 py-10 sm:my-8 sm:rounded-lg sm:border sm:border-line sm:px-12 sm:py-12 print:my-0 print:border-0 print:p-0">
        <header class="flex flex-wrap items-start justify-between gap-6 border-b border-ink pb-6">
            <div>
                <x-wordmark />
                <p class="mt-3 text-sm text-muted">Statement of account</p>
            </div>
            <dl class="text-right text-sm">
                <dt class="text-muted">As of</dt>
                <dd class="font-semibold"><x-date :value="now()" format="D MMMM YYYY" /></dd>
            </dl>
        </header>

        <section class="flex flex-wrap justify-between gap-6 py-6">
            <div>
                <p class="text-sm text-muted">Tenant</p>
                <p class="mt-0.5 font-semibold">{{ $tenant->full_name }}</p>
                @if ($tenant->currentStay)<p class="text-sm">Room {{ $tenant->currentStay->room->code }}</p>@endif
            </div>
            <div class="text-right">
                <p class="text-sm text-muted">Balance</p>
                <p class="mt-0.5 font-display text-3xl font-medium"><x-money :amount="$statement['balance'] / 100" /></p>
            </div>
        </section>

        @if ($statement['lines']->isEmpty())
            <p class="border-t border-line py-8 text-center text-sm text-muted">No bills or payments yet.</p>
        @else
            <div class="-mx-5 overflow-x-auto px-5 sm:mx-0 sm:px-0">
                <table class="w-full min-w-[40rem] border-collapse text-sm">
                    <thead>
                        <tr class="border-y border-line text-left text-muted">
                            <th class="py-2 pr-3 font-medium">Date</th>
                            <th class="py-2 pr-3 font-medium">Description</th>
                            <th class="py-2 pr-3 text-right font-medium">Charge</th>
                            <th class="py-2 pr-3 text-right font-medium">Payment</th>
                            <th class="py-2 text-right font-medium">Balance</th>
                        </tr>
                    </thead>
                    <tbody class="[&_td]:border-b [&_td]:border-line [&_td]:py-2.5 [&_td]:align-top">
                        @foreach ($statement['lines'] as $line)
                            <tr @class(['text-muted' => $line['kind'] === 'payment'])>
                                <td class="pr-3"><x-date :value="$line['date']" /></td>
                                <td class="pr-3">
                                    <span @class(['text-ink' => $line['kind'] === 'bill'])>{{ $line['description'] }}</span>
                                    <span class="block text-xs text-muted tabular">{{ $line['reference'] }}</span>
                                </td>
                                <td class="pr-3 text-right">@if ($line['charge'])<x-money :amount="$line['charge'] / 100" />@endif</td>
                                <td class="pr-3 text-right">@if ($line['credit'])<x-money :amount="$line['credit'] / 100" />@endif</td>
                                <td class="text-right font-medium text-ink"><x-money :amount="$line['balance'] / 100" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="border-t-2 border-ink font-semibold">
                            <td class="pt-3" colspan="2">Totals</td>
                            <td class="pt-3 pr-3 text-right"><x-money :amount="$statement['charges'] / 100" /></td>
                            <td class="pt-3 pr-3 text-right"><x-money :amount="$statement['credits'] / 100" /></td>
                            <td class="pt-3 text-right"><x-money :amount="$statement['balance'] / 100" /></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif

        <footer class="mt-12 border-t border-line pt-4 text-xs text-muted">
            {{ config('app.name') }}. Questions about this statement? Ask the office.
        </footer>
    </main>
</x-layouts.guest>
