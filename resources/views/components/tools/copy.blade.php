{{-- Copies the element with id `target`. Hidden until marketing/copy.ts shows it. --}}
@props(['target'])

<button type="button"
        data-copy="{{ $target }}"
        hidden
        {{ $attributes->class('rounded-md border border-border px-2.5 py-1 text-xs text-muted-foreground transition-colors hover:text-foreground') }}>
    <span data-copy-idle>{{ __('tools/frame.copy') }}</span>
    <span data-copy-done
          hidden
          class="text-severity-debug">{{ __('tools/frame.copied') }}</span>
</button>
