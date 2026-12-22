@php($errors = [8, 11, 7, 9, 12, 8, 10, 9, 13, 10, 24, 61, 88, 100, 94, 72, 30, 12, 9, 8])

<x-marketing.feature-page
    feature="alerts"
    title="Alerts on logs, traces and metrics"
    description="Alert on logs, traces and metrics by email, Slack or signed webhook. Recommended rules for errors, slow services and full disks are set up for you."
    lead="Useful rules switch on as soon as your data arrives. The message reaches you by email, Slack or webhook, with a link to what happened."
    :docs="['alerting', 'How alert rules work']"
    :next="['issues', 'uptime', 'metrics']"
    :points="[
        'See it before you save it' => 'The editor draws your rule over the last 24 hours, so you know how often it would have fired.',
        'One message, not fifty' => 'You hear when it starts and when it’s over. A blip that clears itself stays quiet.',
        'Silence counts too' => 'A service or server that stops reporting can fire an alert, which is often the one that matters.',
    ]"
    :faq="[
        ['q' => 'What can Bilis alert on?', 'a' => 'Anything it stores. A rule can count log lines, measure an error rate, follow the p95 or p99 duration of a service, or watch any metric, for one project or all of them. Channels can also announce new and returning issues and failed uptime checks.'],
        ['q' => 'How quickly does an alert arrive?', 'a' => 'Rules run as often as every minute, and a message usually follows one to two minutes after that, plus any time you asked the condition to hold. That holding time is yours to set, and it is what keeps short blips from sending messages.'],
        ['q' => 'Can I connect Bilis alerts to my on-call tool?', 'a' => 'Yes, through a webhook. Bilis sends each alert as signed JSON in the Standard Webhooks format. Point the channel at an endpoint that turns the payload into what your on-call tool expects, and your existing rota and escalation take it from there.'],
    ]"
>
    <x-ui.panel title="Error spike" meta="checkout">
        <div class="grid lg:grid-cols-[1fr_22rem]">
            <div class="p-6" role="img" aria-label="Errors on checkout climb above the alert threshold and fall back below it.">
                <div class="relative flex h-56 items-end gap-1 border-b border-border">
                    @foreach ($errors as $value)
                        <span class="flex-1 rounded-t-xs {{ $value > 40 ? 'bg-severity-error' : 'bg-muted-foreground/35' }}" style="height: {{ $value }}%"></span>
                    @endforeach
                    <span class="absolute inset-x-0 border-t border-dashed border-foreground" style="bottom: 40%"></span>
                    <span class="absolute left-0 pb-1 text-caption text-muted-foreground" style="bottom: 40%">3× the usual peak</span>
                </div>
            </div>
            <ol class="flex flex-col justify-center gap-6 border-t border-border p-6 lg:border-t-0 lg:border-l">
                <li>
                    <p class="text-sm font-semibold text-severity-error">Firing: Error spike</p>
                    <p class="mt-1 text-sm text-muted-foreground">checkout is logging 4.2× its usual peak.</p>
                </li>
                <li>
                    <p class="text-sm font-semibold">Resolved: Error spike</p>
                    <p class="mt-1 text-sm text-muted-foreground">checkout is back to normal after 12 minutes.</p>
                </li>
            </ol>
        </div>
    </x-ui.panel>

    <x-slot:detail heading="Six good rules, already written." lead="Each one switches on when you send the data it watches. Tune it, or turn it off and it stays off.">
        <x-marketing.fact-list :entries="[
            'Error spike' => 'Errors pass three times their usual daily peak.',
            'High error rate' => 'More than 5% of a service’s requests fail.',
            'Slower than last week' => 'A service takes twice as long as it did a week ago.',
            'Disk almost full' => 'A filesystem passes 90%.',
            'Memory pressure' => 'A server stays above 95% memory.',
            'Host stopped reporting' => 'A server goes quiet for ten minutes.',
        ]" />
    </x-slot:detail>
</x-marketing.feature-page>
