{{-- Shared by create and edit. $tenant is a Tenant (new or existing). --}}
<div class="space-y-6">
    <x-card title="Tenant">
        <div class="grid gap-5 sm:grid-cols-2">
            <x-field label="Full name" name="full_name" :value="$tenant->full_name" required maxlength="120" autocomplete="off" class="sm:col-span-2" />
            <x-field label="Mobile number" name="phone" type="tel" :value="$tenant->phone" required placeholder="0917 123 4567" autocomplete="off" />
            <x-field label="Email" name="email" type="email" :value="$tenant->email" autocomplete="off" />
            <x-field label="Home address" name="home_address" :value="$tenant->home_address" required maxlength="255" class="sm:col-span-2" />
            <x-field label="School or work" name="school_or_work" :value="$tenant->school_or_work" maxlength="120" class="sm:col-span-2" />
        </div>
    </x-card>

    <x-card title="Emergency contact">
        <div class="grid gap-5 sm:grid-cols-2">
            <x-field label="Name" name="emergency_contact_name" :value="$tenant->emergency_contact_name" required maxlength="120" />
            <x-field label="Mobile number" name="emergency_contact_phone" type="tel" :value="$tenant->emergency_contact_phone" required placeholder="0917 123 4567" />
        </div>
    </x-card>

    <x-card title="Notes">
        <x-field label="Notes for staff" name="notes" type="textarea" :value="$tenant->notes" maxlength="2000" />
    </x-card>
</div>
