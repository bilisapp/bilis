---
term: Metrik-Temporalität
title: Was ist Metrik-Temporalität (Temporality)?
description: Die Temporalität einer Metrik sagt, ob ein Zähler die laufende Summe meldet oder nur die Änderung seit dem letzten Export. Kumulativ und Delta im Vergleich.
answer: Die Metrik-Temporalität (englisch metric temporality) beschreibt, wie ein Zähler oder Histogramm seine Werte über die Zeit meldet. Kumulative Temporalität sendet die laufende Summe seit einem festen Start, jeder Punkt enthält also alles davor. Delta-Temporalität sendet nur, was seit dem vorigen Export hinzugekommen ist. Wer das eine als das andere liest, erhält falsche Raten.
updated: 2026-12-21
related: metric-cardinality, otlp, percentile-latency
resources: /docs/ingestion/metrics, /tools/otel-collector-config
faq:
    - q: Sollte ich kumulative oder Delta-Temporalität verwenden?
      a: Nimm, was dein Backend erwartet, und kumulativ, wenn es beides annimmt. Das ist der Standard im OTLP-Exporter von OpenTelemetry, es passt zu Prometheus, und es erholt sich von einem verlorenen Export, ohne die Summe zu verlieren. Wähle Delta, wenn das Backend es verlangt oder wenn der Zustand für viele Zeitreihen in der Anwendung zu viel Speicher belegt.
    - q: Wie ändere ich die Metrik-Temporalität in OpenTelemetry?
      a: Setze die Umgebungsvariable OTEL_EXPORTER_OTLP_METRICS_TEMPORALITY_PREFERENCE vor dem Start der Anwendung auf cumulative, delta oder lowmemory. Der Standardwert ist cumulative. Auch mit delta bleiben Up-Down-Counter kumulativ, weil normalerweise ihr aktueller Stand gefragt ist. In den meisten SDKs lässt sich die Einstellung auch im Code am Exporter setzen.
    - q: Haben Gauges eine Temporalität?
      a: Nein. Eine Gauge meldet einen aktuellen Wert, etwa eine Temperatur oder die Länge einer Queue, und summiert nichts auf. Es gibt also keine laufende Summe oder Änderung, zwischen denen man wählen könnte. In OpenTelemetry gilt Temporalität für Sums, Histogramme und exponentielle Histogramme.
---

Angenommen, ein Dienst bearbeitet in der ersten Minute 5 Requests, dann 3, dann keinen, dann 7. Er startet neu und bearbeitet 2 weitere. Beide Spalten rechts beschreiben genau das:

| Minute                  | Bearbeitete Requests | Kumulativer Wert | Delta-Wert |
| ----------------------- | -------------------- | ---------------- | ---------- |
| 1                       | 5                    | 5                | 5          |
| 2                       | 3                    | 8                | 3          |
| 3                       | 0                    | 8                | 0          |
| 4                       | 7                    | 15               | 7          |
| 5 (nach einem Neustart) | 2                    | 2                | 2          |

Um aus kumulativen Daten eine Rate zu erhalten, subtrahierst du benachbarte Punkte: 15 − 8 = 7 Requests in Minute 4, also rund 0,117 pro Sekunde. Bei Delta-Daten ist die Subtraktion schon erledigt, und du teilst durch das Intervall.

## Wenn man es falsch liest

Behandelt ein Tool die kumulative Spalte als Deltas und addiert sie über die ersten vier Minuten, meldet es 5 + 8 + 8 + 15 = 36 Requests statt 15. Umgekehrt ergibt das Subtrahieren benachbarter Delta-Punkte Unsinn, negative Raten inbegriffen. Ein Diagramm, das immer weiter steigt oder viel zu hoch liegt, ist oft ein Zeichen für verwechselte Temporalität.

## Neustarts

Minute 5 zeigt den schwierigen Teil kumulativer Daten. Die Summe ist von 15 auf 2 gefallen, und eine einfache Subtraktion ergibt −13. Die richtige Lesart: Der Zähler wurde zurückgesetzt, und seither sind 2 Requests eingegangen.

OpenTelemetry macht das mit zwei Zeitstempeln an jedem Punkt ausdrücklich:

```json
{
    "name": "http.server.requests",
    "sum": {
        "aggregationTemporality": 2,
        "isMonotonic": true,
        "dataPoints": [
            {
                "startTimeUnixNano": "1797847200000000000",
                "timeUnixNano": "1797847440000000000",
                "asInt": "15"
            }
        ]
    }
}
```

`aggregationTemporality` ist `1` für Delta und `2` für kumulativ. In einer kumulativen Zeitreihe bleibt die Startzeit an jedem Punkt gleich, bis der Zähler zurückgesetzt wird. In einer Delta-Zeitreihe rückt sie vor, und jeder Punkt beginnt dort, wo der vorige geendet hat.

## Kumulativ und Delta im Vergleich

|                           | Kumulativ                                      | Delta                                         |
| ------------------------- | ---------------------------------------------- | --------------------------------------------- |
| Jeder Punkt enthält       | Die Summe seit dem Start                       | Die Änderung seit dem letzten Export          |
| Ein Export geht verloren  | Der nächste Punkt hat trotzdem die volle Summe | Die Anzahl dieses Intervalls ist weg          |
| Neustart des Prozesses    | Muss als Zurücksetzen erkannt werden           | Nichts zu erkennen                            |
| Speicher in der Anwendung | Merkt sich jede Zeitreihe, die sie gesehen hat | Kann eine Zeitreihe nach dem Export vergessen |
| Über die Zeit addieren    | Zuerst subtrahieren                            | Die Punkte addieren                           |
| Bekanntes Beispiel        | Prometheus                                     | StatsD                                        |

Die zweite Zeile verdient ein Beispiel. Geht der Export für Minute 2 verloren, lauten die kumulativen Werte 5, dann 8, dann 15: Die Summe ist weiterhin 15, nur das Detail innerhalb der Lücke fehlt. Die Delta-Werte lauten 5, 0, 7, zusammen 12. Drei Requests sind spurlos verschwunden.

Die Speicherzeile ist das Argument für Delta. Eine Anwendung mit vielen Label-Kombinationen muss sich alle merken, um Summen zu melden. Der Aufwand folgt also der [Metrik-Kardinalität](/glossary/metric-cardinality).

## Zwischen beiden umrechnen

Von kumulativ nach Delta braucht man den vorigen Punkt jeder Zeitreihe. Von Delta nach kumulativ braucht man eine laufende Summe, und alle Punkte einer Zeitreihe müssen beim selben Prozess ankommen, und zwar in der richtigen Reihenfolge. Das macht es hinter einem Load Balancer mit mehreren Collectors umständlich. Gleich im SDK die richtige Einstellung zu wählen ist einfacher, als später umzurechnen.

## So macht es Bilis

Bilis nimmt beides an und speichert die Punkte, wie sie eintreffen. Zeichnet es einen Zähler, rechnet es kumulative Daten je Zeitreihe in eine Rate um, wertet einen niedrigeren Wert oder eine geänderte Startzeit als Zurücksetzen und liest Delta-Daten direkt. Du kannst den Standardwert des SDKs so lassen. Der [Leitfaden zu Metriken](/docs/ingestion/metrics) zeigt die Einrichtung für jede Sprache.

## Quellen

- [Metrics data model](https://opentelemetry.io/docs/specs/otel/metrics/data-model/), OpenTelemetry-Spezifikation (englisch): Temporalität, Zurücksetzen und Lücken, Umrechnung von Delta nach kumulativ.
- [OTLP metrics exporter](https://opentelemetry.io/docs/specs/otel/metrics/sdk_exporters/otlp/), OpenTelemetry-Spezifikation (englisch): der Standardwert und die Umgebungsvariable.
- [metrics.proto](https://raw.githubusercontent.com/open-telemetry/opentelemetry-proto/main/opentelemetry/proto/metrics/v1/metrics.proto), Repository opentelemetry-proto (englisch): Enum-Werte.
