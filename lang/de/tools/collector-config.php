<?php

return [
    'title' => 'Konfiguration für den OpenTelemetry Collector erzeugen',
    'description' => 'Erzeuge eine YAML-Konfiguration für den OpenTelemetry Collector: Logs, Traces und Metriken über OTLP/HTTP, mit Speicherlimit, Batching und Queue auf der Platte.',
    'heading' => 'Konfigurationsgenerator für den OpenTelemetry Collector',
    'answer' => 'Dieser Generator schreibt eine vollständige Konfiguration für den OpenTelemetry Collector, die Logs, Traces und Metriken empfängt und an jedes Backend weiterleitet, das OTLP über HTTP annimmt. Sie enthält ein Speicherlimit, Batching im Exporter, Wiederholungen und eine Queue auf der Platte. Der API-Key gehört nicht ins Formular: Die Datei liest ihn aus einer Umgebungsvariable.',

    'fields' => [
        'endpoint' => ['label' => 'OTLP/HTTP-Endpunkt', 'hint' => 'Die Basis-URL. Der Exporter hängt /v1/logs, /v1/traces und /v1/metrics an. Schreib nie einen Key hinein.'],
        'signals' => 'Signale',
        'signals_hint' => 'Ohne Auswahl gelten alle drei.',
        'signal' => ['logs' => 'Logs', 'traces' => 'Traces', 'metrics' => 'Metriken'],
        'receivers' => 'Receiver',
        'receivers_hint' => 'Ohne Auswahl gilt OTLP.',
        'receiver' => [
            'otlp' => 'OTLP, von deinen Anwendungen',
            'host_metrics' => 'Host-Metriken: CPU, Arbeitsspeicher, Platte, Netzwerk',
            'file_log' => 'Logdateien auf diesem Rechner',
        ],
        'listen' => 'OTLP nimmt an von',
        'listen_local' => 'Nur diesem Rechner',
        'listen_all' => 'Jeder Adresse',
        'memory' => ['label' => 'Speicherlimit (MiB)', 'hint' => 'Für den Heap. Der Prozess braucht etwa 50 MiB mehr.'],
        'batch' => ['label' => 'Batch-Größe (Elemente)', 'hint' => 'Log-Einträge, Spans oder Datenpunkte. 8.192 ist der Standardwert.'],
        'flush' => ['label' => 'Senden nach (ms)', 'hint' => 'Nach dieser Zeit auch einen kleineren Batch senden.'],
    ],
    'submit' => 'Erzeugen',

    'result' => [
        'file' => 'config.yaml',
        'key' => 'Setze <code class="font-mono text-foreground">:variable</code> in der Umgebung des Collectors. Diese Seite hat absichtlich kein Feld für den Key: Jedes Ergebnis hier ist ein Link, und ein Key in einem Link landet im Browserverlauf, in Server-Logs und im Chat.',
    ],

    'notes' => [
        'path' => 'Der Endpunkt endete mit einem Signalpfad, den der Exporter selbst anhängt. Der Pfad wurde deshalb entfernt.',
        'grpc' => 'Port 4317 ist der übliche gRPC-Port, und diese Datei sendet OTLP über HTTP, das meist auf 4318 lauscht.',
        'plaintext' => 'Der Endpunkt nutzt einfaches http, der API-Key ginge also unverschlüsselt durchs Netz.',
        'signal' => 'Keiner der gewählten Receiver erzeugt :signal, für dieses Signal gibt es also keine Pipeline.',
        'receiver' => 'Der Receiver :receiver erzeugt keines der gewählten Signale und wurde deshalb weggelassen.',
        'nothing' => 'Keiner der gewählten Receiver erzeugt ein gewähltes Signal, es gibt also nichts zu erzeugen. Nimm den OTLP-Receiver oder ein weiteres Signal hinzu.',
    ],
    'errors' => [
        'endpoint' => 'Dieser Endpunkt lässt sich nicht verwenden. Gib eine einfache http- oder https-URL wie https://bilis.example.com/api ein, ohne Benutzernamen, Query-String oder Sonderzeichen.',
    ],

    'explainer' => [
        ['h2' => 'So startest du den Collector'],
        ['p' => 'Die Datei ist für die <em>contrib</em>-Distribution <code>otelcol-contrib</code> ab Version 0.151 gedacht. Ältere Versionen kennen dieselben Komponenten als <code>otlphttp</code>, <code>hostmetrics</code> und <code>filelog</code>. Speichere sie als <code>config.yaml</code>, prüfe sie und starte dann den Collector mit dem Key in seiner Umgebung:'],
        ['code' => 'run'],
        ['p' => 'Der Collector braucht Schreibzugriff auf <code>/var/lib/otelcol/storage</code>, denn dort liegt die Queue. Binde in einem Container dort ein Volume ein, sonst geht die Queue mit dem Container verloren.'],
        ['h2' => 'Wozu die einzelnen Teile da sind'],
        ['ul' => [
            '<strong>memory_limiter</strong> steht in jeder Pipeline an erster Stelle. Über seinem Soft Limit lehnt er Daten ab, sodass Sender mit Wiederholungen langsamer werden, statt dass dem Collector der Speicher ausgeht. Das Spike Limit beträgt ein Fünftel des Hard Limits, wie es die Dokumentation des Collectors vorschlägt. Sie empfiehlt außerdem, <code>GOMEMLIMIT</code> auf 80 % des Hard Limits zu setzen.',
            '<strong>sending_queue.batch</strong> fasst Einträge zu weniger und besser komprimierten Requests zusammen. Es ersetzt den Prozessor <code>batch</code>, den OpenTelemetry in Collector 0.167 als veraltet markiert hat und <a href="https://opentelemetry.io/blog/2026/collector-batching-migration/">entfernen will</a>.',
            '<strong>file_storage</strong> hält die Queue auf der Platte, sodass noch nicht Gesendetes einen Neustart übersteht. Es merkt sich auch, wie weit jede Logdatei gelesen wurde.',
            '<strong>retry_on_failure</strong> versucht es mit einem fehlgeschlagenen Batch standardmäßig bis zu fünf Minuten lang erneut. Danach wird der Batch verworfen.',
        ]],
        ['h2' => 'Was du vor dem Produktiveinsatz ändern solltest'],
        ['ul' => [
            'Richte <code>file_log</code> auf deine eigenen Logdateien. Standardmäßig beginnt er am Ende jeder Datei, ältere Zeilen werden also nicht gesendet.',
            'Lass den OTLP-Receiver nur auf diesem Rechner lauschen, solange ihn keine anderen Hosts erreichen müssen. Öffnest du ihn für jede Adresse, stell eine Firewall davor: Er nimmt Daten ohne Authentifizierung an.',
            'Erwartet dein Backend einen anderen Header als <code>Authorization: Bearer</code>, ändere ihn unter <code>headers</code>.',
        ]],
        ['h2' => 'An Bilis senden'],
        ['p' => 'Bei <a href=":home">Bilis</a> ist der Endpunkt die Adresse deiner Instanz, gefolgt von <code>/api</code>, und der Key ist der API-Key eines Projekts. Bilis nimmt OTLP nur über HTTP an, nicht über gRPC. Deine Dienste können mit dem Collector auf Port 4317 trotzdem gRPC sprechen. Siehe <a href=":shippers">Logs mit einem Collector senden</a>. Für einen einzelnen Linux-Server installiert und konfiguriert der <a href=":agent">Server-Agent</a> einen Collector für dich.'],
    ],

    'faq' => [
        ['q' => 'Was braucht eine minimale Konfiguration für den OpenTelemetry Collector?', 'a' => 'Eine Collector-Konfiguration braucht mindestens einen Receiver, einen Exporter und unter service eine Pipeline, die beide verbindet. Eine Komponente, die definiert, aber in keiner Pipeline aufgeführt ist, tut nichts. Ein Memory Limiter und eine Sending Queue sind optional, aber ohne sie kann dich ein langsames Backend Daten kosten.'],
        ['q' => 'Sollte ich den Batch-Prozessor im OpenTelemetry Collector noch verwenden?', 'a' => 'In einer neuen Konfiguration nicht. OpenTelemetry hat den Batch-Prozessor in Collector 0.167 als veraltet markiert und will ihn entfernen. Bilde die Batches stattdessen im Exporter, mit aktivierter sending_queue und batch. Dann warten die Daten in der Queue des Exporters, die auf der Platte liegen kann, statt im Speicher des Prozessors.'],
        ['q' => 'Wie halte ich einen API-Key aus der Collector-Konfiguration heraus?', 'a' => 'Schreib ${env:NAME} an die Stelle des Werts und setze die Variable in der Umgebung des Collector-Prozesses, zum Beispiel aus einem systemd-EnvironmentFile, das nur root lesen darf, oder aus einem Kubernetes-Secret. Die Datei lässt sich dann ohne den Key einchecken und weitergeben.'],
        ['q' => 'Was ist der Unterschied zwischen den Ports 4317 und 4318?', 'a' => 'Port 4317 ist der Standard für OTLP über gRPC, 4318 der für OTLP über HTTP. Sie sind nicht austauschbar: Ein Exporter, der gRPC mit einem HTTP-Port spricht, scheitert, und umgekehrt genauso. Der OTLP-Receiver des Collectors kann auf beiden gleichzeitig lauschen.'],
        ['q' => 'Was ist der Unterschied zwischen otelcol und otelcol-contrib?', 'a' => 'otelcol ist die Kerndistribution mit wenigen Komponenten. otelcol-contrib enthält zusätzlich Komponenten der Community, darunter die Extension file_storage, mit der diese Konfiguration ihre Queue auf der Platte hält. Meldet ein Collector beim Start einen unbekannten Typ, ist es meist die Kerndistribution.'],
    ],
];
