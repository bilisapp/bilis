<?php

return [
    'title' => 'Calcul d\'uptime : SLA, indisponibilité, budget d\'erreur',
    'description' => 'Convertissez un uptime ou un SLA en indisponibilité autorisée par jour, semaine, 30 jours et an, et calculez budget d\'erreur, burn rate et épuisement.',
    'heading' => 'Calculateur d\'uptime : indisponibilité autorisée et budget d\'erreur',
    'answer' => 'Un objectif de disponibilité de 99,9 % autorise 43 minutes 12 secondes d\'indisponibilité sur 30 jours, ou 8 heures 45 minutes 36 secondes sur une année de 365 jours. Saisissez votre propre objectif pour obtenir l\'indisponibilité autorisée, le budget d\'erreur qu\'il laisse et, d\'après le taux d\'erreur actuel, la vitesse à laquelle ce budget se consomme.',

    'fields' => [
        'slo' => ['label' => 'Objectif d\'uptime, SLA ou SLO (%)', 'hint' => 'La part du temps ou des requêtes qui doit réussir.'],
        'window' => ['label' => 'Fenêtre (jours)', 'hint' => 'La période sur laquelle l\'objectif est mesuré.'],
        'errors' => ['label' => 'Erreurs en ce moment (%)', 'hint' => 'La part des requêtes en échec. 100 correspond à une panne totale.'],
    ],
    'submit' => 'Calculer',

    'result' => [
        'allowed' => '{1} Indisponibilité autorisée à :target % sur :count jour|[2,*] Indisponibilité autorisée à :target % sur :count jours',
        'budget' => 'Le budget d\'erreur représente :budget % de la fenêtre.',
        'no_budget' => 'Un objectif de 100 % ne laisse aucun budget d\'erreur : le moindre échec le fait manquer.',
        'day' => 'Par jour',
        'week' => 'Par semaine',
        'month' => '30 jours',
        'year' => 'Par an',
        'burn' => 'Burn rate à :errors % d\'erreurs',
        'burn_undefined' => 'Aucun budget à consommer',
        'burn_none' => 'Aucune erreur : le budget ne se consomme pas.',
        'exhausted' => 'Un budget entier est épuisé en :duration (:hours heures).',
        'lasts' => 'Un budget entier dure :duration : il n\'est donc pas épuisé avant la fin de la fenêtre.',
    ],

    'explainer' => [
        ['h2' => 'Indisponibilité autorisée de 99 % à 99,999 %'],
        ['head' => ['Uptime', 'Par jour', 'Par semaine', '30 jours', 'Par an (365 jours)'], 'table' => 'targets'],
        ['p' => 'L\'indisponibilité autorisée est égale à la durée de la période × (100 % − objectif). Chaque neuf supplémentaire la divise par dix. Les contrats mesurent souvent un mois calendaire plutôt que 30 jours, et beaucoup excluent la maintenance planifiée : lisez la définition avant de comparer deux chiffres.'],
        ['h2' => 'Budget d\'erreur et burn rate'],
        ['p' => 'Le budget d\'erreur est ce que l\'objectif laisse : un objectif de 99,9 % peut échouer 0,1 % du temps. Le burn rate (vitesse de consommation) dit à quelle allure vous le dépensez. C\'est le taux d\'erreur observé divisé par le budget : un burn rate de 1 épuise donc le budget exactement à la fin de la fenêtre.'],
        ['code' => 'formula'],
        ['p' => 'À 99,9 % sur 30 jours, 5 % d\'erreurs consomment le budget 50 fois trop vite, et un budget entier disparaît en 14,4 heures. <a href="https://sre.google/workbook/alerting-on-slos/">Le SRE Workbook de Google</a> suggère d\'alerter l\'astreinte à un burn rate de 14,4 sur une heure, qui dépense 2 % d\'un budget de 30 jours, et à 6 sur six heures, qui en dépense 5 %.'],
        ['h2' => 'Ce que vos vérifications peuvent réellement mesurer'],
        ['p' => 'Une vérification de disponibilité ne connaît que ce qu\'elle a vu à chaque passage. Si elle doit échouer deux fois de suite avant de compter comme une panne, une interruption plus courte que l\'intervalle entre deux passages ne peut jamais être enregistrée, et seule une interruption qui dure deux intervalles l\'est à coup sûr.'],
        ['head' => ['Intervalle de vérification', 'Plus courte panne pouvant compter', 'Toujours détectée à partir de', 'Objectif maximal sur 30 jours qu\'elle peut juger'], 'table' => 'resolutions'],
        ['p' => 'La dernière colonne est l\'objectif le plus élevé dont le budget sur 30 jours contient encore une panne que la vérification détecte à coup sûr. Au-delà, vous pouvez manquer l\'objectif sans que la vérification le remarque. Mesurez plutôt ces objectifs à partir des données de requêtes : la part de spans ou de lignes de log en échec voit chaque requête, et non une par minute.'],
        ['p' => ':quorum <a href=":uptime">Comment Bilis évalue une vérification de disponibilité</a>.'],
    ],
    'quorum' => '{1} Ce sont les intervalles auxquels <a href=":home">Bilis</a> exécute ses propres vérifications. Il déclare un site en panne quand au moins :count région a échoué lors de ses deux derniers passages.|[2,*] Ce sont les intervalles auxquels <a href=":home">Bilis</a> exécute ses propres vérifications. Il déclare un site en panne quand au moins :count régions ont chacune échoué lors de leurs deux derniers passages : un incident réseau près d\'une seule sonde ne compte donc pas comme une panne chez vous. Si une seule région envoie des résultats à une installation auto-hébergée, c\'est elle qui décide.',

    'faq' => [
        ['q' => 'Quelle indisponibilité autorise un uptime de 99,9 % ?', 'a' => 'Un uptime de 99,9 % autorise 1 minute 26 secondes d\'indisponibilité par jour, 10 minutes 5 secondes par semaine, 43 minutes 12 secondes sur 30 jours et 8 heures 45 minutes 36 secondes sur une année de 365 jours.'],
        ['q' => 'Quelle est la différence entre un uptime de 99,9 % et de 99,99 % ?', 'a' => 'Un facteur dix. Sur 30 jours, 99,9 % autorise 43 minutes 12 secondes d\'indisponibilité et 99,99 % autorise 4 minutes 19 secondes. À 99,99 %, un seul incident pour lequel quelqu\'un doit se réveiller consomme en général toute l\'allocation du mois.'],
        ['q' => 'Qu\'est-ce qu\'un budget d\'erreur ?', 'a' => 'Un budget d\'erreur (error budget) est la quantité d\'échecs qu\'autorise un objectif de niveau de service : 100 % moins l\'objectif. Un objectif de 99,9 % a un budget de 0,1 %, soit, sur 30 jours, 43 minutes de panne totale ou une requête en échec sur mille.'],
        ['q' => 'Comment calculer le burn rate ?', 'a' => 'Divisez le taux d\'erreur observé par le budget d\'erreur. Avec un objectif de 99,9 %, le budget est de 0,1 %, donc 5 % d\'erreurs donnent un burn rate de 50. Divisez la fenêtre par le burn rate pour savoir combien de temps dure un budget entier : 30 jours divisés par 50 font 14,4 heures.'],
        ['q' => 'Quelle est la différence entre un SLA et un SLO ?', 'a' => 'Un SLO est un objectif que vous vous fixez, par exemple 99,9 % de requêtes réussies sur 30 jours. Un SLA est une promesse faite à un client et assortie d\'une conséquence, en général un avoir. Les équipes gardent un SLO plus strict que le SLA, afin de découvrir le problème avant le client.'],
    ],
];
