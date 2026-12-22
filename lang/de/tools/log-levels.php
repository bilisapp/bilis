<?php

return [
    'title' => 'Log-Level erklärt und im Vergleich',
    'description' => 'Log-Level von Syslog, PSR-3, Python, Log4j, Go slog, pino, .NET und Ruby: Nummern, Namen und ihr Platz auf der Severity-Skala von OpenTelemetry.',
    'heading' => 'Log-Level im Vergleich über alle Sprachen',
    'answer' => 'Log-Level geben an, wie schwerwiegend eine Logzeile ist, von TRACE über DEBUG, INFO, WARN und ERROR bis FATAL. Jedes System nummeriert sie auf seine Weise: Syslog zählt von 7 abwärts, Python in Zehnerschritten aufwärts, und Go beginnt unter null. OpenTelemetry bringt sie alle auf eine Skala von 1 bis 24.',

    'field' => 'Name oder Nummer des Levels',
    'placeholder' => 'warning, CRIT, 40, 17 …',
    'submit' => 'Nachschlagen',

    'result' => [
        'example' => 'Ein Beispiel: was <span class="font-mono text-foreground">:level</span> bedeutet. Gib ein beliebiges anderes Level ein, um es nachzuschlagen.',
        'none' => 'Kein System nennt ein Level <span class="font-mono text-foreground">:level</span>. Ein Eintrag mit unbekanntem Severity-Text und ohne Nummer wird als nicht angegeben (Severity 0) gespeichert – sende <code class="font-mono">SeverityNumber</code>, um sicherzugehen.',
        'as_text' => 'Als Severity-Text gelesen, bedeutet <span class="font-mono">:level</span>',
        'as_number' => 'Als SeverityNumber von OpenTelemetry ist :level',
    ],

    'table' => [
        'level' => 'Level',
        'value' => 'Wert',
    ],

    'explainer' => [
        ['h2' => 'Die Severity-Skala von OpenTelemetry'],
        ['p' => 'OpenTelemetry gibt jedem Log-Eintrag eine <code>SeverityNumber</code> von 1 bis 24, in sechs Bereichen zu je vier Werten, und einen optionalen <code>SeverityText</code> mit dem Namen, den die Quelle dem Level gegeben hat. Innerhalb eines Bereichs ist die höhere Zahl schwerwiegender – <code>ERROR2</code> (18) ist schlimmer als <code>ERROR</code> (17). Null bedeutet nicht angegeben.'],
        ['head' => ['Bereich', 'Nummern', 'Bedeutung'], 'rows' => [
            ['<code>TRACE</code>', '1–4', 'Details Schritt für Schritt, in Produktion meist ausgeschaltet.'],
            ['<code>DEBUG</code>', '5–8', 'Diagnosedaten, die man bei der Fehlersuche liest.'],
            ['<code>INFO</code>', '9–12', 'Normale Ereignisse, die einen Eintrag wert sind: ein beantworteter Request, ein erledigter Job.'],
            ['<code>WARN</code>', '13–16', 'Etwas Unerwartetes, von dem sich das System erholt hat.'],
            ['<code>ERROR</code>', '17–20', 'Eine Operation ist fehlgeschlagen; vielleicht muss jemand nachsehen.'],
            ['<code>FATAL</code>', '21–24', 'Der Prozess oder Dienst kann nicht weiterlaufen.'],
        ]],
        ['h2' => 'Warum die ursprünglichen Nummern nicht zusammenpassen'],
        ['p' => 'Jedes System hat Richtung und Abstände selbst gewählt. Syslog (RFC 5424) nummeriert von 0, Emergency, bis 7, Debug, weil bei der Übertragung niedriger dringender hieß. Log4j hat diese Richtung in Hunderterschritten beibehalten. Python und pino zählen in Zehnerschritten aufwärts, PSR-3-Implementierungen wie Monolog in Hunderterschritten mit halben Schritten für Notice und Alert, und <code>slog</code> in Go setzt Info auf 0, sodass Debug negativ ist. Keine dieser Zahlen lässt sich direkt mit einer anderen vergleichen, und genau dieses Problem löst eine gemeinsame Skala.'],
        ['h2' => 'Wie die rechte Spalte zustande kommt'],
        ['p' => 'Kommt ein Eintrag nur mit einem <em>Namen</em> für das Level an, wird dieser ohne Rücksicht auf Groß- und Kleinschreibung mit einer Liste von Aliasen abgeglichen – <code>warning</code> und <code>warn</code> sind beide 13, <code>critical</code> ist 18, <code>alert</code> 19, <code>emergency</code> und <code>fatal</code> sind 21. Die Spalte oben berechnet dieselbe Funktion, die auch im Ingest-Pfad von <a href=":home">Bilis</a> läuft, sie zeigt also, was Bilis speichert. Ein SDK, das <code>SeverityNumber</code> selbst sendet, hat immer Vorrang: Bildet dein Exporter Pythons <code>CRITICAL</code> auf <code>FATAL</code> ab, dann siehst du genau das.'],
        ['h2' => 'Das richtige Level wählen'],
        ['p' => 'Logge mit <strong>ERROR</strong>, wenn etwas fehlgeschlagen ist und der Fehler nicht weiter oben behandelt wird; mit <strong>WARN</strong>, wenn er behandelt wurde, aber nicht ständig passieren sollte; mit <strong>INFO</strong> die Ereignisse, die du in der Zeitleiste eines Vorfalls sehen willst; mit <strong>DEBUG</strong>, was du nur brauchst, während du einen behebst. Fehlende und überflüssige Alerts entstehen oft gleichermaßen, weil die ersten beiden falsch gewählt sind.'],
    ],

    'faq' => [
        ['q' => 'Welche Log-Level gibt es, nach Schweregrad geordnet?', 'a' => 'Vom geringsten zum höchsten Schweregrad: TRACE, DEBUG, INFO, WARN, ERROR, FATAL. Das sind die sechs Bereiche, die OpenTelemetry definiert. Viele Systeme nutzen nur einen Teil davon oder fügen Zwischenstufen ein, etwa Syslog mit Notice zwischen Info und Warning sowie Critical und Alert zwischen Error und Emergency.'],
        ['q' => 'Welche Schweregrade kennt Syslog?', 'a' => 'RFC 5424 definiert acht Schweregrade für Syslog: 0 Emergency, 1 Alert, 2 Critical, 3 Error, 4 Warning, 5 Notice, 6 Informational und 7 Debug. Eine niedrigere Zahl ist schwerwiegender, also genau umgekehrt wie bei Python, pino und OpenTelemetry.'],
        ['q' => 'Was ist der Unterschied zwischen WARN und ERROR?', 'a' => 'Ein ERROR sagt, dass eine Operation fehlgeschlagen ist: Ein Request wurde nicht beantwortet, ein Job nicht beendet. Ein WARN sagt, dass etwas Unerwartetes passiert ist, das System sich aber erholt hat, etwa durch einen erfolgreichen zweiten Versuch. Würde nie jemand darauf reagieren, ist es keins von beiden, und INFO ist das bessere Level.'],
        ['q' => 'Was bedeutet die SeverityNumber 17 in OpenTelemetry?', 'a' => 'SeverityNumber 17 ist ERROR, der niedrigste der vier Fehlerwerte. OpenTelemetry reserviert 17 bis 20 für Fehler, und innerhalb des Bereichs ist eine höhere Zahl schlimmer. Die Nummern 13 bis 16 sind Warnungen, 21 bis 24 fatale Fehler.'],
        ['q' => 'Welches Log-Level sollte ich in Produktion verwenden?', 'a' => 'INFO ist in Produktion die übliche Schwelle: Es behält die Ereignisse, die einen Vorfall erklären, und lässt die kleinteiligen Details von DEBUG und TRACE weg. Senke sie für einen einzelnen Dienst auf DEBUG, solange du einen Fehler suchst, und stell sie danach zurück, denn Debug-Ausgaben können das Logvolumen vervielfachen.'],
    ],
];
