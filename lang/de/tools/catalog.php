<?php

return [
    'log-cost' => [
        'name' => 'Rechner für Logvolumen und Kosten',
        'summary' => 'Von Events pro Sekunde zu GB pro Tag, zur SaaS-Rechnung pro GB und zum Plattenplatz, den dieselben Logs auf deinem eigenen Server brauchen.',
    ],
    'uptime' => [
        'name' => 'Uptime- und Fehlerbudget-Rechner',
        'summary' => 'Vom Uptime-Ziel zur erlaubten Ausfallzeit pro Tag, Woche, Monat und Jahr, mit Fehlerbudget und Burn Rate.',
    ],
    'collector-config' => [
        'name' => 'Generator für die OTel-Collector-Konfiguration',
        'summary' => 'Eine vollständige YAML-Datei für den Collector mit Logs, Traces und Metriken, Speicherlimit, Batching und einer Queue auf der Platte.',
    ],
    'percentile' => [
        'name' => 'Perzentil-Rechner',
        'summary' => 'p50, p90, p95 und p99 aus den Bucket-Grenzen und Anzahlen eines Histogramms, samt dem Bereich, in dem der wahre Wert liegt.',
    ],
    'log-levels' => [
        'name' => 'Log-Level im Vergleich',
        'summary' => 'Die Level von Syslog, PSR-3, Python, Log4j, slog, pino, .NET und Ruby nebeneinander, auf der Severity-Skala von OpenTelemetry.',
    ],
    'traceparent' => [
        'name' => 'Traceparent-Decoder',
        'summary' => 'Einen traceparent-Header nach W3C Trace Context dekodieren, prüfen oder erzeugen.',
    ],
    'timestamp' => [
        'name' => 'Unix-Timestamp-Umrechner',
        'summary' => 'Ein Datum in einen Unix-Timestamp umrechnen oder einen Timestamp in ein Datum, in Sekunden, Millisekunden, Mikrosekunden und Nanosekunden.',
    ],
    'crawler-view' => [
        'name' => 'Eine Seite ohne JavaScript ansehen',
        'summary' => 'Ruf eine beliebige Seite so ab, wie ein Crawler es tut, und lies, was ankommt, bevor ein Skript läuft: Text, Überschriften, Links und Meta-Tags.',
    ],
];
