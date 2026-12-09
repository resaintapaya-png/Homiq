@php
    // Decorative facade for the brand panel: floors of rooms, each with its beds as dots.
    // [beds, occupied] per room. Purely visual; not data.
    $facade = [
        4 => [[2, 2], [4, 3], [1, 0], [2, 1]],
        3 => [[4, 4], [2, 2], [2, 0], [1, 1]],
        2 => [[1, 1], [4, 2], [2, 2], [4, 4]],
        1 => [[2, 1], [1, 1], [4, 3], [2, 2]],
    ];
@endphp

<x-layouts.guest title="Sign in">
    <div class="grid min-h-dvh lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)]">

        {{-- Brand panel --}}
        <aside class="relative hidden flex-col justify-between overflow-hidden bg-ink p-12 text-paper lg:flex xl:p-16" aria-label="{{ config('app.name') }}">
            <div class="pointer-events-none absolute inset-5 rounded-sm border border-gold/25" aria-hidden="true"></div>

            <x-wordmark tone="light" class="relative" />

            <div class="relative space-y-14">
                <p class="max-w-[13ch] font-display text-[3.25rem] leading-[1.05] font-medium xl:text-[3.75rem]">
                    A Smarter Way to Manage Living.
                </p>

                <div class="space-y-3" aria-hidden="true">
                    @foreach ($facade as $floor => $rooms)
                        <div class="flex items-center gap-4">
                            <span class="w-4 text-right text-xs text-paper/35 tabular">{{ $floor }}</span>
                            <div class="grid flex-1 grid-cols-4 gap-3">
                                @foreach ($rooms as [$beds, $occupied])
                                    <div class="flex h-9 items-center justify-center gap-1.5 rounded-sm border border-paper/10">
                                        @for ($bed = 0; $bed < $beds; $bed++)
                                            <span
                                                @class([
                                                    'size-2 rounded-full motion-safe:animate-[dot-in_360ms_var(--ease-calm)_both]',
                                                    'bg-gold' => $bed < $occupied,
                                                    'ring-1 ring-paper/35 ring-inset' => $bed >= $occupied,
                                                ])
                                                style="animation-delay: {{ 120 + ($floor - 1) * 140 + $bed * 40 }}ms"
                                            ></span>
                                        @endfor
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                    <div class="ml-8 h-px bg-gold/60"></div>
                </div>
            </div>

            <p class="relative text-sm text-paper/50">Rooms, tenants, billing and maintenance, kept in one place.</p>
        </aside>

        {{-- Sign-in form --}}
        <main class="flex flex-col items-center justify-center px-5 py-12 sm:px-8">
            <div class="w-full max-w-sm">
                <x-wordmark class="mb-10 lg:hidden" />

                <h1 class="font-display text-[2rem] leading-tight font-medium text-ink">Sign in</h1>
                <p class="mt-1.5 text-[0.9375rem] text-muted">Staff and tenants sign in here.</p>

                @if (session('status'))
                    <div class="mt-6"><x-flash /></div>
                @endif

                <form method="POST" action="{{ route('login.store') }}" class="mt-8 space-y-5" novalidate>
                    @csrf

                    <x-field label="Email" name="email" type="email" required
                        autocomplete="username" autofocus inputmode="email" autocapitalize="none" spellcheck="false" />

                    @php $passwordError = $errors->first('password'); @endphp
                    <x-field label="Password" name="password" type="password" required>
                        <div class="relative" x-data="{ show: false }">
                            <input id="password" name="password" :type="show ? 'text' : 'password'" type="password" required
                                autocomplete="current-password"
                                @if ($passwordError) aria-invalid="true" aria-describedby="password-error" @endif
                                @class([
                                    'block h-11 w-full rounded-md border bg-white pr-20 pl-3.5 text-[0.9375rem] text-ink transition-colors duration-150 focus:outline-none focus:ring-2 focus:ring-gold/40',
                                    'border-line focus:border-gold' => ! $passwordError,
                                    'border-brick focus:border-brick' => $passwordError,
                                ])>
                            <button type="button" @click="show = !show" :aria-pressed="show.toString()"
                                class="absolute inset-y-1 right-1 rounded px-3 text-[0.8125rem] font-semibold text-muted transition-colors hover:text-ink"
                                x-text="show ? 'Hide' : 'Show'">Show</button>
                        </div>
                    </x-field>

                    <label class="flex items-center gap-2.5 text-sm text-ink">
                        <input type="checkbox" name="remember" value="1" @checked(old('remember'))
                            class="size-4 rounded border-line accent-ink">
                        Keep me signed in
                    </label>

                    <x-button type="submit" size="lg" class="w-full">Sign in</x-button>
                </form>

                <p class="mt-8 border-t border-line pt-6 text-sm text-muted">
                    Forgot your password? Ask the office to reset it for you.
                </p>
            </div>
        </main>
    </div>
</x-layouts.guest>
