<?php

/*
 * The pricing page. No number belongs in this file: every published limit is
 * a placeholder filled from App\Services\Plans\PlanLimits.
 */
return [

    'title' => 'Preise',
    'description' => 'Kostenlos auf bilis.app, mit klaren Limits, ohne Kreditkarte. Mehr gibt es im Gespräch statt per Checkout – selbst hosten bleibt vollwertig und kostenlos.',

    'hero' => [
        'label' => 'Preise',
        'title' => 'Kostenlos auf bilis.app. Kostenlos auf deinem eigenen Server.',
        'lead' => 'Die Nutzung von Bilis ist kostenlos. Der gehostete Free-Plan auf bilis.app umfasst :events Events pro Tag und :days Tage Aufbewahrung, ohne Kreditkarte und ohne Testphase. Bilis selbst zu hosten ist ebenfalls kostenlos, ohne Plan und ohne Gebühr pro Gigabyte: Du bezahlst nur deinen Server. Teams, denen der gehostete Plan zu klein wird, vereinbaren einen größeren direkt mit uns.',
    ],

    'plans' => [
        'label' => 'Die Pläne',
        'title' => 'Einer ist kostenlos, einer ist ein Gespräch',
        'free' => [
            'name' => 'Free',
            'price' => '0 € – ohne Kreditkarte',
            'lead' => 'Genug Platz, um einen echten Dienst zu betreiben, nicht nur eine Demo. Alles, was das Produkt kann, ist drin – Logs, Traces, Metriken, Issues, Alerts, Uptime-Checks, Dashboards und Autofix.',
            'facts' => [
                'projects' => ['fact' => ':total Projekt|:total Projekte', 'detail' => 'pro Team – ein Projekt je Anwendung, die du betreibst.'],
                'members' => ['fact' => ':total Mitglied|:total Mitglieder', 'detail' => 'pro Team, Inhaber eingeschlossen.'],
                'events' => ['fact' => ':total Event pro Tag|:total Events pro Tag', 'detail' => 'Log-Einträge plus Spans, ab 00:00 UTC über das ganze Team gezählt.'],
                'metric_points' => ['fact' => ':total Metrik-Datenpunkt pro Tag|:total Metrik-Datenpunkte pro Tag', 'detail' => 'je ein Gauge-Messwert, Zählerstand oder Histogrammpunkt, getrennt von den Events gezählt.'],
                'alert_rules' => ['fact' => ':total Alert-Regel|:total Alert-Regeln', 'detail' => 'pro Team, über Logs, Traces oder Metriken. Neue und wieder aufgetretene Issues melden sich auch ohne Regel.'],
                'retention' => ['fact' => ':total Tage Aufbewahrung', 'detail' => 'für Logs, Spans und Metriken, danach automatisch gelöscht.'],
                'requests' => ['fact' => ':total Request pro Minute|:total Requests pro Minute', 'detail' => 'pro API-Key an den Ingest-Endpunkten. Ein Exporter mit Batching sendet Tausende Einträge pro Request.'],
                'features' => ['fact' => 'Alle Funktionen', 'detail' => 'nichts wird für eine Bezahlstufe zurückgehalten, die es noch gar nicht gibt.'],
            ],
            'soft' => '<span class=":strong">Diese Limits sind Richtwerte, mit einer Ausnahme.</span> Wer sie überschreitet, verliert keine Logzeile und keinen Span, und keine Schaltfläche wird gesperrt; das Dashboard weist ab :percent % darauf hin. Die Ausnahme sind Requests pro Minute: Darüber antwortet der Ingest mit 429 und Retry-After, und OpenTelemetry-Exporter warten und versuchen es erneut.',
            'open_dashboard' => 'Dashboard öffnen',
            'create_account' => 'Konto erstellen',
        ],
        'team' => [
            'name' => 'Team',
            'price' => 'Kontakt aufnehmen',
            'lead' => 'Für ein Team, dessen Volumen, Aufbewahrung oder Größe über den Free-Plan hinausgewachsen ist. Dasselbe Produkt, mehr Platz und ein Mensch, der antwortet.',
            'facts' => [
                'projects' => ['fact' => 'Mehr Projekte und Mitglieder', 'detail' => 'so viele, wie dein Team tatsächlich hat.'],
                'retention' => ['fact' => 'Längere Aufbewahrung', 'detail' => 'wenn :days Tage nicht reichen, um einen Vorfall abzuschließen.'],
                'volume' => ['fact' => 'Höheres Volumen', 'detail' => 'bemessen an dem, was du sendest, nicht an einer Stufengrenze.'],
                'support' => ['fact' => 'Bevorzugter Support', 'detail' => 'ein direkter Draht statt des allgemeinen Postfachs.'],
            ],
            'no_list' => '<span class=":strong">Noch keine Preisliste.</span> Wir bemessen den Plan mit den ersten Teams, statt eine Tabelle voller Stufen zu raten. Sag uns, was du betreibst, und wir melden uns mit einer Zahl.',
            'contact' => 'Sag uns, was du betreibst',
        ],
    ],

    'compare' => [
        'label' => 'Direkter Vergleich',
        'title' => 'Der gehostete Free-Plan von Bilis und Self-Hosting im Vergleich',
        'aspect' => 'Limit',
        'hosted' => 'Free, gehostet (bilis.app)',
        'self_hosted' => 'Selbst gehostet',
        'rows' => [
            'price' => ['aspect' => 'Preis', 'hosted' => '0 €, ohne Kreditkarte', 'self_hosted' => '0 € für Bilis; du bezahlst den Server'],
            'projects' => ['aspect' => 'Projekte pro Team', 'hosted' => ':projects', 'self_hosted' => 'Kein Planlimit'],
            'members' => ['aspect' => 'Mitglieder pro Team', 'hosted' => ':members', 'self_hosted' => 'Kein Planlimit'],
            'events' => ['aspect' => 'Log-Einträge und Spans pro Tag', 'hosted' => ':events pro Team', 'self_hosted' => 'Was auf deine Platte passt'],
            'metric_points' => ['aspect' => 'Metrik-Datenpunkte pro Tag', 'hosted' => ':points pro Team', 'self_hosted' => 'Was auf deine Platte passt'],
            'alert_rules' => ['aspect' => 'Alert-Regeln pro Team', 'hosted' => ':rules', 'self_hosted' => 'Kein Planlimit'],
            'retention' => ['aspect' => 'Aufbewahrung', 'hosted' => ':days Tage', 'self_hosted' => 'Standardmäßig :days Tage; du kannst es ändern'],
            'requests' => ['aspect' => 'Ingest-Requests pro Minute und API-Key', 'hosted' => ':requests, danach ein wiederholbarer 429', 'self_hosted' => 'Standardmäßig :requests; du kannst es ändern oder abschalten'],
            'uptime' => ['aspect' => 'Uptime-Checks', 'hosted' => 'Laufen auf unseren Probes', 'self_hosted' => 'Du betreibst mindestens eine Probe'],
            'operations' => ['aspect' => 'Upgrades und Serverpflege', 'hosted' => 'Wir', 'self_hosted' => 'Du, Backups eingeschlossen'],
        ],
        'note' => 'Außer den Requests pro Minute sind alle gehosteten Kontingente Richtwerte: Wer sie überschreitet, verliert nichts und wird nicht blockiert.',
    ],

    'self_hosting' => [
        'label' => 'Self-Hosting',
        'title' => 'Selbst hosten bleibt vollwertig',
        'body' => 'Der gehostete Dienst ist eine Bequemlichkeit, nicht das eigentliche Zuhause des Produkts. Bilis ist quelltextverfügbar unter der <a href=":url" class=":link" target="_blank" rel="noopener noreferrer">Functional Source License</a>, und für eine Instanz, die du selbst betreibst, gibt es <span class=":strong">keinen Plan, den du kaufen müsstest oder der dir zu klein wird</span>. Aufbewahrung kostet dich dort Plattenplatz, den du ohnehin bezahlst: rund 80–120 Byte pro Logzeile nach der Kompression.',
        'limits' => 'Limits und Verhalten',
        'source' => 'Quelltext lesen',
    ],

    'faq' => [
        'label' => 'Fragen',
        'heading' => 'Fragen zu den Preisen von Bilis',
        'entries' => [
            'logs' => [
                'q' => 'Wie viele Logs kann ich im kostenlosen Plan von Bilis senden?',
                'a' => 'Der gehostete Free-Plan von Bilis umfasst :events Events pro Tag und Team, wobei ein Log-Eintrag oder ein Span ein Event ist. Für Metrik-Datenpunkte gilt ein eigenes Kontingent von :points pro Tag. Logs, Spans und Metriken werden :days Tage aufbewahrt. Ein selbst gehostetes Bilis hat keine Planlimits.',
            ],
            'over' => [
                'q' => 'Was passiert, wenn ich die Limits des kostenlosen Plans überschreite?',
                'a' => 'Bilis verwirft nichts, lehnt nichts ab und schaltet nichts ab, wenn ein Team seine täglichen Events, Metrikpunkte, Projekte, Mitglieder oder Alert-Regeln überschreitet. Das Dashboard zeigt es an, und wir melden uns, wenn es so bleibt. Durchgesetzt wird nur die Grenze von :requests Ingest-Requests pro Minute und API-Key, mit einem 429, nach dem Exporter es erneut versuchen.',
            ],
            'event' => [
                'q' => 'Was zählt im kostenlosen Plan von Bilis als Event?',
                'a' => 'Ein Log-Eintrag oder ein Span ist in Bilis ein Event. Ein Trace mit vierzig Spans sind vierzig Events, und ein Batch mit fünftausend Logzeilen in einem Request sind fünftausend. Die Zählung beginnt um 00:00 UTC von vorn. Metrik-Datenpunkte sind keine Events: Jeder Gauge-Messwert, Zählerstand oder Histogrammpunkt zählt auf ein eigenes Kontingent.',
            ],
            'pay' => [
                'q' => 'Kann ich einen größeren Bilis-Plan bezahlen?',
                'a' => 'Nicht über einen Checkout: Auf der Preisseite von Bilis lässt sich heute nichts kaufen. Braucht dein Team mehr Volumen, längere Aufbewahrung oder mehr Mitglieder, als der Free-Plan umfasst, schreib uns über das Kontaktformular, was du betreibst, und wir vereinbaren direkt mit dir einen Plan.',
            ],
            'storage' => [
                'q' => 'Wo speichert bilis.app meine Daten?',
                'a' => 'Der gehostete Dienst von Bilis speichert Logs, Traces und Metriken auf Hardware von :provider (Standort: :country). Die Datenschutzerklärung führt die Unterauftragsverarbeiter auf und nennt, wie lange welche Daten aufbewahrt werden. Müssen die Daten auf deiner eigenen Infrastruktur bleiben, hoste Bilis stattdessen selbst; die Software ist dieselbe.',
            ],
            'leave' => [
                'q' => 'Kann ich vom gehosteten Bilis auf meinen eigenen Server umziehen?',
                'a' => 'Ja, jederzeit und ohne uns zu fragen. Der gehostete Dienst und ein selbst gehostetes Bilis laufen mit derselben quelltextverfügbaren Software. Du kannst also deine eigene Instanz starten und deine Exporter mit einem neuen API-Key darauf richten. Im Free-Plan gibt es keinen Vertrag, und deine Daten bleiben deine.',
            ],
        ],
        'more' => 'Noch etwas offen? <a href=":contact" class=":link">Schreib uns</a>, oder lies die <a href=":terms" class=":link">Nutzungsbedingungen</a> und die <a href=":privacy" class=":link">Datenschutzerklärung</a>.',
    ],

];
