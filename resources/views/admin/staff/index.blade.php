<x-layouts.staff title="Staff accounts">
    <x-page-header title="Staff accounts" description="Who can sign in to manage the house. Tenant logins are managed from each tenant’s page.">
        <x-slot:actions>
            <x-button :href="route('staff.create')" icon="heroicon-m-plus">Add account</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="mt-8">
        <x-table caption="Staff accounts">
            <x-slot:head><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th class="num">Actions</th></x-slot:head>
            @foreach ($accounts as $account)
                @php $isMe = $account->is(auth()->user()); @endphp
                <tr>
                    <td>
                        <span class="font-medium text-ink">{{ $account->name }}</span>
                        @if ($isMe)<span class="text-[0.8125rem] text-muted">(you)</span>@endif
                    </td>
                    <td class="text-muted">{{ $account->email }}</td>
                    <td><x-status-badge :tone="$account->isAdmin() ? 'gold' : 'neutral'">{{ $account->role->label() }}</x-status-badge></td>
                    <td><x-status-badge :tone="$account->is_active ? 'success' : 'neutral'">{{ $account->is_active ? 'Active' : 'Deactivated' }}</x-status-badge></td>
                    <td class="num">
                        <div class="flex items-center justify-end gap-1">
                            <x-button variant="ghost" size="sm" :href="route('staff.edit', $account)">Edit</x-button>
                            @unless ($isMe)
                                @if ($account->is_active)
                                    <x-confirm-dialog :title="'Deactivate '.$account->name.'?'" :action="route('staff.deactivate', $account)" method="PATCH"
                                        confirm-label="Deactivate" tone="danger">
                                        <x-slot:trigger><x-button variant="ghost" size="sm">Deactivate</x-button></x-slot:trigger>
                                        <p>They won’t be able to sign in, and they’ll be signed out on their next page. Their records stay as they are. You can reactivate them later.</p>
                                    </x-confirm-dialog>
                                @else
                                    <form method="POST" action="{{ route('staff.reactivate', $account) }}">
                                        @csrf
                                        @method('PATCH')
                                        <x-button type="submit" variant="ghost" size="sm">Reactivate</x-button>
                                    </form>
                                @endif
                            @endunless
                        </div>
                    </td>
                </tr>
            @endforeach
            <x-slot:footer>{{ $accounts->links() }}</x-slot:footer>
        </x-table>
    </div>
</x-layouts.staff>
