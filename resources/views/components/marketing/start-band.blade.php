{{-- The closing call to action of the features index and every feature page.
     `dark` flips every token inside, so the band is ink on either ground. --}}
@php($team = auth()->user()?->currentTeam)

<section class="dark border-t border-border bg-background text-foreground">
    <div class="mx-auto flex max-w-content flex-col gap-8 px-4 py-20 sm:px-6 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <h2 class="text-4xl leading-[1.08] font-semibold tracking-display text-balance sm:text-headline">See it with your own data.</h2>
            <p class="mt-4 max-w-lg text-lead text-muted-foreground">
                Create a project, copy the key, send one request. Run {{ config('app.name', 'Bilis') }} yourself for free, or let us host it.
            </p>
        </div>
        <div class="flex flex-wrap gap-3">
            @if ($team)
                <x-ui.button size="lg" :href="route('dashboard', $team)">Open the app</x-ui.button>
            @else
                <x-ui.button size="lg" :href="route('register')">Start free, hosted</x-ui.button>
            @endif
            <x-ui.button size="lg" variant="outline" :href="route('docs.show', ['section' => 'getting-started', 'page' => 'quickstart'])">Run it yourself</x-ui.button>
        </div>
    </div>
</section>
