@inject('limits', 'App\Services\Plans\PlanLimits')

@php
    $queries = [
        '"connection refused"' => 'The exact phrase, in upper or lower case',
        'service:checkout level:>=warn' => 'Warnings and worse, from one service',
        '@http.status_code:>=500' => 'Every server error',
        '@http.route:/api/*' => 'Every route under /api',
        '-service:reports level:error' => 'Errors, without the noisy one',
    ];
@endphp

<x-marketing.feature-page
    feature="logs"
    title="Log search and live tail"
    description="Search every line your services write by word, service, level or any attribute, tail new lines live, and jump from a log line to the request behind it."
    lead="Search every line your services write. Narrow it by service, level or anything your app attached, and you’re at the one that explains it."
    :docs="['log-search', 'See the query language']"
    :next="['traces', 'issues', 'agent']"
    :points="[
        'From a line to its request' => 'A line that carries a trace id opens the whole request beside it, so the error and the slow call behind it are one investigation.',
        'Watch a deploy land' => 'Go live and new lines arrive under the filters you already set. Scroll back to read, and the stream waits for you.',
        'Share what you found' => 'The search lives in the address bar. Paste the link into chat and your team sees the same lines.',
    ]"
    :faq="[
        ['q' => 'How do I send logs to Bilis?', 'a' => 'Use any OpenTelemetry SDK or Collector over HTTP, a Sentry SDK, or a plain JSON request where only the message is required. On a Linux server, one command installs an agent that sends the system logs. Each project has its own API key.'],
        ['q' => 'Can I search logs by a custom attribute?', 'a' => 'Yes. Put an at sign in front of the attribute name, for example @user.id:1842 or @http.status_code:>=500. Bilis suggests the names and values found in your recent lines as you type, so you do not need to remember them.'],
        ['q' => 'How long does Bilis keep logs?', 'a' => 'Bilis keeps log lines for '.$limits->retentionDays().' days by default and then deletes them automatically. If you run Bilis on your own server you can change that period to whatever suits your disk, with a single database statement described in the documentation.'],
    ]"
>
    @include('marketing.features.log-stream')

    <x-slot:detail heading="Type what you’d say out loud." lead="A word finds a word. Add a filter when you want fewer lines. Suggestions fill in the names, so there is nothing to memorise.">
        <x-marketing.fact-list mono :entries="$queries" />
    </x-slot:detail>
</x-marketing.feature-page>
