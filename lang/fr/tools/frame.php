<?php

/*
 * What every tool page shares, and the /tools index.
 *
 * In all of these files: `:name` is filled in by the page, HTML is allowed in
 * `explainer` blocks and nowhere else, and code, units, header names and
 * severity names are not translated.
 */

return [
    'breadcrumb' => 'Fil d\'Ariane',
    'home' => 'Accueil',
    'tools' => 'Outils gratuits',
    'more' => 'Autres outils gratuits',
    'faq' => 'Questions fréquentes',
    'copy' => 'Copier',
    'copied' => 'Copié',
    'about' => 'Ces outils sont conçus par :name : des logs, des traces et des métriques auto-hébergés, lisibles par vous comme par votre agent de code, et stockés sur votre propre serveur aux formats d\'OpenTelemetry. <a href=":features" class=":class">Découvrez les fonctionnalités</a> ou <a href=":docs" class=":class">lisez la documentation</a>.',

    // 10^6 and 10^9: "mil millones", "Milliarden", "milliards", never "billones".
    // French may write two forms split by `|`: its singular lasts until 2.
    'million' => ':value million|:value millions',
    'billion' => ':value milliard|:value milliards',

    'duration' => [
        'days' => ':count j',
        'hours' => ':count h',
        'minutes' => ':count min',
        'seconds' => ':count s',
    ],

    'index' => [
        'title' => 'Outils gratuits pour logs, traces et disponibilité',
        'description' => 'Calculateurs de coût des logs, d\'uptime et de percentiles, configuration du Collector, timestamps, traceparent, niveaux de log et vue crawler.',
        'heading' => 'De petits outils pour les questions que posent les logs et les traces',
        'intro' => 'Pas d\'inscription, rien à installer, et chaque résultat est un lien que vous pouvez coller dans un ticket. Ils fonctionnent aussi sans JavaScript.',
        'about' => 'Conçus par :name — des logs, des traces et des métriques auto-hébergés, lisibles par vous comme par votre agent de code. L\'auto-hébergement est gratuit et reste une option de premier plan ; il existe aussi une offre hébergée Free. <a href=":features" class=":class">Découvrez les fonctionnalités</a>.',
    ],
];
