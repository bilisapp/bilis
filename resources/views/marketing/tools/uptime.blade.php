@php
    use App\Services\Tools\ToolText;
    use App\Services\Tools\UptimeBudget;

    /**
     * @var UptimeBudget $budget
     * @var list<UptimeBudget> $targets
     * @var list<array{interval: int, shortest: int, certain: int, target: float}> $resolutions
     * @var int $regions
     */
    $percent = fn (float $value): string => ToolText::trimmed($value, 6);
    $burnRate = $budget->burnRate();
    $exhaustion = $budget->secondsToExhaustion();
    $periods = ['day' => 1, 'week' => 7, 'month' => 30, 'year' => 365];

    $tables = [
        'targets' => array_map(fn (UptimeBudget $row): array => [
            $percent($row->target).'%',
            ...array_map(fn (int $days): string => ToolText::duration($row->allowedSeconds($days)), array_values($periods)),
        ], $targets),
        'resolutions' => array_map(fn (array $row): array => [
            ToolText::duration($row['interval']),
            ToolText::duration($row['shortest']),
            ToolText::duration($row['certain']),
            $percent($row['target']).'%',
        ], $resolutions),
    ];

    $formula = "error budget       = 100% - SLO\nburn rate          = error ratio / error budget\ntime to exhaustion = window / burn rate";

    $links = [
        'home' => route('home'),
        'uptime' => route('docs.show', ['section' => 'reference', 'page' => 'uptime']),
    ];
@endphp

<x-tools.page route="tools.uptime"
              :title="__('tools/uptime.title')"
              :description="__('tools/uptime.description')"
              :heading="__('tools/uptime.heading')"
              :answer="__('tools/uptime.answer')"
              :faq="ToolText::faq('uptime')">
    <form method="GET"
          action="{{ public_route('tools.uptime') }}"
          data-tool-form
          class="grid gap-10 lg:grid-cols-2">
        <div class="grid content-start gap-5 sm:grid-cols-2">
            @foreach ([
                'slo' => ['any', 0, 100, $budget->target],
                'window' => ['1', 1, 366, $budget->windowDays],
                'errors' => ['any', 0, 100, $budget->errorPercent],
            ] as $name => [$step, $min, $max, $value])
                <x-tools.field :id="'uptime-'.$name"
                               :name="$name"
                               type="number"
                               inputmode="decimal"
                               :min="$min"
                               :max="$max"
                               :step="$step"
                               :value="$value + 0"
                               :label="__('tools/uptime.fields.'.$name.'.label')"
                               :hint="__('tools/uptime.fields.'.$name.'.hint')" />
            @endforeach

            <div class="sm:col-span-2">
                <x-tools.submit>{{ __('tools/uptime.submit') }}</x-tools.submit>
            </div>
        </div>

        <div data-tool-result
             aria-live="polite"
             class="grid content-start gap-6">
            <div class="rounded-xl border border-border bg-background p-5">
                <p class="text-xs font-medium text-muted-foreground">{{ ToolText::choice('uptime.result.allowed', $budget->windowDays, ['target' => $percent($budget->target)]) }}</p>
                <p class="mt-2 font-mono text-3xl tracking-tight"
                   data-test="uptime-allowed">{{ ToolText::duration($budget->allowedSeconds($budget->windowDays)) }}</p>
                <p class="mt-1 text-sm text-muted-foreground">{{ $burnRate === null ? __('tools/uptime.result.no_budget') : __('tools/uptime.result.budget', ['budget' => $percent($budget->budgetPercent())]) }}</p>
            </div>

            <dl class="grid grid-cols-2 gap-px overflow-hidden rounded-xl border border-border bg-border">
                @foreach ($periods as $period => $days)
                    <div class="bg-background p-4">
                        <dt class="text-xs text-muted-foreground">{{ __('tools/uptime.result.'.$period) }}</dt>
                        <dd class="mt-1 font-mono text-sm"
                            data-test="uptime-{{ $period }}">{{ ToolText::duration($budget->allowedSeconds($days)) }}</dd>
                    </div>
                @endforeach
            </dl>

            <div class="rounded-xl border border-border bg-background p-5">
                <p class="text-xs font-medium text-muted-foreground">{{ __('tools/uptime.result.burn', ['errors' => $percent($budget->errorPercent)]) }}</p>
                <p class="mt-2 font-mono text-3xl tracking-tight"
                   data-test="uptime-burn">{{ $burnRate === null ? __('tools/uptime.result.burn_undefined') : ToolText::trimmed($burnRate).'×' }}</p>
                @if ($burnRate !== null)
                    <p class="mt-1 text-sm text-muted-foreground"
                       data-test="uptime-exhaustion">
                        @if ($exhaustion === null)
                            {{ __('tools/uptime.result.burn_none') }}
                        @elseif ($burnRate > 1)
                            {{ __('tools/uptime.result.exhausted', ['duration' => ToolText::duration($exhaustion), 'hours' => ToolText::trimmed($exhaustion / 3600, 2)]) }}
                        @else
                            {{ __('tools/uptime.result.lasts', ['duration' => ToolText::duration($exhaustion)]) }}
                        @endif
                    </p>
                @endif
            </div>
        </div>
    </form>

    <x-slot:explainer>
        <x-tools.prose :blocks="__('tools/uptime.explainer', [...$links, 'quorum' => ToolText::choice('uptime.quorum', $regions, $links)])"
                       :code="['formula' => $formula]"
                       :tables="$tables" />
    </x-slot:explainer>
</x-tools.page>
