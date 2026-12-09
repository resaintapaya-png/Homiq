{{-- Shared by create and edit. $room is a Room (new or existing). --}}
<div class="grid gap-5 sm:grid-cols-2">
    <x-field label="Room code" name="code" :value="$room->code" required maxlength="20"
        hint="Short and unique, like 101 or 2B." autocomplete="off" />
    <x-field label="Name" name="name" :value="$room->name" maxlength="80" hint="For example, Garden Room." />

    <x-field label="Floor" name="floor" type="number" :value="$room->floor" required min="0" max="99" inputmode="numeric"
        hint="Use 0 for the ground floor." />
    <x-field label="Beds" name="capacity" type="number" :value="$room->capacity" required min="1" max="12" inputmode="numeric"
        :hint="$room->exists ? 'Can’t go below the number of current tenants.' : 'How many tenants the room can take.'" />

    @unless ($room->exists)
        <x-field label="Monthly rate per bed" name="monthly_rate" :value="$room->monthly_rate" required inputmode="decimal"
            hint="In pesos, for example 3500. Each tenant pays this rate." placeholder="3500.00" class="sm:col-span-2" />
    @endunless

    <x-field label="Amenities" name="amenities" :value="$room->amenities" maxlength="255" class="sm:col-span-2"
        hint="A short list, like Aircon, own CR, study desk." />
    <x-field label="Notes" name="notes" type="textarea" :value="$room->notes" maxlength="2000" class="sm:col-span-2" />
</div>
