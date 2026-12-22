@php
    use App\Services\Tools\ToolText;

    /** @var \App\Services\Tools\PercentileEstimate $estimate */
    $number = fn (float $value): string => ToolText::trimmed($value);

    $bucketLabel = fn (array $bucket): string => match (true) {
        $bucket['upper'] === null => __('tools/percentile.result.above', ['lower' => $number($bucket['lower'])]),
        $bucket['lower'] === null => __('tools/percentile.result.up_to', ['upper' => $number($bucket['upper'])]),
        default => __('tools/percentile.result.range', ['lower' => $number($bucket['lower']), 'upper' => $number($bucket['upper'])]),
    };

    $certainty = fn (array $row): string => match (true) {
        $row['upper'] === null => __('tools/percentile.result.open', ['lower' => $number($row['lower'])]),
        $row['lower'] === null => __('tools/percentile.result.open_low', ['upper' => $number($row['upper'])]),
        default => __('tools/percentile.result.between', ['lower' => $number($row['lower']), 'upper' => $number($row['upper'])]),
    };

    $formula = "rank     = percentile / 100 × total count\nestimate = lower + (upper - lower) × (rank - count before) / count in bucket";
@endphp

<x-tools.page route="tools.percentile"
              :title="__('tools/percentile.title')"
              :description="__('tools/percentile.description')"
              :heading="__('tools/percentile.heading')"
              :answer="__('tools/percentile.answer')"
              :faq="ToolText::faq('percentile')">
    <form method="GET"
          action="{{ public_route('tools.percentile') }}"
          data-tool-form
          class="grid gap-10 lg:grid-cols-2">
        <div class="grid content-start gap-5">
            @foreach (['bounds' => $estimate->boundsInput, 'counts' => $estimate->countsInput] as $name => $value)
                <x-tools.field :id="'percentile-'.$name"
                               :name="$name"
                               autocomplete="off"
                               spellcheck="false"
                               :value="$value"
                               :label="__('tools/percentile.fields.'.$name.'.label')"
                               :hint="__('tools/percentile.fields.'.$name.'.hint')" />
            @endforeach

            <div>
                <x-tools.submit>{{ __('tools/percentile.submit') }}</x-tools.submit>
            </div>
        </div>

        <div data-tool-result
             aria-live="polite"
             class="grid content-start gap-6">
            @if ($estimate->error !== null)
                <p class="rounded-lg border border-border bg-background px-4 py-3 text-sm text-severity-error"
                   data-test="percentile-error">{{ $estimate->error }}</p>
            @else
                <dl class="grid gap-px overflow-hidden rounded-xl border border-border bg-border sm:grid-cols-2">
                    @foreach ($estimate->percentiles() as $row)
                        <div class="bg-background p-4">
                            <dt class="font-mono text-xs text-muted-foreground">p{{ $row['percentile'] }}</dt>
                            <dd class="mt-1 font-mono text-2xl tracking-tight"
                                data-test="percentile-p{{ $row['percentile'] }}">{{ $number($row['value']) }}</dd>
                            <dd class="mt-1 text-xs leading-relaxed text-muted-foreground">{{ $certainty($row) }}</dd>
                        </div>
                    @endforeach
                </dl>

                <div class="overflow-x-auto rounded-xl border border-border bg-background">
                    <table class="w-full text-sm">
                        <caption class="px-4 py-3 text-left text-xs text-muted-foreground">{{ ToolText::choice('percentile.result.observations', (int) $estimate->total(), ['formatted' => $number($estimate->total()), 'buckets' => count($estimate->counts)]) }}</caption>
                        <thead class="text-left text-xs text-muted-foreground">
                            <tr>
                                <th scope="col"
                                    class="px-4 py-2 font-medium">{{ __('tools/percentile.result.bucket') }}</th>
                                <th scope="col"
                                    class="px-4 py-2 text-right font-medium">{{ __('tools/percentile.result.count') }}</th>
                                <th scope="col"
                                    class="px-4 py-2 text-right font-medium">{{ __('tools/percentile.result.cumulative') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border font-mono">
                            @foreach ($estimate->buckets() as $bucket)
                                <tr>
                                    <td class="px-4 py-2">{{ $bucketLabel($bucket) }}</td>
                                    <td class="px-4 py-2 text-right">{{ $number($bucket['count']) }}</td>
                                    <td class="px-4 py-2 text-right text-muted-foreground">{{ ToolText::trimmed($bucket['cumulative'] * 100, 2) }}%</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </form>

    <x-slot:explainer>
        <x-tools.prose :blocks="__('tools/percentile.explainer', ['home' => route('home'), 'metrics' => route('docs.show', ['section' => 'ingestion', 'page' => 'metrics'])])"
                       :code="['formula' => $formula]" />
    </x-slot:explainer>
</x-tools.page>
