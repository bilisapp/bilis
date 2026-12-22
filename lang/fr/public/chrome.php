<?php

/*
 * What every public page shares: the header, the footer, the titles and
 * descriptions a layout falls back to, and small parts used on several pages.
 *
 * `:name` is the product name and stays as it is. Product names (Datadog, MCP,
 * GitHub) and the licence name are not translated. HTML is allowed only where
 * the English line has it.
 */
return [

    'title' => ':name — logs, traces et métriques auto-hébergés',
    'description' => 'Logs, traces et métriques auto-hébergés, lisibles par vous et votre agent de code : sur votre serveur, aux formats OpenTelemetry, sans facture au gigaoctet.',
    'social_image' => ':name — vos logs, sur votre propre serveur.',

    'nav' => [
        'features' => 'Fonctionnalités',
        'mcp' => 'Agents',
        'pricing' => 'Tarifs',
        'docs' => 'Docs',
        'blog' => 'Blog',
        'source' => 'Source',
        'open_app' => 'Ouvrir l\'app',
        'log_in' => 'Connexion',
        'get_started' => 'Commencer',
    ],

    // The menus under Features and Learn. `plate` is the line on the drawing beside them.
    'menu' => [
        'label' => 'Principal',
        'learn' => 'Apprendre',
        'open' => 'Ouvrir le menu',
        'close' => 'Fermer le menu',
        'back' => 'Retour',
        'see' => 'Voir ce qui s’est passé',
        'know' => 'Savoir quand ça casse',
        'fix' => 'Réparer',
        'read' => 'Lire',
        'compare' => 'Comparer',
        'all_features' => 'Toutes les fonctionnalités',
        'all_tools' => 'Tous les outils gratuits',
        'learn_plate' => 'C’était dans les logs depuis le début.',
        'items' => [
            'logs' => [
                'name' => 'Logs',
                'detail' => 'Cherchez dans chaque ligne de votre app',
                'plate' => 'C’était dans les logs depuis le début.',
            ],
            'traces' => [
                'name' => 'Traces',
                'detail' => 'Voyez ce qui ralentit une requête',
                'plate' => 'Quelque chose est lent. Voyez quoi.',
            ],
            'metrics' => [
                'name' => 'Métriques',
                'detail' => 'Les courbes de votre app et de vos serveurs',
                'plate' => 'Voyez-le grandir avant que ça compte.',
            ],
            'issues' => [
                'name' => 'Issues',
                'detail' => 'Les erreurs répétées, regroupées',
                'plate' => 'Quarante-huit erreurs. Un problème.',
            ],
            'alerts' => [
                'name' => 'Alertes',
                'detail' => 'Par e-mail, Slack ou webhook',
                'plate' => 'Soyez prévenu avant que ça éclate.',
            ],
            'uptime' => [
                'name' => 'Uptime',
                'detail' => 'Deux régions doivent être d’accord',
                'plate' => 'Il faut être deux pour le dire en panne.',
            ],
            'status' => [
                'name' => 'Pages de statut',
                'detail' => 'Prévenez vos clients avant qu’ils demandent',
                'plate' => 'Prévenez vos clients avant qu’ils demandent.',
            ],
            'agent' => [
                'name' => 'Connecter votre agent',
                'detail' => 'Claude Code, Cursor et d’autres',
                'plate' => 'Arrêtez de coller des logs dans votre agent.',
            ],
            'autofix' => [
                'name' => 'Autofix',
                'detail' => 'Une pull request à relire',
                'plate' => 'Fusionnez le correctif. L’erreur s’arrête.',
            ],
            'quickstart' => [
                'name' => 'Démarrage rapide',
                'detail' => 'Sur votre propre serveur',
            ],
            'blog' => [
                'name' => 'Blog',
                'detail' => 'Comment Bilis est construit, et pourquoi',
            ],
            'glossary' => [
                'name' => 'Glossaire',
                'detail' => 'Le jargon, en mots simples',
            ],
            'timestamp' => [
                'detail' => 'Du temps Unix à une date, et inversement',
            ],
            'uptime_tool' => [
                'detail' => 'La panne que permettent 99,9 %',
            ],
            'log_cost' => [
                'detail' => 'Ce que coûteraient vos logs',
            ],
            'log_levels' => [
                'detail' => 'Lequel choisir, et quand',
            ],
            'datadog' => [
                'name' => 'Bilis et Datadog',
                'detail' => 'Y compris ce que nous ne faisons pas',
            ],
        ],
    ],

    'footer' => [
        'label' => 'Pied de page',
        'tagline' => ':name — des logs, traces et métriques auto-hébergés que votre agent de code sait lire.',
        'product' => 'Produit',
        'learn' => 'Apprendre',
        'company' => 'Entreprise',
        'tools' => 'Outils gratuits',
        'glossary' => 'Glossaire',
        'styleguide' => 'Styleguide',
        'contact' => 'Contact',
        'github' => 'Code source sur GitHub',
        'terms' => 'Conditions',
        'privacy' => 'Confidentialité',
        'security' => 'Sécurité',
        // :operator is a company name and :address its postal address.
        'operator' => ':name est exploité par :operator, :address, :country. Code source disponible sous FSL-1.1-ALv2.',
        // :register names a court register and is not translated.
        'register' => 'Immatriculation : :register.',
    ],

    // The list of this page's other languages, in the footer.
    'languages' => 'Langue',

    'faq_heading' => 'Questions fréquentes',

    // The tooltip on the "#" link beside a heading in a post or glossary term.
    'permalink' => 'Lien permanent vers cette section',

    // The strip of assistants on the home page.
    'agent_clients' => [
        'title' => 'Se connecte à l\'assistant que vous utilisez déjà',
        'meta' => 'une URL · OAuth · aucune clé',
        'custom_connector' => 'connecteur personnalisé',
        'any' => 'Ou tout client qui parle MCP sur Streamable HTTP.',
        'trademarks' => 'Claude est une marque d\'Anthropic, ChatGPT d\'OpenAI, Gemini de Google, Cursor d\'Anysphere et GitHub Copilot de GitHub ; :name n\'est affilié à aucune de ces sociétés.',
    ],

];
