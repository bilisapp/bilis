<?php

/*
 * What every tool page shares, and the /tools index.
 *
 * In all of these files: `:name` is filled in by the page, HTML is allowed in
 * `explainer` blocks and nowhere else, and code, units, header names and
 * severity names are not translated.
 */

return [
    'breadcrumb' => 'Breadcrumb',
    'home' => 'Home',
    'tools' => 'Free tools',
    'more' => 'More free tools',
    'faq' => 'Frequently asked questions',
    'copy' => 'Copy',
    'copied' => 'Copied',
    'about' => 'These tools are made by :name: self-hosted logs, traces and metrics that you and your coding agent read alike, stored on your own box in OpenTelemetry\'s formats. <a href=":features" class=":class">See what it does</a> or <a href=":docs" class=":class">read the docs</a>.',

    // 10^6 and 10^9: "mil millones", "Milliarden", "milliards", never "billones".
    // French may write two forms split by `|`: its singular lasts until 2.
    'million' => ':value million',
    'billion' => ':value billion',

    'duration' => [
        'days' => ':count d',
        'hours' => ':count h',
        'minutes' => ':count min',
        'seconds' => ':count s',
    ],

    'index' => [
        'title' => 'Free tools for logs, traces and uptime',
        'description' => 'Free calculators for log cost, uptime and percentiles, a Collector config generator, timestamp and traceparent decoders, log levels and a crawler view.',
        'heading' => 'Small tools for the questions logs and traces raise',
        'intro' => 'No sign-up, nothing to install, and every result is a link you can paste into a ticket. They work without JavaScript, too.',
        'about' => 'Made by :name — self-hosted logs, traces and metrics that you and your coding agent read alike. Self-hosting is free and first-class; a hosted Free plan exists too. <a href=":features" class=":class">See what it does</a>.',
    ],
];
