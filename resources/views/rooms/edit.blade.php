<x-layouts.staff :title="'Edit room '.$room->code">
    <x-page-header :title="'Edit room '.$room->code" description="The rate and open or closed status are changed from the room page by an admin." />

    <form method="POST" action="{{ route('rooms.update', $room) }}" class="mt-8 max-w-3xl" novalidate>
        @csrf
        @method('PUT')
        <x-card>
            @include('rooms._form')
        </x-card>
        <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <x-button variant="ghost" :href="route('rooms.show', $room)">Cancel</x-button>
            <x-button type="submit">Save changes</x-button>
        </div>
    </form>
</x-layouts.staff>
