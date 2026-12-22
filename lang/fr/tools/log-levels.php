<?php

return [
    'title' => 'Niveaux de log : explications et correspondances',
    'description' => 'Les niveaux de log de syslog, PSR-3, Python, Log4j, slog, pino, .NET et Ruby : numéros, noms et position sur l\'échelle de sévérité d\'OpenTelemetry.',
    'heading' => 'Niveaux de log : correspondances entre langages',
    'answer' => 'Les niveaux de log classent les lignes selon leur gravité, de TRACE à FATAL en passant par DEBUG, INFO, WARN et ERROR. Chaque système les numérote à sa façon : syslog décompte à partir de 7, Python monte de dix en dix et Go commence sous zéro. OpenTelemetry les place tous sur une même échelle de 1 à 24.',

    'field' => 'Nom ou numéro du niveau',
    'placeholder' => 'warning, CRIT, 40, 17…',
    'submit' => 'Rechercher',

    'result' => [
        'example' => 'Un exemple : ce que signifie <span class="font-mono text-foreground">:level</span>. Saisissez un autre niveau pour le rechercher.',
        'none' => 'Aucun système n\'appelle un niveau <span class="font-mono text-foreground">:level</span>. Un enregistrement envoyé avec un texte de sévérité inconnu et sans numéro est stocké comme non spécifié (sévérité 0) — envoyez <code class="font-mono">SeverityNumber</code> pour être sûr du résultat.',
        'as_text' => 'Comme texte de sévérité, <span class="font-mono">:level</span> se lit',
        'as_number' => 'Comme SeverityNumber OpenTelemetry, :level correspond à',
    ],

    'table' => [
        'level' => 'Niveau',
        'value' => 'Valeur',
    ],

    'explainer' => [
        ['h2' => 'L\'échelle de sévérité d\'OpenTelemetry'],
        ['p' => 'OpenTelemetry attribue à chaque log un <code>SeverityNumber</code> de 1 à 24, en six plages de quatre, et un <code>SeverityText</code> facultatif qui reprend le nom donné au niveau par la source. Dans une plage, un numéro plus élevé est plus grave — <code>ERROR2</code> (18) est pire que <code>ERROR</code> (17). Zéro signifie non spécifié.'],
        ['head' => ['Plage', 'Numéros', 'Signification'], 'rows' => [
            ['<code>TRACE</code>', '1–4', 'Le détail pas à pas, en général désactivé en production.'],
            ['<code>DEBUG</code>', '5–8', 'Des diagnostics qu\'un développeur lit en traquant un bug.'],
            ['<code>INFO</code>', '9–12', 'Des événements normaux dignes d\'être notés : une requête servie, un job terminé.'],
            ['<code>WARN</code>', '13–16', 'Un imprévu dont le système s\'est remis.'],
            ['<code>ERROR</code>', '17–20', 'Une opération a échoué ; quelqu\'un devra peut-être regarder.'],
            ['<code>FATAL</code>', '21–24', 'Le processus ou le service ne peut pas continuer.'],
        ]],
        ['h2' => 'Pourquoi les numéros natifs divergent'],
        ['p' => 'Chaque système a choisi son sens et son espacement. Syslog (RFC 5424) va de 0, Emergency, à 7, Debug, car un numéro plus bas signifiait plus urgent sur le réseau. Log4j a gardé ce sens, par centaines. Python et pino montent de dix en dix, les implémentations de PSR-3 comme Monolog montent par centaines avec des demi-pas pour Notice et Alert, et le <code>slog</code> de Go place Info à 0, ce qui rend Debug négatif. Aucun de ces numéros n\'est directement comparable aux autres, et c\'est précisément le problème que résout une échelle commune.'],
        ['h2' => 'Comment la colonne de droite est déterminée'],
        ['p' => 'Quand un log arrive avec seulement un <em>nom</em> de niveau, ce nom est comparé, sans tenir compte de la casse, à une liste d\'alias — <code>warning</code> et <code>warn</code> valent tous deux 13, <code>critical</code> 18, <code>alert</code> 19, <code>emergency</code> et <code>fatal</code> 21. La colonne ci-dessus est calculée par cette même fonction de l\'ingestion de <a href=":home">Bilis</a> : c\'est donc ce que Bilis stocke. Un SDK qui envoie lui-même <code>SeverityNumber</code> l\'emporte toujours : si votre exportateur traduit le <code>CRITICAL</code> de Python en <code>FATAL</code>, c\'est ce que vous verrez.'],
        ['h2' => 'Choisir un niveau'],
        ['p' => 'Utilisez <strong>ERROR</strong> quand quelque chose a échoué et que l\'échec n\'est pas traité plus haut ; <strong>WARN</strong> quand il a été traité mais ne devrait pas se répéter ; <strong>INFO</strong> pour les événements que vous voudriez voir dans la chronologie d\'un incident ; <strong>DEBUG</strong> pour ce qui ne vous sert que pendant sa résolution. Les alertes manquées comme les alertes inutiles viennent souvent d\'erreurs sur les deux premiers.'],
    ],

    'faq' => [
        ['q' => 'Quels sont les niveaux de log par ordre de gravité ?', 'a' => 'Du moins grave au plus grave : TRACE, DEBUG, INFO, WARN, ERROR, FATAL. Ce sont les six plages que définit OpenTelemetry. Beaucoup de systèmes n\'en utilisent qu\'une partie ou ajoutent des échelons intermédiaires, comme Notice entre Info et Warning dans syslog, ou Critical et Alert entre Error et Emergency.'],
        ['q' => 'Quels sont les niveaux de sévérité de syslog ?', 'a' => 'La RFC 5424 définit huit sévérités syslog : 0 Emergency, 1 Alert, 2 Critical, 3 Error, 4 Warning, 5 Notice, 6 Informational et 7 Debug. Un numéro plus bas est plus grave, à l\'inverse de Python, de pino et d\'OpenTelemetry.'],
        ['q' => 'Quelle est la différence entre WARN et ERROR ?', 'a' => 'ERROR indique qu\'une opération a échoué : une requête n\'a pas été servie, un job ne s\'est pas terminé. WARN indique un imprévu dont le système s\'est remis, comme une nouvelle tentative qui a réussi. Si personne n\'agirait jamais en le voyant, ce n\'est ni l\'un ni l\'autre, et INFO convient mieux.'],
        ['q' => 'Que signifie un SeverityNumber OpenTelemetry de 17 ?', 'a' => 'SeverityNumber 17 correspond à ERROR, la plus basse des quatre valeurs d\'erreur. OpenTelemetry réserve les numéros 17 à 20 aux erreurs, et un numéro plus élevé dans la plage est plus grave. Les numéros 13 à 16 sont des avertissements, et 21 à 24 des erreurs fatales.'],
        ['q' => 'Quel niveau de log utiliser en production ?', 'a' => 'INFO est le seuil habituel en production : il garde les événements qui expliquent un incident et laisse de côté le détail pas à pas de DEBUG et TRACE. Abaissez-le à DEBUG pour un seul service le temps de traquer un bug, puis remettez-le, car la sortie de debug peut multiplier le volume de logs.'],
    ],
];
