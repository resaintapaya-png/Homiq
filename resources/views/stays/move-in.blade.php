@php
    $rates = $rooms->mapWithKeys(fn ($room) => [$room->id => (string) $room->monthly_rate]);
    $roomId = (string) old('room_id', $selectedRoom && $rates->has($selectedRoom) ? $selectedRoom : '');
    $deposit = old('deposit_amount', $roomId !== '' ? $rates[$roomId] : '');
@endphp

<x-layouts.staff title="Move in">
    <x-page-header title="Move in a tenant"
        description="Choose the tenant and an open room with a free bed. The room’s current rate is locked in for this stay." />

    @if ($tenants->isEmpty() || $rooms->isEmpty())
        <x-card :padded="false" class="mt-8 max-w-3xl">
            @if ($tenants->isEmpty())
                <x-empty-state title="Everyone already has a room" icon="heroicon-o-users">
                    Add the new tenant’s details first, then come back to move them in.
                    <x-slot:action><x-button :href="route('tenants.create')" icon="heroicon-m-plus">Add tenant</x-button></x-slot:action>
                </x-empty-state>
            @else
                <x-empty-state title="Every open room is full" icon="heroicon-o-home-modern">
                    There are no free beds right now. Reopen a closed room or add a room to make space.
                    <x-slot:action><x-button variant="secondary" :href="route('rooms.index', ['view' => 'board'])">See the room board</x-button></x-slot:action>
                </x-empty-state>
            @endif
        </x-card>
    @else
        <form method="POST" action="{{ route('stays.store') }}" class="mt-8 max-w-3xl" novalidate
            x-data="{
                rates: @js($rates),
                roomId: @js($roomId),
                deposit: @js((string) $deposit),
                touched: @js(old('deposit_amount') !== null),
                peso(v) { return v ? new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' }).format(v) : '' },
                pickRoom() { if (! this.touched) this.deposit = this.rates[this.roomId] ?? '' },
            }">
            @csrf
            <x-card>
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-field label="Tenant" name="tenant_id" type="select" required class="sm:col-span-2"
                        :value="old('tenant_id', $selectedTenant)" placeholder="Choose a tenant"
                        :options="$tenants->mapWithKeys(fn ($t) => [$t->id => $t->full_name.' ('.$t->phone.')'])->all()" />

                    <x-field label="Room" name="room_id" type="select" required class="sm:col-span-2"
                        :value="$roomId" placeholder="Choose a room with a free bed"
                        x-model="roomId" @change="pickRoom()"
                        :options="$rooms->mapWithKeys(fn ($r) => [$r->id => $r->label().': '.$r->vacantBeds().' free '.\Illuminate\Support\Str::plural('bed', $r->vacantBeds()).', '.\App\Support\Money::format($r->monthly_rate).' a month'])->all()" />

                    <x-field label="Move-in date" name="move_in_date" type="date" required
                        :value="now()->toDateString()" :max="now()->toDateString()" />

                    <x-field label="Deposit" name="deposit_amount" required inputmode="decimal" placeholder="3500.00"
                        hint="Usually one month’s rate. Use 0 if none was paid."
                        x-model="deposit" @input="touched = true" />

                    <x-field label="Notes" name="notes" type="textarea" maxlength="2000" class="sm:col-span-2" />
                </div>

                <p class="mt-6 rounded-md border border-line bg-paper px-4 py-3 text-sm text-muted" x-show="roomId" x-cloak>
                    This stay will be billed at <span class="font-semibold text-ink tabular" x-text="peso(rates[roomId])"></span> a month,
                    even if the room’s rate changes later.
                </p>
            </x-card>

            <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <x-button variant="ghost" :href="url()->previous() !== url()->current() ? url()->previous() : route('tenants.index')">Cancel</x-button>
                <x-button type="submit" icon="heroicon-m-arrow-right-end-on-rectangle">Move in</x-button>
            </div>
        </form>
    @endif
</x-layouts.staff>
