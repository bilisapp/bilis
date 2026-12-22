<?php

return [
    'title' => 'OpenTelemetry Collector config generator',
    'description' => 'Generate an OpenTelemetry Collector YAML config for logs, traces and metrics over OTLP/HTTP, with a memory limit, exporter batching and a disk queue.',
    'heading' => 'OpenTelemetry Collector config generator',
    'answer' => 'This generator writes a complete OpenTelemetry Collector configuration that receives logs, traces and metrics and forwards them to any backend that accepts OTLP over HTTP. It sets a memory limit, exporter-level batching, retries and a queue on disk. The API key stays out of the form: the file reads it from an environment variable.',

    'fields' => [
        'endpoint' => ['label' => 'OTLP/HTTP endpoint', 'hint' => 'The base URL. The exporter adds /v1/logs, /v1/traces and /v1/metrics. Never put a key in it.'],
        'signals' => 'Signals',
        'signals_hint' => 'None ticked means all three.',
        'signal' => ['logs' => 'Logs', 'traces' => 'Traces', 'metrics' => 'Metrics'],
        'receivers' => 'Receivers',
        'receivers_hint' => 'None ticked means OTLP.',
        'receiver' => [
            'otlp' => 'OTLP, from your applications',
            'host_metrics' => 'Host metrics: CPU, memory, disk, network',
            'file_log' => 'Log files on this machine',
        ],
        'listen' => 'OTLP accepts from',
        'listen_local' => 'This machine only',
        'listen_all' => 'Any address',
        'memory' => ['label' => 'Memory limit (MiB)', 'hint' => 'For the heap. The process needs about 50 MiB more.'],
        'batch' => ['label' => 'Batch size (items)', 'hint' => 'Log records, spans or data points. 8,192 is the default.'],
        'flush' => ['label' => 'Flush after (ms)', 'hint' => 'Send a smaller batch after this long.'],
    ],
    'submit' => 'Generate',

    'result' => [
        'file' => 'config.yaml',
        'key' => 'Set <code class="font-mono text-foreground">:variable</code> in the Collector\'s environment. This page has no field for the key on purpose: every result here is a link, and a key in a link ends up in browser history, server logs and chat.',
    ],

    'notes' => [
        'path' => 'The endpoint ended in a signal path, which the exporter adds itself, so it was removed.',
        'grpc' => 'Port 4317 is the usual gRPC port, and this file sends OTLP over HTTP, which usually listens on 4318.',
        'plaintext' => 'The endpoint is plain http, so the API key would cross the network unencrypted.',
        'signal' => 'None of the chosen receivers produces :signal, so there is no pipeline for that signal.',
        'receiver' => 'The :receiver receiver produces none of the chosen signals, so it was left out.',
        'nothing' => 'None of the chosen receivers produces a chosen signal, so there is nothing to generate. Add the OTLP receiver or another signal.',
    ],
    'errors' => [
        'endpoint' => 'That endpoint cannot be used. Enter a plain http or https URL such as https://bilis.example.com/api, without a user name, query string or special characters.',
    ],

    'explainer' => [
        ['h2' => 'How to run it'],
        ['p' => 'The file is for the <em>contrib</em> distribution, <code>otelcol-contrib</code>, version 0.151 or newer. Older releases know the same components as <code>otlphttp</code>, <code>hostmetrics</code> and <code>filelog</code>. Save it as <code>config.yaml</code>, check it, then start the Collector with the key in its environment:'],
        ['code' => 'run'],
        ['p' => 'The Collector needs write access to <code>/var/lib/otelcol/storage</code>, where the queue lives. In a container, mount a volume there, or the queue is lost with the container.'],
        ['h2' => 'What each part is for'],
        ['ul' => [
            '<strong>memory_limiter</strong> comes first in every pipeline. Above its soft limit it refuses data, so senders that retry slow down instead of the Collector running out of memory. The spike limit is a fifth of the hard limit, as the Collector\'s documentation suggests. It also recommends setting <code>GOMEMLIMIT</code> to 80% of the hard limit.',
            '<strong>sending_queue.batch</strong> groups records into fewer, better compressed requests. It takes the place of the <code>batch</code> processor, which OpenTelemetry deprecated in Collector 0.167 and <a href="https://opentelemetry.io/blog/2026/collector-batching-migration/">plans to remove</a>.',
            '<strong>file_storage</strong> keeps the queue on disk, so what has not been sent yet survives a restart. It also remembers how far each log file was read.',
            '<strong>retry_on_failure</strong> tries a failed batch again for up to five minutes by default. After that the batch is dropped.',
        ]],
        ['h2' => 'What to change before production'],
        ['ul' => [
            'Point <code>file_log</code> at your own log files. By default it starts at the end of each file, so older lines are not sent.',
            'Keep the OTLP receiver on this machine unless other hosts must reach it. If you open it to any address, put it behind a firewall: it accepts data without authentication.',
            'If your backend expects another header than <code>Authorization: Bearer</code>, change it under <code>headers</code>.',
        ]],
        ['h2' => 'Sending to Bilis'],
        ['p' => 'For <a href=":home">Bilis</a> the endpoint is your instance\'s address followed by <code>/api</code>, and the key is a project API key. Bilis takes OTLP over HTTP only, not gRPC. Your services can still speak gRPC to the Collector on port 4317. See <a href=":shippers">shipping with a Collector</a>. For one Linux server, the <a href=":agent">server agent</a> installs and configures a Collector for you.'],
    ],

    'faq' => [
        ['q' => 'What does a minimal OpenTelemetry Collector config need?', 'a' => 'A Collector config needs at least one receiver, one exporter and a pipeline under service that connects them. A component that is defined but not listed in a pipeline does nothing. A memory limiter and a sending queue are optional, but without them a slow backend can cost you data.'],
        ['q' => 'Should I still use the batch processor in the OpenTelemetry Collector?', 'a' => 'Not in a new configuration. OpenTelemetry deprecated the batch processor in Collector 0.167 and plans to remove it. Batch in the exporter instead, with sending_queue and batch enabled. That way data waits in the exporter\'s queue, which can be kept on disk, rather than in the processor\'s memory.'],
        ['q' => 'How do I keep an API key out of the Collector config?', 'a' => 'Write ${env:NAME} where the value belongs and set the variable in the environment of the Collector process, for example from a systemd EnvironmentFile that only root can read or a Kubernetes secret. The file can then be committed and shared without the key.'],
        ['q' => 'What is the difference between ports 4317 and 4318?', 'a' => 'Port 4317 is the default for OTLP over gRPC and 4318 for OTLP over HTTP. They are not interchangeable: an exporter speaking gRPC to an HTTP port fails, and the other way round. The Collector\'s OTLP receiver can listen on both at once.'],
        ['q' => 'What is the difference between otelcol and otelcol-contrib?', 'a' => 'otelcol is the core distribution with a small set of components. otelcol-contrib also includes community components, among them the file_storage extension this configuration uses to keep its queue on disk. If a Collector reports an unknown type at startup, it is usually the core build.'],
    ],
];
