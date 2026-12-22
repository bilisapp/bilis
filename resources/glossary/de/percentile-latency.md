---
term: Perzentil-Latenz
title: Was ist Perzentil-Latenz (p50, p95, p99)?
description: Die Perzentil-Latenz ist die Antwortzeit, die ein Teil der Requests einhält. So berechnest du p50, p95 und p99, und darum kann man sie nicht mitteln.
answer: Die Perzentil-Latenz (englisch percentile latency) ist die Antwortzeit, die ein bestimmter Anteil der Requests nicht überschritten hat. Ein p95 von 300 ms bedeutet, dass 95 % der Requests in höchstens 300 ms fertig waren und 5 % länger brauchten. Das p50 beschreibt einen typischen Request, p95 und p99 beschreiben die langsamen Ausreißer, die ein Durchschnitt verbirgt.
updated: 2026-12-21
related: distributed-tracing, metric-cardinality, metric-temporality
resources: /tools/percentile-calculator, /tools/uptime-calculator, /docs/ingestion/metrics
faq:
    - q: Was ist der Unterschied zwischen p95- und p99-Latenz?
      a: Das p95 ist die Zeit, die 95 % der Requests einhalten, 1 von 20 ist also langsamer. Das p99 lässt nur 1 von 100 außen vor. Es zeigt seltenere Probleme, braucht aber mehr Traffic, um aussagekräftig zu sein, denn bei 100 Requests hängt es von ein oder zwei davon ab. Viele Teams beobachten beide.
    - q: Kann man p99-Werte mehrerer Server mitteln?
      a: Nein. Ein Durchschnitt von Perzentilen ist nicht das Perzentil aller Requests zusammen, weil er ignoriert, wie viele Requests jeder Server bearbeitet hat und wie sie verteilt waren. Führe stattdessen die zugrunde liegenden Daten zusammen, entweder die einzelnen Dauern oder Histogramm-Buckets mit denselben Grenzen, und berechne das Perzentil aus dem Ergebnis.
    - q: Warum ist meine durchschnittliche Latenz höher als mein Median?
      a: Latenz ist meist schief verteilt. Kein Request kann weniger als null Zeit brauchen, aber einige wenige können sehr lange dauern, und die ziehen den Durchschnitt nach oben, ohne den Median zu bewegen. Ein Durchschnitt deutlich über dem p50 deutet auf langsame Ausreißer hin. Sieh dir als Nächstes p95 und p99 an.
---

Zehn Requests, nach Dauer in Millisekunden sortiert:

```text
42  45  47  48  50  52  55  60  95  1900
```

Der Durchschnitt beträgt 239,4 ms. Kein Request hat auch nur annähernd so lange gedauert: Neun waren in unter 100 ms fertig, und einer brauchte fast zwei Sekunden. Perzentile beschreiben dieselben Daten, ohne einen Wert zu erfinden.

## So berechnet man ein Perzentil

Am einfachsten ist die Nearest-Rank-Methode. Sortiere die Werte, multipliziere die Anzahl mit dem Perzentil, runde auf und nimm den Wert an dieser Position.

| Perzentil    | Position bei 10 Werten   | Ergebnis | Bedeutung                                             |
| ------------ | ------------------------ | -------- | ----------------------------------------------------- |
| p50 (Median) | 5.                       | 50 ms    | Die Hälfte der Requests war so schnell oder schneller |
| p90          | 9.                       | 95 ms    | 1 von 10 war langsamer                                |
| p95          | 9,5, aufgerundet zur 10. | 1.900 ms | Der Ausreißer wird sichtbar                           |
| p99          | 9,9, aufgerundet zur 10. | 1.900 ms | Wieder derselbe Request                               |

Die letzten beiden Zeilen zeigen eine Grenze. Bei zehn Werten sind p95 und p99 beide schlicht das Maximum. Ein p99 braucht deutlich mehr als hundert Requests im Zeitfenster, bevor es etwas aussagt, was das Maximum nicht auch sagt. Andere Methoden interpolieren zwischen benachbarten Werten, zwei Tools können für dieselben Daten also leicht unterschiedliche Zahlen melden. Mit deinen eigenen Werten kannst du es im [Perzentil-Rechner](/tools/percentile-calculator) ausprobieren.

## Warum man Perzentile nicht mitteln kann

Zwei Server, einer mit p99 = 20 ms und einer mit p99 = 2.000 ms. Der Durchschnitt ist 1.010 ms. So kann das wahre gemeinsame p99 aussehen, wenn jeder Request auf einem Server gleich lange gedauert hat:

| Requests auf dem schnellen Server | Requests auf dem langsamen Server | Durchschnitt der beiden p99 | Wahres p99 |
| --------------------------------- | --------------------------------- | --------------------------- | ---------- |
| 9.950                             | 50                                | 1.010 ms                    | 20 ms      |
| 9.800                             | 200                               | 1.010 ms                    | 2.000 ms   |

Die gemittelte Zahl ist in beiden Zeilen gleich und in beiden falsch. Dasselbe gilt, wenn man das p99 eines einzelnen Servers über die Zeit mittelt.

## Perzentile aus Histogrammen

Jede einzelne Dauer zu speichern ist teuer. Metriksysteme zählen Requests deshalb in Buckets, und Buckets lassen sich addieren. Nimm 1.000 Requests:

| Bucket           | Requests | Laufende Summe |
| ---------------- | -------- | -------------- |
| bis 100 ms       | 900      | 900            |
| 100 bis 250 ms   | 80       | 980            |
| 250 bis 500 ms   | 15       | 995            |
| 500 bis 1.000 ms | 5        | 1.000          |

Das p95 ist der Request Nummer 950, also der 50. von 80 im zweiten Bucket. Bei gleichmäßiger Verteilung innerhalb des Buckets ist die Schätzung 100 + 150 × 50/80 = 193,75 ms. Der wahre Wert kann irgendwo zwischen 100 und 250 ms liegen. Die Bucket-Grenzen bestimmen die Genauigkeit. Leg also eine auf den Schwellenwert, der dich interessiert.

## Kleine Prozentsätze, viele Nutzer

Die langsamen Ausreißer (englisch tail) treffen mehr Menschen, als die Prozentzahl vermuten lässt. Googles _The Tail at Scale_ nennt das Beispiel einer Seite, die parallel auf 100 Server wartet, von denen jeder in 1 % der Fälle langsam ist. Die Wahrscheinlichkeit, dass mindestens einer langsam ist, beträgt 1 − 0,99¹⁰⁰, also 63 %. Der seltene Fall für einen Server ist der Normalfall für den Nutzer.

Um herauszufinden, _warum_ die Ausreißer langsam sind, öffne einen langsamen Request mit [Distributed Tracing](/glossary/distributed-tracing). Trenne außerdem fehlgeschlagene Requests ab, denn schnelle Fehler lassen die Latenz besser aussehen, als sie ist.

## So macht es Bilis

Bilis zeigt p50, p95 und p99 für Histogramm-Metriken, indem es zuerst die Buckets zusammenführt und dann wie oben interpoliert. Quantile, die der Client berechnet hat, wie in einer Summary-Metrik, lassen sich nicht exakt zusammenführen und werden als Näherung gekennzeichnet. Für Traces berechnet es Perzentile aus den Dauern der Spans mit einem Näherungsalgorithmus. Der [Leitfaden zu Metriken](/docs/ingestion/metrics) führt auf, wie jeder Metriktyp dargestellt wird.

## Quellen

- [Service Level Objectives](https://sre.google/sre-book/service-level-objectives/) und [Monitoring Distributed Systems](https://sre.google/sre-book/monitoring-distributed-systems/), SRE-Buch von Google (englisch): Perzentile statt Durchschnitte und das Abtrennen fehlgeschlagener Requests.
- [The Tail at Scale](https://cacm.acm.org/research/the-tail-at-scale/), Communications of the ACM, 2013 (englisch): das Beispiel mit 100 Servern.
- [Histograms and summaries](https://prometheus.io/docs/practices/histograms/), Prometheus-Dokumentation (englisch): Aggregation und Schätzfehler.
