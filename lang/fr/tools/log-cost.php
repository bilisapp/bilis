<?php

return [
    'title' => 'Calculateur de volume et de coût des logs',
    'description' => 'Convertissez des événements par seconde en GB par jour, estimez une facture de gestion des logs au GB et le disque nécessaire en auto-hébergement.',
    'heading' => 'Calculateur de volume et de coût des logs',
    'answer' => 'Le volume de logs est égal aux événements par seconde × la taille moyenne d\'un événement × 86 400 secondes par jour. Avec 200 événements par seconde de 500 octets chacun, cela fait 8,64 GB par jour et environ 259 GB par mois. Saisissez votre propre débit pour obtenir le volume, la facture d\'un fournisseur au gigaoctet et le disque nécessaire aux mêmes logs en auto-hébergement.',

    'fields' => [
        'eps' => ['label' => 'Événements par seconde', 'hint' => 'La moyenne sur la journée, pas le pic.'],
        'size' => ['label' => 'Taille moyenne d\'un événement (octets)', 'hint' => 'Non compressée, telle qu\'envoyée — une ligne de log JSON fait souvent de 300 à 1 000 octets.'],
        'retention' => ['label' => 'Rétention (jours)', 'hint' => 'Combien de temps une ligne reste consultable.'],
        'ingest' => ['label' => 'Prix par GB ingéré ($)', 'hint' => 'La part de la facture au gigaoctet.'],
        'index' => ['label' => 'Prix par million d\'événements indexés ($)', 'hint' => 'La part à l\'événement, pour la rétention ci-dessus.'],
        'ratio' => ['label' => 'Taux de compression sur disque', 'hint' => 'Stockage de logs en colonnes : couramment 5 à 15×. Mesurez le vôtre.'],
    ],
    'submit' => 'Calculer',

    'result' => [
        'events_day' => 'Événements par jour',
        'events_month' => 'Événements par mois',
        'ingested_day' => 'Ingéré par jour',
        'ingested_month' => 'Ingéré par mois',
        'bill' => 'Facture SaaS au gigaoctet',
        'per_month' => '/ mois',
        'per_year' => ':amount par an',
        'ingest_line' => 'Ingestion — :volume × :price',
        'index_line' => 'Indexation — événements : :events × :price/M',
        'self_hosted' => '{1} En auto-hébergement, sur le même :count jour|[2,*] En auto-hébergement, sur les mêmes :count jours',
        'on_disk' => 'sur disque',
        'disk_note' => ':raw de logs bruts conservés à la fois, compressés :ratio×. La facture est ce que ce serveur vous coûte — elle n\'augmente pas au gigaoctet.',
    ],

    'explainer' => [
        ['h2' => 'Comment les chiffres sont calculés'],
        ['p' => 'Le nombre d\'événements par jour est le nombre d\'événements par seconde × 86 400. Le volume est égal aux événements × la taille moyenne, en gigaoctets décimaux (10<sup>9</sup> octets), car c\'est l\'unité de facturation des fournisseurs. Un mois compte 30 jours.'],
        ['p' => 'La facture SaaS suit le modèle de la plupart des fournisseurs de logs : un prix par gigaoctet ingéré, plus un prix par million d\'événements gardés consultables pendant une durée de rétention. Les valeurs par défaut sont les prix publics de Datadog pour Log Management, relevés le 9 octobre 2026 — 0,10 $ par GB ingéré et 1,70 $ par million d\'événements indexés avec 15 jours de rétention, en facturation annuelle (2,55 $ à la demande). Une rétention plus longue, d\'autres paliers et des remises négociées changent ce montant ; saisissez les chiffres de votre propre contrat.'],
        ['p' => 'Le chiffre de l\'auto-hébergement est du disque, pas de l\'argent : le volume brut que vous conservez à un instant donné, divisé par le taux de compression. Les logs se compressent très bien dans un stockage en colonnes, car une colonne d\'horodatages, de sévérités ou de noms de service est surtout faite de répétitions. Un facteur de cinq à quinze est courant ; la valeur réelle dépend de la diversité de vos messages.'],
        ['h2' => 'Comment mesurer vos propres valeurs'],
        ['p' => 'Pour le débit, comptez les lignes d\'une journée et divisez par 86 400 — <code>wc -l</code> sur le fichier de log d\'une journée suffit. Pour la taille, divisez les octets de ce fichier par son nombre de lignes : <code>wc -c</code>, puis <code>wc -l</code>. Si vous utilisez déjà ClickHouse, il vous donne directement le taux de compression d\'une table :'],
        ['code' => 'ratio'],
        ['h2' => 'Pourquoi les deux réponses n\'augmentent pas de la même façon'],
        ['p' => 'Une facture au gigaoctet augmente en ligne droite avec chaque ligne de log ajoutée. C\'est pourquoi des équipes finissent par échantillonner, supprimer les logs de debug ou raccourcir la rétention pour contenir la facture. Le disque augmente aussi, mais dix fois moins vite et par paliers que vous achetez une fois. Cette différence est la raison d\'être de <a href=":home">Bilis</a> : des logs, traces et métriques OpenTelemetry sur votre propre serveur, sans ligne au gigaoctet sur aucune facture. <a href=":datadog">Comparez Bilis à Datadog</a>, limites comprises.'],
    ],

    'faq' => [
        ['q' => 'Comment calculer un volume de logs en GB par jour ?', 'a' => 'Multipliez les événements par seconde par 86 400, puis par la taille moyenne d\'un événement en octets, et divisez par 1 000 000 000. Par exemple, 1 000 événements par seconde de 500 octets chacun font 43,2 GB par jour, soit 1 296 GB sur un mois de 30 jours.'],
        ['q' => 'Combien coûte la gestion des logs de Datadog au gigaoctet ?', 'a' => 'Le prix public de Datadog, relevé le 9 octobre 2026, est de 0,10 $ par GB ingéré plus 1,70 $ par million d\'événements de log indexés avec 15 jours de rétention, en facturation annuelle. L\'indexation est en général la part la plus lourde : à 1 000 événements de 500 octets par seconde, elle représente 4 406 $ sur une facture mensuelle de 4 536 $.'],
        ['q' => 'Combien d\'espace disque faut-il pour des logs en auto-hébergement ?', 'a' => 'Multipliez le volume quotidien par le nombre de jours conservés, puis divisez par le taux de compression. À 43,2 GB par jour, avec 15 jours de rétention et une compression par dix, les logs occupent 64,8 GB. Gardez de la marge pour les fusions, les traces et les métriques, et mesurez le taux sur vos propres données.'],
        ['q' => 'Quelle est la taille moyenne d\'une ligne de log ?', 'a' => 'Cela dépend du format, donc mesurez-la : divisez les octets du fichier de log d\'une journée par son nombre de lignes. Une ligne JSON structurée avec un horodatage, un niveau, un service et quelques attributs fait souvent entre 300 et 1 000 octets avant compression ; les stack traces sont bien plus volumineuses.'],
    ],
];
