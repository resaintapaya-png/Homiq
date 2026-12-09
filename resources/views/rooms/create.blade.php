<x-layouts.staff title="Add room">
    <x-page-header title="Add room" description="New rooms open for move-ins straight away." />

    <form method="POST" action="{{ route('rooms.store') }}" class="mt-8 max-w-3xl" novalidate>
        @csrf
        <x-card>
            @include('rooms._form')
        </x-card>
        <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <x-button variant="ghost" :href="route('rooms.index')">Cancel</x-button>
            <x-button type="submit">Add room</x-button>
        </div>
    </form>
</x-layouts.staff>
