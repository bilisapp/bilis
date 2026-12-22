{{-- Questions and answers, in the open: a plain `<dl>`, never a disclosure,
     and marked up as an FAQPage from the same array so the two cannot differ.
     Answers are plain text. One per page, because the page has one `#faq`. --}}
@props([
    'entries',
    'heading' => null,
])

@if ($entries !== [])
    <section {{ $attributes }}
             aria-labelledby="faq">
        <x-public.json-ld :nodes="[\App\Services\Seo\StructuredData::faq($entries)]" />

        <h2 id="faq"
            class="scroll-mt-20 text-xl font-semibold tracking-tight">{{ $heading ?? __('public/chrome.faq_heading') }}</h2>

        <dl class="mt-6 divide-y divide-border border-y border-border">
            @foreach ($entries as $entry)
                <div class="py-5">
                    <dt class="text-sm font-medium text-foreground">{{ $entry['q'] }}</dt>
                    <dd class="mt-2 max-w-3xl text-sm leading-relaxed wrap-anywhere text-muted-foreground">{{ $entry['a'] }}</dd>
                </div>
            @endforeach
        </dl>
    </section>
@endif
