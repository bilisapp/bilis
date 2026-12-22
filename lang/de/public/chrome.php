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

    'title' => ':name – selbst gehostete Logs, Traces und Metriken',
    'description' => 'Selbst gehostete Logs, Traces und Metriken, die du und dein Coding-Agent gleichermaßen lesen – auf deinem Server, in OpenTelemetry-Formaten, ohne Preis pro GB.',
    'social_image' => ':name – deine Logs, auf deinem eigenen Server.',

    'nav' => [
        'features' => 'Funktionen',
        'mcp' => 'Agenten',
        'pricing' => 'Preise',
        'docs' => 'Doku',
        'blog' => 'Blog',
        'source' => 'Quelltext',
        'open_app' => 'App öffnen',
        'log_in' => 'Anmelden',
        'get_started' => 'Kostenlos starten',
    ],

    // The menus under Features and Learn. `plate` is the line on the drawing beside them.
    'menu' => [
        'label' => 'Hauptmenü',
        'learn' => 'Lernen',
        'open' => 'Menü öffnen',
        'close' => 'Menü schließen',
        'back' => 'Zurück',
        'see' => 'Sehen, was war',
        'know' => 'Merken, wenn etwas ausfällt',
        'fix' => 'Beheben',
        'read' => 'Lesen',
        'compare' => 'Vergleichen',
        'all_features' => 'Alle Funktionen',
        'all_tools' => 'Alle kostenlosen Tools',
        'learn_plate' => 'Es stand die ganze Zeit in den Logs.',
        'items' => [
            'logs' => [
                'name' => 'Logs',
                'detail' => 'Jede Zeile deiner App durchsuchen',
                'plate' => 'Es stand die ganze Zeit in den Logs.',
            ],
            'traces' => [
                'name' => 'Traces',
                'detail' => 'Sehen, was eine Anfrage bremst',
                'plate' => 'Irgendetwas ist langsam. Sieh nach, was.',
            ],
            'metrics' => [
                'name' => 'Metriken',
                'detail' => 'Diagramme für App und Server',
                'plate' => 'Sieh es wachsen, bevor es zählt.',
            ],
            'issues' => [
                'name' => 'Issues',
                'detail' => 'Wiederholte Fehler, zusammengefasst',
                'plate' => 'Achtundvierzig Fehler. Ein Problem.',
            ],
            'alerts' => [
                'name' => 'Alerts',
                'detail' => 'Per E-Mail, Slack oder Webhook',
                'plate' => 'Erfahre es, bevor es platzt.',
            ],
            'uptime' => [
                'name' => 'Uptime',
                'detail' => 'Zwei Regionen müssen sich einig sein',
                'plate' => 'Down ist erst, was zwei so sehen.',
            ],
            'status' => [
                'name' => 'Statusseiten',
                'detail' => 'Kunden informieren, bevor sie fragen',
                'plate' => 'Sag es deinen Kunden, bevor sie fragen.',
            ],
            'agent' => [
                'name' => 'Agenten verbinden',
                'detail' => 'Claude Code, Cursor und andere',
                'plate' => 'Schluss mit Logs in den Agenten kopieren.',
            ],
            'autofix' => [
                'name' => 'Autofix',
                'detail' => 'Ein Pull Request, den du prüfst',
                'plate' => 'Fix mergen. Zusehen, wie der Fehler aufhört.',
            ],
            'quickstart' => [
                'name' => 'Schnellstart',
                'detail' => 'Auf deinem eigenen Server betreiben',
            ],
            'blog' => [
                'name' => 'Blog',
                'detail' => 'Wie Bilis gebaut ist, und warum',
            ],
            'glossary' => [
                'name' => 'Glossar',
                'detail' => 'Fachbegriffe, einfach erklärt',
            ],
            'timestamp' => [
                'detail' => 'Unix-Zeit in ein Datum und zurück',
            ],
            'uptime_tool' => [
                'detail' => 'Wie viel Ausfall 99,9 % erlauben',
            ],
            'log_cost' => [
                'detail' => 'Was deine Logs kosten würden',
            ],
            'log_levels' => [
                'detail' => 'Welches Level wann passt',
            ],
            'datadog' => [
                'name' => 'Bilis und Datadog',
                'detail' => 'Kosten und Umfang im Vergleich',
            ],
        ],
    ],

    'footer' => [
        'label' => 'Fußzeile',
        'tagline' => ':name – selbst gehostete Logs, Traces und Metriken, die dein Coding-Agent lesen kann.',
        'product' => 'Produkt',
        'learn' => 'Wissen',
        'company' => 'Unternehmen',
        'tools' => 'Kostenlose Tools',
        'glossary' => 'Glossar',
        'styleguide' => 'Styleguide',
        'contact' => 'Kontakt',
        'github' => 'Quelltext auf GitHub',
        'terms' => 'Nutzungsbedingungen',
        'privacy' => 'Datenschutz',
        'security' => 'Sicherheit',
        // :operator is a company name and :address its postal address.
        'operator' => ':name wird betrieben von :operator, :address, :country. Quelltextverfügbar unter FSL-1.1-ALv2.',
        // :register names a court register and is not translated.
        'register' => 'Registereintrag: :register.',
    ],

    // The list of this page's other languages, in the footer.
    'languages' => 'Sprache',

    'faq_heading' => 'Häufige Fragen',

    // The tooltip on the "#" link beside a heading in a post or glossary term.
    'permalink' => 'Direktlink zu diesem Abschnitt',

    // The strip of assistants on the home page.
    'agent_clients' => [
        'title' => 'Verbindet sich mit dem Assistenten, den du schon nutzt',
        'meta' => 'eine URL · OAuth · kein Key',
        'custom_connector' => 'eigener Connector',
        'any' => 'Oder jeder Client, der MCP über Streamable HTTP spricht.',
        'trademarks' => 'Claude ist eine Marke von Anthropic, ChatGPT von OpenAI, Gemini von Google, Cursor von Anysphere und GitHub Copilot von GitHub; :name steht mit keinem dieser Unternehmen in Verbindung.',
    ],

];
