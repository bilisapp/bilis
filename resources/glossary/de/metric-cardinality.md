---
term: Metrik-Kardinalität
title: Was ist Metrik-Kardinalität?
description: Die Kardinalität einer Metrik ist die Zahl ihrer Zeitreihen. Wie man sie berechnet, warum ein Label sie mit 10.000 multiplizieren kann und wie man sie senkt.
answer: Die Metrik-Kardinalität (englisch metric cardinality) ist die Anzahl eindeutiger Zeitreihen, die eine Metrik erzeugt, eine für jede unterschiedliche Kombination ihrer Label- oder Attributwerte. Die Obergrenze ist das Produkt der Anzahl möglicher Werte aller Labels. Hohe Kardinalität kostet mehr Arbeitsspeicher, Speicherplatz und Abfragezeit, unabhängig von der Menge des Traffics.
updated: 2026-12-21
related: metric-temporality, percentile-latency, structured-logging
resources: /docs/ingestion/metrics
faq:
    - q: Ab wann ist die Kardinalität einer Metrik hoch?
      a: Das hängt vom System ab, aber Prometheus veröffentlicht eine Richtlinie. Sie rät, die Kardinalität einer Metrik möglichst unter 10 zu halten, Metriken darüber auf eine Handvoll zu beschränken und nach einer anderen Lösung zu suchen, wenn eine über 100 liegt oder dorthin wachsen könnte. Das deutlichste Warnzeichen ist ein Label ohne Obergrenze für seine Werte.
    - q: Warum sollten Nutzer-IDs keine Metrik-Labels sein?
      a: Jeder Nutzer würde für jede Kombination der anderen Labels eine neue Zeitreihe anlegen, und die Zahl wächst, solange du Nutzer gewinnst. Zehntausend Nutzer verzehntausendfachen den ungünstigsten Fall einer Metrik. Halte die Nutzer-ID in einer Logzeile oder an einem Span fest, wo ein weiterer unterschiedlicher Wert fast nichts kostet.
    - q: Erhöht mehr Traffic die Kardinalität von Metriken?
      a: Nicht direkt. Ein Zähler, der eine Million Mal pro Minute erhöht wird, ist weiterhin eine Zeitreihe und exportiert einen Datenpunkt pro Intervall. Die Kardinalität wächst, wenn neue Label-Werte auftauchen, zum Beispiel neue Routen, neue Hosts oder neue Kunden. Traffic spielt nur eine Rolle, wenn er Werte mitbringt, die es vorher nicht gab.
---

Eine Metrik sieht im Diagramm wie ein einziges Ding aus, wird aber als viele gespeichert. `http.server.requests` mit einem Label `method` ist eine Zeitreihe für `GET`, eine weitere für `POST` und so fort. Die Kardinalität ist die Anzahl dieser Zeitreihen.

## So rechnest du sie aus

Multipliziere, wie viele Werte jedes Label annehmen kann:

| Label         | Unterschiedliche Werte | Laufendes Produkt |
| ------------- | ---------------------- | ----------------- |
| `method`      | 4                      | 4                 |
| `route`       | 30                     | 120               |
| `status_code` | 6                      | 720               |
| `instance`    | 10                     | 7.200             |
| `user_id`     | 10.000                 | 72.000.000        |

Die ersten vier Labels ergeben höchstens 7.200 Zeitreihen. Bei einem Export pro Minute sind das 7.200 × 1.440 = 10.368.000 Datenpunkte pro Tag, was beherrschbar ist. Mit `user_id` steigt die Grenze auf 72 Millionen Zeitreihen.

Das ist der ungünstigste Fall. Die echten Zahlen liegen niedriger, weil nicht jeder Nutzer jede Route auf jeder Instanz aufruft. Das Wachstum bestimmt trotzdem das Produkt, und deshalb kann ein einziges Label einen Metrikspeicher lahmlegen, der am Tag zuvor noch gesund war.

Histogramme kosten noch mehr. Im klassischen Format von Prometheus ist jeder Bucket eine eigene Zeitreihe, dazu kommen eine für die Summe und eine für die Anzahl. Ein Histogramm mit 12 Buckets einschließlich `+Inf` sind also 14 Zeitreihen pro Label-Kombination.

## Welche Labels unbedenklich sind

| Meist unbedenklich              | Meist nicht                       |
| ------------------------------- | --------------------------------- |
| HTTP-Methode                    | Nutzer-, Bestell- oder Request-ID |
| Routen-Template: `/orders/{id}` | Roher Pfad: `/orders/41902`       |
| Statuscode oder -klasse         | Text der Fehlermeldung            |
| Region oder Verfügbarkeitszone  | IP-Adresse des Clients            |
| Name der Queue                  | Vollständige SQL-Anweisung        |

Die Prüffrage lautet, ob du heute jeden möglichen Wert aufschreiben kannst. Können Nutzer, Kunden oder Angreifer neue erfinden, hat das Label keine Grenze. In die Falle mit dem rohen Pfad tappt man am häufigsten, weil er begrenzt aussieht, bis ein Crawler Tausende URLs abruft, die es nicht gibt.

## Was an der Grenze passiert

OpenTelemetry-SDKs haben ein Sicherheitsventil. Die Spezifikation setzt eine Standardgrenze von 2.000 Attributkombinationen pro Metrik. Messungen darüber hinaus gehen nicht verloren, werden aber alle in einer Zeitreihe mit `otel.metric.overflow = true` zusammengefasst. Die Gesamtsumme bleibt richtig, die Aufschlüsselung nicht. Siehst du dieses Attribut in deinen Daten, ist ein Label außer Kontrolle.

Die Grenze gilt für jede SDK-Instanz einzeln. Hundert Prozesse mit je 2.000 Zeitreihen schicken trotzdem 200.000 an das Backend.

## So senkst du sie

1. **Entferne das Label an der Quelle.** Eine OpenTelemetry-View kann ausschließlich die Attribute behalten, die du auflistest.
2. **Ersetze Werte durch Gruppen.** Nimm das Routen-Template statt des Pfads oder `5xx` statt jedes einzelnen Codes.
3. **Verschiebe das Detail in ein anderes Signal.** Schreib die Nutzer-ID an den [Span](/glossary/span) oder in eine [strukturierte Logzeile](/glossary/structured-logging). Beide halten einzelne Ereignisse fest, unterschiedliche Werte sind dort zu erwarten.

Was du nicht tun darfst: ein Label entfernen, auf das deine Alerts angewiesen sind. Lautet die Frage „Welche Region fällt aus?“, muss `region` bleiben.

## So macht es Bilis

Bilis speichert eine Zeile pro Datenpunkt und setzt beim Ingest keine Grenze für die Kardinalität. Ein Label außer Kontrolle kostet also Plattenplatz und langsamere Diagramme. Ein Diagramm liest höchstens 500 Zeitreihen und zeichnet höchstens 10 Gruppen, und es sagt, wie viele es weggelassen hat. Der [Leitfaden zu Metriken](/docs/ingestion/metrics) hat einen Abschnitt zur Dimensionierung, ausgehend von der Zahl der Zeitreihen und dem Exportintervall.

## Quellen

- [Metric and label naming](https://prometheus.io/docs/practices/naming/) und [Instrumentation](https://prometheus.io/docs/practices/instrumentation/), Prometheus-Dokumentation (englisch): unbegrenzte Labels und die Richtwerte.
- [Metric types](https://prometheus.io/docs/concepts/metric_types/), Prometheus-Dokumentation (englisch): die Zeitreihen hinter einem klassischen Histogramm.
- [Metrics SDK](https://opentelemetry.io/docs/specs/otel/metrics/sdk/), OpenTelemetry-Spezifikation (englisch): die Standardgrenze für die Kardinalität und das Overflow-Attribut.
