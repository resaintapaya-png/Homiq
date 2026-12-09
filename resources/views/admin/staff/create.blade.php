<x-layouts.staff title="Add account">
    <a href="{{ route('staff.index') }}" class="mb-4 inline-flex items-center gap-1 text-sm text-muted transition-colors hover:text-ink">
        <x-heroicon-m-chevron-left class="size-4" aria-hidden="true" /> Staff accounts
    </a>
    <x-page-header title="Add account" description="For someone who helps run the house." />

    <form method="POST" action="{{ route('staff.store') }}" novalidate class="mt-8 max-w-2xl">
        @csrf
        <x-card>
            <div class="grid gap-5 sm:grid-cols-2">
                @include('admin.staff._fields', ['account' => null])
                <x-field label="Password" name="password" type="password" required autocomplete="new-password" hint="At least 8 characters." />
                <x-field label="Confirm password" name="password_confirmation" type="password" required autocomplete="new-password" />
            </div>
        </x-card>
        <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <x-button variant="ghost" :href="route('staff.index')">Cancel</x-button>
            <x-button type="submit">Add account</x-button>
        </div>
    </form>
</x-layouts.staff>
