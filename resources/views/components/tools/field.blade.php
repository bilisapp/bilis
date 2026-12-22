{{-- One labelled input of a tool form, with its hint tied to it. --}}
@props(['id', 'label', 'hint' => null])

<div class="grid content-start gap-2">
    <label for="{{ $id }}"
           class="text-sm font-medium">{{ $label }}</label>
    <input id="{{ $id }}"
           @if ($hint) aria-describedby="{{ $id }}-hint" @endif
           {{ $attributes->merge(['type' => 'text', 'class' => 'w-full rounded-md border border-input bg-background px-3 py-2 font-mono text-sm']) }}>
    @if ($hint)
        <p id="{{ $id }}-hint"
           class="text-xs leading-relaxed text-muted-foreground">{{ $hint }}</p>
    @endif
</div>
