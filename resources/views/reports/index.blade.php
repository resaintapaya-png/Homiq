<x-layouts.staff title="Reports">
    <x-page-header title="Reports" description="Printable summaries of money received and money owed." />

    <div class="mt-8 grid gap-4 md:grid-cols-2">
        <a href="{{ route('reports.collections') }}" class="group rounded-lg border border-line bg-white p-6 shadow-card transition-colors duration-150 hover:border-ink/25">
            <x-heroicon-o-banknotes class="size-6 text-gold-ink" aria-hidden="true" />
            <h2 class="mt-4 font-display text-xl font-medium text-ink">Collections</h2>
            <p class="mt-1 text-sm text-muted">Payments received between two dates, by day and by payment method, with totals.</p>
        </a>
        <a href="{{ route('reports.balances') }}" class="group rounded-lg border border-line bg-white p-6 shadow-card transition-colors duration-150 hover:border-ink/25">
            <x-heroicon-o-scale class="size-6 text-gold-ink" aria-hidden="true" />
            <h2 class="mt-4 font-display text-xl font-medium text-ink">Unpaid balances</h2>
            <p class="mt-1 text-sm text-muted">Everyone who still owes, with how much is overdue and the oldest due date.</p>
        </a>
    </div>

    <section class="mt-10" aria-labelledby="statements-title">
        <h2 id="statements-title" class="font-display text-xl font-medium text-ink">Statement of account</h2>
        <p class="mt-1 text-sm text-muted">Every bill and payment for one tenant, with a running balance. Tenants can print their own from the portal.</p>

        <div class="mt-4">
            <x-filter-bar :action="route('reports.index')" :active="filled($search)">
                <x-filter-control type="search" label="Search tenants" name="search" :value="$search" placeholder="Tenant name or phone" />
            </x-filter-bar>
        </div>

        <div class="mt-4">
            @if ($tenants->isEmpty())
                <x-card :padded="false">
                    <x-empty-state title="{{ filled($search) ? 'No tenants match' : 'No tenants with a stay yet' }}" icon="heroicon-o-users">
                        {{ filled($search) ? 'Try another name or phone number.' : 'Statements are available once a tenant has moved in.' }}
                    </x-empty-state>
                </x-card>
            @else
                <x-table caption="Tenants">
                    <x-slot:head><th>Tenant</th><th>Room</th><th class="num">Statement</th></x-slot:head>
                    @foreach ($tenants as $tenant)
                        <tr>
                            <td><a href="{{ route('tenants.show', $tenant) }}" class="font-medium text-ink underline-offset-4 hover:underline">{{ $tenant->full_name }}</a></td>
                            <td class="whitespace-nowrap text-muted">{{ $tenant->currentStay ? 'Room '.$tenant->currentStay->room->code : 'Moved out' }}</td>
                            <td class="num">
                                <a href="{{ route('tenants.statement', $tenant) }}" class="inline-flex items-center gap-1.5 font-medium text-ink underline-offset-4 hover:underline">
                                    <x-heroicon-m-document-text class="size-4 text-muted" aria-hidden="true" /> Open
                                </a>
                            </td>
                        </tr>
                    @endforeach
                    <x-slot:footer>{{ $tenants->links() }}</x-slot:footer>
                </x-table>
            @endif
        </div>
    </section>
</x-layouts.staff>
