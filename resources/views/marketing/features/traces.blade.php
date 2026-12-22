@inject('limits', 'App\Services\Plans\PlanLimits')

<x-marketing.feature-page
    feature="traces"
    title="Distributed tracing"
    description="Follow one request through every service as a waterfall, see which step was slow or failed, and read the logs it wrote. Built on OpenTelemetry."
    lead="Follow one request through every service it touched. Each step is drawn to scale, so the slow one is the long one."
    :docs="['ingestion/traces', 'Send your first trace']"
    :next="['logs', 'alerts', 'autofix']"
    :points="[
        'The failure stands out' => 'Failed steps are marked in the waterfall. Pick one and read its query, its route and its exception.',
        'The logs are right there' => 'Every trace links to the lines written during that request, and every one of those lines links back.',
        'Spot the service slowing down' => 'See p95 and p99 for each service, and catch the one getting slower before anybody complains.',
    ]"
    :faq="[
        ['q' => 'Which tracing libraries work with Bilis?', 'a' => 'Any OpenTelemetry SDK that can export over HTTP, which covers Node, Python, Go, Java, .NET, PHP, Ruby and Rust. An OpenTelemetry Collector works too. You set the address and the API key, and spans start arriving.'],
        ['q' => 'How do I connect logs to traces?', 'a' => 'Include the trace id and span id in your log records, which most OpenTelemetry logging integrations do for you. Bilis then links the log line to its request and the request to its log lines, with nothing to configure in Bilis itself.'],
        ['q' => 'How long does Bilis keep traces?', 'a' => 'Bilis keeps the spans of a trace for '.$limits->retentionDays().' days by default. The summary in the trace list, with its duration, span count and errors, stays for '.config('legal.trace_summary_retention_days').' days. You can change both periods when you run Bilis on your own server.'],
    ]"
>
    @include('marketing.partials.home.waterfall')
</x-marketing.feature-page>
