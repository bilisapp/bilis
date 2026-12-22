---
term: OTLP
title: Was ist OTLP?
description: OTLP ist das OpenTelemetry Protocol, das Übertragungsformat für Logs, Traces und Metriken. Ports, Pfade, Kodierungen und Wiederholregeln, mit echtem Request.
answer: OTLP, das OpenTelemetry Protocol, ist der Standardweg, um Logs, Traces und Metriken von einer Anwendung oder einem Collector an ein Backend zu senden. Es definiert das Nachrichtenschema in Protocol Buffers, zwei Transportwege (gRPC und HTTP) und die Regeln, nach denen ein Batch Telemetrie bestätigt, teilweise abgelehnt oder erneut gesendet wird.
updated: 2026-12-21
related: opentelemetry-logs, span, metric-temporality
resources: /tools/otel-collector-config, /docs/ingestion/endpoints, /docs/ingestion/traces
faq:
    - q: Was ist der Unterschied zwischen den OTLP-Ports 4317 und 4318?
      a: Port 4317 ist der Standard für OTLP über gRPC, Port 4318 der für OTLP über HTTP. Das Schema der Nutzdaten ist auf beiden gleich. Ein Client, der gRPC mit 4318 oder HTTP mit 4317 spricht, bekommt keine funktionierende Verbindung, es sei denn, der Server nimmt beide Transportwege auf einem Port an. Das erlaubt die Spezifikation, verlangt es aber nicht.
    - q: Ist OTLP dasselbe wie OpenTelemetry?
      a: Nein. OpenTelemetry ist das gesamte Projekt mit APIs, SDKs, semantischen Konventionen und dem Collector. OTLP ist nur das Protokoll, mit dem diese Teile Telemetrie übertragen. Ein Programm kann OTLP senden, ohne ein OpenTelemetry-SDK zu verwenden, und ein OpenTelemetry-SDK kann in andere Formate als OTLP exportieren.
    - q: Kann ich OTLP mit curl senden?
      a: Ja, über HTTP mit der JSON-Kodierung. Schick einen POST-Request an den Pfad des Signals, etwa /v1/logs, mit dem Header Content-Type auf application/json und einem Export-Request als Body. Trace- und Span-IDs müssen Hex-Strings sein, und 64-Bit-Ganzzahlen wie Zeitstempel werden als Dezimal-Strings geschrieben.
---

OTLP beantwortet eine Frage: Wie kommt Telemetrie von hier nach dort? Es sagt nicht, was ein Log-Eintrag oder ein Span _bedeutet_. Das ist Aufgabe der Datenmodelle, etwa desjenigen, das unter [OpenTelemetry-Logs](/glossary/opentelemetry-logs) beschrieben ist. OTLP ist der Umschlag und die Zustellregeln.

## Wie ein Export abläuft

Das Protokoll kennt eine einzige Operation, `Export`. Ein Client sendet einen Batch für ein Signal, und der Server beantwortet ihn. Clients können SDKs in einer Anwendung sein oder ein OpenTelemetry Collector, der Daten weiterreicht.

Jeder Batch ist zweifach gruppiert, damit gemeinsame Angaben nur einmal gesendet werden: zuerst nach **Resource** (welcher Dienst oder Host ihn erzeugt hat), dann nach **Scope** (welche Bibliothek ihn aufgezeichnet hat). Das ist ein vollständiger, gültiger Log-Export:

```http
POST /v1/logs HTTP/1.1
Host: collector.example.com:4318
Content-Type: application/json

{
  "resourceLogs": [{
    "resource": {"attributes": [
      {"key": "service.name", "value": {"stringValue": "checkout"}}
    ]},
    "scopeLogs": [{
      "scope": {"name": "checkout.payments"},
      "logRecords": [{
        "timeUnixNano": "1797847200123456789",
        "severityNumber": 17,
        "severityText": "ERROR",
        "body": {"stringValue": "Card declined for order 41902"}
      }]
    }]
  }]
}
```

Der Zeitstempel steht in Nanosekunden und in Anführungszeichen, weil 64-Bit-Ganzzahlen in dieser Kodierung Strings sind. Mit dem [Timestamp-Umrechner](/tools/timestamp-converter) kannst du einen prüfen.

## gRPC oder HTTP

Beide Transportwege tragen dasselbe Protobuf-Schema. Sie unterscheiden sich darin, was dein Netz unterstützen muss.

|                                 | OTLP/gRPC            | OTLP/HTTP                                        |
| ------------------------------- | -------------------- | ------------------------------------------------ |
| Standardport                    | 4317                 | 4318                                             |
| Kodierung                       | Binäres Protobuf     | Binäres Protobuf oder JSON                       |
| Content-Type                    | Der von gRPC         | `application/x-protobuf` oder `application/json` |
| Adressiert über                 | gRPC-Service         | Pfad: `/v1/logs`, `/v1/traces`, `/v1/metrics`    |
| HTTP-Version                    | HTTP/2               | HTTP/1.1 oder HTTP/2                             |
| „Versuch es später noch einmal“ | Status `UNAVAILABLE` | Status 408, 429, 502, 503 oder 504               |

HTTP ist hinter einem gewöhnlichen Reverse Proxy oder Load Balancer meist die einfachere Wahl und lässt sich mit `curl` testen. gRPC passt zu internen Verbindungen zwischen Diensten, die es ohnehin nutzen.

## Was der Statuscode dem Client sagt

Antwortcodes entscheiden, ob Daten überleben. Sie sind hier also wichtiger als in den meisten APIs:

- **200** bedeutet, dass der Batch angenommen wurde. Wurden einzelne Einträge abgelehnt, steht im Body `partialSuccess` mit einer Anzahl, und der Client darf nicht erneut senden.
- **408, 429, 502, 503 und 504** sind wiederholbar. Der Client sollte `Retry-After` beachten oder, wenn dieser Header fehlt, exponentiell längere Pausen einlegen.
- **Jeder andere 4xx oder 5xx** ist endgültig. Der Client darf nicht wiederholen, der Batch wird also verworfen.

Die letzte Regel führt zu stillem Datenverlust: Ein Server, der mit 400 antwortet, weil ein Eintrag fehlerhaft ist, hat den Client angewiesen, auch die guten Einträge wegzuwerfen. Auch `500` steht nicht auf der Liste der wiederholbaren Codes.

## Zwei Kodierungsdetails, an denen Clients scheitern

Das JSON von OTLP ist die Standardabbildung von Protobuf auf JSON, mit Ausnahmen. `traceId` und `spanId` sind Hex, nicht Base64. Enum-Werte sind Ganzzahlen, ein Server-Span hat also `"kind": 2` und nicht `"kind": "SPAN_KIND_SERVER"`. Ein generischer Konverter von Protobuf nach JSON macht in seinen Standardeinstellungen beides falsch.

## So macht es Bilis

Bilis nimmt OTLP nur über HTTP an, als JSON oder binäres Protobuf. Einen gRPC-Endpunkt gibt es nicht, ein gRPC-Client braucht also einen Collector dazwischen. Die Pfade liegen unter `/api`, zum Beispiel `/api/v1/logs`. Fehlerhafte Einträge werden übersprungen und in `partialSuccess` gezählt, und bei einem Speicherfehler lautet die Antwort 503 mit `Retry-After`. Die Details stehen in der [Endpunkt-Referenz](/docs/ingestion/endpoints), und der [Generator für die Collector-Konfiguration](/tools/otel-collector-config) schreibt den Exporter-Block.

## Quellen

- [OTLP specification](https://opentelemetry.io/docs/specs/otlp/), OpenTelemetry (englisch): Transportwege, Ports, Pfade, JSON-Kodierung, Teilerfolg und wiederholbare Codes.
- [OTLP JSON log example](https://raw.githubusercontent.com/open-telemetry/opentelemetry-proto/main/examples/logs.json), Repository opentelemetry-proto (englisch).
