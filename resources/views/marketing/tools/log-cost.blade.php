@php
    use App\Services\Tools\ToolText;

    /** @var \App\Services\Tools\LogVolumeEstimate $estimate */
    $fields = [
        'eps' => ['0.1', $estimate->eventsPerSecond],
        'size' => ['1', $estimate->averageEventBytes],
        'retention' => ['1', $estimate->retentionDays],
        'ingest' => ['0.01', $estimate->ingestPricePerGb],
        'index' => ['0.01', $estimate->indexPricePerMillion],
        'ratio' => ['0.5', $estimate->compressionRatio],
    ];

    $code = ['ratio' => <<<'SQL'
        SELECT
            formatReadableSize(sum(data_uncompressed_bytes)) AS raw,
            formatReadableSize(sum(data_compressed_bytes)) AS on_disk,
            round(sum(data_uncompressed_bytes) / sum(data_compressed_bytes), 1) AS ratio
        FROM system.columns
        WHERE table = 'otel_logs'
        SQL];
@endphp

<x-tools.page route="tools.log-cost"
              :title="__('tools/log-cost.title')"
              :description="__('tools/log-cost.description')"
              :heading="__('tools/log-cost.heading')"
              :answer="__('tools/log-cost.answer')"
              :faq="ToolText::faq('log-cost')">
    <form method="GET"
          action="{{ public_route('tools.log-cost') }}"
          data-tool-form
          class="grid gap-10 lg:grid-cols-2">
        <div class="grid content-start gap-5 sm:grid-cols-2">
            @foreach ($fields as $name => [$step, $value])
                <x-tools.field :id="'cost-'.$name"
                               :name="$name"
                               type="number"
                               inputmode="decimal"
                               min="0"
                               :step="$step"
                               :value="$value + 0"
                               :label="__('tools/log-cost.fields.'.$name.'.label')"
                               :hint="__('tools/log-cost.fields.'.$name.'.hint')" />
            @endforeach

            <div class="sm:col-span-2">
                <x-tools.submit>{{ __('tools/log-cost.submit') }}</x-tools.submit>
            </div>
        </div>

        <div data-tool-result
             aria-live="polite"
             class="grid content-start gap-6">
            <dl class="grid grid-cols-2 gap-px overflow-hidden rounded-xl border border-border bg-border">
                @foreach ([
                    'events_day' => ToolText::count($estimate->eventsPerDay()),
                    'events_month' => ToolText::count($estimate->eventsPerMonth()),
                    'ingested_day' => ToolText::gigabytes($estimate->gigabytesPerDay()),
                    'ingested_month' => ToolText::gigabytes($estimate->gigabytesPerMonth()),
                ] as $key => $value)
                    <div class="bg-background p-4">
                        <dt class="text-xs text-muted-foreground">{{ __('tools/log-cost.result.'.$key) }}</dt>
                        <dd class="mt-1 font-mono text-lg">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>

            <div class="rounded-xl border border-border bg-background p-5">
                <p class="text-xs font-medium tracking-wide text-muted-foreground uppercase">{{ __('tools/log-cost.result.bill') }}</p>
                <p class="mt-2 font-mono text-3xl tracking-tight"
                   data-test="cost-per-month">{{ ToolText::dollars($estimate->costPerMonth()) }}<span class="text-base text-muted-foreground"> {{ __('tools/log-cost.result.per_month') }}</span></p>
                <p class="mt-1 font-mono text-sm text-muted-foreground">{{ __('tools/log-cost.result.per_year', ['amount' => ToolText::dollars($estimate->costPerYear())]) }}</p>

                <ul class="mt-4 divide-y divide-border border-t border-border text-sm">
                    <li class="flex justify-between gap-4 py-2">
                        <span class="text-muted-foreground">{{ __('tools/log-cost.result.ingest_line', ['volume' => ToolText::gigabytes($estimate->gigabytesPerMonth()), 'price' => ToolText::dollars($estimate->ingestPricePerGb)]) }}</span>
                        <span class="font-mono">{{ ToolText::dollars($estimate->ingestCostPerMonth()) }}</span>
                    </li>
                    <li class="flex justify-between gap-4 py-2">
                        <span class="text-muted-foreground">{{ __('tools/log-cost.result.index_line', ['events' => ToolText::count($estimate->eventsPerMonth()), 'price' => ToolText::dollars($estimate->indexPricePerMillion)]) }}</span>
                        <span class="font-mono">{{ ToolText::dollars($estimate->indexCostPerMonth()) }}</span>
                    </li>
                </ul>
            </div>

            <div class="rounded-xl border border-border bg-background p-5">
                <p class="text-xs font-medium tracking-wide text-muted-foreground uppercase">{{ trans_choice('tools/log-cost.result.self_hosted', $estimate->retentionDays) }}</p>
                <p class="mt-2 font-mono text-3xl tracking-tight"
                   data-test="disk">{{ ToolText::gigabytes($estimate->diskGigabytes()) }}<span class="text-base text-muted-foreground"> {{ __('tools/log-cost.result.on_disk') }}</span></p>
                <p class="mt-1 text-sm leading-relaxed text-muted-foreground">{{ __('tools/log-cost.result.disk_note', ['raw' => ToolText::gigabytes($estimate->retainedGigabytes()), 'ratio' => ToolText::trimmed($estimate->compressionRatio, 2)]) }}</p>
            </div>
        </div>
    </form>

    <x-slot:explainer>
        <x-tools.prose :blocks="__('tools/log-cost.explainer', ['home' => route('home'), 'datadog' => route('compare.datadog')])"
                       :code="$code" />
    </x-slot:explainer>
</x-tools.page>
