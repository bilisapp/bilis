---
term: Log-Aufbewahrung
title: Was ist Log-Aufbewahrung (Log Retention)?
description: Die Log-Aufbewahrung legt fest, wie lange Logs vor dem Löschen erhalten bleiben. Wie du eine Frist wählst, was sie an Platz kostet und was die DSGVO sagt.
answer: Die Log-Aufbewahrung (englisch log retention) ist der Zeitraum, für den Log-Einträge erhalten bleiben, bevor sie gelöscht oder archiviert werden. Die richtige Dauer wägt drei Dinge ab, nämlich wie weit Untersuchungen zurückreichen müssen, was Gesetze oder Verträge verlangen und was der Speicher kostet. Logs mit personenbezogenen Daten sollten nicht länger als nötig aufbewahrt werden.
updated: 2026-12-21
related: log-aggregation, structured-logging, metric-cardinality
resources: /tools/log-cost-calculator, /docs/reference/limits-and-behavior
faq:
    - q: Wie lange sollte man Anwendungslogs aufbewahren?
      a: Eine allgemeingültige Zahl gibt es nicht. Geh davon aus, wie lange du brauchst, um ein Problem zu bemerken und fertig zu untersuchen, und schlag eine Reserve auf. Werden Fehler typischerweise innerhalb von zwei Wochen gemeldet, lassen 30 Tage Platz für den Vergleich mit dem Normalverhalten. Sicherheits- und Audit-Logs brauchen oft länger, und einzelne Gesetze oder Verträge können ein Minimum festlegen.
    - q: Schreibt die DSGVO eine maximale Aufbewahrungsdauer für Logs vor?
      a: Nein, sie nennt keine Anzahl von Tagen. Nach Artikel 5 Absatz 1 Buchstabe e dürfen personenbezogene Daten nur so lange in identifizierbarer Form gespeichert werden, wie es für ihren Zweck erforderlich ist. Du legst die Frist fest, dokumentierst den Grund und hältst sie ein. Logs mit IP-Adressen, E-Mail-Adressen oder Nutzer-IDs können personenbezogene Daten enthalten, der Grundsatz kann also für sie gelten.
    - q: Was ist der Unterschied zwischen Log-Aufbewahrung und Log-Rotation?
      a: Log-Rotation schließt die aktuelle Logdatei und beginnt eine neue, nach Zeitplan oder nach Größe, damit keine Datei unbegrenzt wächst. Die Log-Aufbewahrung bestimmt, wie lange die entstandenen Daten erhalten bleiben. Rotationstools erledigen oft beides, weil sie die ältesten Dateien ab einer bestimmten Anzahl löschen, aber die beiden Einstellungen beantworten verschiedene Fragen.
---

Jede Logzeile wird einmal geschrieben und über die gesamte Aufbewahrungsdauer gespeichert. Das macht die Aufbewahrung zu einem Multiplikator: Wer sie verdoppelt, verdoppelt den Plattenplatz, während die ältere Hälfte so gut wie nie gelesen wird, bis zu dem Tag, an dem es darauf ankommt.

## Was ein Zeitraum kostet

Nimm einen Dienst, der 200 Zeilen pro Sekunde mit je 500 Byte schreibt. Das sind 200 × 500 × 86.400 = 8,64 GB pro Tag vor der Kompression.

| Aufbewahrung | Vorgehaltenes Rohvolumen | Bei Kompression 10:1 |
| ------------ | ------------------------ | -------------------- |
| 7 Tage       | 60,5 GB                  | 6,0 GB               |
| 14 Tage      | 121,0 GB                 | 12,1 GB              |
| 30 Tage      | 259,2 GB                 | 25,9 GB              |
| 90 Tage      | 777,6 GB                 | 77,8 GB              |
| 365 Tage     | 3.153,6 GB               | 315,4 GB             |

Das Verhältnis 10:1 ist eine Annahme für das Beispiel, das tatsächliche bestimmen deine Daten. Setz deine eigene Rate und Größe in den [Logkosten-Rechner](/tools/log-cost-calculator) ein.

Ist der erste volle Zeitraum vorbei, wächst das Volumen nicht weiter, weil jeden Tag so viel gelöscht wird, wie hinzukommt. Danach folgt der Plattenverbrauch deiner Log-_Rate_, und ein geschwätziges Release zeigt sich unmittelbar.

## Einen Zeitraum wählen

Verschiedene Logs verdienen verschiedene Antworten:

| Art des Logs                 | Frage, die es beantwortet     | Was den Zeitraum bestimmt                               |
| ---------------------------- | ----------------------------- | ------------------------------------------------------- |
| Debug-Ausgaben               | Was macht dieser Code?        | Tage: so lange, wie die Fehlersuche dauert              |
| Anwendungs- und Request-Logs | Warum ist das fehlgeschlagen? | Wochen: Zeit bis zum Bemerken plus Zeit zum Untersuchen |
| Sicherheitsereignisse        | Wer kam herein, und wann?     | Monate: Einbrüche werden mitunter spät entdeckt         |
| Audit- und Finanzunterlagen  | Können wir es belegen?        | Das Gesetz oder der Vertrag, der für dich gilt          |

Zwei Fehler sind häufig. Der eine ist ein einziger langer Zeitraum für alles, der dafür bezahlt, Debug-Ausgaben ein Jahr lang zu speichern. Der andere ist ein einziger kurzer, der den Audit-Trail mitsamt dem Rauschen löscht. Unterstützt dein Speicher nur einen Zeitraum, schick die Einträge mit gesetzlicher Anforderung an einen anderen Ort.

## Personenbezogene Daten

Der Grundsatz der Speicherbegrenzung in der DSGVO besagt, dass personenbezogene Daten nur so lange in einer Form gespeichert werden dürfen, die Personen identifiziert, wie es für den Zweck erforderlich ist. Erwägungsgrund 39 ergänzt, dass Verantwortliche Fristen für die Löschung oder regelmäßige Überprüfung vorsehen sollten. Eine Zahl wird nicht genannt. „Wir sind nie dazu gekommen, es zu löschen“ ist also kein Grund, und eine dokumentierte Frist, die Software durchsetzt, lässt sich viel leichter vertreten. Das sind allgemeine Informationen und keine Rechtsberatung.

Am einfachsten brauchst du weniger Aufbewahrungsregeln, wenn du von vornherein weniger personenbezogene Daten loggst.

## Aufbewahrung, Sicherung und Archivierung

Der Leitfaden des NIST zum Log-Management trennt Begriffe, die oft vermischt werden:

- **Archivierung** (archival) heißt, Logs über einen längeren Zeitraum zu behalten, typischerweise auf getrenntem Speicher.
- **Aufbewahrung** (retention) heißt, regelmäßig zu archivieren, als Teil des normalen Betriebs.
- **Sicherung** (preservation) heißt, Logs zu behalten, die normalerweise verworfen würden, weil sie Aktivität von besonderem Interesse festhalten, etwa einen Vorfall.

Der letzte Punkt ist eine Vorausplanung wert. Eine Untersuchung von fünf Wochen dauert länger als ein Fenster von 30 Tagen. Exportiere die relevanten Zeilen also gleich zu Beginn.

## So macht es Bilis

Logs, Spans und Metrik-Datenpunkte werden standardmäßig 30 Tage aufbewahrt und laufen automatisch nach der Zeit des Ereignisses ab. Bei einer selbst gehosteten Installation änderst du den Zeitraum mit einem `ALTER TABLE` pro Tabelle. Er ist eine Eigenschaft der Tabelle, du kannst ihn also weder pro Projekt noch pro Schweregrad festlegen, und eine Archivstufe gibt es nicht. Die Befehle stehen unter [Limits und Verhalten](/docs/reference/limits-and-behavior#changing-retention).

## Quellen

- [Guide to Computer Security Log Management, SP 800-92](https://nvlpubs.nist.gov/nistpubs/Legacy/SP/nistspecialpublication800-92.pdf), NIST (englisch): Archivierung, Aufbewahrung, Sicherung und Rotation.
- [Verordnung (EU) 2016/679](https://eur-lex.europa.eu/eli/reg/2016/679/oj), EUR-Lex: DSGVO, Artikel 5 Absatz 1 Buchstabe e und Erwägungsgrund 39.
