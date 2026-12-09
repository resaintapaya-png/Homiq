@php
    $status = $tenant->tenancyStatus();
    $stay = $tenant->currentStay;
    $credentials = session('portal_credentials');
    $lastStay = $status === \App\Enums\TenancyStatus::Former ? $history->first() : null;
@endphp

<x-layouts.staff :title="$tenant->full_name">
    <a href="{{ route('tenants.index') }}" class="mb-4 inline-flex items-center gap-1 text-sm text-muted transition-colors hover:text-ink">
        <x-heroicon-m-chevron-left class="size-4" aria-hidden="true" /> Tenants
    </a>

    <x-page-header :title="$tenant->full_name" :description="$tenant->school_or_work">
        <x-slot:actions>
            @if ($stay)
                @can('transfer', $stay)
                    <x-button variant="secondary" :href="route('stays.transfer', $stay)" icon="heroicon-m-arrows-right-left">Transfer room</x-button>
                @endcan
                @can('moveOut', $stay)
                    <x-button variant="secondary" :href="route('stays.move-out', $stay)" icon="heroicon-m-arrow-right-start-on-rectangle">Move out</x-button>
                @endcan
            @else
                @can('create', \App\Models\Stay::class)
                    <x-button :href="route('stays.create', ['tenant' => $tenant->id])" icon="heroicon-m-arrow-right-end-on-rectangle">Move in</x-button>
                @endcan
            @endif
            <x-button variant="secondary" :href="route('tenants.edit', $tenant)" icon="heroicon-m-pencil-square">Edit</x-button>
            @can('delete', $tenant)
                @unless ($tenant->hasStays())
                    <x-confirm-dialog :title="'Delete '.$tenant->full_name.'?'" :action="route('tenants.destroy', $tenant)" method="DELETE" confirm-label="Delete tenant">
                        <x-slot:trigger><x-button variant="ghost" icon="heroicon-m-trash">Delete</x-button></x-slot:trigger>
                        This removes the record and any portal login. Only tenants who have never stayed in a room can be deleted.
                    </x-confirm-dialog>
                @endunless
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="mt-3"><x-status-badge :tone="$status->tone()">{{ $status->label() }}</x-status-badge></div>

    @if ($credentials)
        <section class="mt-8 rounded-lg border border-gold/40 bg-gold-soft/60 p-5 sm:p-6" aria-labelledby="credentials-title"
            x-data="{ copied: false }">
            <h2 id="credentials-title" class="font-display text-xl font-medium text-ink">Sign-in details for {{ $tenant->firstName() }}</h2>
            <p class="mt-1 text-sm text-gold-ink">Hand these over now. The password is shown only once; reset it if it gets lost.</p>
            <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <dt class="text-sm text-muted">Email</dt>
                    <dd class="mt-0.5 text-lg font-semibold break-all text-ink">{{ $credentials['email'] }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-muted">Password</dt>
                    <dd class="mt-0.5 flex items-center gap-3">
                        <span class="text-lg font-semibold tracking-wider text-ink tabular" x-ref="password">{{ $credentials['password'] }}</span>
                        <x-button variant="secondary" size="sm"
                            @click="navigator.clipboard.writeText($refs.password.textContent.trim()); copied = true; setTimeout(() => copied = false, 2000)">
                            <span x-text="copied ? 'Copied' : 'Copy'">Copy</span>
                        </x-button>
                    </dd>
                </div>
            </dl>
        </section>
    @endif

    <div class="mt-8 grid items-start gap-6 lg:grid-cols-3 [&>*]:min-w-0">
        <div class="min-w-0 space-y-6 lg:col-span-2">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-card>
                    <h2 class="text-sm font-medium text-muted">Current room</h2>
                    @if ($stay)
                        <a href="{{ route('rooms.show', $stay->room) }}" class="mt-2 block font-display text-[1.75rem] leading-tight font-medium text-ink underline-offset-4 hover:underline">Room {{ $stay->room->code }}</a>
                        <p class="mt-1 text-sm text-muted">Since <x-date :value="$stay->move_in_date" /></p>
                        <p class="text-sm text-muted"><x-money :amount="$stay->monthly_rate" /> a month</p>
                    @elseif ($lastStay)
                        <p class="mt-2 font-display text-[1.75rem] leading-tight font-medium text-ink">Moved out</p>
                        <p class="mt-1 text-sm text-muted">Left room {{ $lastStay->room->code }} on <x-date :value="$lastStay->move_out_date" /></p>
                    @else
                        <p class="mt-2 font-display text-[1.75rem] leading-tight font-medium text-ink">No room yet</p>
                        <p class="mt-1 text-sm text-muted">Not staying in a room right now.</p>
                    @endif
                </x-card>

                <x-card>
                    @php
                        $owedCents = $outstanding->sum(fn ($b) => $b->balanceCents());
                        $overdueCount = $outstanding->filter(fn ($b) => $b->isOverdue())->count();
                    @endphp
                    <h2 class="text-sm font-medium text-muted">Balance</h2>
                    @if ($bills->total() === 0)
                        <p class="mt-2 font-display text-[1.75rem] leading-tight font-medium text-ink">No bills yet</p>
                        <p class="mt-1 text-sm text-muted">Bills for {{ $tenant->firstName() }} show here once they’re generated.</p>
                    @else
                        <p class="mt-2 font-display text-[1.75rem] leading-tight font-medium text-ink"><x-money :amount="$owedCents / 100" /></p>
                        <p @class(['mt-1 text-sm', 'font-medium text-brick' => $overdueCount > 0, 'text-muted' => $overdueCount === 0])>
                            @if ($owedCents === 0)
                                All paid up.
                            @else
                                {{ $outstanding->count() }} unpaid {{ \Illuminate\Support\Str::plural('bill', $outstanding->count()) }}@if ($overdueCount), {{ $overdueCount }} overdue @endif
                            @endif
                        </p>
                    @endif
                </x-card>
            </div>

            @if ($stay)
                <x-card title="Deposit">
                    <dl class="grid gap-4 text-sm sm:grid-cols-2">
                        <div><dt class="text-muted">Amount</dt><dd class="mt-0.5 font-semibold"><x-money :amount="$stay->deposit_amount" /></dd></div>
                        <div><dt class="text-muted">Status</dt><dd class="mt-0.5">{{ $stay->deposit_status->label() }}</dd></div>
                    </dl>
                </x-card>
            @endif

            @if ($bills->isNotEmpty())
                <section>
                    <div class="mb-3 flex items-baseline justify-between gap-3">
                        <h2 class="font-display text-xl font-medium text-ink">Bills</h2>
                        <a href="{{ route('tenants.statement', $tenant) }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-ink underline-offset-4 hover:underline">
                            <x-heroicon-m-document-text class="size-4 text-muted" aria-hidden="true" /> Statement of account
                        </a>
                    </div>
                    <x-table caption="Bills for {{ $tenant->full_name }}">
                        <x-slot:head>
                            <th>Bill</th><th>Due</th><th class="num">Total</th><th class="num">Balance</th><th>Status</th>
                        </x-slot:head>
                        @foreach ($bills as $bill)
                            <tr>
                                <td class="whitespace-nowrap">
                                    <a href="{{ route('bills.show', $bill) }}" class="font-semibold text-ink tabular underline-offset-4 hover:underline">{{ $bill->number }}</a>
                                    <p class="text-[0.8125rem] text-muted">{{ $bill->periodLabel() }}, room {{ $bill->stay->room->code }}</p>
                                </td>
                                <td><x-date :value="$bill->due_date" /></td>
                                <td class="num"><x-money :amount="$bill->total_amount" /></td>
                                <td class="num font-semibold"><x-money :amount="$bill->balance()" /></td>
                                <td><x-bill-status :bill="$bill" /></td>
                            </tr>
                        @endforeach
                        <x-slot:footer>{{ $bills->links() }}</x-slot:footer>
                    </x-table>
                </section>
            @endif

            <section>
                <h2 class="mb-3 font-display text-xl font-medium text-ink">Stay history</h2>
                @if ($history->isEmpty())
                    <p class="rounded-lg border border-dashed border-line px-5 py-6 text-sm text-muted">{{ $tenant->firstName() }} hasn’t stayed in a room yet.</p>
                @else
                    <x-table caption="Stays for {{ $tenant->full_name }}">
                        <x-slot:head>
                            <th>Room</th><th>Moved in</th><th>Moved out</th><th>Deposit</th><th class="num">Rate</th>
                        </x-slot:head>
                        @foreach ($history as $past)
                            <tr>
                                <td><a href="{{ route('rooms.show', $past->room) }}" class="font-medium text-ink underline-offset-4 hover:underline">Room {{ $past->room->code }}</a></td>
                                <td><x-date :value="$past->move_in_date" /></td>
                                <td>
                                    @if ($past->isCurrent())
                                        <x-status-badge tone="success">Current</x-status-badge>
                                    @else
                                        <x-date :value="$past->move_out_date" />
                                    @endif
                                </td>
                                <td class="text-muted">{{ $past->deposit_status->label() }}</td>
                                <td class="num"><x-money :amount="$past->monthly_rate" /></td>
                            </tr>
                        @endforeach
                        <x-slot:footer>{{ $history->links() }}</x-slot:footer>
                    </x-table>
                @endif
            </section>
        </div>

        <div class="space-y-6">
            <x-card title="Contact">
                <dl class="space-y-4 text-sm">
                    <div>
                        <dt class="text-muted">Mobile</dt>
                        <dd class="mt-0.5"><a href="tel:{{ preg_replace('/[^0-9+]/', '', $tenant->phone) }}" class="font-medium text-ink tabular underline-offset-4 hover:underline">{{ $tenant->phone }}</a></dd>
                    </div>
                    <div>
                        <dt class="text-muted">Email</dt>
                        <dd class="mt-0.5 break-all">
                            @if ($tenant->email)<a href="mailto:{{ $tenant->email }}" class="text-ink underline-offset-4 hover:underline">{{ $tenant->email }}</a>@else<span class="text-muted">—</span>@endif
                        </dd>
                    </div>
                    <div><dt class="text-muted">Home address</dt><dd class="mt-0.5 text-ink">{{ $tenant->home_address }}</dd></div>
                    <div class="border-t border-line pt-4">
                        <dt class="text-muted">Emergency contact</dt>
                        <dd class="mt-0.5 text-ink">
                            {{ $tenant->emergency_contact_name }}<br>
                            <a href="tel:{{ preg_replace('/[^0-9+]/', '', $tenant->emergency_contact_phone) }}" class="tabular underline-offset-4 hover:underline">{{ $tenant->emergency_contact_phone }}</a>
                        </dd>
                    </div>
                </dl>
            </x-card>

            <x-card title="Portal access" description="Tenants sign in to see their bills and report problems.">
                @if ($tenant->user)
                    <dl class="space-y-3 text-sm">
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-muted">Status</dt>
                            <dd>
                                @if ($tenant->user->is_active)
                                    <x-status-badge tone="success">Active</x-status-badge>
                                @else
                                    <x-status-badge tone="neutral">Inactive</x-status-badge>
                                @endif
                            </dd>
                        </div>
                        <div><dt class="text-muted">Signs in with</dt><dd class="mt-0.5 font-medium break-all text-ink">{{ $tenant->user->email }}</dd></div>
                    </dl>
                    @if ($status !== \App\Enums\TenancyStatus::Former)
                        <x-confirm-dialog :title="'Reset '.$tenant->firstName().'’s password?'" :action="route('tenants.login.update', $tenant)" method="PUT" confirm-label="Reset password" tone="primary">
                            <x-slot:trigger><x-button variant="secondary" class="mt-5 w-full" icon="heroicon-m-key">Reset password</x-button></x-slot:trigger>
                            A new password is generated and shown to you once. The old one stops working right away.
                        </x-confirm-dialog>
                    @endif
                @elseif ($status === \App\Enums\TenancyStatus::Former)
                    <p class="text-sm text-muted">Former tenants don’t have portal access.</p>
                @else
                    <form method="POST" action="{{ route('tenants.login.store', $tenant) }}" class="space-y-4" novalidate>
                        @csrf
                        <x-field label="Sign-in email" name="login_email" type="email" :value="$tenant->email" required autocomplete="off"
                            hint="We generate a password and show it to you once." />
                        <x-button type="submit" class="w-full" icon="heroicon-m-user-plus">Create login</x-button>
                    </form>
                @endif
            </x-card>

            @if ($tenant->notes)
                <x-card title="Notes">
                    <p class="text-sm whitespace-pre-line text-ink">{{ $tenant->notes }}</p>
                </x-card>
            @endif
        </div>
    </div>
</x-layouts.staff>
