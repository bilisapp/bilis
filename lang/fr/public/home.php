<?php

/*
 * The landing page, its partials included. Exception messages, log lines,
 * service names and commands stay in the views: they are data, not copy.
 */
return [

    'description' => 'Logs, traces et métriques auto-hébergés, lisibles par vous et votre agent de code : sur votre serveur, aux formats OpenTelemetry, sans facture au gigaoctet.',

    'actions' => [
        'open_app' => 'Ouvrir l’application',
        'run_yourself' => 'L’installer vous-même',
        'start_hosted' => 'Version hébergée gratuite',
        'copy' => 'Copier',
        'copied' => 'Copié',
    ],

    'hero' => [
        'title_agent' => 'Votre agent lit les logs.',
        'title_server' => 'Le serveur est à vous.',
        'lead' => 'Bilis réunit vos logs, traces, erreurs, alertes et contrôles d’uptime dans une seule application. Claude Code ou Cursor peuvent lui demander ce qui a cassé. Installez-le gratuitement chez vous, ou laissez-nous l’héberger.',
    ],

    'story' => [
        'title' => 'Une mauvaise soirée, du début à la fin.',
        'lead' => 'Une panne d’exemple. Le produit se comporte ainsi.',
        'hear' => [
            'title' => 'Vous êtes prévenu.',
            'body' => 'Deux régions échouent deux fois de suite, vous recevez donc un message. Une seule mauvaise route ne vous aurait pas réveillé.',
            'down' => 'Le checkout est en panne',
            'detail' => 'HTTP 503 depuis Francfort et la Virginie',
        ],
        'ask' => [
            'title' => 'Vous demandez.',
            'body' => 'Votre agent trouve les erreurs, ouvre la requête en échec et lit votre code. Dans Bilis, il peut tout regarder et ne rien modifier.',
            'question' => 'Le checkout est en panne. Pourquoi ?',
            'errors' => 'TooManyConnections, 48 fois depuis 20:11',
            'trace' => 'Le checkout a attendu la base de données 30 secondes',
            'answer' => 'L’export nocturne ouvre une connexion par commande et ne la ferme jamais. Le checkout n’en obtient plus. Le correctif se trouve dans <code class=":code">export.js</code>, ligne 48.',
        ],
        'merge' => [
            'title' => 'Vous fusionnez le correctif.',
            'body' => 'Avec Autofix activé, la pull request vous attend déjà, écrite à partir de l’erreur et de la requête en échec. Vous la lisez et vous décidez.',
            'pull' => 'Fermer les connexions après chaque export',
            'by' => 'Ouverte par Autofix',
        ],
        'check' => [
            'title' => 'Il vérifie que ça a marché.',
            'body' => 'Bilis retourne dans les logs et vous dit, sur la pull request, si l’erreur a cessé. Vous pouvez aller dormir.',
            'result' => 'L’erreur a cessé.',
            'since' => 'Aucune depuis la fusion',
            'merged' => 'Fusionné',
            'chart' => 'Erreurs par intervalle : elles montent, retombent à la fusion du correctif et restent à zéro.',
        ],
    ],

    'own' => [
        'title' => 'Trois commandes, et il est à vous.',
        'lead' => 'C’est le même logiciel que celui que nous hébergeons. Pas de clé de licence, rien de réservé à une offre supérieure. Pour les contrôles d’uptime, vous lancez aussi une petite sonde à chaque endroit d’où vous voulez vérifier.',
        'terminal' => 'Votre serveur',
        'quickstart' => 'Lire le démarrage rapide',
        'points' => [
            'bill' => [
                'title' => 'Pas de facture au gigaoctet.',
                'body' => 'Une nuit bruyante vous coûte de l’espace disque.',
            ],
            'people' => [
                'title' => 'Pas de prix par personne.',
                'body' => 'Invitez tous ceux qui ont besoin de regarder.',
            ],
            'leave' => [
                'title' => 'Pas d’enfermement.',
                'body' => 'De l’OpenTelemetry standard en entrée, et le code source est public.',
            ],
        ],
    ],

    'included' => [
        'title' => 'Tout est inclus.',
    ],

    'compare' => [
        'title' => 'Vous regardez aussi Better Stack ?',
        'lead' => 'C’est un bon produit, et il en fait plus que Bilis. S’il vous faut un appel à 3 h du matin, choisissez-le. Si vous le voulez sur votre propre machine, choisissez-nous.',
        'aspect' => 'Critère',
        'yes' => 'Oui',
        'no' => 'Non',
        'rows' => [
            'runs' => [
                'label' => 'Où ça tourne',
                'bilis' => 'Sur votre serveur, ou sur le nôtre',
                'other' => 'Dans leur cloud. Vous pouvez apporter votre stockage ou demander un cluster dans votre propre VPC',
            ],
            'pay' => [
                'label' => 'Ce que vous payez',
                'bilis' => 'Auto-hébergé : seulement votre serveur. Hébergé : rien, ou parlons-en pour aller plus loin',
                'other' => 'Au gigaoctet, plus :price par mois pour chaque personne d’astreinte',
            ],
            'free' => [
                'label' => 'Offre hébergée gratuite',
                'bilis' => ':events logs et spans par jour, conservés :days jours',
                'other' => 'Pour les projets personnels : 3 Go de logs et 3 Go de traces, conservés 3 jours',
            ],
            'agent' => [
                'label' => 'Ce qu’un agent peut faire',
                'bilis' => 'Lire. Aucun outil n’écrit',
                'other' => 'Lire et écrire, ou seulement lire si vous le réglez ainsi',
            ],
            'calls' => [
                'label' => 'Appels téléphoniques et astreinte',
            ],
            'replay' => [
                'label' => 'Relecture de session, tests navigateur',
            ],
        ],
        'note' => 'D’après les pages publiques de Better Stack, lues le :date ; :price est le prix en paiement annuel. Better Stack est une marque de Better Stack, Inc., sans lien avec Bilis.',
    ],

    'faq' => [
        'heading' => 'Questions sur Bilis',
        'entries' => [
            'what' => [
                'q' => 'Qu\'est-ce que Bilis et à quoi sert-il ?',
                'a' => 'Bilis est un logiciel d\'observabilité auto-hébergé, à code source disponible. Il stocke les logs, traces et métriques que vos services envoient via OpenTelemetry, relie une ligne de log à la requête dont elle provient, regroupe les exceptions en issues, exécute des alertes et des vérifications de disponibilité, et permet aux agents de code de lire les mêmes données via MCP.',
            ],
            'self_host' => [
                'q' => 'Puis-je auto-héberger gratuitement mes logs, traces et métriques ?',
                'a' => 'Oui. Bilis est gratuit en auto-hébergement, sans offre à choisir, sans frais au gigaoctet ni prix par utilisateur ; vous payez le serveur et son disque. Son code source est disponible sous FSL-1.1-ALv2, qui autorise l\'usage commercial interne mais pas de proposer Bilis à des tiers comme service concurrent.',
            ],
            'agents' => [
                'q' => 'Claude Code ou Cursor peuvent-ils lire mes logs de production ?',
                'a' => 'Oui, via MCP. Bilis inclut un serveur MCP avec onze outils en lecture seule pour les logs, traces, métriques et alertes. Vous ajoutez une URL à Claude Code, Cursor ou un autre client MCP, vous vous connectez dans votre navigateur et vous approuvez la connexion. Aucune clé d\'API n\'est copiée, et l\'agent ne peut pas modifier vos données dans Bilis.',
            ],
            'hosted' => [
                'q' => 'Existe-t-il une version hébergée de Bilis ?',
                'a' => 'Oui. bilis.app propose une offre Free qui ne demande pas de carte bancaire. Elle comprend :events logs et spans par jour et par équipe, :points points de données de métriques par jour et :days jours de rétention. Ces quotas sont indicatifs : les dépasser n\'entraîne aucune perte de données. Les offres plus larges se conviennent en nous contactant.',
            ],
            'requirements' => [
                'q' => 'De quoi ai-je besoin pour exécuter Bilis sur mon serveur ?',
                'a' => 'Un serveur avec Docker suffit pour commencer : un seul fichier Compose lance l\'application web, le worker de files d\'attente, le planificateur, Redis et ClickHouse. Pour le disque, comptez environ 80 à 120 octets par ligne de log après compression. Bilis fonctionne sur un seul nœud, sans réplication : la sauvegarde des données est donc à votre charge.',
            ],
            'alerts' => [
                'q' => 'Bilis m\'alerte-t-il quand quelque chose casse ?',
                'a' => 'Oui. Les règles d\'alerte de Bilis surveillent les logs, les traces ou les métriques et vous préviennent par e-mail, Slack ou webhook signé. Les nouvelles équipes démarrent avec un canal e-mail pour les issues nouvelles et réapparues, et des règles recommandées s\'ajoutent selon les données qu\'elles envoient. Bilis n\'a ni planning d\'astreinte ni politique d\'escalade.',
            ],
        ],
    ],

    'start' => [
        'title_production' => 'C’est votre production.',
        'title_keep' => 'Gardez-la.',
        'body' => 'L’auto-hébergement est gratuit et n’a pas d’offre à choisir. L’offre Free hébergée a des limites publiées et ne demande pas de carte. <a href=":url" class=":link">Voir les tarifs</a>.',
    ],

    'frame' => [
        'label' => 'La page Issues de Bilis',
        'nav' => [
            'dashboard' => 'Tableau de bord',
            'explore' => 'Explorer',
            'logs' => 'Logs',
            'traces' => 'Traces',
            'metrics' => 'Métriques',
            'triage' => 'Triage',
            'issues' => 'Issues',
            'alerts' => 'Alertes',
            'uptime' => 'Disponibilité',
            'autofix' => 'Autofix',
        ],
        'summary' => '<span class=":strong">5 non résolues</span> · 7 derniers jours · <span class=":alarm">1 réapparue</span>',
        'unresolved' => 'Non résolues',
        'resolved' => 'Résolues',
        'all' => 'Toutes',
        'issue' => 'Issue',
        'last_7_days' => '7 derniers jours',
        'events' => 'Événements',
        'last_seen' => 'Dernière fois',
        'regressed' => 'Réapparue',
        'new' => 'Nouvelle',
        'seen' => 'il y a :minutes min',
    ],

    'waterfall' => [
        'label' => 'La cascade d\'une trace : POST /checkout à travers trois services, avec l\'échec de l\'appel au prestataire de paiement après 590 millisecondes.',
        'summary' => '3 services · 6 spans · <span class=":alarm">1 en échec</span>',
        'span' => 'Span',
        'took' => 'Durée',
    ],

    'tail' => [
        'tailing' => 'En direct',
        'scope' => 'tous les projets · dernière heure',
        'lines' => '<span data-live-tail-count>1284</span> lignes',
        'time' => 'Heure',
        'level' => 'Niveau',
        'service' => 'Service',
        'message' => 'Message',
    ],

];
