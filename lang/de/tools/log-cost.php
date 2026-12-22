<?php

return [
    'title' => 'Logvolumen und Logkosten berechnen',
    'description' => 'Rechne Events pro Sekunde in GB pro Tag um, schätze die Log-Management-Rechnung pro GB und sieh, wie viel Plattenplatz die Logs selbst gehostet brauchen.',
    'heading' => 'Rechner für Logvolumen und Kosten',
    'answer' => 'Das Logvolumen ist Events pro Sekunde × durchschnittliche Event-Größe × 86.400 Sekunden pro Tag. Bei 200 Events pro Sekunde mit je 500 Byte sind das 8,64 GB pro Tag und rund 259 GB pro Monat. Gib deine eigene Rate ein und sieh das Volumen, die Anbieterrechnung pro GB und den Plattenplatz, den dieselben Logs selbst gehostet brauchen.',

    'fields' => [
        'eps' => ['label' => 'Events pro Sekunde', 'hint' => 'Durchschnitt über den Tag, nicht die Spitze.'],
        'size' => ['label' => 'Durchschnittliche Event-Größe (Byte)', 'hint' => 'Unkomprimiert, wie gesendet – eine JSON-Logzeile hat oft 300–1.000.'],
        'retention' => ['label' => 'Aufbewahrung (Tage)', 'hint' => 'Wie lange eine Zeile durchsuchbar bleibt.'],
        'ingest' => ['label' => 'Preis pro aufgenommenem GB ($)', 'hint' => 'Der Teil der Rechnung, der pro GB anfällt.'],
        'index' => ['label' => 'Preis pro Million indexierter Events ($)', 'hint' => 'Der Teil, der pro Event anfällt, für die Aufbewahrung oben.'],
        'ratio' => ['label' => 'Kompressionsfaktor auf der Platte', 'hint' => 'Spaltenorientierte Speicherung von Logs: üblich sind 5–15×. Miss deinen eigenen.'],
    ],
    'submit' => 'Berechnen',

    'result' => [
        'events_day' => 'Events pro Tag',
        'events_month' => 'Events pro Monat',
        'ingested_day' => 'Aufgenommen pro Tag',
        'ingested_month' => 'Aufgenommen pro Monat',
        'bill' => 'SaaS-Rechnung pro GB',
        'per_month' => '/ Monat',
        'per_year' => ':amount pro Jahr',
        'ingest_line' => 'Ingest – :volume × :price',
        'index_line' => 'Indexierung – :events Events × :price/Mio.',
        'self_hosted' => '{1} Selbst gehostet, derselbe :count Tag|[2,*] Selbst gehostet, dieselben :count Tage',
        'on_disk' => 'auf der Platte',
        'disk_note' => ':raw Rohlogs gleichzeitig vorgehalten, :ratio× komprimiert. Die Rechnung ist das, was dich dieser Server kostet – sie wächst nicht pro Gigabyte.',
    ],

    'explainer' => [
        ['h2' => 'Wie die Zahlen zustande kommen'],
        ['p' => 'Events pro Tag sind Events pro Sekunde × 86.400. Das Volumen ist Events × durchschnittliche Größe, in dezimalen Gigabyte (10<sup>9</sup> Byte), weil Anbieter in dieser Einheit abrechnen. Ein Monat hat 30 Tage.'],
        ['p' => 'Die SaaS-Rechnung folgt dem Modell der meisten Log-Anbieter: ein Preis pro aufgenommenem Gigabyte, dazu ein Preis pro Million Events, die für eine Aufbewahrungsdauer durchsuchbar bleiben. Die Vorgaben sind die veröffentlichten Listenpreise von Datadog für Log Management, Stand 9. Oktober 2026 – 0,10 $ pro aufgenommenem GB und 1,70 $ pro Million indexierter Events mit 15 Tagen Aufbewahrung bei jährlicher Abrechnung (2,55 $ on demand). Längere Aufbewahrung, andere Stufen und ausgehandelte Rabatte ändern das; setz die Zahlen aus deinem eigenen Vertrag ein.'],
        ['p' => 'Die Zahl für selbst gehostete Logs ist Plattenplatz, kein Geld: das Rohvolumen, das du zu jedem Zeitpunkt vorhältst, geteilt durch den Kompressionsfaktor. Logs lassen sich in einem spaltenorientierten Speicher sehr gut komprimieren, weil eine Spalte mit Zeitstempeln, Schweregraden oder Dienstnamen überwiegend aus Wiederholung besteht. Das Fünf- bis Fünfzehnfache ist üblich; der echte Wert hängt davon ab, wie unterschiedlich deine Meldungen sind.'],
        ['h2' => 'So misst du deine eigenen Eingaben'],
        ['p' => 'Für die Rate zähl die Zeilen eines Tages und teile durch 86.400 – <code>wc -l</code> über die Logdatei eines Tages genügt. Für die Größe teile die Byte dieser Datei durch ihre Zeilen: erst <code>wc -c</code>, dann <code>wc -l</code>. Betreibst du bereits ClickHouse, sagt es dir den Kompressionsfaktor einer Tabelle direkt:'],
        ['code' => 'ratio'],
        ['h2' => 'Warum die beiden Ergebnisse unterschiedlich wachsen'],
        ['p' => 'Eine Rechnung pro GB wächst linear mit jeder Logzeile, die du hinzufügst. Deshalb landen Teams irgendwann beim Sampling, werfen Debug-Logs weg oder verkürzen die Aufbewahrung, um die Rechnung klein zu halten. Auch der Plattenplatz wächst, aber mit einem Zehntel der Geschwindigkeit und in Stufen, die du einmal kaufst. Dieser Unterschied ist der Grund, warum es <a href=":home">Bilis</a> gibt: OpenTelemetry-Logs, -Traces und -Metriken auf deinem eigenen Server, ohne einen Posten pro Gigabyte auf irgendeiner Rechnung. <a href=":datadog">Bilis und Datadog im Vergleich</a>, Grenzen inklusive.'],
    ],

    'faq' => [
        ['q' => 'Wie berechne ich das Logvolumen in GB pro Tag?', 'a' => 'Multipliziere die Events pro Sekunde mit 86.400, dann mit der durchschnittlichen Event-Größe in Byte, und teile durch 1.000.000.000. Zum Beispiel sind 1.000 Events pro Sekunde mit je 500 Byte 43,2 GB pro Tag oder 1.296 GB in einem Monat mit 30 Tagen.'],
        ['q' => 'Was kostet Datadog Log Management pro GB?', 'a' => 'Der Listenpreis von Datadog, Stand 9. Oktober 2026, beträgt 0,10 $ pro aufgenommenem GB plus 1,70 $ pro Million indexierter Log-Events mit 15 Tagen Aufbewahrung, bei jährlicher Abrechnung. Die Indexierung ist meist der größere Teil: Bei 1.000 Events pro Sekunde mit 500 Byte sind es 4.406 $ von 4.536 $ im Monat.'],
        ['q' => 'Wie viel Plattenplatz brauchen Logs, wenn ich selbst hoste?', 'a' => 'Multipliziere das Tagesvolumen mit den Tagen der Aufbewahrung und teile durch den Kompressionsfaktor. Bei 43,2 GB pro Tag, 15 Tagen Aufbewahrung und zehnfacher Kompression belegen die Logs 64,8 GB. Lass Reserve für Merges, Traces und Metriken, und miss den Faktor an deinen eigenen Daten.'],
        ['q' => 'Wie groß ist eine durchschnittliche Logzeile?', 'a' => 'Das hängt vom Format ab, also miss es: Teile die Byte in der Logdatei eines Tages durch die Anzahl ihrer Zeilen. Eine strukturierte JSON-Zeile mit Zeitstempel, Level, Dienst und ein paar Attributen hat vor der Kompression oft zwischen 300 und 1.000 Byte, und Stacktraces sind weit größer.'],
    ],
];
