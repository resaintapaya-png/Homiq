{{-- Local-only reference page for the shared components. Sample content, not data. --}}
<x-layouts.staff title="Components">
    <x-page-header title="Components" description="The shared building blocks every page is made from. Visible only in the local environment.">
        <x-slot:actions>
            <x-button variant="secondary" icon="heroicon-o-arrow-down-tray">Secondary</x-button>
            <x-button icon="heroicon-o-plus">Primary</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="mt-8 space-y-8">
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-stat-tile label="Occupancy" value="86%" hint="31 of 36 beds" />
            <x-stat-tile label="Collected this month"><x-money amount="48250" /></x-stat-tile>
            <x-stat-tile label="Outstanding"><x-money amount="12600.5" /></x-stat-tile>
            <x-stat-tile label="Open requests" value="3" hint="1 urgent" />
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <x-card title="Buttons" description="Primary, secondary, ghost and danger, in three sizes.">
                <div class="flex flex-wrap items-center gap-3">
                    <x-button size="sm">Small</x-button>
                    <x-button>Medium</x-button>
                    <x-button size="lg">Large</x-button>
                    <x-button variant="secondary">Secondary</x-button>
                    <x-button variant="ghost">Ghost</x-button>
                    <x-button variant="danger">Danger</x-button>
                    <x-button disabled>Disabled</x-button>
                </div>
            </x-card>

            <x-card title="Status badges" description="Colour is always paired with a label.">
                <div class="flex flex-wrap gap-2">
                    <x-status-badge tone="success">Paid</x-status-badge>
                    <x-status-badge tone="warning">Partial</x-status-badge>
                    <x-status-badge tone="danger">Overdue</x-status-badge>
                    <x-status-badge tone="neutral">Closed</x-status-badge>
                    <x-status-badge tone="gold">Has vacancy</x-status-badge>
                </div>
            </x-card>

            <x-card title="Fields">
                <div class="space-y-5">
                    <x-field label="Room code" name="sample_code" hint="Short and unique, like 101 or 2B." required value="204" />
                    <x-field label="Notes" name="sample_notes" type="textarea" />
                </div>
            </x-card>

            <x-card title="Flash and dialog">
                <div class="space-y-4">
                    <x-flash :messages="['success' => 'Room 204 was updated.', 'error' => 'Room 204 is full. Choose a room with a free bed.']" />
                    <x-confirm-dialog title="Close room 204?" action="#" confirm-label="Close room">
                        <x-slot:trigger><x-button variant="secondary">Open the dialog</x-button></x-slot:trigger>
                        No one can move in until the room is reopened.
                    </x-confirm-dialog>
                </div>
            </x-card>
        </div>

        <x-table caption="Sample bills">
            <x-slot:head>
                <th>Bill</th><th>Tenant</th><th>Status</th><th class="num">Total</th>
            </x-slot:head>
            <tr><td class="font-medium">INV-000121</td><td>Andrea Villanueva</td><td><x-status-badge tone="success">Paid</x-status-badge></td><td class="num"><x-money amount="4250" /></td></tr>
            <tr><td class="font-medium">INV-000122</td><td>Paolo Ramirez</td><td><x-status-badge tone="warning">Partial</x-status-badge></td><td class="num"><x-money amount="3980.75" /></td></tr>
            <tr><td class="font-medium">INV-000123</td><td>Kristine Uy</td><td><x-status-badge tone="danger">Overdue</x-status-badge></td><td class="num"><x-money amount="5120" /></td></tr>
        </x-table>

        <x-card :padded="false">
            <x-empty-state title="No maintenance requests" icon="heroicon-o-wrench-screwdriver">
                When a tenant reports a problem, it shows up here.
                <x-slot:action><x-button variant="secondary" size="sm">Log a request</x-button></x-slot:action>
            </x-empty-state>
        </x-card>
    </div>
</x-layouts.staff>
