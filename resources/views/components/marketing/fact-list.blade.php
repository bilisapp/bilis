{{-- Term and meaning on hairlines, for a feature page's one detail section. --}}
@props(['entries', 'mono' => false])

<dl class="divide-y divide-border border-y border-border">
    @foreach ($entries as $term => $meaning)
        <div class="grid gap-1 py-4 sm:grid-cols-[14rem_1fr] sm:gap-6">
            <dt @class(['text-sm font-medium', 'font-mono text-caption leading-5 wrap-anywhere' => $mono])>{{ $term }}</dt>
            <dd class="text-sm leading-relaxed text-muted-foreground">{{ $meaning }}</dd>
        </div>
    @endforeach
</dl>
