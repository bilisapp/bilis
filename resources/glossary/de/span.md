---
term: Span
title: Was ist ein Span im Tracing?
description: Ein Span ist eine zeitlich gemessene Operation innerhalb eines Traces. Felder, die fünf Span-Arten, Status, Events und Links, erklärt an einem echten OTLP-Span.
answer: Ein Span ist die Aufzeichnung einer einzelnen Operation innerhalb eines Traces, etwa eines HTTP-Requests, einer Datenbankabfrage oder eines Funktionsaufrufs. Er hat einen Namen, eine Start- und eine Endzeit, eine eigene ID, die ID des Traces, zu dem er gehört, und, sofern er nicht die Wurzel ist, die ID seines übergeordneten Spans.
updated: 2026-12-21
related: distributed-tracing, otlp, percentile-latency
resources: /tools/traceparent, /tools/timestamp-converter, /docs/ingestion/traces
faq:
    - q: Was ist der Unterschied zwischen einem Span und einem Trace?
      a: Ein Span ist eine Operation, ein Trace ist die Menge der Spans mit derselben Trace-ID. Der Trace selbst hat in OpenTelemetry keinen eigenen Datensatz. Es gibt ihn, weil seine Spans dieselbe 16 Byte lange Trace-ID tragen, und seine Form entsteht dadurch, dass jeder Span seinen übergeordneten Span nennt.
    - q: Was ist ein Root-Span?
      a: Ein Root-Span ist ein Span ohne übergeordneten Span und markiert damit, wo der Trace begonnen hat. Typischerweise ist es der eingehende Request am ersten instrumentierten Dienst oder der Start eines Hintergrundjobs. Seine Dauer liegt oft nahe an der Gesamtzeit des Traces, asynchrone Arbeit kann aber nach dem Ende des Root-Spans weiterlaufen.
    - q: Wie viele Attribute sollte ein Span haben?
      a: Nimm die Fakten auf, nach denen du bei einer Untersuchung filtern oder gruppieren würdest, etwa Route, Statuscode, Kundenstufe oder Queue-Name. Werte mit hoher Kardinalität wie Bestell-IDs sind an Spans in Ordnung, anders als an Metriken. Vermeide Geheimnisse, personenbezogene Daten und ganze Request-Bodys. SDKs können die Zahl der Attribute auch begrenzen und überzählige verwerfen.
---

Wenn [Distributed Tracing](/glossary/distributed-tracing) die Methode ist, dann ist der Span das Material, aus dem sie besteht. Auf dieser Seite geht es um den Datensatz selbst: was darin steht und welche Felder oft falsch verwendet werden.

## Ein Span, wie er gesendet wird

Das ist eine Datenbankabfrage in der JSON-Kodierung von [OTLP](/glossary/otlp):

```json
{
    "traceId": "4bf92f3577b34da6a3ce929d0e0e4736",
    "spanId": "00f067aa0ba902b7",
    "parentSpanId": "b9c7c989f97918e1",
    "name": "INSERT orders",
    "kind": 3,
    "startTimeUnixNano": "1797847200120000000",
    "endTimeUnixNano": "1797847200142000000",
    "attributes": [
        { "key": "db.system.name", "value": { "stringValue": "postgresql" } }
    ],
    "status": { "code": 0 }
}
```

Ein Span speichert keine Dauer. Du erhältst sie durch Subtraktion: hier 142 − 120 = 22 ms. Die Trace-ID ist 16 Byte lang und wird als 32 Hex-Zeichen geschrieben, die Span-ID ist 8 Byte lang und wird als 16 geschrieben. Keine von beiden darf nur aus Nullen bestehen.

## Art des Spans (Span Kind)

Die Art sagt, welche Seite eines Aufrufs der Span beschreibt. Damit kann ein Backend die Zeit, die ein Aufrufer gewartet hat, von der Zeit unterscheiden, die der Server gearbeitet hat.

| Art      | OTLP-Wert | Richtung  | Stil                | Beispiel                         |
| -------- | --------- | --------- | ------------------- | -------------------------------- |
| Internal | 1         | Keine     | Im Prozess          | Ein Template rendern             |
| Server   | 2         | Eingehend | Anfrage und Antwort | `POST /checkout` bearbeiten      |
| Client   | 3         | Ausgehend | Anfrage und Antwort | Eine Datenbank oder API aufrufen |
| Producer | 4         | Ausgehend | Zeitversetzt        | Einen Job einstellen             |
| Consumer | 5         | Eingehend | Zeitversetzt        | Diesen Job verarbeiten           |

Ein HTTP-Aufruf zwischen zwei instrumentierten Diensten erzeugt deshalb zwei Spans: einen Client-Span beim Aufrufer und einen Server-Span, sein Kind, beim aufgerufenen Dienst. Hat der Client-Span 120 ms gedauert und der Server-Span 90 ms, sind die übrigen 30 ms außerhalb des Server-Handlers vergangen, etwa im Netz oder in einer Warteschlange.

## Status

Der Status hat drei Werte, und meist willst du den Standardwert.

- **Unset** ist der Standardwert und bedeutet, dass kein Fehler aufgezeichnet wurde.
- **Error** bedeutet, dass die Operation fehlgeschlagen ist. Eine kurze Beschreibung kann dabeistehen.
- **Ok** ist die ausdrückliche Aussage eines Entwicklers, dass die Operation erfolgreich war, und überschreibt einen Fehlerstatus.

Ein häufiger Fehler ist, `Ok` an jedem Span zu setzen, der keine Exception geworfen hat. Das bringt nichts und verhindert, dass später noch etwas den Span als fehlgeschlagen markiert.

## Attribute, Events und Links

- **Attribute** sind Schlüssel-Wert-Paare, die die ganze Operation beschreiben, etwa die Route oder den Tabellennamen.
- **Events** sind Zeitpunkte innerhalb des Spans. Aufgezeichnete Exceptions sind das bekannteste Beispiel.
- **Links** verbinden einen Span mit Spans, die ihm nicht übergeordnet sind, oft in anderen Traces. Ein Batch-Job, der 50 Nachrichten verarbeitet, hat höchstens einen übergeordneten Span, kann aber auf alle 50 Absender verweisen.

## Was einen Span verdient

Leg einen Span für Arbeit an, die langsam sein oder für sich allein fehlschlagen kann: Netzwerkaufrufe, Abfragen, Jobs und aufwendige Berechnungen. Ein Span um jede Funktion macht den Trace schwerer lesbar und teurer zu speichern. Die automatische Instrumentierung deckt die Netzwerkaufrufe meist ab, es bleiben also nur ein paar fachliche Operationen, die du von Hand ergänzt.

## So macht es Bilis

Bilis speichert eine Zeile pro Span, samt Events und Links. Ein Span mit ungültiger Trace- oder Span-ID wird abgelehnt und in der Antwort mitgezählt, weil er nie wieder zu finden wäre. Ein Span ohne übergeordneten Span gilt als Wurzel und gibt dem Trace seinen Namen in der Liste. Der [Leitfaden zu Traces](/docs/ingestion/traces) enthält einen `curl`-Befehl, der einen von Hand sendet.

## Quellen

- [Tracing API](https://opentelemetry.io/docs/specs/otel/trace/api/), OpenTelemetry-Spezifikation (englisch): Span-Felder, Größe der IDs, Span-Arten, Statusregeln und Links.
- [Traces](https://opentelemetry.io/docs/concepts/signals/traces/), OpenTelemetry-Dokumentation (englisch): Root-Spans, Events und Links.
- [OTLP specification](https://opentelemetry.io/docs/specs/otlp/), OpenTelemetry (englisch): JSON-Kodierung von IDs und Enums.
- [trace.proto](https://github.com/open-telemetry/opentelemetry-proto/blob/main/opentelemetry/proto/trace/v1/trace.proto), Repository opentelemetry-proto (englisch): Zahlenwerte der Span-Arten.
