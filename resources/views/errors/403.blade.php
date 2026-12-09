<x-layouts.guest title="No access">
    <main class="flex min-h-dvh flex-col items-center justify-center px-5 text-center">
        <x-wordmark class="mb-12" />
        <h1 class="font-display text-[2rem] leading-tight font-medium text-ink">This page isn’t open to your account</h1>
        <p class="mt-2 max-w-md text-[0.9375rem] text-muted">
            {{ $exception->getMessage() ?: 'You do not have access to this page.' }}
        </p>
        <x-button :href="route('home')" class="mt-8">Go to my home page</x-button>
    </main>
</x-layouts.guest>
