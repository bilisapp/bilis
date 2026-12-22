{{-- The plain submit button, for readers without JavaScript. --}}
<button type="submit"
        data-tool-submit
        {{ $attributes->merge(['class' => 'rounded-md bg-primary px-5 py-2.5 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90']) }}>{{ $slot }}</button>
