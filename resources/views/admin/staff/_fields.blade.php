<x-field label="Full name" name="name" required maxlength="120" autocomplete="off" :value="$account?->name" />
<x-field label="Email" name="email" type="email" required maxlength="190" autocomplete="off" :value="$account?->email"
    hint="They sign in with this address." />
<fieldset class="sm:col-span-2">
    <legend class="text-sm font-medium text-ink">Role</legend>
    <div class="mt-2 grid gap-2 sm:grid-cols-2">
        @foreach ($roles as $role)
            <x-radio-card name="role" :value="$role->value" :label="$role->label()"
                :checked="old('role', $account?->role->value ?? 'staff') === $role->value">
                {{ $role === \App\Enums\UserRole::Admin
                    ? 'Everything staff can do, plus room rates, closing rooms and staff accounts.'
                    : 'Rooms, tenants, billing, payments, maintenance and reports.' }}
            </x-radio-card>
        @endforeach
    </div>
    @error('role')<p class="mt-1.5 text-[0.8125rem] font-medium text-brick">{{ $message }}</p>@enderror
</fieldset>
