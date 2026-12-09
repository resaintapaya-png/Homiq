@props(['title' => null])
@php
    $user = auth()->user();

    // Only pages that exist are listed. Admin-only items appear for admins.
    $navigation = [
        'Overview' => [
            ['label' => 'Dashboard', 'route' => 'dashboard', 'active' => 'dashboard', 'icon' => 'heroicon-o-squares-2x2'],
        ],
        'Residence' => [
            ['label' => 'Rooms', 'route' => 'rooms.index', 'active' => 'rooms.*', 'icon' => 'heroicon-o-home-modern'],
            ['label' => 'Tenants', 'route' => 'tenants.index', 'active' => 'tenants.*', 'icon' => 'heroicon-o-users'],
        ],
        'Finance' => [
            ['label' => 'Billing', 'route' => 'bills.index', 'active' => 'bills.*', 'icon' => 'heroicon-o-document-text'],
            ['label' => 'Payments', 'route' => 'payments.index', 'active' => 'payments.*', 'icon' => 'heroicon-o-banknotes'],
            ['label' => 'Reports', 'route' => 'reports.index', 'active' => 'reports.*', 'icon' => 'heroicon-o-chart-bar-square'],
        ],
        'Operations' => [
            ['label' => 'Maintenance', 'route' => 'maintenance.index', 'active' => 'maintenance.*', 'icon' => 'heroicon-o-wrench-screwdriver'],
        ],
    ];

    if ($user->isAdmin()) {
        $navigation['Admin'] = [
            ['label' => 'Staff accounts', 'route' => 'staff.index', 'active' => 'staff.*', 'icon' => 'heroicon-o-identification'],
        ];
    }

    if (app()->environment('local')) {
        $navigation['Reference'] = [
            ['label' => 'Components', 'route' => 'ui.components', 'active' => 'ui.*', 'icon' => 'heroicon-o-swatch'],
        ];
    }
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    @include('partials.head', ['title' => $title])
</head>
<body class="min-h-full" x-data="shell" @keydown.escape.window="navOpen = false">
    <a href="#main" class="sr-only z-50 rounded-md bg-ink px-4 py-2 text-paper focus:not-sr-only focus:fixed focus:top-3 focus:left-3">Skip to content</a>

    {{-- Drawer backdrop (phones and tablets) --}}
    <div x-cloak x-show="navOpen" x-transition.opacity.duration.200ms @click="navOpen = false"
        class="fixed inset-0 z-30 bg-ink/40 lg:hidden" aria-hidden="true"></div>

    {{-- Sidebar --}}
    <aside id="sidebar"
        :data-open="navOpen" x-effect="$el.inert = navHidden" aria-label="Main navigation"
        class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col print:hidden bg-ink text-paper transition-transform duration-200 ease-(--ease-calm)
            max-lg:-translate-x-full max-lg:data-[open=true]:translate-x-0 max-lg:data-[open=true]:shadow-lift">
        <div class="flex h-18 items-center justify-between px-6">
            <a href="{{ route('dashboard') }}" class="rounded-sm">
                <x-wordmark tone="light" />
            </a>
            <button type="button" x-ref="navClose" @click="navOpen = false"
                class="-mr-2 rounded-md p-2 text-paper/70 transition-colors hover:bg-charcoal hover:text-paper lg:hidden">
                <x-heroicon-o-x-mark class="size-5" aria-hidden="true" />
                <span class="sr-only">Close menu</span>
            </button>
        </div>

        <nav class="flex-1 space-y-7 overflow-y-auto px-3 pt-4 pb-6">
            @foreach ($navigation as $group => $items)
                <div>
                    <p class="px-3 pb-2 text-xs font-medium text-paper/45">{{ $group }}</p>
                    <ul class="space-y-0.5">
                        @foreach ($items as $item)
                            @php $active = request()->routeIs($item['active']); @endphp
                            <li>
                                <a href="{{ route($item['route']) }}"
                                    @if ($active) aria-current="page" @endif
                                    @class([
                                        'relative flex items-center gap-3 rounded-md px-3 py-2 text-sm transition-colors duration-150',
                                        'bg-charcoal font-semibold text-paper before:absolute before:inset-y-2 before:-left-3 before:w-0.5 before:rounded-full before:bg-gold' => $active,
                                        'text-paper/70 hover:bg-charcoal hover:text-paper' => ! $active,
                                    ])>
                                    <x-dynamic-component :component="$item['icon']" @class(['size-5 shrink-0', 'text-gold' => $active]) aria-hidden="true" />
                                    {{ $item['label'] }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </nav>

        <div class="border-t border-paper/10 p-4">
            <div class="flex items-center gap-3">
                <span class="grid size-9 shrink-0 place-items-center rounded-full ring-1 ring-gold/70 font-display text-sm font-medium text-paper" aria-hidden="true">{{ $user->initials() }}</span>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold text-paper">{{ $user->name }}</p>
                    <p class="text-xs text-paper/55">{{ $user->role->label() }}</p>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rounded-md p-2 text-paper/60 transition-colors hover:bg-charcoal hover:text-paper" title="Sign out">
                        <x-heroicon-o-arrow-right-start-on-rectangle class="size-5" aria-hidden="true" />
                        <span class="sr-only">Sign out</span>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <div class="lg:pl-64 print:pl-0">
        <header class="sticky top-0 z-20 flex h-16 print:hidden items-center gap-3 border-b border-line bg-paper px-4 sm:px-6 lg:px-10">
            <button type="button" x-ref="navToggle" @click="navOpen = true"
                aria-controls="sidebar" :aria-expanded="navOpen.toString()"
                class="-ml-1 rounded-md p-2 text-ink transition-colors hover:bg-ink/5 lg:hidden">
                <x-heroicon-o-bars-3 class="size-6" aria-hidden="true" />
                <span class="sr-only">Open menu</span>
            </button>
            <a href="{{ route('dashboard') }}" class="lg:hidden"><x-wordmark /></a>

            <p class="ml-auto hidden text-sm text-muted tabular sm:block">
                <time datetime="{{ now()->toDateString() }}">{{ now()->isoFormat('dddd, D MMMM YYYY') }}</time>
            </p>
        </header>

        <main id="main" class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-10 lg:py-10 print:max-w-none print:p-0">
            @if (session()->hasAny(['success', 'status', 'error']))
                <div class="mb-6 space-y-3"><x-flash /></div>
            @endif

            {{ $slot }}
        </main>
    </div>
</body>
</html>
