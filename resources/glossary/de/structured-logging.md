---
term: Strukturiertes Logging
title: Was ist strukturiertes Logging?
description: Strukturiertes Logging schreibt jedes Ereignis als benannte Felder statt als Satz. Dasselbe Ereignis als Text, logfmt und JSON, dazu Regeln für Feldnamen.
answer: Strukturiertes Logging (englisch structured logging) bedeutet, jedes Log-Ereignis als eine Menge benannter Felder zu schreiben, meist als JSON, statt als frei formulierten Satz. Ein Programm kann dann nach jedem Feld filtern, gruppieren und zählen, ohne Text zu parsen. Die Meldung bleibt kurz und konstant, die veränderlichen Werte kommen in eigene Felder.
updated: 2026-12-21
related: opentelemetry-logs, log-aggregation, metric-cardinality
resources: /tools/log-levels, /docs/reference/log-search, /docs/ingestion/shippers
faq:
    - q: Ist strukturiertes Logging dasselbe wie JSON-Logging?
      a: Nein. JSON ist die häufigste Kodierung für strukturierte Logs, aber der Kern sind die benannten Felder und nicht die Syntax. Auch Schlüssel-Wert-Paare im logfmt-Stil, die Structured Data von Syslog und Log-Einträge von OpenTelemetry sind strukturiert. Ein JSON-Objekt mit einem langen Satz in einem einzigen Meldungsfeld ist JSON, aber kaum strukturiert.
    - q: Welche Felder sollte jede Logzeile haben?
      a: Ein Zeitstempel mit Zeitzone, ein Schweregrad, der Name des Dienstes und eine kurze Meldung sind das Minimum. Ergänze Trace-ID und Span-ID, wenn der Request zu einem Trace gehört, und die Kennungen, nach denen du suchen würdest, etwa eine Bestell- oder Job-ID. Bei Fehlern gehören Exception-Typ und Stacktrace dazu.
    - q: Werden Logs durch strukturiertes Logging größer?
      a: Unkomprimiert meist ja, weil sich die Feldnamen in jeder Zeile wiederholen. Diese Wiederholung lässt sich aber auch gut komprimieren, besonders in Speichern, die jedes Feld in einer eigenen Spalte halten. Das größere Risiko sind viele Felder, die niemand nutzt. Miss also dein eigenes Volumen vorher und nachher, statt dich auf eine allgemeine Zahl zu verlassen.
---

Am leichtesten sieht man den Unterschied an einem Ereignis, das auf drei Arten geschrieben ist.

**Reiner Text:**

```text
2026-12-21 10:00:02 ERROR Card declined for order 41902 after 3 attempts (2009ms)
```

**logfmt**, eine Zeile aus Schlüssel-Wert-Paaren:

```text
ts=2026-12-21T10:00:02.140Z level=error msg="Card declined" order_id=41902 attempts=3 duration_ms=2009
```

**JSON**, ein Objekt pro Zeile:

```json
{
    "timestamp": "2026-12-21T10:00:02.140Z",
    "level": "error",
    "message": "Card declined",
    "service": "checkout",
    "order_id": "41902",
    "attempts": 3,
    "duration_ms": 2009,
    "trace_id": "4bf92f3577b34da6a3ce929d0e0e4736",
    "span_id": "00f067aa0ba902b7"
}
```

Ein Mensch kann alle drei lesen. Jetzt stell eine Frage: _Wie viele Ablehnungen haben länger als zwei Sekunden gedauert?_ Für die erste Zeile schreibst du einen regulären Ausdruck, der nicht mehr greift, sobald jemand die Meldung umformuliert. Bei den anderen beiden vergleichst du eine Zahl.

## Was sich in der Praxis ändert

|                            | Unstrukturiert                                     | Strukturiert                       |
| -------------------------- | -------------------------------------------------- | ---------------------------------- |
| Eine Bestellung finden     | Textsuche, die 41902 auch an anderer Stelle findet | `order_id` gleich 41902            |
| Nach Ursache zählen        | Regulärer Ausdruck pro Meldung                     | Nach einem Feld gruppieren         |
| Eine Meldung umformulieren | Kann Suchen und Alerts kaputt machen               | Die Felder sind nicht betroffen    |
| Mehrzeiliger Stacktrace    | Oft in einzelne Ereignisse zerteilt                | Ein Feld in einem Ereignis         |
| Im Terminal lesen          | Bequem                                             | Braucht einen Formatierer wie `jq` |

Die letzte Zeile ist ein echter Nachteil. Viele Teams geben in der Entwicklung lesbaren Text und in Produktion JSON aus, mit denselben Logger-Aufrufen.

## Halte die Meldung konstant

Das ist die Gewohnheit, die am meisten ausmacht. Vergleiche zwei Aufrufe:

```python
logger.error(f"Card declined for order {order_id}")              # a new message every time
logger.error("Card declined", extra={"order_id": order_id})      # one message, one field
```

Der erste erzeugt so viele verschiedene Meldungen, wie es Bestellungen gibt. Der zweite erzeugt eine einzige. Sie zu zählen, zu gruppieren oder einen Alert darauf zu setzen kommt ohne Parsen aus.

## Felder benennen

- **Ein Name pro Sachverhalt.** `user_id`, `userId` und `uid` in drei Diensten ergeben drei getrennte Felder.
- **Schreib die Einheit in den Namen**, wo der Typ sie nicht zeigt: `duration_ms`, nicht `duration`.
- **Halte Typen stabil.** Ist `status` in einem Dienst eine Zahl und in einem anderen ein String, scheitern Vergleiche in einem von beiden.
- **Übernimm vorhandene Namen.** Die semantischen Konventionen von OpenTelemetry definieren viele, etwa `http.route`. Für den Trace-Kontext in JSON-Logs empfiehlt die Spezifikation `trace_id` und `span_id` auf oberster Ebene.
- **Lass Geheimnisse weg.** Ein ganzes Request-Objekt zu loggen ist der übliche Weg, auf dem Passwörter und Tokens in einem Log-Speicher landen.

Werte mit hoher Kardinalität sind hier willkommen. Eine Bestell-ID gehört in eine Logzeile, obwohl sie als Metrik-Label ein Fehler wäre. Die Gründe stehen unter [Metrik-Kardinalität](/glossary/metric-cardinality).

## Eine Idee, älter als OpenTelemetry

Syslog kann das seit 2009. RFC 5424 definiert einen Teil `STRUCTURED-DATA`, sodass eine Meldung `[exampleSDID@32473 iut="3" eventID="1011"]` neben ihrem Text tragen kann. [OpenTelemetry-Logs](/glossary/opentelemetry-logs) sind das heutige gemeinsame Modell, mit typisierten Attributen und Severity-Nummern.

## So macht es Bilis

Felder, die als OTLP-Attribute oder in `context` am einfachen JSON-Endpunkt gesendet werden, speichert Bilis als Attribute. Filtern lassen sie sich mit `@order_id:41902` oder `@duration_ms:>2000`. Attributwerte werden als Text gespeichert und bei `>` oder `<` als Zahlen verglichen. JSON, das als String in der Meldung steckt, bleibt Text und wird nicht ausgepackt. Bilde die Felder also vor dem Senden ab. Die [Suchreferenz](/docs/reference/log-search) listet die Operatoren auf.

## Quellen

- [RFC 8259](https://www.rfc-editor.org/rfc/rfc8259), IETF (englisch): das Datenaustauschformat JSON.
- [RFC 5424](https://www.rfc-editor.org/rfc/rfc5424), IETF (englisch): das Syslog-Protokoll und `STRUCTURED-DATA`.
- [Trace context in non-OTLP log formats](https://opentelemetry.io/docs/specs/otel/compatibility/logging_trace_context/), OpenTelemetry-Spezifikation (englisch): die Feldnamen `trace_id` und `span_id`.
- [logfmt](https://brandur.org/logfmt), brandur.org (englisch): das Schlüssel-Wert-Format und sein Ursprung bei Heroku.
