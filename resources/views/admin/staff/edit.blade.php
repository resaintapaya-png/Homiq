<x-layouts.staff :title="'Edit '.$account->name">
    <a href="{{ route('staff.index') }}" class="mb-4 inline-flex items-center gap-1 text-sm text-muted transition-colors hover:text-ink">
        <x-heroicon-m-chevron-left class="size-4" aria-hidden="true" /> Staff accounts
    </a>
    <x-page-header :title="$account->name" :description="$account->is_active ? $account->role->label().' account' : $account->role->label().' account, deactivated'" />

    <div class="mt-8 grid max-w-4xl items-start gap-6 lg:grid-cols-5 [&>*]:min-w-0">
        <form method="POST" action="{{ route('staff.update', $account) }}" novalidate class="lg:col-span-3">
            @csrf
            @method('PUT')
            <x-card title="Details">
                <div class="grid gap-5 sm:grid-cols-2">
                    @include('admin.staff._fields', ['account' => $account])
                </div>
                <div class="mt-6 flex justify-end">
                    <x-button type="submit">Save changes</x-button>
                </div>
            </x-card>
        </form>

        <form method="POST" action="{{ route('staff.password', $account) }}" novalidate class="lg:col-span-2">
            @csrf
            @method('PUT')
            <x-card title="Set a new password" description="Share it with them in person.">
                <div class="space-y-5">
                    <x-field label="New password" name="password" type="password" required autocomplete="new-password" hint="At least 8 characters." />
                    <x-field label="Confirm password" name="password_confirmation" type="password" required autocomplete="new-password" />
                    <x-button type="submit" variant="secondary" class="w-full">Set password</x-button>
                </div>
            </x-card>
        </form>
    </div>
</x-layouts.staff>
