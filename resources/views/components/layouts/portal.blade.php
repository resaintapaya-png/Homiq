@props(['title' => null])
@php
    $user = auth()->user();

    // A login not yet linked to a tenant record only has Home.
    $tabs = [['label' => 'Home', 'route' => 'portal.home', 'active' => 'portal.home']];
    if ($user->tenant) {
        $tabs[] = ['label' => 'Bills', 'route' => 'portal.bills.index', 'active' => 'portal.bills.*'];
        $tabs[] = ['label' => 'Payments', 'route' => 'portal.payments', 'active' => 'portal.payments'];
        $tabs[] = ['label' => 'Requests', 'route' => 'portal.requests.index', 'active' => 'portal.requests.*'];
    }
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    @include('partials.head', ['title' => $title])
</head>
<body class="min-h-full">
    <a href="#main" class="sr-only z-50 rounded-md bg-ink px-4 py-2 text-paper focus:not-sr-only focus:fixed focus:top-3 focus:left-3">Skip to content</a>

    <header class="border-b border-line bg-white">
        <div class="mx-auto flex h-16 max-w-3xl items-center justify-between gap-4 px-5">
            <a href="{{ route('portal.home') }}"><x-wordmark /></a>

            <div class="flex items-center gap-1">
                <span class="hidden text-sm text-muted sm:inline">{{ $user->name }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="flex min-h-11 items-center gap-2 rounded-md px-3 text-sm font-medium text-ink transition-colors hover:bg-ink/5">
                        <x-heroicon-o-arrow-right-start-on-rectangle class="size-5" aria-hidden="true" />
                        Sign out
                    </button>
                </form>
            </div>
        </div>

        <nav aria-label="Portal" class="mx-auto max-w-3xl overflow-x-auto px-5">
            <ul class="-mb-px flex gap-6">
                @foreach ($tabs as $tab)
                    @php $active = request()->routeIs($tab['active']); @endphp
                    <li>
                        <a href="{{ route($tab['route']) }}" @if ($active) aria-current="page" @endif
                            @class([
                                'inline-flex min-h-11 items-center border-b-2 text-[0.9375rem] transition-colors duration-150',
                                'border-gold font-semibold text-ink' => $active,
                                'border-transparent text-muted hover:text-ink' => ! $active,
                            ])>{{ $tab['label'] }}</a>
                    </li>
                @endforeach
            </ul>
        </nav>
    </header>

    <main id="main" class="mx-auto max-w-3xl px-5 py-8 sm:py-12">
        @if (session()->hasAny(['success', 'status', 'error']))
            <div class="mb-6 space-y-3"><x-flash /></div>
        @endif

        {{ $slot }}
    </main>
</body>
</html>
