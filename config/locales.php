<?php

return [

    /*
     * The languages of the public pages. English has no URL prefix; every
     * other key is the first segment of its pages and the folder its strings
     * and markdown live in (`lang/es`, `resources/glossary/es`).
     *
     * `date` is a Carbon isoFormat pattern for the short dates on the blog.
     * The app itself is English only, and nothing here follows a visitor's
     * browser settings: a language is an address.
     */
    'default' => 'en',

    'supported' => [
        'en' => ['label' => 'English', 'hreflang' => 'en', 'og' => 'en_US', 'date' => 'D MMM YYYY'],
        'es' => ['label' => 'Español', 'hreflang' => 'es', 'og' => 'es_ES', 'date' => 'D MMM YYYY'],
        'de' => ['label' => 'Deutsch', 'hreflang' => 'de', 'og' => 'de_DE', 'date' => 'D. MMM YYYY'],
        'fr' => ['label' => 'Français', 'hreflang' => 'fr', 'og' => 'fr_FR', 'date' => 'D MMM YYYY'],
    ],

    /*
     * Which pages exist in which languages besides English, by route name. A
     * page that is not listed is English only. The blog and the glossary are
     * narrowed further by the files that exist: a post or a term with no
     * translation has no address in that language. Read this only through
     * App\Services\Localization\PublicPages.
     */
    'pages' => [
        'home' => ['es', 'de', 'fr'],
        'pricing' => ['es', 'de', 'fr'],
        'tools.index' => ['es', 'de', 'fr'],
        'tools.log-cost' => ['es', 'de', 'fr'],
        'tools.log-levels' => ['es', 'de', 'fr'],
        'tools.traceparent' => ['es', 'de', 'fr'],
        'tools.timestamp' => ['es', 'de', 'fr'],
        'tools.crawler-view' => ['es', 'de', 'fr'],
        'tools.uptime' => ['es', 'de', 'fr'],
        'tools.collector-config' => ['es', 'de', 'fr'],
        'tools.percentile' => ['es', 'de', 'fr'],
        'glossary.index' => ['es', 'de', 'fr'],
        'glossary.show' => ['es', 'de', 'fr'],
        'blog.index' => ['es', 'de', 'fr'],
        'blog.feed' => ['es', 'de', 'fr'],
        'blog.show' => ['es', 'de', 'fr'],
    ],

];
