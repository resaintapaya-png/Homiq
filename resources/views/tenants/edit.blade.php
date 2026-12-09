<x-layouts.staff :title="'Edit '.$tenant->full_name">
    <x-page-header :title="'Edit '.$tenant->full_name" />

    <form method="POST" action="{{ route('tenants.update', $tenant) }}" class="mt-8 max-w-3xl" novalidate>
        @csrf
        @method('PUT')
        @include('tenants._form')
        <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <x-button variant="ghost" :href="route('tenants.show', $tenant)">Cancel</x-button>
            <x-button type="submit">Save changes</x-button>
        </div>
    </form>
</x-layouts.staff>
