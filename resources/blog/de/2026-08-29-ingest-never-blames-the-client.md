---
title: Der Ingest gibt nie dem Client die Schuld
description: Warum die Ingest-Endpunkte von Bilis nehmen, was sie lesen können, und den Rest zählen, statt deinen Batch abzulehnen, und was uns das kostet.
date: 2026-08-29
author: Samuel Vrablik
updated: 2026-12-21
answer: Bilis beantwortet fehlerhafte Log-Daten nie mit 400. Es speichert die Einträge, die es lesen kann, überspringt den Rest und gibt die Anzahlen zurück, weil OTLP-Clients einen Batch bei den meisten 4xx-Codes verwerfen. Bei einem Speicherfehler antwortet es mit 503 und Retry-After, sodass der Client den Batch behält und erneut sendet. Erfolg heißt, dass die Zeilen geschrieben sind.
faq:
    - q: Warum sollte ein Ingest-Endpunkt für Logs nicht mit 400 antworten?
      a: Weil ein 400 laut OTLP-Spezifikation nicht wiederholt werden darf. Der Client verwirft also den ganzen Batch, auch die Einträge, die in Ordnung waren. Der Prozess, der das fehlerhafte Feld erzeugt hat, ist meist längst beendet. Die guten Einträge zu speichern und die Zahl der übersprungenen zu melden verliert weit weniger.
    - q: Welche HTTP-Statuscodes wiederholt ein OTLP-Client?
      a: Die Spezifikation von OTLP/HTTP nennt 408, 429, 502, 503 und 504 als wiederholbar. Alle anderen 4xx- und 5xx-Codes dürfen nicht wiederholt werden. Deshalb meldet Bilis einen Speicherfehler als 503 mit Retry-After-Header und nicht als 500 oder als Fehler des Clients.
    - q: Bedeutet ein 202 von Bilis, dass die Logs gespeichert sind?
      a: Ja, standardmäßig. Der Request wartet, bis ClickHouse den Batch geschrieben hat, und schlägt das Schreiben fehl, lautet die Antwort 503. Es bedeutet nicht repliziert oder gesichert, denn Bilis läuft auf einem einzelnen Knoten. Wer selbst hostet und dauerhafte Inserts abschaltet, bekommt stattdessen eine Bestätigung aus dem Puffer.
---

Eine Logging-Pipeline hat an ihrem Rand eine einzige Aufgabe: die Zeile nicht
verlieren. Alles andere – das Schema, die Suche, die Aufbewahrung – passiert,
nachdem die Bytes irgendwo in Sicherheit sind. Die erste Regel, die wir für Bilis
aufgeschrieben haben, lautete deshalb: Der Ingest antwortet nie mit `400`.

## Was das in der Praxis heißt

Schick einen Batch mit tausend Einträgen, von denen drei fehlerhaft sind, und
Bilis nimmt die neunhundertsiebenundneunzig. Die Antwort ist `202 Accepted` mit
den Anzahlen:

```json
{
    "accepted": 997,
    "skipped": 3
}
```

Das ist der einfache JSON-Endpunkt. Die [OTLP](/glossary/otlp)-Endpunkte antworten
mit `200` und tragen dieselbe Anzahl in `partialSuccess`.

Kein Fehler. Kein Teilausfall, den dein Shipper deuten muss. Eine Zahl, die du in
ein Diagramm zeichnen kannst.

Der ganze Vertrag, nach Bedingung:

| Bedingung                                           | `/api/v1/ingest`                      | OTLP-Endpunkte             |
| --------------------------------------------------- | ------------------------------------- | -------------------------- |
| Jeder Eintrag gespeichert                           | `202` mit Anzahlen                    | `200`                      |
| Einige Einträge fehlerhaft                          | `202`, diese als übersprungen gezählt | `200` mit `partialSuccess` |
| Body überhaupt nicht lesbar                         | `202`, einer übersprungen             | `200` mit `partialSuccess` |
| API-Key fehlt oder ist unbekannt                    | `401`                                 | `401`                      |
| Andere Kompression als gzip oder deflate            | `415`                                 | `415`                      |
| Protobuf auf einer Instanz, die es abgeschaltet hat | —                                     | `415`                      |
| Zu viele Requests                                   | `429` mit `Retry-After`               | `429` mit `Retry-After`    |
| ClickHouse kann nicht schreiben                     | `503` mit `Retry-After`               | `503` mit `Retry-After`    |

In den `4xx`-Zeilen geht es um den Request, nie um einen Eintrag darin.

## Warum nicht einfach ablehnen?

Weil der Absender fast nie in der Lage ist, es zu beheben. Bis ein Log-Eintrag
einen Ingest-Endpunkt erreicht, hat er meist ein SDK, einen Collector, eine Queue
und eine Wiederholung hinter sich – und der Prozess, der das fehlerhafte Feld
erzeugt hat, ist seit einer Weile beendet. Den Batch abzulehnen repariert den
Eintrag nicht. Es verlegt nur einen Brand von unserer Seite der Leitung auf deine,
und zwar genau in dem Moment, in dem du schon auf einen Brand schaust. Deshalb
liest du ja überhaupt Logs.

## Was es kostet

> **Update, 21. Dezember 2026:** Der Absatz unten beschreibt, wie Bilis
> funktionierte, als dieser Beitrag erschien. Seit November 2026 verwenden Inserts
> standardmäßig `wait_for_async_insert=1`. Erfolg heißt also, dass die Zeilen
> geschrieben sind, und ein fehlgeschlagener Schreibvorgang ist ein `503`, den du
> wiederholen kannst. Das alte Verhalten gibt es mit
> `CLICKHOUSE_DURABLE_INSERTS=false`. Geschrieben heißt weiterhin nicht repliziert
> oder gesichert. Siehe
> [Limits und Verhalten](/docs/reference/limits-and-behavior).

Ehrlichkeit darüber, was „Erfolg“ bedeutet. Ein `202` von Bilis heißt
_eingereiht_, nicht _dauerhaft gespeichert_: Geschrieben wird nach ClickHouse mit
`async_insert=1` und `wait_for_async_insert=0`, die Zeilen werden also in einen
Puffer aufgenommen und nicht auf die Platte festgeschrieben. Das sagen wir lieber
offen, als einen `200` eine Garantie andeuten zu lassen, die wir nicht geben.

Das Einzige, was laut fehlschlägt, sind wir. Ist ClickHouse nicht erreichbar,
antwortet der Endpunkt mit `503` und einem `Retry-After`-Header, denn auf diesen
Zustand kann dein Shipper tatsächlich reagieren – indem er den Batch behält und es
noch einmal versucht.
