---
term: OpenTelemetry-Logs
title: Was sind OpenTelemetry-Logs?
description: OpenTelemetry-Logs sind Log-Einträge in einem gemeinsamen Datenmodell. Die Felder, wie vorhandene Logger dazu passen und was anders ist als bei einer Logzeile.
answer: OpenTelemetry-Logs sind Log-Einträge nach dem Log-Datenmodell von OpenTelemetry, einem festen Satz von Feldern, darunter Zeitstempel, Severity-Nummer, Body, Attribute, Resource und Trace-Kontext. Vorhandene Logging-Bibliotheken funktionieren weiter. Eine Bridge oder ein Collector bildet ihre Ausgabe auf das Modell ab, sodass die Logs aller Dienste dieselbe Form haben.
updated: 2026-12-21
related: structured-logging, otlp, distributed-tracing
resources: /tools/log-levels, /docs/ingestion/severity, /docs/ingestion/shippers
faq:
    - q: Muss ich meine Logging-Bibliothek ersetzen, um OpenTelemetry-Logs zu nutzen?
      a: Nein. OpenTelemetry wurde für die Zusammenarbeit mit vorhandenen Logging-Bibliotheken entworfen. Du fügst einen Log-Appender hinzu, auch Bridge genannt, der jeden Aufruf deines bisherigen Loggers in einen OpenTelemetry-Log-Eintrag umwandelt. Oder du schreibst weiter Dateien und lässt sie vom OpenTelemetry Collector lesen, parsen und abbilden.
    - q: Was ist der Unterschied zwischen Timestamp und ObservedTimestamp?
      a: Timestamp ist der Zeitpunkt, zu dem das Ereignis passiert ist, gemessen von der Uhr an der Quelle, und optional. ObservedTimestamp ist der Zeitpunkt, zu dem das Sammelsystem das Ereignis zuerst gesehen hat. Bei einem Log, das eine Stunde verspätet aus einer Datei gelesen wird, unterscheiden sich die beiden um eine Stunde. Software, die nur einen unterstützt, sollte Timestamp verwenden und auf ObservedTimestamp zurückfallen.
    - q: Wie sind OpenTelemetry-Logs mit Traces verknüpft?
      a: Jeder Log-Eintrag hat die optionalen Felder TraceId, SpanId und TraceFlags. Wird eine Zeile geschrieben, während ein Span aktiv ist, kann das SDK oder die Logging-Bridge sie ausfüllen. Ein Backend kann dann alle Logzeilen eines Requests zeigen oder von einer Fehlerzeile zu dem Trace springen, zu dem sie gehört.
---

OpenTelemetry ist bei Logs einen anderen Weg gegangen als bei Traces und Metriken. Für die hat es neue APIs entworfen. Bei Logs hat es akzeptiert, dass jede Sprache schon Logger hat, die auch benutzt werden, und statt des Loggers den **Eintrag** standardisiert.

Um diesen Eintrag geht es auf dieser Seite. Wie Einträge durchs Netz reisen, ist ein eigenes Thema und steht unter [OTLP](/glossary/otlp).

## Die Felder eines Log-Eintrags

| Feld                              | Was es enthält                                    | Beispiel                       |
| --------------------------------- | ------------------------------------------------- | ------------------------------ |
| `Timestamp`                       | Wann das Ereignis passiert ist, an der Quelle     | `2026-12-21T10:00:00.123Z`     |
| `ObservedTimestamp`               | Wann das Sammelsystem es gesehen hat              | `2026-12-21T10:00:02.480Z`     |
| `SeverityNumber`                  | Der Schweregrad als Zahl, 1 bis 24                | `17`                           |
| `SeverityText`                    | Das Level, wie die Quelle es geschrieben hat      | `ERROR`                        |
| `Body`                            | Die Meldung, als Text oder strukturierte Daten    | `Card declined`                |
| `Attributes`                      | Fakten zu diesem einen Ereignis                   | `order.id = 41902`             |
| `Resource`                        | Was es erzeugt hat, bei jedem Eintrag gleich      | `service.name = checkout`      |
| `InstrumentationScope`            | Der Logger oder die Bibliothek, von der es stammt | `checkout.payments`            |
| `TraceId`, `SpanId`, `TraceFlags` | Der Request, in dem es passiert ist               | `4bf92f35…`, `00f067aa…`, `01` |
| `EventName`                       | Die Klasse des Ereignisses, falls es eine hat     | `payment.declined`             |

Zwei Unterscheidungen leisten die meiste Arbeit. **Resource und Attribute** trennen, wer spricht, von dem, was passiert ist: Der Hostname gehört zur Resource, die Bestellnummer zu den Attributen. **Severity-Nummer und Severity-Text** trennen das Vergleichen vom Anzeigen. `CRITICAL` in Python und `FATAL` in Log4j sind verschiedene Wörter, und dank einer Zahl kann ein Filter sie einheitlich behandeln. Die [Tabelle der Log-Level](/tools/log-levels) führt die Zuordnungen auf.

## Vom Logger-Aufruf zum Eintrag

Nimm einen gewöhnlichen Aufruf in Python:

```python
logger.error("Card declined", extra={"order.id": "41902"})
```

Ist ein Logging-Handler von OpenTelemetry installiert und ein Span aktiv, erzeugt derselbe Aufruf einen Eintrag wie diesen, hier in der JSON-Form, die beim Export verwendet wird:

```json
{
    "timeUnixNano": "1797847200123000000",
    "observedTimeUnixNano": "1797847200123000000",
    "severityNumber": 17,
    "severityText": "ERROR",
    "body": { "stringValue": "Card declined" },
    "attributes": [{ "key": "order.id", "value": { "stringValue": "41902" } }],
    "traceId": "4bf92f3577b34da6a3ce929d0e0e4736",
    "spanId": "00f067aa0ba902b7",
    "flags": 1
}
```

Niemand hat die Trace-ID übergeben. Sie kam aus dem aktiven Kontext, und das ist der größte praktische Gewinn gegenüber einer einfachen Logzeile: Der Eintrag weiß schon, zu welchem Request er gehört.

## Drei Wege dorthin

1. **Den Logger anbinden.** Ein Log-Appender in der Anwendung gibt Einträge direkt aus. Keine Dateien, kein Parsen, und der Trace-Kontext ist dabei.
2. **Dateien oder stdout lesen.** Der filelog-Receiver des Collectors verfolgt und parst sie. Die Anwendung ändert sich kaum, aber das Parsen setzt ein klar definiertes Format voraus.
3. **Die Logs API aufrufen.** Nützlich, um benannte Events auszugeben, wenn die Logging-Bibliothek keine strukturierten Daten transportieren kann.

Der erste Weg liefert die besten Einträge. Der zweite ist die realistische Wahl für Software, die du nicht selbst in der Hand hast, etwa eine Datenbank oder einen Proxy.

## So macht es Bilis

Bilis speichert Logs in einer Tabelle, deren Spalten dem ClickHouse-Exporter des OpenTelemetry Collectors folgen: Severity-Nummer und -Text, Body, Attribute, Resource, Scope und Trace-Kontext. Es behält eine Zeit pro Eintrag, zuerst `Timestamp` und nur bei dessen Fehlen `ObservedTimestamp`. Logs, die nicht aus OpenTelemetry kommen, werden auf dieselben Spalten abgebildet, beschrieben unter [Severity](/docs/ingestion/severity) und [Shipper](/docs/ingestion/shippers).

## Quellen

- [Logs data model](https://opentelemetry.io/docs/specs/otel/logs/data-model/), OpenTelemetry-Spezifikation (englisch): Felder, Severity-Bereiche, Rückfall beim Zeitstempel.
- [OpenTelemetry logging](https://opentelemetry.io/docs/specs/otel/logs/), OpenTelemetry-Spezifikation (englisch): Entwurfsansatz, Bridges und Sammeln aus Dateien.
- [Logs API](https://opentelemetry.io/docs/specs/otel/logs/api/), OpenTelemetry-Spezifikation (englisch).
