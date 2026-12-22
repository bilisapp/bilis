<?php

return [
    'title' => 'Traceparent-Decoder und -Generator',
    'description' => 'Dekodiere und prüfe einen traceparent-Header nach W3C Trace Context – Version, Trace-ID, Parent-ID, Sampled-Flag – oder erzeuge einen neuen, gültigen.',
    'heading' => 'Traceparent-Decoder und -Generator',
    'answer' => 'traceparent ist der Header aus W3C Trace Context, der einen Trace von einem Dienst zum nächsten trägt. Er hat vier durch Bindestriche getrennte Felder: Version, Trace-ID, Parent-ID und Flags. Füge einen ein, um ihn zu dekodieren und zu sehen, ob ein strenger Empfänger ihn annimmt, oder erzeuge einen gültigen zum Testen.',

    'submit' => 'Dekodieren',
    'generate' => 'Neuen erzeugen',

    'result' => [
        'generated' => 'Ein neuer Header mit zufälligen IDs, sampled. Erzeuge noch einmal, um einen weiteren zu erhalten.',
        'valid' => 'Gültig. Ein W3C-konformer Empfänger setzt diesen Trace fort.',
        'version' => 'Version',
        'version_current' => 'Die einzige bisher definierte Version.',
        'version_future' => 'Eine künftige Version: die ersten vier Felder lesen, den Rest ignorieren.',
        'flags' => 'Flags',
        'sampled_on' => 'sampled an',
        'sampled_off' => 'sampled aus',
        'random_on' => 'random an',
        'random_off' => 'random aus',
        'unknown_bits' => 'unbekannte Bits gesetzt',
        'trace_id' => 'Trace-ID',
        'trace_id_note' => '16 Byte, bei jedem Span des Traces gleich.',
        'parent_id' => 'Parent-ID',
        'parent_id_note' => '8 Byte: die Span-ID des Aufrufers.',
    ],

    'errors' => [
        'empty' => 'Füge einen traceparent-Wert ein, um ihn zu dekodieren.',
        'uppercase' => 'Der Wert enthält Hex-Zeichen in Großbuchstaben. Die Spezifikation erlaubt nur Kleinbuchstaben, ein strenger Empfänger verwirft diesen Header also und beginnt einen neuen Trace.',
        'version_ff' => 'Die Version ff ist laut Spezifikation verboten.',
        'extra_fields' => 'Version 00 hat genau vier Felder; hier folgen nach den Flags weitere.',
        'zero_trace_id' => 'Die Trace-ID besteht nur aus Nullen, und das ist laut Spezifikation ungültig.',
        'zero_parent_id' => 'Die Parent-ID besteht nur aus Nullen, und das ist laut Spezifikation ungültig.',
        'too_few_fields' => 'Ein traceparent hat vier durch Bindestriche getrennte Felder – Version, Trace-ID, Parent-ID, Flags. Anzahl hier: :count.',
        'length' => [
            'version' => 'Die Version muss :expected Hex-Zeichen lang sein; hier sind es :actual.',
            'trace_id' => 'Die Trace-ID muss :expected Hex-Zeichen lang sein; hier sind es :actual.',
            'parent_id' => 'Die Parent-ID muss :expected Hex-Zeichen lang sein; hier sind es :actual.',
            'flags' => 'Die Flags müssen :expected Hex-Zeichen lang sein; hier sind es :actual.',
        ],
        'not_hex' => [
            'version' => 'Die Version enthält Zeichen, die nicht hexadezimal sind.',
            'trace_id' => 'Die Trace-ID enthält Zeichen, die nicht hexadezimal sind.',
            'parent_id' => 'Die Parent-ID enthält Zeichen, die nicht hexadezimal sind.',
            'flags' => 'Die Flags enthalten Zeichen, die nicht hexadezimal sind.',
        ],
        'unparsable' => 'Das lässt sich nicht als traceparent-Header lesen.',
    ],

    'explainer' => [
        ['h2' => 'Was ein traceparent-Header ist'],
        ['p' => '<code>traceparent</code> ist der HTTP-Header, mit dem der Standard <a href="https://www.w3.org/TR/trace-context-2/">W3C Trace Context</a> einen Trace von einem Dienst zum nächsten trägt. Jedes OpenTelemetry-SDK schreibt ihn in ausgehende Requests und liest ihn aus eingehenden. So wird ein Span in einem Dienst zum Kind eines Spans in einem anderen.'],
        ['code' => 'anatomy'],
        ['h2' => 'Die vier Felder'],
        ['ul' => [
            '<strong>Version</strong> – zwei Hex-Ziffern, heute <code>00</code>. <code>ff</code> ist verboten.',
            '<strong>Trace-ID</strong> – 16 Byte als 32 Hex-Zeichen in Kleinbuchstaben, bei jedem Span des Traces gleich. Nur Nullen sind ungültig.',
            '<strong>Parent-ID</strong> – 8 Byte als 16 Hex-Zeichen: die Span-ID des Spans, von dem der Aufruf ausging. Nur Nullen sind ungültig.',
            '<strong>Trace-Flags</strong> – ein Byte. Bit 0 (<code>01</code>) ist <em>sampled</em>: Der Aufrufer hat diesen Trace möglicherweise aufgezeichnet. Level 2 ergänzt Bit 1 (<code>02</code>), <em>random</em>: Die sieben Byte ganz rechts in der Trace-ID sind zufällig, sie eignet sich also für konsistentes Sampling.',
        ]],
        ['h2' => 'Warum ein Header verworfen wird'],
        ['p' => 'Ein Empfänger, der den Header für fehlerhaft hält, muss ihn ignorieren und einen neuen Trace beginnen – ein kaputter Header löst also nie einen Fehler aus, sondern zerlegt einen Request stillschweigend in zwei Traces. Die üblichen Ursachen sind Hex in Großbuchstaben (die Spezifikation erlaubt nur Kleinbuchstaben), eine aufgefüllte oder abgeschnittene Trace-ID mit falscher Länge, eine ID aus lauter Nullen aus einem nicht initialisierten Kontext oder ein Proxy, der den Header umschreibt. Der Decoder oben sagt dir, welche davon es ist.'],
        ['h2' => 'Dem Trace folgen'],
        ['p' => 'Die Trace-ID ist der Schlüssel zu allem, was der Request berührt hat. In <a href=":home">Bilis</a> verknüpft dieselbe ID eine Logzeile mit ihrem Span und öffnet den ganzen Wasserfall über alle Dienste, die den Header weitergegeben haben. Wie du Traces über OTLP sendest, steht in <a href=":docs">der Dokumentation</a>.'],
    ],

    'anatomy' => [
        'version' => 'Version',
        'trace_id' => 'Trace-ID (32 Hex)',
        'parent_id' => 'Parent-ID (16)',
        'flags' => 'Flags',
    ],

    'faq' => [
        ['q' => 'Wie sieht ein traceparent-Header aus?', 'a' => 'Ein traceparent-Header sieht so aus: 00-4bf92f3577b34da6a3ce929d0e0e4736-00f067aa0ba902b7-01. Das sind eine zweistellige Version, eine 32-stellige Trace-ID, eine 16-stellige Parent-ID und zwei Stellen Flags, alles in hexadezimalen Kleinbuchstaben und durch Bindestriche getrennt. Dieses Beispiel stammt aus der W3C-Spezifikation.'],
        ['q' => 'Was bedeutet die 01 am Ende eines traceparent?', 'a' => 'Die letzten beiden Stellen sind die Trace-Flags, ein Bitfeld. 01 bedeutet sampled: Der Aufrufer hat diesen Trace möglicherweise aufgezeichnet. 00 bedeutet, dass er es nicht getan hat. 03 bedeutet sampled mit einer zufällig erzeugten Trace-ID, das zweite Flag, das Trace Context Level 2 ergänzt.'],
        ['q' => 'Was ist der Unterschied zwischen Trace-ID und Parent-ID?', 'a' => 'Die Trace-ID benennt den ganzen Request und bleibt in jedem Dienst gleich, den er durchläuft. Die Parent-ID benennt einen einzelnen Span, nämlich den, von dem dieser Aufruf ausging. Deshalb ersetzt jeder Dienst sie durch seine eigene Span-ID, bevor er den nächsten aufruft.'],
        ['q' => 'Was passiert, wenn ein traceparent-Header ungültig ist?', 'a' => 'Der Empfänger ignoriert ihn und beginnt einen neuen Trace. Der Request selbst schlägt nicht fehl, das Symptom ist also ein Request, der als zwei unzusammenhängende Traces erscheint. Hex in Großbuchstaben, eine falsche Länge und eine ID aus lauter Nullen sind häufige Ursachen.'],
        ['q' => 'Was ist der Unterschied zwischen traceparent und tracestate?', 'a' => 'traceparent trägt Trace-ID, Parent-ID und Flags in einem festen Format, das jeder Hersteller liest. tracestate ist ein optionaler Begleit-Header mit einer Liste herstellerspezifischer Schlüssel-Wert-Paare. Ein Trace läuft ohne tracestate weiter, aber nie ohne gültigen traceparent.'],
    ],
];
