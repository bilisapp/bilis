<?php

/*
 * The pricing page. No number belongs in this file: every published limit is
 * a placeholder filled from App\Services\Plans\PlanLimits.
 */
return [

    'title' => 'Tarifs',
    'description' => 'Gratuit sur bilis.app, avec des limites publiées et sans carte. Au-delà, on en discute, sans paiement en ligne. L\'auto-hébergement reste gratuit.',

    'hero' => [
        'label' => 'Tarifs',
        'title' => 'Gratuit sur bilis.app. Gratuit sur votre propre serveur.',
        'lead' => 'Bilis est gratuit. L\'offre hébergée Free sur bilis.app comprend :events événements par jour, une rétention de :days jours, sans carte ni période d\'essai. Auto-héberger Bilis est gratuit aussi, sans offre à choisir ni frais au gigaoctet : vous ne payez que votre serveur. Les équipes qui dépassent l\'offre hébergée conviennent directement avec nous d\'une offre plus large.',
    ],

    'plans' => [
        'label' => 'Les offres',
        'title' => 'Une offre gratuite, et une autre dont on discute',
        'free' => [
            'name' => 'Free',
            'price' => '0 € — sans carte',
            'lead' => 'Assez de place pour faire tourner un vrai service, pas une démo. Tout ce que fait le produit y est — logs, traces, métriques, issues, alertes, vérifications de disponibilité, tableaux de bord et Autofix.',
            'facts' => [
                'projects' => ['fact' => ':total projet|:total projets', 'detail' => 'par équipe — un projet par application que vous exploitez.'],
                'members' => ['fact' => ':total membre|:total membres', 'detail' => 'par équipe, propriétaire compris.'],
                'events' => ['fact' => ':total événement par jour|:total événements par jour', 'detail' => 'logs et spans, comptés pour toute l\'équipe à partir de 00:00 UTC.'],
                'metric_points' => ['fact' => ':total point de données de métriques par jour|:total points de données de métriques par jour', 'detail' => 'un relevé de gauge, une valeur de compteur ou un point d\'histogramme chacun, comptés séparément des événements.'],
                'alert_rules' => ['fact' => ':total règle d\'alerte|:total règles d\'alerte', 'detail' => 'par équipe, sur les logs, les traces ou les métriques. Les issues nouvelles et réapparues sont notifiées sans règle.'],
                'retention' => ['fact' => 'Rétention de :total jours', 'detail' => 'pour les logs, spans et métriques, ensuite supprimés automatiquement.'],
                'requests' => ['fact' => ':total requête par minute|:total requêtes par minute', 'detail' => 'par clé d\'API sur les endpoints d\'ingestion. Un exportateur qui envoie par lots transmet des milliers d\'enregistrements par requête.'],
                'features' => ['fact' => 'Toutes les fonctionnalités', 'detail' => 'rien n\'est réservé à une offre payante qui n\'existe pas encore.'],
            ],
            'soft' => '<span class=":strong">Ces limites sont indicatives, à une exception près.</span> Les dépasser ne supprime aucune ligne de log, ne rejette aucun span et ne bloque aucun bouton ; le tableau de bord commence à le signaler à :percent %. L\'exception est le nombre de requêtes par minute : au-delà, l\'ingestion répond 429 avec Retry-After, et les exportateurs OpenTelemetry attendent puis réessaient.',
            'open_dashboard' => 'Ouvrir le tableau de bord',
            'create_account' => 'Créer un compte',
        ],
        'team' => [
            'name' => 'Team',
            'price' => 'Contactez-nous',
            'lead' => 'Pour une équipe dont le volume, la rétention ou l\'effectif dépasse l\'offre Free. Le même produit, plus de place, et une personne qui répond.',
            'facts' => [
                'projects' => ['fact' => 'Plus de projets et de membres', 'detail' => 'autant que votre équipe en compte réellement.'],
                'retention' => ['fact' => 'Une rétention plus longue', 'detail' => 'quand :days jours ne suffisent pas pour clore un incident.'],
                'volume' => ['fact' => 'Un volume plus élevé', 'detail' => 'dimensionné sur ce que vous envoyez, pas sur la frontière d\'un palier.'],
                'support' => ['fact' => 'Un support prioritaire', 'detail' => 'une ligne directe plutôt que la boîte de réception générale.'],
            ],
            'no_list' => '<span class=":strong">Pas encore de grille tarifaire.</span> Nous la calibrons avec les premières équipes au lieu d\'inventer un tableau de paliers. Dites-nous ce que vous exploitez et nous revenons vers vous avec un montant.',
            'contact' => 'Dites-nous ce que vous exploitez',
        ],
    ],

    'compare' => [
        'label' => 'Côte à côte',
        'title' => 'L\'offre hébergée Free de Bilis comparée à l\'auto-hébergement',
        'aspect' => 'Limite',
        'hosted' => 'Free hébergée (bilis.app)',
        'self_hosted' => 'Auto-hébergé',
        'rows' => [
            'price' => ['aspect' => 'Prix', 'hosted' => '0 €, sans carte', 'self_hosted' => '0 € pour Bilis ; vous payez le serveur'],
            'projects' => ['aspect' => 'Projets par équipe', 'hosted' => ':projects', 'self_hosted' => 'Aucune limite liée à une offre'],
            'members' => ['aspect' => 'Membres par équipe', 'hosted' => ':members', 'self_hosted' => 'Aucune limite liée à une offre'],
            'events' => ['aspect' => 'Logs et spans par jour', 'hosted' => ':events par équipe', 'self_hosted' => 'Ce que contient votre disque'],
            'metric_points' => ['aspect' => 'Points de données de métriques par jour', 'hosted' => ':points par équipe', 'self_hosted' => 'Ce que contient votre disque'],
            'alert_rules' => ['aspect' => 'Règles d\'alerte par équipe', 'hosted' => ':rules', 'self_hosted' => 'Aucune limite liée à une offre'],
            'retention' => ['aspect' => 'Rétention', 'hosted' => ':days jours', 'self_hosted' => ':days jours par défaut ; vous pouvez la modifier'],
            'requests' => ['aspect' => 'Requêtes d\'ingestion par minute, par clé d\'API', 'hosted' => ':requests, puis un 429 qui peut être réessayé', 'self_hosted' => ':requests par défaut ; vous pouvez modifier ou désactiver cette limite'],
            'uptime' => ['aspect' => 'Vérifications de disponibilité', 'hosted' => 'Exécutées par nos sondes', 'self_hosted' => 'Vous exploitez au moins une sonde'],
            'operations' => ['aspect' => 'Mises à jour et entretien du serveur', 'hosted' => 'Nous', 'self_hosted' => 'Vous, sauvegardes comprises'],
        ],
        'note' => 'Hormis les requêtes par minute, les quotas de l\'offre hébergée sont indicatifs : les dépasser ne supprime rien et ne bloque rien.',
    ],

    'self_hosting' => [
        'label' => 'Auto-hébergement',
        'title' => 'L\'auto-hébergement reste une option de premier plan',
        'body' => 'Le service hébergé est une commodité, pas la vraie maison du produit. Le code source de Bilis est disponible sous la <a href=":url" class=":link" target="_blank" rel="noopener noreferrer">Functional Source License</a>, et une instance que vous exploitez vous-même n\'a <span class=":strong">aucune offre à acheter ni à dépasser</span>. La rétention vous y coûte le disque que vous payez déjà : environ 80 à 120 octets par ligne de log après compression.',
        'limits' => 'Limites et comportement',
        'source' => 'Lire le code source',
    ],

    'faq' => [
        'label' => 'Questions',
        'heading' => 'Questions sur les tarifs de Bilis',
        'entries' => [
            'logs' => [
                'q' => 'Combien de logs puis-je envoyer avec l\'offre gratuite de Bilis ?',
                'a' => 'L\'offre hébergée Free de Bilis comprend :events événements par jour et par équipe, un log ou un span comptant pour un événement. Les points de données de métriques ont un quota distinct de :points par jour. Les logs, spans et métriques sont conservés :days jours. Un Bilis auto-hébergé n\'a aucune limite liée à une offre.',
            ],
            'over' => [
                'q' => 'Que se passe-t-il si je dépasse les limites de l\'offre gratuite ?',
                'a' => 'Bilis ne supprime, ne rejette et ne désactive rien quand une équipe dépasse son quota quotidien d\'événements ou de points de métriques, ou son nombre de projets, de membres ou de règles d\'alerte. Le tableau de bord l\'indique, et nous vous contactons si cela dure. Seule la limite de :requests requêtes d\'ingestion par minute et par clé d\'API est appliquée, avec un 429 que les exportateurs réessaient.',
            ],
            'event' => [
                'q' => 'Qu\'est-ce qui compte comme un événement dans l\'offre gratuite de Bilis ?',
                'a' => 'Dans Bilis, un log ou un span est un événement. Une trace de quarante spans compte pour quarante événements, et un lot de cinq mille lignes de log envoyé en une requête pour cinq mille. Le compteur repart à 00:00 UTC. Les points de données de métriques ne sont pas des événements : chaque relevé de gauge, valeur de compteur ou point d\'histogramme est décompté de son propre quota.',
            ],
            'pay' => [
                'q' => 'Puis-je payer pour une offre Bilis plus large ?',
                'a' => 'Pas en ligne : rien sur la page des tarifs de Bilis n\'est achetable aujourd\'hui. Si votre équipe a besoin d\'un volume, d\'une rétention ou d\'un nombre de membres supérieurs à ceux de l\'offre Free, dites-nous ce que vous exploitez via le formulaire de contact et nous convenons d\'une offre directement avec vous.',
            ],
            'storage' => [
                'q' => 'Où bilis.app stocke-t-il mes données ?',
                'a' => 'Le service hébergé Bilis stocke les logs, traces et métriques sur du matériel :provider (:country). La politique de confidentialité énumère les sous-traitants ultérieurs et la durée de conservation de chaque type de données. Si les données doivent rester sur votre propre infrastructure, auto-hébergez Bilis ; le logiciel est le même.',
            ],
            'leave' => [
                'q' => 'Puis-je passer de Bilis hébergé à mon propre serveur ?',
                'a' => 'Oui, à tout moment et sans nous demander. Le service hébergé et Bilis auto-hébergé exécutent le même logiciel à code source disponible : vous pouvez donc démarrer votre propre instance et y diriger vos exportateurs avec une nouvelle clé d\'API. L\'offre Free n\'implique aucun contrat, et vos données restent les vôtres.',
            ],
        ],
        'more' => 'Autre chose : <a href=":contact" class=":link">écrivez-nous</a>, ou lisez les <a href=":terms" class=":link">conditions d\'utilisation</a> et la <a href=":privacy" class=":link">politique de confidentialité</a>.',
    ],

];
