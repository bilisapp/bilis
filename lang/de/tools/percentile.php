<?php

return [
    'title' => 'Perzentil-Rechner: p50, p95 und p99 berechnen',
    'description' => 'Berechne p50, p90, p95 und p99 aus Bucket-Grenzen und Anzahlen eines Histogramms, samt Interpolationsfehler und dem, was der offene letzte Bucket verbirgt.',
    'heading' => 'Perzentil-Rechner für Histogramme',
    'answer' => 'Ein Histogramm speichert, wie viele Werte in jeden Bucket gefallen sind, nicht die Werte selbst. Seine p50, p90, p95 und p99 sind deshalb Schätzungen. Füge Bucket-Grenzen und Anzahlen ein, um sie zu erhalten: Der Rechner sucht zu jedem Rang den Bucket und interpoliert darin, so wie Prometheus es tut.',

    'fields' => [
        'bounds' => ['label' => 'Bucket-Grenzen', 'hint' => 'Obergrenzen in aufsteigender Reihenfolge, in beliebiger Einheit. Trenne sie mit Kommas oder Leerzeichen.'],
        'counts' => ['label' => 'Anzahl je Bucket', 'hint' => 'Eine Anzahl pro Bucket, nicht kumulativ, dazu eine letzte für alles über der höchsten Grenze.'],
    ],
    'submit' => 'Berechnen',

    'result' => [
        'open' => 'Im offenen Bucket: Der wahre Wert liegt über :lower, und das Histogramm kann nicht sagen, wie weit.',
        'open_low' => 'Im ersten Bucket: Der wahre Wert ist :upper oder kleiner, und nichts sagt, um wie viel.',
        'between' => 'Der wahre Wert liegt über :lower und beträgt höchstens :upper.',
        'observations' => '{1} :formatted Messwert in :buckets Buckets.|[2,*] :formatted Messwerte in :buckets Buckets.',
        'bucket' => 'Bucket',
        'count' => 'Anzahl',
        'cumulative' => 'Kumulativ',
        'above' => 'über :lower',
        'up_to' => 'bis :upper',
        'range' => ':lower bis :upper',
    ],

    'errors' => [
        'number' => 'Einer der Werte ist keine Zahl, mit der wir rechnen können. Gib einfache Zahlen ein, getrennt durch Kommas oder Leerzeichen, mit Punkt als Dezimaltrennzeichen.',
        'empty' => 'Gib mindestens eine Bucket-Grenze ein.',
        'too_many' => 'Das sind mehr als :limit Grenzen. Fasse zuerst benachbarte Buckets zusammen.',
        'order' => 'Die Grenzen müssen aufsteigend sortiert sein, jede größer als die vorige.',
        'lengths' => 'Die beiden Listen passen nicht zusammen. Zu :bounds Grenzen gehören :expected Buckets, weil der letzte alles über der höchsten Grenze enthält. Angegeben sind :counts.',
        'negative' => 'Ein Bucket kann keine negative Anzahl enthalten.',
        'no_observations' => 'Alle Buckets sind leer, es gibt also kein Perzentil abzulesen.',
    ],

    'explainer' => [
        ['h2' => 'Wie man ein Perzentil aus einem Histogramm abliest'],
        ['p' => 'Das p95 ist der Wert, den 95 % der Messwerte nicht überschreiten. Bei 1.000 Messwerten ist das der 950. Ein Histogramm behält den 950. Wert nicht, sondern nur, in welchem Bucket er liegt. Der Rechner addiert deshalb die Anzahlen, bis er diesen Rang erreicht, und nimmt an, dass die Werte im Bucket gleichmäßig verteilt sind.'],
        ['code' => 'formula'],
        ['p' => 'Im voreingestellten Beispiel ist das p50 der Rang 500. Der erste Bucket enthält die Ränge 1 bis 600 und reicht von 0 bis 100, die Schätzung ist also 100 × 500 / 600 = 83,3.'],
        ['h2' => 'Wie falsch die Schätzung sein kann'],
        ['p' => 'So falsch, wie der Bucket breit ist. Fällt das p90 in einen Bucket von 250 bis 500, kann der wahre Wert überall in diesem Bereich liegen, egal welche Zahl dort steht. Exakt ist die Schätzung nur, wenn das Perzentil genau auf eine Grenze fällt. Damit du einer Zahl trauen kannst, auf die du Alerts setzt, leg eine Bucket-Grenze genau auf den Schwellenwert.'],
        ['h2' => 'Der offene letzte Bucket'],
        ['p' => 'Der letzte Bucket hat keine Obergrenze, es gibt also nichts, wohin man interpolieren könnte. Dieser Rechner gibt stattdessen die höchste Grenze zurück, genau wie <a href="https://prometheus.io/docs/prometheus/latest/querying/functions/#histogram_quantile"><code>histogram_quantile</code></a> in Prometheus. Ein p99, das auf deiner höchsten Grenze sitzt und sich nie bewegt, bedeutet, dass die langsamsten Requests jenseits des Histogramms liegen: Füge größere Buckets hinzu.'],
        ['h2' => 'Prometheus-Buckets sind kumulativ'],
        ['p' => 'Eine <code>_bucket</code>-Zeitreihe in Prometheus zählt alles bis zu ihrem Label <code>le</code>. Aus <code>600, 850, 950, 990, 1000</code> muss deshalb zuerst <code>600, 250, 100, 40, 10</code> werden: Zieh von jeder Anzahl die vorige ab. Die <code>bucketCounts</code> von OpenTelemetry enthalten bereits eine Anzahl pro Bucket und lassen sich unverändert einfügen.'],
        ['h2' => 'Perzentile in Bilis'],
        ['p' => '<a href=":home">Bilis</a> zeichnet p50, p95 und p99 jedes OpenTelemetry-Histogramms mit dem Code, der auch auf dieser Seite läuft, die beiden stimmen also überein. Es addiert zuerst die Buckets aller Zeitreihen und liest danach das Perzentil ab. Mehr dazu unter <a href=":metrics">Metriken senden</a>.'],
    ],

    'faq' => [
        ['q' => 'Wie berechnet man p95 aus Histogramm-Buckets?', 'a' => 'Multipliziere die Gesamtzahl mit 0,95, um einen Rang zu erhalten, und addiere dann die Anzahlen der Buckets, bis du ihn erreichst. In diesem Bucket liegt das p95. Schätze es durch lineare Interpolation: Untergrenze + Bucket-Breite × (Rang − Anzahl vor dem Bucket) ÷ Anzahl im Bucket.'],
        ['q' => 'Warum ist mein p99 immer dieselbe Zahl?', 'a' => 'Wahrscheinlich ist es die höchste Bucket-Grenze. Fällt das p99 in den offenen Bucket über dieser Grenze, fehlt dem Histogramm eine Obergrenze zum Interpolieren, und Tools wie Prometheus geben die Grenze selbst zurück. Füge größere Buckets hinzu, bis weniger als 1 % der Werte über der letzten Grenze landen.'],
        ['q' => 'Kann ich Perzentile mehrerer Server mitteln?', 'a' => 'Nein. Der Durchschnitt zweier p95-Werte ist nicht das p95 des gesamten Traffics, weil er ignoriert, wie viele Requests jeder Server bearbeitet hat und wie sie verteilt waren. Addiere die Histogramme Bucket für Bucket und lies das Perzentil aus der Summe ab.'],
        ['q' => 'Was ist der Unterschied zwischen p50, p95 und p99?', 'a' => 'p50 ist der Median: Die Hälfte der Werte liegt bei ihm oder darunter. p95 lässt die langsamsten 5 % weg, p99 das langsamste 1 %. Bei der Latenz beschreibt p50 einen typischen Request, während p95 und p99 die langsamen beschreiben, die ein Durchschnitt verbirgt.'],
        ['q' => 'Wie genau ist ein Perzentil aus einem Histogramm?', 'a' => 'So genau, wie der Bucket schmal ist, in den es fällt. Der wahre Wert liegt irgendwo zwischen den Grenzen dieses Buckets, und die interpolierte Zahl unterstellt eine gleichmäßige Verteilung, die echte Latenzen selten haben. Schmale Buckets rund um die Werte, die dich interessieren, verringern den Fehler.'],
    ],
];
