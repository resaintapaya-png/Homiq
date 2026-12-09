<x-layouts.staff title="Add tenant">
    <x-page-header title="Add tenant" description="Save their details now. Moving them into a room is a separate step." />

    <form method="POST" action="{{ route('tenants.store') }}" class="mt-8 max-w-3xl" novalidate>
        @csrf
        @include('tenants._form')
        <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <x-button variant="ghost" :href="route('tenants.index')">Cancel</x-button>
            <x-button type="submit">Add tenant</x-button>
        </div>
    </form>
</x-layouts.staff>
