<?php

/*
 * What every tool page shares, and the /tools index.
 *
 * In all of these files: `:name` is filled in by the page, HTML is allowed in
 * `explainer` blocks and nowhere else, and code, units, header names and
 * severity names are not translated.
 */

return [
    'breadcrumb' => 'Brotkrümelnavigation',
    'home' => 'Startseite',
    'tools' => 'Kostenlose Tools',
    'more' => 'Weitere kostenlose Tools',
    'faq' => 'Häufige Fragen',
    'copy' => 'Kopieren',
    'copied' => 'Kopiert',
    'about' => 'Diese Tools stammen von :name: selbst gehostete Logs, Traces und Metriken, die du und dein Coding-Agent gleichermaßen lesen, gespeichert auf deinem eigenen Server in den Formaten von OpenTelemetry. <a href=":features" class=":class">Sieh dir an, was es kann</a>, oder <a href=":docs" class=":class">lies die Dokumentation</a>.',

    'million' => ':value Mio.',
    'billion' => ':value Mrd.',

    'duration' => [
        'days' => ':count d',
        'hours' => ':count h',
        'minutes' => ':count min',
        'seconds' => ':count s',
    ],

    'index' => [
        'title' => 'Kostenlose Tools für Logs, Traces und Uptime',
        'description' => 'Kostenlose Rechner für Logkosten, Uptime und Perzentile, dazu Collector-Konfiguration, Timestamp- und Traceparent-Decoder, Log-Level und Crawler-Ansicht.',
        'heading' => 'Kleine Tools für die Fragen, die Logs und Traces aufwerfen',
        'intro' => 'Keine Anmeldung, nichts zu installieren, und jedes Ergebnis ist ein Link, den du in ein Ticket einfügen kannst. Sie funktionieren auch ohne JavaScript.',
        'about' => 'Von :name – selbst gehostete Logs, Traces und Metriken, die du und dein Coding-Agent gleichermaßen lesen. Selbst hosten ist kostenlos und vollwertig; einen gehosteten Free-Plan gibt es auch. <a href=":features" class=":class">Sieh dir an, was es kann</a>.',
    ],
];
