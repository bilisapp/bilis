<?php

return [
    'log-cost' => [
        'name' => 'Calculateur de volume et de coût des logs',
        'summary' => 'Convertissez des événements par seconde en GB par jour, en facture SaaS au gigaoctet et en espace disque pour les mêmes logs sur votre propre serveur.',
    ],
    'uptime' => [
        'name' => 'Calculateur d\'uptime et de budget d\'erreur',
        'summary' => 'Convertissez un objectif d\'uptime en indisponibilité autorisée par jour, semaine, mois et an, avec budget d\'erreur et burn rate.',
    ],
    'collector-config' => [
        'name' => 'Générateur de configuration OTel Collector',
        'summary' => 'Un fichier YAML complet pour le Collector : logs, traces et métriques, avec limite mémoire, envoi par lots et file d\'attente sur disque.',
    ],
    'percentile' => [
        'name' => 'Calculateur de percentiles',
        'summary' => 'p50, p90, p95 et p99 à partir des bornes et des effectifs d\'un histogramme, avec l\'intervalle où se trouve la vraie valeur.',
    ],
    'log-levels' => [
        'name' => 'Correspondance des niveaux de log',
        'summary' => 'Les niveaux de syslog, PSR-3, Python, Log4j, slog, pino, .NET et Ruby côte à côte, sur l\'échelle de sévérité d\'OpenTelemetry.',
    ],
    'traceparent' => [
        'name' => 'Décodeur traceparent',
        'summary' => 'Décodez, validez ou générez un en-tête traceparent W3C Trace Context.',
    ],
    'timestamp' => [
        'name' => 'Convertisseur de timestamp Unix',
        'summary' => 'Convertissez une date en timestamp Unix, ou un timestamp epoch en date, en secondes, millisecondes, microsecondes et nanosecondes.',
    ],
    'crawler-view' => [
        'name' => 'Voir une page sans JavaScript',
        'summary' => 'Récupérez n\'importe quelle page comme le fait un crawler et lisez ce qui arrive avant l\'exécution du moindre script : texte, titres, liens et balises meta.',
    ],
];
