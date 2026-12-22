<?php

return [
    'title' => 'Unix-Timestamp umrechnen: Datum in Timestamp und zurück',
    'description' => 'Rechne ein Datum in einen Unix-Timestamp um oder einen Timestamp in ein Datum: Sekunden, Millisekunden, Mikrosekunden, Nanosekunden, jede Zeitzone.',
    'heading' => 'Unix-Timestamp umrechnen: Datum in Timestamp, Timestamp in Datum',
    'intro' => 'Gib ein Datum ein, um den Unix-Timestamp zu erhalten, oder füge einen Timestamp in Sekunden oder Millisekunden ein, um das Datum zu erhalten. Die Einheit wird an der Länge der Zahl erkannt, und du bekommst alle Einheiten auf einmal, auf die Nanosekunde genau.',

    'fields' => [
        'value' => 'Timestamp oder Datum',
        'placeholder' => '2026-12-10 14:30:00 oder 1796913000 – leer für jetzt',
        'unit' => 'Einheit',
        'timezone' => 'Zeitzone',
    ],
    'units' => [
        'auto' => 'Erkennen',
        's' => 'Sekunden',
        'ms' => 'Millisekunden',
        'us' => 'Mikrosekunden',
        'ns' => 'Nanosekunden',
    ],
    'examples' => [
        'to_timestamp' => 'Datum in Timestamp:',
        'to_date' => 'Timestamp in Datum:',
        'milliseconds' => 'Millisekunden in Datum:',
    ],
    'submit' => 'Umrechnen',

    'result' => [
        'now' => 'Die aktuelle Zeit beim Erzeugen dieser Seite.',
        'read_as' => [
            's' => 'Als Sekunden gelesen – :relative.',
            'ms' => 'Als Millisekunden gelesen – :relative.',
            'us' => 'Als Mikrosekunden gelesen – :relative.',
            'ns' => 'Als Nanosekunden gelesen – :relative.',
            'date' => 'Als Datum gelesen – :relative.',
        ],
    ],

    'errors' => [
        'negative' => 'Negative Timestamps liegen vor 1970; die Zeitfelder von OTLP sind vorzeichenlos und können sie nicht aufnehmen.',
        'before_epoch' => 'Ein Datum vor 1970 lässt sich nicht als OTLP-Timestamp schreiben, denn der ist vorzeichenlos.',
        'past_limit' => 'Das liegt nach dem 2262-04-11, dem letzten Zeitpunkt, den ein 64-Bit-Timestamp in Nanosekunden darstellen kann.',
        'unreadable' => 'Das ist weder eine Zahl noch ein Datum, das wir lesen können. Versuch es mit 1700000000, 1700000000123 oder 2026-10-09T14:30:00Z.',
    ],

    'explainer' => [
        ['h2' => 'Datum im Code in einen Unix-Timestamp umrechnen'],
        ['p' => 'Jede Zeile ergibt <code>1796913000</code>, den Timestamp von 2026-12-10 14:30:00 UTC. Gib die Zeitzone jedes Mal an: JavaScript und Python etwa lesen Datum und Uhrzeit ohne Zeitzone in der lokalen Zone des Rechners, sodass derselbe Code auf dem Laptop eine andere Zahl liefern kann als auf dem Server.'],
        ['head' => ['Sprache', 'Datum in Timestamp, in Sekunden'], 'table' => 'languages'],
        ['h2' => 'Millisekunden in Datum und Datum in Millisekunden'],
        ['p' => 'Ein 13-stelliger Timestamp steht in Millisekunden. Füge oben <code>1796913000000</code> ein, um das Datum 2026-12-10 14:30:00 UTC zu erhalten, oder gib ein Datum ein und lies die Zeile „Millisekunden“. Um Millisekunden in Sekunden umzurechnen, teile durch 1.000 und lass den Rest weg.'],
        ['p' => 'JavaScript zählt in Millisekunden, deshalb ist <code>new Date(1796913000000)</code> richtig, und <code>new Date(1796913000)</code> landet im Januar 1970. Kommt bei einem Datum 1970 heraus, wurden fast immer Sekunden als Millisekunden gelesen.'],
        ['h2' => 'In welcher Einheit steht mein Timestamp?'],
        ['p' => 'Zähl die Stellen. Ein Unix-Timestamp hat für jedes Datum zwischen 2001 und 2286 in Sekunden 10 Stellen, in Millisekunden 13, in Mikrosekunden 16 und in Nanosekunden 19. Der Umrechner folgt derselben Regel – bis 11 Stellen sind es Sekunden, bei 12–14 Millisekunden, bei 15–17 Mikrosekunden, darüber Nanosekunden –, und bei mehrdeutigen Werten kannst du die Einheit selbst auswählen.'],
        ['head' => ['Einheit', 'Stellen heute', 'Wo sie vorkommt'], 'rows' => [
            ['Sekunden', '10', '<code>date +%s</code>, PHP <code>time()</code>, Python <code>int(time.time())</code>, JWT <code>exp</code>'],
            ['Millisekunden', '13', 'JavaScript <code>Date.now()</code>, Java <code>System.currentTimeMillis()</code>'],
            ['Mikrosekunden', '16', 'PostgreSQL intern, Python <code>time.time_ns() // 1000</code>'],
            ['Nanosekunden', '19', 'OpenTelemetry <code>timeUnixNano</code>, Go <code>UnixNano()</code>, <code>date +%s%N</code>'],
        ]],
        ['h2' => 'Nanosekunden in OpenTelemetry'],
        ['p' => 'OTLP überträgt jede Zeit als <code>fixed64</code> in Nanosekunden seit der Epoche – <code>timeUnixNano</code> an einem Log-Eintrag, <code>startTimeUnixNano</code> und <code>endTimeUnixNano</code> an einem Span. In OTLP/JSON wird der Wert als <em>String</em> geschrieben, weil eine 19-stellige Ganzzahl nicht in eine JavaScript-Zahl passt: Aus <code>1760020200123456789</code> wird, als Double geparst, <code>1760020200123456800</code>. Dieser Umrechner führt den Wert nie durch eine Gleitkommazahl, die letzten Stellen bleiben also erhalten. Das Feld ist vorzeichenlos, ein Datum vor 1970 lässt sich darin nicht ausdrücken, und der größte Wert, den eine vorzeichenbehaftete 64-Bit-Ganzzahl aufnimmt, ist der 2262-04-11.'],
        ['h2' => 'Timestamps speichern'],
        ['p' => 'ClickHouse hält Zeit in Nanosekunden in <code>DateTime64(9)</code>. Das verwenden die Tabellen des OpenTelemetry-Exporters, und darin speichert <a href=":home">Bilis</a> Logs, Spans und Metriken. Das Literal in der letzten Zeile oben kannst du direkt in das <code>WHERE</code> einer Abfrage einfügen.'],
    ],

    'faq' => [
        ['q' => 'Wie rechne ich ein Datum in einen Unix-Timestamp um?', 'a' => 'Gib das Datum in den Umrechner ein, wähl die Zeitzone, in der es geschrieben wurde, und lies die Zeile „Sekunden“. 2026-12-10 14:30:00 UTC ist 1796913000. Ein Datum mit eigenem Offset, etwa 2026-12-10T15:30:00+01:00, wird mit diesem Offset gelesen, egal welche Zone ausgewählt ist.'],
        ['q' => 'Steht mein Timestamp in Sekunden, Millisekunden oder Nanosekunden?', 'a' => 'Zähl die Stellen. Für jedes Datum zwischen 2001 und 2286 haben Sekunden 10 Stellen, Millisekunden 13, Mikrosekunden 16 und Nanosekunden 19.'],
        ['q' => 'Was ist POSIX-Zeit?', 'a' => 'Dasselbe wie Unixzeit oder Epoch-Zeit: die Anzahl der Sekunden seit 1970-01-01 00:00:00 UTC, wobei jeder Tag mit genau 86.400 Sekunden zählt. Schaltsekunden werden nicht mitgezählt.'],
        ['q' => 'Wie lautet der aktuelle Unix-Timestamp?', 'a' => 'Lass das Feld leer, dann zeigt der Umrechner die aktuelle Zeit in allen Einheiten, abgelesen von unserem Server, als das Ergebnis erzeugt wurde.'],
        ['q' => 'Hat ein Unix-Timestamp eine Zeitzone?', 'a' => 'Nein. Er bezeichnet einen Zeitpunkt, und dieser Zeitpunkt hat überall dieselbe Zahl. Eine Zeitzone spielt erst eine Rolle, wenn du ein geschriebenes Datum in einen Timestamp umrechnest oder einen Timestamp zurück in ein lokales Datum.'],
        ['q' => 'Was passiert 2038 mit Unix-Timestamps?', 'a' => 'Eine vorzeichenbehaftete 32-Bit-Ganzzahl endet bei 2147483647, das ist 2038-01-19 03:14:07 UTC. Systeme, die die Sekunden in 64 Bit speichern, sind nicht betroffen.'],
    ],
];
