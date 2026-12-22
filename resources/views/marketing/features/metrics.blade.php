@php
    /* Percent used, as the Hosts page shows it. */
    $hosts = [
        ['web-1', 34, 58, 41],
        ['web-2', 31, 55, 40],
        ['worker-1', 72, 91, 63],
        ['db-1', 22, 67, 78],
    ];
    $memory = [38, 41, 43, 47, 50, 52, 57, 60, 62, 66, 70, 72, 75, 79, 82, 84, 88, 91];
@endphp

<x-marketing.feature-page
    feature="metrics"
    title="Metrics, servers and dashboards"
    description="Chart what your app and servers measure. Watch CPU, memory and disk on every host, split any OpenTelemetry metric, and keep the charts you use."
    lead="Chart what your app and your servers measure. Keep the charts you use on a dashboard your whole team shares."
    :docs="['ingestion/metrics', 'Send your first metric']"
    :next="['alerts', 'logs', 'agent']"
    :points="[
        'The maths is done' => 'Counters are drawn as rates and histograms as p50, p95 and p99. Pick a metric and the chart is already the right one.',
        'Split it by anything' => 'Break one line into a line per route, region or customer, using whatever your app attached to it.',
        'Dashboards that stay in step' => 'Save a chart once and put it on as many dashboards as you like. Change it, and it changes everywhere.',
    ]"
    :faq="[
        ['q' => 'How do I monitor a Linux server with Bilis?', 'a' => 'Run the install command from your project page as root. It installs the official OpenTelemetry Collector as a service and starts sending CPU, memory, disk and network metrics, system logs, and Docker container stats when Docker is present. The server then appears on the Hosts page.'],
        ['q' => 'Which metric types does Bilis support?', 'a' => 'Bilis accepts every OpenTelemetry metric type: gauges, sums, histograms, exponential histograms and summaries, with cumulative or delta values. They arrive over HTTP from any OpenTelemetry SDK or Collector, using the same project key as your logs and traces.'],
        ['q' => 'Can I get an alert when a metric crosses a threshold?', 'a' => 'Yes. An alert rule can watch any metric and send an email, a Slack message or a signed webhook. When a server starts reporting, Bilis sets up rules for a nearly full disk, memory pressure and a host that stops reporting, and you can tune them.'],
    ]"
>
    <div class="grid gap-6 lg:grid-cols-[1fr_24rem]">
        <x-ui.panel title="Hosts" meta="last hour" role="img" aria-label="Four example servers with their CPU, memory and disk use. Memory on worker-1 is at 91 percent.">
            <div class="column-header grid grid-cols-[5rem_repeat(3,1fr)] gap-5 border-b border-border px-5 py-2">
                <span>Host</span><span>CPU</span><span>Memory</span><span>Disk</span>
            </div>
            @foreach ($hosts as [$host, $cpu, $used, $disk])
                <div @class(['grid flex-1 grid-cols-[5rem_repeat(3,1fr)] items-center gap-5 px-5 py-4', 'border-b border-border/60' => ! $loop->last])>
                    <span class="truncate font-mono text-xs font-medium">{{ $host }}</span>
                    @foreach ([$cpu, $used, $disk] as $value)
                        <span>
                            <span class="font-mono text-xs tabular-nums">{{ $value }}%</span>
                            <span class="mt-1.5 block h-1 rounded-full bg-muted">
                                <span class="block h-full rounded-full {{ $value >= 90 ? 'bg-magnitude-4' : ($value >= 70 ? 'bg-magnitude-3' : 'bg-magnitude-2') }}" style="width: {{ $value }}%"></span>
                            </span>
                        </span>
                    @endforeach
                </div>
            @endforeach
        </x-ui.panel>
        <x-ui.panel title="Memory" meta="worker-1" role="img" aria-label="Memory on worker-1 climbing steadily from 38 to 91 percent since the last deploy.">
            <div class="flex h-56 items-end gap-1 px-5 pt-6">
                @foreach ($memory as $value)
                    <span class="flex-1 rounded-t-xs bg-chart-1" style="height: {{ $value }}%"></span>
                @endforeach
            </div>
            <div class="flex justify-between border-t border-border px-5 py-3 text-caption text-muted-foreground">
                <span>Deploy</span><span>Now, 91%</span>
            </div>
        </x-ui.panel>
    </div>

    <x-slot:detail heading="A server, in one command." lead="It installs the official OpenTelemetry Collector and starts sending. Create a key and Bilis hands you the command, ready to paste.">
        <pre class="overflow-x-auto rounded-lg bg-background px-5 py-4 font-mono text-caption leading-6 ring-1 ring-border"><code>curl -fsSL {{ rtrim((string) config('app.url'), '/') }}/install.sh \
  | sudo BILIS_API_KEY=bilis_&hellip; sh</code></pre>
        <ul class="mt-6 divide-y divide-border border-y border-border text-sm text-muted-foreground">
            <li class="py-3"><strong class="font-semibold text-foreground">Host metrics.</strong> CPU, memory, load, disks and network.</li>
            <li class="py-3"><strong class="font-semibold text-foreground">System logs.</strong> Everything the machine’s services write, by service.</li>
            <li class="py-3"><strong class="font-semibold text-foreground">Containers.</strong> Docker stats, when Docker is there.</li>
        </ul>
    </x-slot:detail>
</x-marketing.feature-page>
