<x-marketing.feature-page
    feature="issues"
    title="Error tracking"
    description="Repeated exceptions become one issue with its stack trace, breadcrumbs and request. Works with your Sentry SDK, and tells you when a fixed error returns."
    lead="Repeats of the same exception become one issue, with its stack trace and what led up to it. Fix it once and move on."
    :docs="['ingestion/sentry', 'Connect a Sentry SDK']"
    :next="['autofix', 'logs', 'alerts']"
    :points="[
        'Everything you need to fix it' => 'The stack with the code around each frame, the steps before the crash, the request, the user and the runtime, on one page.',
        'It knows when it’s back' => 'Resolve an issue, and if the error returns it is marked as regressed and you hear about it.',
        'Hear about new ones first' => 'A new issue sends an email from day one. Send it to Slack or a webhook as well.',
    ]"
    :faq="[
        ['q' => 'Can I use Bilis with my existing Sentry SDK?', 'a' => 'Yes. Point the DSN of your Sentry SDK at your Bilis project and its exceptions arrive in Bilis. They are grouped into issues with a stack trace, breadcrumbs, an event count and a resolve button. Your application code stays as it is.'],
        ['q' => 'How does Bilis group errors into issues?', 'a' => 'Bilis builds a fingerprint from the exception and where it happened, as each error arrives. Errors with the same fingerprint join the same issue, so a failure that repeats all night is one row in the list with a count and a trend.'],
        ['q' => 'Do I need a separate SDK for error tracking?', 'a' => 'No. If you already send logs over OpenTelemetry, any record at error level that names an exception type or carries a readable stack trace becomes part of an issue. Text stack traces from PHP, JavaScript, Java, Python, Ruby and Go are read.'],
    ]"
>
    @include('marketing.partials.home.product-frame')
</x-marketing.feature-page>
