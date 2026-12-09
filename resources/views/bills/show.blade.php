@php
    $locked = $bill->isLocked();
    $balance = $bill->balanceCents();
    $status = $bill->status();
@endphp

<x-layouts.staff :title="$bill->number">
    <a href="{{ route('bills.index', ['period' => $bill->period->format('Y-m')]) }}" class="mb-4 inline-flex items-center gap-1 text-sm text-muted transition-colors hover:text-ink">
        <x-heroicon-m-chevron-left class="size-4" aria-hidden="true" /> Billing
    </a>

    <x-page-header :title="$bill->number" :description="$bill->periodLabel().' for '.$bill->tenant->full_name.', room '.$bill->stay->room->code.'.'">
        <x-slot:actions>
            <x-button variant="secondary" :href="route('tenants.show', $bill->tenant)" icon="heroicon-m-user">Tenant</x-button>
            <x-button variant="secondary" :href="route('bills.print', $bill)" target="_blank" rel="noopener" icon="heroicon-m-printer">Print bill</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="mt-3 flex flex-wrap items-center gap-3 text-sm text-muted">
        <x-bill-status :bill="$bill" />
        <span>Due <x-date :value="$bill->due_date" class="text-ink" /></span>
    </div>

    <div class="mt-8 grid items-start gap-6 lg:grid-cols-3 [&>*]:min-w-0">
        <div class="space-y-6 lg:col-span-2">
            <x-card title="Charges" :description="$locked ? 'Locked because this bill has payments.' : null">
                <dl class="divide-y divide-line text-sm">
                    <div class="flex justify-between gap-4 pb-3"><dt class="text-muted">Rent</dt><dd><x-money :amount="$bill->rent_amount" /></dd></div>
                    <div class="flex justify-between gap-4 py-3"><dt class="text-muted">Electricity</dt><dd><x-money :amount="$bill->electricity_amount" /></dd></div>
                    <div class="flex justify-between gap-4 py-3"><dt class="text-muted">Water</dt><dd><x-money :amount="$bill->water_amount" /></dd></div>
                    <div class="flex justify-between gap-4 py-3">
                        <dt class="text-muted">Other{{ $bill->other_description ? ': '.$bill->other_description : '' }}</dt>
                        <dd><x-money :amount="$bill->other_amount" /></dd>
                    </div>
                    <div class="flex justify-between gap-4 py-3 font-semibold text-ink"><dt>Total</dt><dd><x-money :amount="$bill->total_amount" /></dd></div>
                    <div class="flex justify-between gap-4 py-3"><dt class="text-muted">Paid</dt><dd><x-money :amount="$bill->paidAmount()" /></dd></div>
                    <div class="flex items-baseline justify-between gap-4 pt-3">
                        <dt class="font-semibold text-ink">Balance</dt>
                        <dd class="font-display text-[1.75rem] leading-none font-medium text-ink"><x-money :amount="$bill->balance()" /></dd>
                    </div>
                </dl>
                @if ($bill->notes)
                    <p class="mt-5 border-t border-line pt-4 text-sm whitespace-pre-line text-muted">{{ $bill->notes }}</p>
                @endif
            </x-card>

            @unless ($locked)
                @can('update', $bill)
                    <form method="POST" action="{{ route('bills.charges', $bill) }}" novalidate>
                        @csrf
                        @method('PUT')
                        <x-card title="Utilities and other charges" description="Enter this month’s readings. Charges lock once a payment is recorded.">
                            <div class="grid gap-5 sm:grid-cols-2">
                                <x-field label="Electricity" name="electricity_amount" inputmode="decimal" placeholder="0.00"
                                    :value="\App\Support\Money::cents($bill->electricity_amount) ? $bill->electricity_amount : ''" />
                                <x-field label="Water" name="water_amount" inputmode="decimal" placeholder="0.00"
                                    :value="\App\Support\Money::cents($bill->water_amount) ? $bill->water_amount : ''" />
                                <x-field label="Other charge" name="other_amount" inputmode="decimal" placeholder="0.00"
                                    :value="\App\Support\Money::cents($bill->other_amount) ? $bill->other_amount : ''" />
                                <x-field label="Other charge is for" name="other_description" maxlength="120" :value="$bill->other_description"
                                    hint="Needed when there is an other charge." />
                                <x-field label="Notes on the bill" name="notes" type="textarea" maxlength="2000" :value="$bill->notes" class="sm:col-span-2"
                                    hint="Shown on the printed bill." />
                            </div>
                            <div class="mt-6 flex justify-end">
                                <x-button type="submit">Save charges</x-button>
                            </div>
                        </x-card>
                    </form>
                @endcan
            @endunless

            <section>
                <h2 class="mb-3 font-display text-xl font-medium text-ink">Payments</h2>
                @if ($bill->payments->isEmpty())
                    <p class="rounded-lg border border-dashed border-line px-5 py-6 text-sm text-muted">No payments yet.</p>
                @else
                    <x-table caption="Payments on {{ $bill->number }}">
                        <x-slot:head>
                            <th>Date</th><th>Method</th><th>Reference</th><th>Received by</th><th class="num">Amount</th>
                        </x-slot:head>
                        @foreach ($bill->payments as $payment)
                            <tr>
                                <td><x-date :value="$payment->paid_at" /></td>
                                <td>{{ $payment->method->label() }}</td>
                                <td class="text-muted">{{ $payment->reference ?: '—' }}</td>
                                <td class="text-muted">{{ $payment->receiver?->name ?? '—' }}</td>
                                <td class="num font-medium"><x-money :amount="$payment->amount" /></td>
                            </tr>
                        @endforeach
                    </x-table>
                @endif
            </section>
        </div>

        <div>
            @if ($balance > 0)
                @can('recordPayment', $bill)
                    <form method="POST" action="{{ route('bills.payments.store', $bill) }}" novalidate>
                        @csrf
                        <x-card title="Record a payment">
                            <div class="space-y-5">
                                <x-field label="Amount received" name="amount" required inputmode="decimal" :value="$bill->balance()"
                                    :hint="'Up to '.\App\Support\Money::format($bill->balance()).'.'" />

                                <fieldset>
                                    <legend class="text-sm font-medium text-ink">Paid by</legend>
                                    <div class="mt-2 grid gap-2">
                                        @foreach ($methods as $method)
                                            <x-radio-card name="method" :value="$method->value" :label="$method->label()"
                                                :checked="old('method', 'cash') === $method->value" class="py-3" />
                                        @endforeach
                                    </div>
                                    @error('method')<p class="mt-1.5 text-[0.8125rem] font-medium text-brick">{{ $message }}</p>@enderror
                                </fieldset>

                                <x-field label="Date paid" name="paid_at" type="date" required :value="now()->toDateString()" :max="now()->toDateString()" />
                                <x-field label="Reference" name="reference" maxlength="80" hint="GCash or bank reference number." autocomplete="off" />
                                <x-field label="Notes" name="notes" type="textarea" maxlength="2000" />

                                <x-button type="submit" class="w-full" icon="heroicon-m-check">Record payment</x-button>
                            </div>
                        </x-card>
                    </form>
                @endcan
            @else
                <x-card>
                    <div class="flex items-start gap-3">
                        <x-heroicon-o-check-circle class="size-6 shrink-0 text-moss" aria-hidden="true" />
                        <div>
                            <p class="font-semibold text-ink">Paid in full</p>
                            <p class="mt-0.5 text-sm text-muted">Nothing left to collect on this bill.</p>
                        </div>
                    </div>
                </x-card>
            @endif
        </div>
    </div>
</x-layouts.staff>
