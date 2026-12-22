<?php

return [
    'title' => 'Traceparent decoder & generator',
    'description' => 'Decode and validate a W3C Trace Context traceparent header — version, trace id, parent span id, sampled flag — or generate a fresh valid one.',
    'heading' => 'Traceparent decoder & generator',
    'answer' => 'A traceparent is the W3C Trace Context header that carries a trace from one service to the next. It has four dash-separated fields: version, trace id, parent id and flags. Paste one to decode it and see whether a strict receiver would accept it, or generate a valid one to test with.',

    'submit' => 'Decode',
    'generate' => 'Generate a new one',

    'result' => [
        'generated' => 'A fresh header with random ids, sampled. Generate again for another.',
        'valid' => 'Valid. A W3C-compliant receiver will continue this trace.',
        'version' => 'Version',
        'version_current' => 'The only version defined so far.',
        'version_future' => 'A future version: read the first four fields, ignore the rest.',
        'flags' => 'Flags',
        'sampled_on' => 'sampled on',
        'sampled_off' => 'sampled off',
        'random_on' => 'random on',
        'random_off' => 'random off',
        'unknown_bits' => 'unknown bits set',
        'trace_id' => 'Trace id',
        'trace_id_note' => '16 bytes, shared by every span in the trace.',
        'parent_id' => 'Parent id',
        'parent_id_note' => '8 bytes: the span id of the caller.',
    ],

    'errors' => [
        'empty' => 'Paste a traceparent value to decode it.',
        'uppercase' => 'The value contains uppercase hex. The spec allows lowercase only, so a strict receiver drops this header and starts a new trace.',
        'version_ff' => 'Version ff is forbidden by the spec.',
        'extra_fields' => 'Version 00 has exactly four fields; this one has more after the flags.',
        'zero_trace_id' => 'The trace id is all zeroes, which the spec defines as invalid.',
        'zero_parent_id' => 'The parent id is all zeroes, which the spec defines as invalid.',
        'too_few_fields' => 'A traceparent has four dash-separated fields — version, trace id, parent id, flags — and this has :count.',
        'length' => [
            'version' => 'The version must be :expected hex characters; it is :actual.',
            'trace_id' => 'The trace id must be :expected hex characters; it is :actual.',
            'parent_id' => 'The parent id must be :expected hex characters; it is :actual.',
            'flags' => 'The flags must be :expected hex characters; they are :actual.',
        ],
        'not_hex' => [
            'version' => 'The version contains characters that are not hex.',
            'trace_id' => 'The trace id contains characters that are not hex.',
            'parent_id' => 'The parent id contains characters that are not hex.',
            'flags' => 'The flags contain characters that are not hex.',
        ],
        'unparsable' => 'This does not parse as a traceparent header.',
    ],

    'explainer' => [
        ['h2' => 'What a traceparent header is'],
        ['p' => '<code>traceparent</code> is the HTTP header the <a href="https://www.w3.org/TR/trace-context-2/">W3C Trace Context</a> standard uses to carry a trace from one service to the next. Every OpenTelemetry SDK writes it on outgoing requests and reads it on incoming ones, which is how a span in one service becomes the child of a span in another.'],
        ['code' => 'anatomy'],
        ['h2' => 'The four fields'],
        ['ul' => [
            '<strong>version</strong> — two hex digits, <code>00</code> today. <code>ff</code> is forbidden.',
            '<strong>trace id</strong> — 16 bytes as 32 lowercase hex characters, the same for every span in the trace. All zeroes is invalid.',
            '<strong>parent id</strong> — 8 bytes as 16 hex characters: the span id of the span that made the call. All zeroes is invalid.',
            '<strong>trace flags</strong> — one byte. Bit 0 (<code>01</code>) is <em>sampled</em>: the caller may have recorded this trace. Level 2 adds bit 1 (<code>02</code>), <em>random</em>: the trace id\'s right-most seven bytes are random, so it can be used for consistent sampling.',
        ]],
        ['h2' => 'Why a header gets dropped'],
        ['p' => 'A receiver that finds the header malformed must ignore it and start a new trace — so a bad header never errors, it silently splits one request into two traces. The usual causes are uppercase hex (the spec allows only lowercase), a trace id padded or truncated to the wrong length, an all-zero id from an uninitialised context, or a proxy that rewrites the header. The decoder above names which one it is.'],
        ['h2' => 'Following the trace'],
        ['p' => 'The trace id is the key to everything the request touched. In <a href=":home">Bilis</a>, the same id links a log line to its span and opens the whole waterfall, across every service that passed the header on. See <a href=":docs">the docs</a> for sending traces over OTLP.'],
    ],

    'anatomy' => [
        'version' => 'version',
        'trace_id' => 'trace id (32 hex)',
        'parent_id' => 'parent id (16)',
        'flags' => 'flags',
    ],

    'faq' => [
        ['q' => 'What does a traceparent header look like?', 'a' => 'A traceparent header looks like 00-4bf92f3577b34da6a3ce929d0e0e4736-00f067aa0ba902b7-01: a two-digit version, a 32-digit trace id, a 16-digit parent id and two digits of flags, all lowercase hex and separated by dashes. That one is the example the W3C specification uses.'],
        ['q' => 'What does the 01 at the end of a traceparent mean?', 'a' => 'The last two digits are the trace flags, a bit field. 01 means sampled: the caller may have recorded this trace. 00 means it did not. 03 means sampled with a randomly generated trace id, the second flag that Trace Context Level 2 adds.'],
        ['q' => 'What is the difference between a trace id and a parent id?', 'a' => 'The trace id names the whole request and stays the same in every service it passes through. The parent id names one span, the one that made this call, so each service replaces it with its own span id before calling the next.'],
        ['q' => 'What happens when a traceparent header is invalid?', 'a' => 'The receiver ignores it and starts a new trace. The request itself does not fail, so the symptom is one request showing up as two unrelated traces. Uppercase hex, a wrong length and an all-zero id are common causes.'],
        ['q' => 'What is the difference between traceparent and tracestate?', 'a' => 'traceparent carries the trace id, parent id and flags in one fixed format that every vendor reads. tracestate is an optional companion header holding a list of vendor-specific key and value pairs. A trace continues without tracestate, but never without a valid traceparent.'],
    ],
];
