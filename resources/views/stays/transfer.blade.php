@php $tenant = $stay->tenant; @endphp

<x-layouts.staff :title="'Transfer '.$tenant->full_name">
    <a href="{{ route('tenants.show', $tenant) }}" class="mb-4 inline-flex items-center gap-1 text-sm text-muted transition-colors hover:text-ink">
        <x-heroicon-m-chevron-left class="size-4" aria-hidden="true" /> {{ $tenant->full_name }}
    </a>
    <x-page-header :title="'Transfer '.$tenant->full_name"
        :description="'Now in room '.$stay->room->code.' at '.\App\Support\Money::format($stay->monthly_rate).' a month.'" />

    @if ($rooms->isEmpty())
        <x-card :padded="false" class="mt-8 max-w-3xl">
            <x-empty-state title="No other room has a free bed" icon="heroicon-o-home-modern">
                Every other open room is full right now.
                <x-slot:action><x-button variant="secondary" :href="route('rooms.index', ['view' => 'board'])">See the room board</x-button></x-slot:action>
            </x-empty-state>
        </x-card>
    @else
        <form method="POST" action="{{ route('stays.transfer.store', $stay) }}" class="mt-8 max-w-3xl" novalidate>
            @csrf
            <x-card>
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-field label="New room" name="room_id" type="select" required class="sm:col-span-2" placeholder="Choose a room with a free bed"
                        :options="$rooms->mapWithKeys(fn ($r) => [$r->id => $r->label().': '.$r->vacantBeds().' free '.\Illuminate\Support\Str::plural('bed', $r->vacantBeds()).', '.\App\Support\Money::format($r->monthly_rate).' a month'])->all()" />
                    <x-field label="Transfer date" name="transfer_date" type="date" required
                        :value="now()->toDateString()" :min="$stay->move_in_date->toDateString()" :max="now()->toDateString()" />
                    <x-field label="Notes" name="notes" type="textarea" maxlength="2000" class="sm:col-span-2" />
                </div>
                <p class="mt-6 rounded-md border border-line bg-paper px-4 py-3 text-sm text-muted">
                    The new room’s rate applies from the transfer date. The <x-money :amount="$stay->deposit_amount" class="font-semibold text-ink" /> deposit carries over.
                </p>
            </x-card>
            <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <x-button variant="ghost" :href="route('tenants.show', $tenant)">Cancel</x-button>
                <x-button type="submit" icon="heroicon-m-arrows-right-left">Transfer room</x-button>
            </div>
        </form>
    @endif
</x-layouts.staff>
