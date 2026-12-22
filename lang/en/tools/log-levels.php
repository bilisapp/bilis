<?php

return [
    'title' => 'Log levels explained and mapped',
    'description' => 'Log levels across syslog, PSR-3, Python, Log4j, Go slog, pino, .NET and Ruby — numbers, names, and where each lands on the OpenTelemetry severity scale.',
    'heading' => 'Log levels, mapped across languages',
    'answer' => 'Log levels rank how serious a log line is, from TRACE through DEBUG, INFO, WARN and ERROR to FATAL. Every system numbers them its own way: syslog counts down from 7, Python counts up in tens and Go starts below zero. OpenTelemetry puts all of them on one scale from 1 to 24.',

    'field' => 'Level name or number',
    'placeholder' => 'warning, CRIT, 40, 17…',
    'submit' => 'Look up',

    'result' => [
        'example' => 'An example: what <span class="font-mono text-foreground">:level</span> means. Type any other level to look it up.',
        'none' => 'Nothing calls a level <span class="font-mono text-foreground">:level</span>. A record sent with an unrecognised severity text and no number is stored as unspecified (severity 0) — send <code class="font-mono">SeverityNumber</code> to be sure.',
        'as_text' => 'As a severity text, <span class="font-mono">:level</span> reads as',
        'as_number' => 'As an OpenTelemetry SeverityNumber, :level is',
    ],

    'table' => [
        'level' => 'Level',
        'value' => 'Value',
    ],

    'explainer' => [
        ['h2' => 'The OpenTelemetry severity scale'],
        ['p' => 'OpenTelemetry gives every log record a <code>SeverityNumber</code> from 1 to 24, in six ranges of four, and an optional <code>SeverityText</code> holding whatever the source called the level. Within a range, a higher number is more severe — <code>ERROR2</code> (18) is worse than <code>ERROR</code> (17). Zero means unspecified.'],
        ['head' => ['Range', 'Numbers', 'Meaning'], 'rows' => [
            ['<code>TRACE</code>', '1–4', 'Step-by-step detail, usually off in production.'],
            ['<code>DEBUG</code>', '5–8', 'Diagnostics a developer reads while chasing a bug.'],
            ['<code>INFO</code>', '9–12', 'Normal events worth a record: a request served, a job done.'],
            ['<code>WARN</code>', '13–16', 'Something unexpected that the system recovered from.'],
            ['<code>ERROR</code>', '17–20', 'An operation failed; someone may need to look.'],
            ['<code>FATAL</code>', '21–24', 'The process or service cannot continue.'],
        ]],
        ['h2' => 'Why the native numbers disagree'],
        ['p' => 'Each system picked its own direction and spacing. Syslog (RFC 5424) numbers from 0, Emergency, down to 7, Debug, because lower meant more urgent on the wire. Log4j kept that direction in hundreds. Python and pino count up in tens, PSR-3 implementations such as Monolog count up in hundreds with half-steps for Notice and Alert, and Go\'s <code>slog</code> puts Info at 0 so that Debug is negative. None of those numbers can be compared directly, which is exactly the problem a shared scale solves.'],
        ['h2' => 'How the right-hand column is decided'],
        ['p' => 'When a record arrives with only a level <em>name</em>, the name is matched case-insensitively against a list of aliases — <code>warning</code> and <code>warn</code> are both 13, <code>critical</code> is 18, <code>alert</code> 19, <code>emergency</code> and <code>fatal</code> 21. The column above is computed by that same function in <a href=":home">Bilis</a>\'s ingest path, so it is what Bilis stores. An SDK that sends <code>SeverityNumber</code> itself always wins: if your exporter maps Python\'s <code>CRITICAL</code> to <code>FATAL</code>, that is what you will see.'],
        ['h2' => 'Choosing a level'],
        ['p' => 'Log at <strong>ERROR</strong> when something failed and the failure is not handled further up; <strong>WARN</strong> when it was handled but should not keep happening; <strong>INFO</strong> for the events you would want in a timeline of an incident; <strong>DEBUG</strong> for what you need only while fixing one. Missed alerts and noisy ones often both come from getting the first two wrong.'],
    ],

    'faq' => [
        ['q' => 'What are the log levels in order of severity?', 'a' => 'From least to most severe: TRACE, DEBUG, INFO, WARN, ERROR, FATAL. Those are the six ranges OpenTelemetry defines. Many systems use a subset or add steps between them, such as syslog\'s Notice between Info and Warning, and Critical and Alert between Error and Emergency.'],
        ['q' => 'What are the syslog severity levels?', 'a' => 'RFC 5424 defines eight syslog severities: 0 Emergency, 1 Alert, 2 Critical, 3 Error, 4 Warning, 5 Notice, 6 Informational and 7 Debug. A lower number is more severe, which is the opposite of Python, pino and OpenTelemetry.'],
        ['q' => 'What is the difference between WARN and ERROR?', 'a' => 'An ERROR says an operation failed: a request was not served, a job did not finish. A WARN says something unexpected happened but the system recovered, such as a retry that succeeded. If nobody would ever act on it, it is neither, and INFO is the better level.'],
        ['q' => 'What does an OpenTelemetry SeverityNumber of 17 mean?', 'a' => 'SeverityNumber 17 is ERROR, the lowest of the four error values. OpenTelemetry reserves 17 to 20 for errors, and a higher number within the range is worse. The severity numbers 13 to 16 are warnings and 21 to 24 are fatal errors.'],
        ['q' => 'Which log level should I use in production?', 'a' => 'INFO is the usual threshold in production: it keeps the events that explain an incident and leaves out the step-by-step detail of DEBUG and TRACE. Lower it to DEBUG for one service while you chase a bug, then put it back, because debug output can multiply log volume.'],
    ],
];
