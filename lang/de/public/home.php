<?php

/*
 * The landing page, its partials included. Exception messages, log lines,
 * service names and commands stay in the views: they are data, not copy.
 */
return [

    'description' => 'Selbst gehostete Logs, Traces und Metriken, die du und dein Coding-Agent gleichermaßen lesen – auf deinem Server, in OpenTelemetry-Formaten, ohne Preis pro GB.',

    'actions' => [
        'open_app' => 'App öffnen',
        'run_yourself' => 'Selbst betreiben',
        'start_hosted' => 'Kostenlos gehostet starten',
        'copy' => 'Kopieren',
        'copied' => 'Kopiert',
    ],

    'hero' => [
        'title_agent' => 'Dein Agent liest die Logs.',
        'title_server' => 'Dir gehört der Server.',
        'lead' => 'Bilis hält Logs, Traces, Fehler, Alerts und Uptime-Checks in einer App. Claude Code oder Cursor können fragen, was kaputt ist. Betreib es kostenlos selbst, oder überlass uns das Hosting.',
    ],

    'story' => [
        'title' => 'Ein schlechter Abend, von Anfang bis Ende.',
        'lead' => 'Ein erfundener Ausfall. So verhält sich das Produkt.',
        'hear' => [
            'title' => 'Du erfährst davon.',
            'body' => 'Zwei Regionen scheitern zweimal hintereinander, also bekommst du eine Nachricht. Eine einzelne schlechte Route hätte dich nicht geweckt.',
            'down' => 'Checkout ist down',
            'detail' => 'HTTP 503 aus Frankfurt und Virginia',
        ],
        'ask' => [
            'title' => 'Du fragst.',
            'body' => 'Dein Agent findet die Fehler, öffnet die gescheiterte Anfrage und liest deinen Code. In Bilis kann er alles ansehen und nichts ändern.',
            'question' => 'Der Checkout ist down. Warum?',
            'errors' => 'TooManyConnections, 48-mal seit 20:11',
            'trace' => 'Der Checkout wartete 30 Sekunden auf die Datenbank',
            'answer' => 'Der nächtliche Export öffnet für jede Bestellung eine Verbindung und schließt sie nie. Der Checkout bekommt keine mehr. Der Fix gehört in <code class=":code">export.js</code>, Zeile 48.',
        ],
        'merge' => [
            'title' => 'Du mergst den Fix.',
            'body' => 'Mit Autofix liegt der Pull Request schon bereit, geschrieben aus dem Fehler und der gescheiterten Anfrage. Du liest ihn und entscheidest.',
            'pull' => 'Verbindungen nach jedem Export schließen',
            'by' => 'Geöffnet von Autofix',
        ],
        'check' => [
            'title' => 'Bilis prüft, ob der Fix wirkt.',
            'body' => 'Bilis schaut wieder in die Logs und schreibt dir an den Pull Request, ob der Fehler aufgehört hat. Du kannst schlafen gehen.',
            'result' => 'Der Fehler hat aufgehört.',
            'since' => 'Keiner seit dem Merge',
            'merged' => 'Gemergt',
            'chart' => 'Fehler pro Intervall: Sie steigen, fallen mit dem Merge des Fixes und bleiben bei null.',
        ],
    ],

    'own' => [
        'title' => 'Drei Befehle, und es gehört dir.',
        'lead' => 'Es ist dieselbe Software, die wir hosten. Kein Lizenzschlüssel, nichts für einen größeren Plan zurückgehalten. Für Uptime-Checks betreibst du zusätzlich eine kleine Probe an jedem Ort, von dem aus du prüfen willst.',
        'terminal' => 'Dein Server',
        'quickstart' => 'Zum Schnellstart',
        'points' => [
            'bill' => [
                'title' => 'Kein Preis pro Gigabyte.',
                'body' => 'Eine laute Nacht kostet dich Speicherplatz.',
            ],
            'people' => [
                'title' => 'Kein Preis pro Person.',
                'body' => 'Lade ein, wer hineinschauen muss.',
            ],
            'leave' => [
                'title' => 'Keine Abhängigkeit.',
                'body' => 'Standard-OpenTelemetry hinein, und der Quelltext ist öffentlich.',
            ],
        ],
    ],

    'included' => [
        'title' => 'Alles ist dabei.',
    ],

    'compare' => [
        'title' => 'Schaust du dir auch Better Stack an?',
        'lead' => 'Es ist ein gutes Produkt und kann mehr als Bilis. Wenn du um 3 Uhr nachts einen Anruf brauchst, nimm Better Stack. Wenn es auf deiner eigenen Maschine laufen soll, nimm uns.',
        'aspect' => 'Kriterium',
        'yes' => 'Ja',
        'no' => 'Nein',
        'rows' => [
            'runs' => [
                'label' => 'Wo es läuft',
                'bilis' => 'Auf deinem Server oder auf unserem',
                'other' => 'In deren Cloud. Du kannst eigenen Speicher mitbringen oder einen Cluster in deiner eigenen VPC anfragen',
            ],
            'pay' => [
                'label' => 'Was du bezahlst',
                'bilis' => 'Selbst gehostet: nur deinen Server. Gehostet: nichts, oder sprich uns für mehr an',
                'other' => 'Pro Gigabyte, plus :price im Monat für jede Person in Bereitschaft',
            ],
            'free' => [
                'label' => 'Kostenloser gehosteter Plan',
                'bilis' => ':events Logs und Spans am Tag, :days Tage aufbewahrt',
                'other' => 'Für private Projekte: 3 GB Logs und 3 GB Traces, 3 Tage aufbewahrt',
            ],
            'agent' => [
                'label' => 'Was ein Agent darf',
                'bilis' => 'Lesen. Es gibt kein Tool, das schreibt',
                'other' => 'Lesen und schreiben, oder nur lesen, wenn du es so einstellst',
            ],
            'calls' => [
                'label' => 'Anrufe und Bereitschaft',
            ],
            'replay' => [
                'label' => 'Session Replay, Browser-Tests',
            ],
        ],
        'note' => 'Nach den öffentlichen Seiten von Better Stack, gelesen am :date; :price gilt bei jährlicher Zahlung. Better Stack ist eine Marke von Better Stack, Inc.; das Unternehmen steht in keiner Verbindung zu Bilis.',
    ],

    'faq' => [
        'heading' => 'Fragen zu Bilis',
        'entries' => [
            'what' => [
                'q' => 'Was ist Bilis und was macht es?',
                'a' => 'Bilis ist selbst gehostete, quelltextverfügbare Observability-Software. Es speichert die Logs, Traces und Metriken, die deine Dienste über OpenTelemetry senden, verknüpft eine Logzeile mit dem Request, aus dem sie stammt, gruppiert Exceptions zu Issues, führt Alerts und Uptime-Checks aus und lässt Coding-Agenten dieselben Daten über MCP lesen.',
            ],
            'self_host' => [
                'q' => 'Kann ich meine Logs, Traces und Metriken kostenlos selbst hosten?',
                'a' => 'Ja. Bilis selbst zu hosten ist kostenlos, ohne Plan, ohne Gebühr pro Gigabyte und ohne Preis pro Nutzer; du bezahlst den Server und seine Platte. Es ist quelltextverfügbar unter FSL-1.1-ALv2. Das erlaubt die interne kommerzielle Nutzung, aber nicht, Bilis anderen als konkurrierenden Dienst anzubieten.',
            ],
            'agents' => [
                'q' => 'Können Claude Code oder Cursor meine Produktionslogs lesen?',
                'a' => 'Ja, über MCP. Bilis enthält einen MCP-Server mit elf rein lesenden Tools für Logs, Traces, Metriken und Alerts. Du trägst eine URL in Claude Code, Cursor oder einen anderen MCP-Client ein, meldest dich im Browser an und bestätigst die Verbindung. Kein API-Key wird kopiert, und der Agent kann deine Daten in Bilis nicht ändern.',
            ],
            'hosted' => [
                'q' => 'Gibt es Bilis auch gehostet?',
                'a' => 'Ja. bilis.app hat einen Free-Plan, der keine Kreditkarte verlangt. Er umfasst :events Log-Einträge und Spans pro Tag und Team, :points Metrik-Datenpunkte pro Tag und :days Tage Aufbewahrung. Diese Kontingente sind Richtwerte, beim Überschreiten werden also keine Daten verworfen. Größere Pläne vereinbaren wir auf Anfrage.',
            ],
            'requirements' => [
                'q' => 'Was brauche ich, um Bilis auf meinem eigenen Server zu betreiben?',
                'a' => 'Ein Server mit Docker reicht für den Anfang: Eine Compose-Datei startet Web-App, Queue-Worker, Scheduler, Redis und ClickHouse. Rechne beim Plattenplatz mit rund 80–120 Byte pro Logzeile nach der Kompression. Bilis läuft auf einem Knoten ohne Replikation, das Backup der Daten ist also deine Aufgabe.',
            ],
            'alerts' => [
                'q' => 'Benachrichtigt mich Bilis, wenn etwas kaputtgeht?',
                'a' => 'Ja. Alert-Regeln in Bilis überwachen Logs, Traces oder Metriken und benachrichtigen dich per E-Mail, über Slack oder einen signierten Webhook. Neue Teams starten mit einem E-Mail-Kanal für neue und wieder aufgetretene Issues, und für die Daten, die sie senden, kommen empfohlene Regeln hinzu. Bereitschaftspläne und Eskalationsregeln hat Bilis nicht.',
            ],
        ],
    ],

    'start' => [
        'title_production' => 'Es ist deine Produktion.',
        'title_keep' => 'Behalte sie.',
        'body' => 'Selbst hosten ist kostenlos und braucht keinen Plan. Der gehostete Free-Plan hat veröffentlichte Limits und verlangt keine Kreditkarte. <a href=":url" class=":link">Zu den Preisen</a>.',
    ],

    'frame' => [
        'label' => 'Die Issues-Seite von Bilis',
        'nav' => [
            'dashboard' => 'Dashboard',
            'explore' => 'Erkunden',
            'logs' => 'Logs',
            'traces' => 'Traces',
            'metrics' => 'Metriken',
            'triage' => 'Triage',
            'issues' => 'Issues',
            'alerts' => 'Alerts',
            'uptime' => 'Uptime',
            'autofix' => 'Autofix',
        ],
        'summary' => '<span class=":strong">5 ungelöst</span> · letzte 7 Tage · <span class=":alarm">1 wieder da</span>',
        'unresolved' => 'Ungelöst',
        'resolved' => 'Gelöst',
        'all' => 'Alle',
        'issue' => 'Issue',
        'last_7_days' => 'Letzte 7 Tage',
        'events' => 'Events',
        'last_seen' => 'Zuletzt',
        'regressed' => 'Wieder da',
        'new' => 'Neu',
        'seen' => 'vor :minutes min',
    ],

    'waterfall' => [
        'label' => 'Ein Trace-Wasserfall: POST /checkout über drei Dienste, wobei der Aufruf beim Zahlungsanbieter nach 590 Millisekunden fehlschlägt.',
        'summary' => '3 Dienste · 6 Spans · <span class=":alarm">1 fehlgeschlagen</span>',
        'span' => 'Span',
        'took' => 'Dauer',
    ],

    'tail' => [
        'tailing' => 'Live',
        'scope' => 'alle Projekte · letzte Stunde',
        'lines' => '<span data-live-tail-count>1284</span> Zeilen',
        'time' => 'Zeit',
        'level' => 'Level',
        'service' => 'Dienst',
        'message' => 'Meldung',
    ],

];
