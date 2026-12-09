<x-layouts.portal title="Report a problem">
    <a href="{{ route('portal.requests.index') }}" class="mb-4 inline-flex min-h-11 items-center gap-1 text-sm text-muted transition-colors hover:text-ink">
        <x-heroicon-m-chevron-left class="size-4" aria-hidden="true" /> Requests
    </a>

    <h1 class="font-display text-[2rem] leading-tight font-medium text-ink">Report a problem</h1>
    <p class="mt-1 text-[0.9375rem] text-muted">For room {{ $room->code }}. The office will see it right away.</p>

    <form method="POST" action="{{ route('portal.requests.store') }}" class="mt-8 space-y-6" novalidate>
        @csrf
        <div class="space-y-5 rounded-lg border border-line bg-white p-6 shadow-card">
            <x-field label="What’s wrong?" name="title" required maxlength="120" placeholder="For example, the bathroom faucet is leaking" />
            <x-field label="Details" name="description" type="textarea" maxlength="2000"
                hint="Where exactly, since when, and anything you’ve already tried." />

            <fieldset>
                <legend class="text-sm font-medium text-ink">How urgent is it?</legend>
                <div class="mt-2 grid gap-2">
                    @foreach ($priorities as $priority)
                        <x-radio-card name="priority" :value="$priority->value" :label="$priority->label()"
                            :checked="old('priority', 'normal') === $priority->value">{{ $priority->hint() }}</x-radio-card>
                    @endforeach
                </div>
                @error('priority')<p class="mt-1.5 text-[0.8125rem] font-medium text-brick">{{ $message }}</p>@enderror
            </fieldset>
        </div>

        <p class="text-sm text-muted">For emergencies like fire, flooding or a gas smell, call the office right away as well.</p>

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <x-button variant="ghost" :href="route('portal.requests.index')">Cancel</x-button>
            <x-button type="submit" size="lg" icon="heroicon-m-paper-airplane">Send request</x-button>
        </div>
    </form>
</x-layouts.portal>
