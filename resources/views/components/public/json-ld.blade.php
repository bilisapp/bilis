{{-- One JSON-LD block. Pass nodes from App\Services\Seo\StructuredData; they
     refer to each other, and to the site nodes in the shared head, by `@id`. --}}
@props(['nodes'])

<script type="application/ld+json"
        nonce="{{ $cspNonce ?? '' }}">{!! json_encode(['@context' => 'https://schema.org', '@graph' => array_values($nodes)], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) !!}</script>
