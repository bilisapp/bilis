---
title: Bilis auf sich selbst gerichtet: vier Bugs an einem Nachmittag
description: Bilis speichert dank OpenTelemetry jetzt seine eigenen Traces – und die Bugs, die nur auftauchen, wenn ein Tracing-Backend sich selbst beobachtet.
date: 2026-08-31
author: Samuel Vrablik
updated: 2026-12-21
answer: Bilis ist eine Laravel-Anwendung, die OpenTelemetry-Traces speichert, und schickt ihre eigenen Spans jetzt an sich selbst. Das brachte an einem Nachmittag vier Probleme ans Licht: einen Authorization-Header, den das PHP-SDK nie URL-dekodiert, Protobuf-Exporte, die mit JSON beantwortet wurden, einen Worker-Pool, der sich an synchronen Exporten festfuhr, und eine Anwendung, die als zwei Dienste erschien.
faq:
  - q: Wie füge ich Laravel OpenTelemetry-Tracing ohne PECL-Extension hinzu?
    a: Mit keepsuit/laravel-opentelemetry. Es instrumentiert über Laravels eigene Events und den Container, braucht ext-opentelemetry also nicht, und es erkennt Octane, Horizon und Queue-Worker. Das offizielle Paket open-telemetry/opentelemetry-auto-laravel setzt die Extension dagegen voraus.
  - q: Warum bekommt mein OpenTelemetry-Exporter in PHP trotz richtigem Key einen 401?
    a: Wahrscheinlich liegt es an der Kodierung des Headers. OTEL_EXPORTER_OTLP_HEADERS soll URL-kodiert sein, aber das PHP-SDK hat %20 in unserem Test nicht dekodiert. Der Server erhielt also Bearer%20 und lehnte ab. Sende den Key bei Bilis stattdessen als x-bilis-key, denn dieser Wert enthält kein Leerzeichen.
  - q: Wie verhindere ich, dass ein Tracing-Backend seine eigenen Ingest-Requests aufzeichnet?
    a: Nimm den Pfad, an den der Exporter schreibt, von der Instrumentierung des HTTP-Servers aus. Sonst erzeugt jeder Export Spans, die exportiert werden und weitere Spans erzeugen. Bilis schließt api/v1/traces aus diesem Grund aus, seine übrigen Ingest-Routen und den Health-Check, um Rauschen zu vermeiden.
---

> **Update, 21. Dezember 2026:** In diesem Beitrag steht, dass Metriken bei Bilis
> nicht vorgesehen sind und es nie sein werden. Das hat sich als falsch erwiesen:
> Seit September 2026 speichert Bilis auch [OTLP-Metriken](/docs/ingestion/metrics).
> Seine eigenen Metriken exportiert es standardmäßig weiterhin nicht an sich selbst,
> was jetzt eine Entscheidung ist und keine Einschränkung.

Bilis speichert [Traces](/glossary/distributed-tracing). Bilis ist eine
Laravel-Anwendung. Naheliegend wäre also, dass es seine eigenen Spans an sich selbst
schickt, und bis zu dieser Woche tat es das nicht.

Die Einrichtung dauerte etwa zwanzig Minuten. Der Rest des Nachmittags ging für vier
Probleme drauf, auf die eine normale Laravel-Anwendung nie stoßen würde, weil eine
normale Laravel-Anwendung nicht zugleich das Ding ist, das die Spans empfängt. Zwei
davon entpuppten sich als Bugs in Bilis, die seit Wochen ausgeliefert waren, und eines
legte kurzzeitig die lokale Website lahm.

## Welche Bibliothek

Für Laravel gibt es zwei ernsthafte Möglichkeiten, und die entscheidende Frage ist, ob
du eine PECL-Extension installieren kannst.

Das offizielle `open-telemetry/opentelemetry-auto-laravel` setzt `ext-opentelemetry`
voraus. Auf einem Rechner, den du selbst verwaltest, ist das in Ordnung, in einem
Container ist es unangenehm: Es holt einen Kompilierschritt ins Dockerfile und macht
aus einem PHP-Upgrade einen Rebuild. Es ist derselbe Einwand, der
[eine Protobuf-Bibliothek aus dem Ingest-Pfad herausgehalten hat](/blog/no-protobuf-library).

`keepsuit/laravel-opentelemetry` braucht keine Extension. Es instrumentiert über
Laravels eigene Events und den Container, deckt mehr ab (Livewire, Views,
Konsolenbefehle, eine echte API für manuelle Spans) und – das gibt den eigentlichen
Ausschlag – erkennt Octane, Horizon und Queue-Worker. Davon hängt ab, ob Spans in einem
langlebigen Prozess überhaupt je gesendet werden. Bilis läuft auf Octane/FrankenPHP.
Damit steht die Wahl fest.

## Es ist Opt-out, und Bilis ist Opt-in

Das Erste, was das Paket nach `composer require` tat, war, einen Stacktrace auszugeben.

Dann noch einen. Es wird eingeschaltet ausgeliefert, der Exporter zeigt standardmäßig
auf `localhost:4318`, und der **Metrik**-Exporter steht standardmäßig auf `otlp`. Auf
4318 lauschte nichts, also versuchte es der Meter Provider bei jedem Request dreimal
und beendete sich dann lautstark. Metriken sind bei Bilis ausdrücklich nicht
vorgesehen; es gibt keinen Ort für sie und wird nie einen geben.

Für eine Anwendung, die Leute selbst hosten, ist „standardmäßig eingeschaltet und auf
einen Collector gerichtet, den du wahrscheinlich nicht betreibst“ die falsche Form.
Also ist es umgedreht:

```php
'disabled' => filter_var(
    env(Variables::OTEL_SDK_DISABLED, env(Variables::OTEL_EXPORTER_OTLP_ENDPOINT) === null),
    FILTER_VALIDATE_BOOLEAN
),
```

Kein Endpunkt, kein SDK. Das ist derselbe Vertrag, den der Log-Channel `bilis` schon
hatte – konfiguriert oder untätig, nie halb eingeschaltet und am Meckern. Metriken und
OTLP-Logs stehen beide standardmäßig auf dem Exporter `null`: Logs verlassen die
Anwendung bereits über den Monolog-Channel, und sie doppelt zu exportieren würde jede
Zeile unter zwei Dienstnamen speichern.

## Die Schleife, die du ausschließen musst

Jetzt kommt das Problem, das es nur beim Instrumentieren eines Tracing-Backends gibt.

Der Exporter sendet Spans per POST an `/api/v1/traces`. Dieser POST ist ein eingehender
HTTP-Request wie jeder andere, also zeichnet ihn die Instrumentierung des HTTP-Servers
auf. Das erzeugt Spans. Diese Spans werden exportiert, per POST an `/api/v1/traces`.

Das konvergiert nicht, und es braucht keinen Traffic, um loszulegen – ein einziger
Request genügt als Auslöser. Also ist der Pfad, an den der Exporter schreibt, von der
Instrumentierung ausgenommen, die ihn aufzeichnen würde:

```php
'excluded_paths' => [
    'api/v1/traces',   // recursion
    'api/v1/logs',     // volume
    'api/v1/ingest',
    '*/envelope',
    '*/store',
    'up',              // the healthcheck, forever, whether anyone is using this or not
],
```

Nur bei der ersten Zeile geht es um Korrektheit. Beim Rest geht es darum, dass die
Ingest-Routen der meistgenutzte Pfad des Produkts sind und die Trace-Liste in Kopien
ihrer selbst ertränken würden.

Gut zu wissen: Den Pfad auszuschließen genügt, aber nur, weil die anderen
Instrumentierungen `Tracer::traceStarted()` prüfen, bevor sie aufzeichnen. Die
Instrumentierung von Datenbankabfragen und Cache hängt sich an einen vorhandenen Trace,
statt einen neuen zu beginnen. Würde sie eigene Root-Spans anlegen, hätte es nicht
gereicht, den HTTP-Pfad auszuschließen, denn die Authentifizierung des API-Keys führt
bei diesem Request eine Abfrage aus.

## Bug eins: der Header, der URL-kodiert ist, außer wenn er es nicht ist

Konfiguriert, auf die lokale Instanz gerichtet, und jeder Export kam mit `401` zurück.

`OTEL_EXPORTER_OTLP_HEADERS` ist laut Spezifikation URL-kodiert, weshalb jedes Dokument
der Welt das Bearer-Token als `Authorization=Bearer%20token` schreibt. Der Collector
dekodiert es. Das Go-SDK dekodiert es. Der `MapParser` des PHP-SDKs trennt an `,` und
`=`, entfernt Leerraum und gibt das Ergebnis zurück – nirgends ein `urldecode`. Er
sendet also wörtlich den String `Bearer%20bilis_...`, der kein Bearer-Token ist, und
der Fehler sieht aus wie ein falscher Key.

Die Dokumentation von Bilis selbst riet den Leuten, es so zu schreiben.

Die Lösung ist nicht, die Ausnahme zu dokumentieren. Sie besteht darin, gar kein
kodiertes Zeichen mehr zu brauchen: Bilis nimmt den Key in `X-Bilis-Key` ebenso an wie
in `Authorization`, und dieser Wert enthält kein Leerzeichen.

```bash
OTEL_EXPORTER_OTLP_HEADERS=x-bilis-key=bilis_your_key_here
```

Richtig in jedem SDK, mit oder ohne URL-Dekodierung, mit oder ohne Anführungszeichen.

## Bug zwei: Protobuf mit JSON beantworten

Autorisiert, und jetzt schrieb jeder Export `Error occurred during parsing:
Unexpected wire type.` ins Log.

Die Spans waren in ClickHouse. Der Insert war in Ordnung. Falsch war die _Antwort_:
OTLP/HTTP ist symmetrisch, und ein Protobuf-Export muss mit einer
`ExportTraceServiceResponse` in Protobuf beantwortet werden. Bilis beantwortete jeden
Export mit JSON, egal, was ankam. Clients parsten `{}` als Protobuf-Nachricht und
meldeten nach jedem erfolgreichen Batch einen Fehler im Übertragungsformat.

Das war seit Wochen ausgeliefert, und nichts hat es bemerkt, weil es von der
Serverseite aus unsichtbar ist. Bilis speicherte die Daten, antwortete mit 200 und
schrieb nichts ins Log. Die Beschwerde steht nur im Log des Clients – du findest sie
also nur, wenn du auch der Client bist.

Die Behebung brauchte einen Encoder, was schlimmer klingt, als es ist. Das Schema der
Antwort ist zwei Felder breit, und die _Nummern_ der Felder sind bei beiden Signalen gleich:

```
ExportTraceServiceResponse { partial_success = 1 }
ExportTracePartialSuccess  { rejected_spans = 1 (int64), error_message = 2 (string) }
```

Hundert Zeilen, von Hand geschrieben, passend zum Decoder, den es schon gab. Ein Detail
ist es wert, behalten zu werden: Ein vollständiger Erfolg sind **null Byte**. Proto3
lässt Felder mit ihrem Standardwert weg, eine Antwort ohne Teilerfolg ist also die
leere Nachricht. Das ist die Form auf der Leitung und keine Abkürzung – der Collector
sendet es genauso.

## Bug drei, gewissermaßen: der 502, den ich verursacht habe

Dann begann die lokale Website, mit 502 zu antworten, und das nginx-Log war voller
abgelehnter Verbindungen zum PHP-Socket.

Nichts war abgestürzt. Der Worker-Pool steckte in einem Deadlock, und der Grund
verdient eine klare Formulierung, weil er alle betrifft, die Telemetrie aus PHP an
etwas auf demselben Host exportieren:

> Der Export läuft synchron am Ende eines Requests und geht per POST an einen
> Endpunkt, den derselbe Worker-Pool bedient. Ein Request kann seinen Worker also erst
> freigeben, wenn ein _zweiter_ Worker den Export beantwortet hat. Jeder Request
> mit Trace belegt zwei.

Nimm eine Trace-Liste dazu, die alle fünf Sekunden pollt, einen kleinen FPM-Pool und
einen langsamen Export, und die Worker verbringen ihre Zeit damit, aufeinander zu
warten. Mit den Standardwerten des Pakets – 10 Sekunden Timeout, 3 Wiederholungen –
kann ein einziges ausgefallenes Ziel einen Worker dreißig Sekunden lang festhalten. Das
Symptom ist ein 502 bei einer Anwendung, die keinen Bug hat.

Die Standardwerte sind jetzt drei Sekunden und eine Wiederholung. Dieselbe Abwägung
trifft `BilisHandler` schon bei Logs: Dort beträgt der Timeout zwei Sekunden, und ein
Batch, der sich nicht zustellen lässt, wird verworfen, statt sich hinter dem Request
anzustellen. Telemetrie ist nie die Latenz eines Nutzers wert. Wenn du einen Collector
davorsetzen kannst, tu es – dann ist die Strecke, die schnell sein muss, eine lokale.

## Bug vier: eine Anwendung, zwei Dienste

Alles funktionierte. Die Oberfläche zeigte zwei Dienste: `Bilis` mit den Logs und
`bilis` mit den Spans, getrennt gefiltert, durch nichts verbunden.

Der Log-Channel fiel auf `APP_NAME` zurück, das SDK nutzte `OTEL_SERVICE_NAME`. Eine
Zeile in `config/logging.php` – `'service' => env('OTEL_SERVICE_NAME')` –, und beide
Signale benennen dasselbe, wobei der Rückfall auf den App-Namen für eine Installation
erhalten bleibt, die Logs und keine Traces sendet.

## Der Teil, der schon stimmte

Eine Logzeile mit ihrem Span zu verknüpfen brauchte nichts Neues, weil der Shipper
bereits dafür gebaut war: `BilisHandler` hebt `trace_id` und `span_id` aus dem `extra`
von Monolog in die Felder auf oberster Ebene, die der Ingest-Endpunkt liest.

Das Paket kann eine Trace-ID in den Log-Kontext einfügen, teilt aber nur die Trace-ID,
und zwar über `Log::shareContext()`, das global gilt und den Span überlebt. Die
Dokumentation von Bilis beschrieb bereits die bessere Variante – einen
Monolog-Prozessor, der beide IDs von dem Span übernimmt, der beim Schreiben der Zeile
aktiv war, abgesichert durch `isValid()`, damit Zeilen außerhalb eines Spans gar nichts
bekommen statt einer ID aus lauter Nullen, die sie mit jeder anderen solchen Zeile
verbinden würde.

Diese Klasse gab es nur in der Dokumentation. Jetzt ist sie
`App\Logging\AddTraceContext`, eingehängt in den Channel `bilis`, und Dokumentation und
Anwendung teilen sich eine Implementierung.

## Noch eine Falle

`ConsoleInstrumentation` ist standardmäßig eingeschaltet, und ihre Liste `commands` ist
leer. Die Liste ist eine **Whitelist**. Eingeschaltet mit leerer Liste zeichnet sie nichts
auf, was genauso aussieht wie eine kaputte Instrumentierung. Bilis nennt die Befehle, bei
denen sich eine Regression als Zeitplan zeigt, der still und leise ins Hintertreffen
gerät, und nicht als Fehler: `autofix:scan`, `autofix:verify` und die beiden
ClickHouse-Befehle.

## Was das eigentlich wert war

Die Wahl der Bibliothek dauerte zehn Minuten und stand nie wirklich infrage. Alles
danach hatte denselben Ursprung: Bilis hatte Telemetrie richtig empfangen und falsch
beantwortet, und noch so viele Tests der Empfangsseite hätten das nicht gezeigt, weil
die Empfangsseite in Ordnung war.

Zwei Bugs im Antwortpfad, ein gefährlicher Standardwert und ein Fehler in der
Dokumentation, der jeden PHP-Nutzer eine Stunde an einem `401` gekostet hätte – alle
gefunden, weil wir die ersten Nutzer der Sache waren.
