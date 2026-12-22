---
term: Log-Aggregation
title: Was ist Log-Aggregation?
description: Log-Aggregation sammelt die Logs aller Server und Dienste an einem durchsuchbaren Ort. Die vier Stufen, ein Beispiel und was es kostet, darauf zu verzichten.
answer: Log-Aggregation (englisch log aggregation) bedeutet, Log-Einträge von allen Servern, Containern und Diensten in einem zentralen Speicher zu sammeln, wo sie ein gemeinsames Format haben und sich zusammen durchsuchen lassen. Sie hat typischerweise vier Stufen, nämlich Sammeln, Transportieren, Normalisieren und Speichern. Sie ersetzt das Anmelden auf jedem einzelnen Rechner, um dessen Dateien zu lesen.
updated: 2026-12-21
related: structured-logging, log-retention, opentelemetry-logs
resources: /tools/otel-collector-config, /tools/log-cost-calculator, /docs/ingestion/server-agent, /docs/ingestion/shippers
faq:
    - q: Was ist der Unterschied zwischen Log-Aggregation und Log-Management?
      a: Log-Aggregation ist der Teil, der Logs aus vielen Quellen an einen Ort und in ein Format bringt. Log-Management ist die größere Aufgabe. Dazu gehört auch, wie lange Logs aufbewahrt werden, wer sie lesen darf, wie sie ausgewertet und wie sie entsorgt werden. Die Aggregation ist meist der erste Schritt davon.
    - q: Brauche ich Log-Aggregation bei einem einzelnen Server?
      a: Zum Suchen oft nicht, denn journalctl oder grep auf einem Rechner ist schnell. In zwei Fällen hilft sie trotzdem, nämlich wenn der Server selbst ausfällt und seine Logdateien mitnimmt und wenn Container bei jedem Deployment ersetzt werden und ihre Ausgabe mit ihnen verschwindet.
    - q: Sollte eine Anwendung Logs direkt senden oder nach stdout schreiben?
      a: Beides funktioniert. Nach stdout zu schreiben hält die Anwendung einfach und überlässt der Plattform die Weiterleitung, das empfiehlt auch die Twelve-Factor-Methode. Direktes Senden aus der Logging-Bibliothek erhält Struktur und Trace-IDs ohne Parsen. Wenn du direkt sendest, behalte eine lokale Kopie, damit ein Netzwerkausfall keine Zeilen kostet.
---

Ein Request, der drei Dienste berührt, hinterlässt an drei Stellen Spuren. Log-Aggregation legt diese Spuren zeitlich geordnet nebeneinander, sodass eine einzige Suche sie findet.

## Wie das in der Praxis aussieht

Ein Kunde meldet, dass Bestellung 41902 fehlgeschlagen ist. Diese Zeilen liegen auf drei verschiedenen Hosts:

```text
web-1      10:00:00.118 INFO  gateway   POST /checkout order=41902
app-3      10:00:00.131 WARN  payments  provider timeout, retry 1 order=41902
app-3      10:00:02.140 ERROR payments  provider timeout, giving up order=41902
worker-2   10:00:02.155 INFO  mailer    queued "payment failed" order=41902
```

Ohne Aggregation musst du wissen, welche Hosts beteiligt waren, Zugriff auf alle haben und die Ausgaben mit dem Auge zusammenführen. Mit ihr liefert eine Suche nach `41902` die vier Zeilen in dieser Reihenfolge. Von der ersten bis zur letzten vergehen 2,037 Sekunden, und die Lücke zwischen den beiden `payments`-Zeilen zeigt, wo fast die gesamte Zeit geblieben ist.

## Die vier Stufen

| Stufe                | Was passiert                                                                  | Was schiefgeht                                             |
| -------------------- | ----------------------------------------------------------------------------- | ---------------------------------------------------------- |
| Sammeln              | Ein Agent verfolgt Dateien oder das Journal, oder die Anwendung sendet direkt | Container beenden sich, bevor ihre Ausgabe gelesen ist     |
| Transportieren       | Batches gehen mit Wiederholungen durchs Netz                                  | Kein Puffer auf der Platte, ein Ausfall kostet also Zeilen |
| Normalisieren        | Zeitstempel, Level und Felder werden auf eine Form gebracht                   | Lokale Zeiten ohne Zeitzone werden falsch sortiert         |
| Speichern und suchen | Einträge werden indexiert, abgefragt und nach Ablauf gelöscht                 | Das Volumen wächst, bis die Platte voll ist                |

Das Normalisieren ist die Stufe, die Teams gern überspringen und später bereuen. Schreibt ein Dienst `WARNING`, ein anderer `warn` und ein dritter `4`, findet kein einzelner Filter alle drei. [Strukturiertes Logging](/glossary/structured-logging) an der Quelle erspart den größten Teil dieser Arbeit, den Rest deckt die [Tabelle der Log-Level](/tools/log-levels) ab.

## Im Vergleich zum Lesen der Dateien auf dem Host

|                              | Dateien auf jedem Host         | Aggregierte Logs                                         |
| ---------------------------- | ------------------------------ | -------------------------------------------------------- |
| Suche über mehrere Dienste   | Ein Host nach dem anderen      | Eine Abfrage                                             |
| Nach dem Verlust eines Hosts | Die Logs sind mit ihm verloren | Bereits gesendete Zeilen überleben                       |
| Zugriffskontrolle            | Shell-Zugang zur Produktion    | Zugang zum Log-Tool                                      |
| Verzögerung                  | Keine                          | Meist das Batching-Intervall                             |
| Zusätzliche Kosten           | Keine                          | Speicher, Netz und ein System, das betrieben werden will |

Die rechte Spalte gibt es nicht umsonst. Ein zentraler Speicher ist ein weiteres System, das ausfallen kann. Behalte wichtige Logs deshalb für kurze Zeit auch lokal.

## Ein Wort mit zwei Bedeutungen

In Sicherheitsdokumenten kann _Aggregation_ etwas anderes heißen. Der Leitfaden des NIST zum Log-Management definiert **Event Aggregation** als das Zusammenfassen ähnlicher Einträge zu einem einzigen mit einer Anzahl, zum Beispiel tausend Zeilen eines Portscans zu einer Zeile. Das verringert das Volumen, indem es Details verwirft. Log-Aggregation im hier verwendeten Sinn behält jede Zeile und ändert nur, wo sie liegt.

## So macht es Bilis

Bilis ist ein solcher zentraler Speicher. Es empfängt Logs über [OTLP](/glossary/otlp), über einen einfachen JSON-Endpunkt, über einen Laravel-Log-Channel oder von einem [Linux-Agenten](/docs/ingestion/server-agent), der das systemd-Journal liest. Es läuft auf einem einzelnen Knoten ohne Replikation und ohne eingebaute Backups, sein Volume muss also gesichert werden wie bei jeder anderen Datenbank. Wie viel Plattenplatz du brauchst, schätzt der [Rechner für das Logvolumen](/tools/log-cost-calculator).

## Quellen

- [Guide to Computer Security Log Management, SP 800-92](https://nvlpubs.nist.gov/nistpubs/Legacy/SP/nistspecialpublication800-92.pdf), NIST (englisch): Infrastruktur für das Log-Management und die Definition von Event Aggregation.
- [The Twelve-Factor App: Logs](https://12factor.net/logs) (englisch): Logs als Event-Streams, die die Umgebung weiterleitet.
- [OpenTelemetry logging](https://opentelemetry.io/docs/specs/otel/logs/), OpenTelemetry-Spezifikation (englisch): aus Dateien sammeln und direkt senden.
