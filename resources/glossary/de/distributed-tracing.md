---
term: Distributed Tracing
title: Was ist Distributed Tracing?
description: Distributed Tracing verfolgt einen Request durch alle Dienste, die er berührt. Wie Kontextweitergabe und Sampling funktionieren, mit Wasserfall-Beispiel.
answer: Distributed Tracing (verteiltes Tracing) ist eine Methode, einen einzelnen Request auf seinem Weg durch mehrere Dienste zu verfolgen. Jeder Dienst zeichnet zeitlich gemessene Operationen auf und gibt eine gemeinsame Trace-ID an den nächsten weiter. Ein Tracing-Backend fügt diese Aufzeichnungen zu einer Zeitachse zusammen, die zeigt, welcher Dienst langsam war, welcher fehlgeschlagen ist und wodurch.
updated: 2026-12-21
related: span, opentelemetry-logs, percentile-latency
resources: /tools/traceparent, /docs/ingestion/traces
faq:
    - q: Was ist der Unterschied zwischen Distributed Tracing und Logging?
      a: Logs halten einzelne Ereignisse fest, jedes für sich geschrieben. Distributed Tracing hält Operationen mit Anfang, Ende und übergeordneter Operation fest, alle über eine Trace-ID an einen Request gebunden. Tracing zeigt Struktur und zeitlichen Ablauf eines Requests, Logs erklären, was in einem bestimmten Moment passiert ist. Die Trace-ID in jeder Logzeile verbindet beides.
    - q: Brauche ich Microservices, um von Distributed Tracing zu profitieren?
      a: Nein. Schon eine einzelne Anwendung, die eine Datenbank, einen Cache und eine externe API aufruft, hat genug bewegliche Teile. Ein Trace zeigt, wie viel eines langsamen Requests auf jeden Aufruf entfiel, und macht Muster wie eine Abfrage, die in einer Schleife wiederholt wird, leicht erkennbar. Mit jedem weiteren Dienst wird Tracing nützlicher.
    - q: Warum fehlen in manchen meiner Traces Dienste?
      a: Meist ist die Kontextweitergabe unterbrochen. Leitet ein Dienst, ein Proxy oder eine Queue den traceparent-Header nicht weiter, beginnt der nächste Dienst einen neuen Trace. Andere Ursachen sind ein Dienst ohne Instrumentierung, Dienste mit unterschiedlichen Sampling-Entscheidungen und ein Exporter, der scheitert, bevor der Prozess endet.
---

Ein Stacktrace zeigt, wie ein Prozess zu einem Fehler gekommen ist. Distributed Tracing leistet dasselbe für einen Request, der Prozesse, Rechner und Queues durchquert, bei dem also kein einzelner Prozess die ganze Geschichte kennt.

Die Einheit, die es aufzeichnet, ist der [Span](/glossary/span), eine zeitlich gemessene Operation. Was ein Span enthält, steht auf jener Seite. Hier geht es darum, wie getrennte Dienste am Ende denselben Request beschreiben und was du aus dem Ergebnis ablesen kannst.

## Einen Trace lesen

Das ist ein Checkout-Request, der 840 ms gedauert hat, als Wasserfall gezeichnet:

```text
gateway    POST /checkout          |████████████████████████████| 840 ms
checkout     create order           |███████████████████████████| 810 ms
postgres       INSERT orders        |█|                            22 ms
payments       charge card            |████████████████████████|  730 ms
bank API         POST /authorize      |███████████████████████|   702 ms
```

Der Aufrufer hat 840 ms gewartet, und 702 ms davon, rund 84 %, vergingen mit dem Warten auf die API der Bank. Keine Arbeit an der Datenbankabfrage hätte geholfen: Sie ganz zu entfernen spart 22 ms. Die durchschnittliche Latenz pro Dienst hätte dir das nicht verraten, weil jeder Dienst oberhalb des Bankaufrufs ebenfalls langsam aussieht.

## Wie sich Dienste einen Trace teilen

Die Verbindung entsteht durch **Kontextweitergabe** (Context Propagation). Ruft das Gateway den Checkout auf, schickt es seine Trace-ID und seine eigene Span-ID mit dem Request mit. Der Checkout übernimmt die Trace-ID und trägt den Span des Gateways als übergeordneten Span seines eigenen ein.

Über HTTP ist der standardmäßige Träger der W3C-Header `traceparent`. Der [Traceparent-Decoder](/tools/traceparent) erklärt ihn Feld für Feld. Dieselben Werte müssen auch durch Message Queues und Hintergrundjobs reisen, meist als Metadaten der Nachricht. Alles, was sie fallen lässt, zerlegt den Trace in zwei.

## Sampling

Jeden Request aufzuzeichnen kann mehr kosten, als es wert ist. Viele Systeme behalten deshalb nur einen Teil. Googles Dapper-Paper berichtet, dass ein Trace von 1.024 für Dienste mit hohem Volumen noch ausreichend Daten lieferte und dass Dienste mit wenig Traffic bei dieser Rate wichtige Ereignisse verpassen konnten.

|                                 | Head Sampling                               | Tail Sampling                                             |
| ------------------------------- | ------------------------------------------- | --------------------------------------------------------- |
| Wann es entscheidet             | So früh wie möglich, meist beim ersten Span | Nachdem die meisten oder alle Spans eingetroffen sind     |
| Kann jeden Fehler behalten      | Nein, das Ergebnis steht noch nicht fest    | Ja                                                        |
| Kann langsame Requests behalten | Nein                                        | Ja                                                        |
| Benötigter Zustand              | Keiner                                      | Muss Spans bis zur Entscheidung vorhalten                 |
| Gute Wahl für                   | Einfache, vorhersehbare Kosten              | Niedrige Fehlerquoten, bei denen dir nichts entgehen darf |

Beim Head Sampling reist die Entscheidung ebenfalls im Header mit, damit nachgelagerte Dienste dieselben Traces behalten oder verwerfen. Würde jeder Dienst für sich entscheiden, wären die meisten behaltenen Traces unvollständig.

## Was Tracing nicht leistet

Ein Trace erklärt einen Request. Er sagt dir nicht, wie viele Nutzer betroffen waren, das ist eine Frage für Metriken wie die [Perzentil-Latenz](/glossary/percentile-latency). Er enthält außerdem nur, was instrumentiert wurde: Zeit in nicht instrumentiertem Code erscheint als Lücke im übergeordneten Span.

## So macht es Bilis

Bilis zeichnet jeden Trace als Wasserfall und verlinkt in beide Richtungen zwischen einem Span und den Logzeilen, die seine Trace-ID tragen. Auf dem Server findet kein Sampling statt, es geschieht also, wenn überhaupt, in deinem SDK oder Collector. Standardmäßig bleiben Spans 30 Tage erhalten und eine einzeilige Zusammenfassung jedes Traces 90. Die Einrichtung je Sprache steht im [Leitfaden zu Traces](/docs/ingestion/traces).

## Quellen

- [Trace Context](https://www.w3.org/TR/trace-context/), W3C Recommendation (englisch): der Header `traceparent` und die Definition eines verteilten Traces.
- [Context propagation](https://opentelemetry.io/docs/concepts/context-propagation/) und [Sampling](https://opentelemetry.io/docs/concepts/sampling/), OpenTelemetry-Dokumentation (englisch).
- [Dapper, a Large-Scale Distributed Systems Tracing Infrastructure](https://research.google.com/archive/papers/dapper-2010-1.pdf), Google, 2010 (englisch).
