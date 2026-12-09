@php
    $roomOptions = $rooms->mapWithKeys(fn ($r) => [$r->id => $r->label()])->all();
    // Tenants grouped by room, so staff can pick who reported it.
    $tenantsByRoom = $rooms->mapWithKeys(fn ($r) => [$r->id => $r->currentStays->map(fn ($s) => ['id' => $s->tenant->id, 'name' => $s->tenant->full_name])->values()]);
@endphp

<x-layouts.staff title="Log a request">
    <a href="{{ route('maintenance.index') }}" class="mb-4 inline-flex items-center gap-1 text-sm text-muted transition-colors hover:text-ink">
        <x-heroicon-m-chevron-left class="size-4" aria-hidden="true" /> Maintenance
    </a>
    <x-page-header title="Log a request" description="For a problem reported at the office or found on an inspection." />

    <form method="POST" action="{{ route('maintenance.store') }}" novalidate class="mt-8 max-w-2xl"
        x-data="{ room: '{{ old('room_id', $selectedRoom?->id) }}', tenants: @js($tenantsByRoom) }">
        @csrf
        <x-card>
            <div class="grid gap-5 sm:grid-cols-2">
                <x-field label="Room" name="room_id" type="select" required :options="$roomOptions" placeholder="Choose a room"
                    :value="old('room_id', $selectedRoom?->id)" x-model="room" />

                <x-field label="Reported by" name="tenant_id" hint="Leave blank if staff found it.">
                    <select id="tenant_id" name="tenant_id" aria-describedby="tenant_id-hint"
                        class="block h-11 w-full rounded-md border border-line bg-white px-3.5 text-[0.9375rem] text-ink focus:border-gold focus:ring-2 focus:ring-gold/40 focus:outline-none">
                        <option value="">Staff</option>
                        <template x-for="t in (tenants[room] || [])" :key="t.id">
                            <option :value="t.id" x-text="t.name" :selected="String(t.id) === '{{ old('tenant_id') }}'"></option>
                        </template>
                    </select>
                </x-field>

                <x-field label="What’s wrong?" name="title" required maxlength="120" class="sm:col-span-2" />
                <x-field label="Details" name="description" type="textarea" maxlength="2000" class="sm:col-span-2" />

                <fieldset class="sm:col-span-2">
                    <legend class="text-sm font-medium text-ink">Priority</legend>
                    <div class="mt-2 grid gap-2 sm:grid-cols-3">
                        @foreach ($priorities as $priority)
                            <x-radio-card name="priority" :value="$priority->value" :label="$priority->label()"
                                :checked="old('priority', 'normal') === $priority->value">{{ $priority->hint() }}</x-radio-card>
                        @endforeach
                    </div>
                    @error('priority')<p class="mt-1.5 text-[0.8125rem] font-medium text-brick">{{ $message }}</p>@enderror
                </fieldset>
            </div>
        </x-card>

        <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <x-button variant="ghost" :href="route('maintenance.index')">Cancel</x-button>
            <x-button type="submit">Log request</x-button>
        </div>
    </form>
</x-layouts.staff>
