<?php

return [
    'title' => 'Unix timestamp converter: date to epoch and back',
    'description' => 'Convert a date to a Unix timestamp, or an epoch timestamp to a date, in seconds, milliseconds, microseconds and nanoseconds. Any time zone.',
    'heading' => 'Unix timestamp converter: date to epoch, epoch to date',
    'intro' => 'Type a date to get its Unix timestamp, or paste an epoch timestamp, in seconds or milliseconds, to get the date. The unit is detected from the number\'s length, and you get every unit at once, exact to the nanosecond.',

    'fields' => [
        'value' => 'Timestamp or date',
        'placeholder' => '2026-12-10 14:30:00 or 1796913000 — empty for now',
        'unit' => 'Unit',
        'timezone' => 'Time zone',
    ],
    'units' => [
        'auto' => 'Detect',
        's' => 'Seconds',
        'ms' => 'Milliseconds',
        'us' => 'Microseconds',
        'ns' => 'Nanoseconds',
    ],
    'examples' => [
        'to_timestamp' => 'Date to timestamp:',
        'to_date' => 'Timestamp to date:',
        'milliseconds' => 'Milliseconds to date:',
    ],
    'submit' => 'Convert',

    'result' => [
        'now' => 'The current time, when this page was rendered.',
        'read_as' => [
            's' => 'Read as seconds — :relative.',
            'ms' => 'Read as milliseconds — :relative.',
            'us' => 'Read as microseconds — :relative.',
            'ns' => 'Read as nanoseconds — :relative.',
            'date' => 'Read as a date — :relative.',
        ],
    ],

    'errors' => [
        'negative' => 'Negative timestamps are before 1970; OTLP time fields are unsigned and cannot hold them.',
        'before_epoch' => 'Dates before 1970 cannot be written as an OTLP timestamp, which is unsigned.',
        'past_limit' => 'That is past 2262-04-11, the last instant a 64-bit nanosecond timestamp can hold.',
        'unreadable' => 'That is neither a number nor a date we can read. Try 1700000000, 1700000000123 or 2026-10-09T14:30:00Z.',
    ],

    'explainer' => [
        ['h2' => 'Convert a date to a Unix timestamp in code'],
        ['p' => 'Each line gives <code>1796913000</code>, the timestamp of 2026-12-10 14:30:00 UTC. Name the time zone every time: JavaScript and Python, for example, read a date and time without one in the machine\'s local zone, so the same code can give one number on a laptop and another on a server.'],
        ['head' => ['Language', 'Date to timestamp, in seconds'], 'table' => 'languages'],
        ['h2' => 'Milliseconds to date, and date to milliseconds'],
        ['p' => 'A 13-digit timestamp is in milliseconds. Paste <code>1796913000000</code> above to get its date, 2026-12-10 14:30:00 UTC, or type a date and read the Milliseconds row. To turn milliseconds into seconds, divide by 1,000 and drop the remainder.'],
        ['p' => 'JavaScript counts in milliseconds, so <code>new Date(1796913000000)</code> is right and <code>new Date(1796913000)</code> lands in January 1970. A date that comes out as 1970 was almost always seconds read as milliseconds.'],
        ['h2' => 'Which unit is my timestamp in?'],
        ['p' => 'Count the digits. A Unix timestamp for any date between 2001 and 2286 has 10 digits in seconds, 13 in milliseconds, 16 in microseconds and 19 in nanoseconds. The converter uses the same rule — up to 11 digits is seconds, 12–14 milliseconds, 15–17 microseconds, anything longer nanoseconds — and you can override it with the unit picker when a value is ambiguous.'],
        ['head' => ['Unit', 'Digits today', 'Where you meet it'], 'rows' => [
            ['Seconds', '10', '<code>date +%s</code>, PHP <code>time()</code>, Python <code>int(time.time())</code>, JWT <code>exp</code>'],
            ['Milliseconds', '13', 'JavaScript <code>Date.now()</code>, Java <code>System.currentTimeMillis()</code>'],
            ['Microseconds', '16', 'PostgreSQL internals, Python <code>time.time_ns() // 1000</code>'],
            ['Nanoseconds', '19', 'OpenTelemetry <code>timeUnixNano</code>, Go <code>UnixNano()</code>, <code>date +%s%N</code>'],
        ]],
        ['h2' => 'Nanoseconds in OpenTelemetry'],
        ['p' => 'OTLP carries every time as <code>fixed64</code> nanoseconds since the epoch — <code>timeUnixNano</code> on a log record, <code>startTimeUnixNano</code> and <code>endTimeUnixNano</code> on a span. In OTLP/JSON the value is written as a <em>string</em>, because a 19-digit integer does not fit in a JavaScript number: <code>1760020200123456789</code> parsed as a double comes back as <code>1760020200123456800</code>. This converter never passes the value through a float, so the last digits survive. The field is unsigned, so dates before 1970 cannot be expressed, and the largest value a signed 64-bit integer holds is 2262-04-11.'],
        ['h2' => 'Storing them'],
        ['p' => 'ClickHouse keeps nanosecond time in <code>DateTime64(9)</code>, which is what the OpenTelemetry exporter\'s tables use and what <a href=":home">Bilis</a> stores logs, spans and metrics in. The literal on the last line above can be pasted straight into a query\'s <code>WHERE</code>.'],
    ],

    'faq' => [
        ['q' => 'How do I convert a date to a Unix timestamp?', 'a' => 'Type the date into the converter, pick the time zone it was written in, and read the Seconds row. 2026-12-10 14:30:00 UTC is 1796913000. A date that carries its own offset, such as 2026-12-10T15:30:00+01:00, is read with that offset whatever zone is selected.'],
        ['q' => 'Is my timestamp in seconds, milliseconds or nanoseconds?', 'a' => 'Count the digits. For any date between 2001 and 2286, seconds have 10 digits, milliseconds 13, microseconds 16 and nanoseconds 19.'],
        ['q' => 'What is POSIX time?', 'a' => 'The same thing as Unix time or epoch time: the number of seconds since 1970-01-01 00:00:00 UTC, with every day counted as exactly 86,400 seconds. Leap seconds are not counted.'],
        ['q' => 'What is the current epoch time?', 'a' => 'Leave the field empty and the converter shows the current time in every unit, read from our server when the result was rendered.'],
        ['q' => 'Does a Unix timestamp have a time zone?', 'a' => 'No. It names one instant, and that instant has the same number everywhere. A time zone only matters when you turn a written date into a timestamp, or a timestamp back into a local date.'],
        ['q' => 'What happens to Unix timestamps in 2038?', 'a' => 'A signed 32-bit integer runs out at 2147483647, which is 2038-01-19 03:14:07 UTC. Systems that store the seconds in 64 bits are not affected.'],
    ],
];
