@php
    use App\Services\Tools\ToolText;

    /**
     * @var array<string, array{label: string, levels: list<array{name: string, value: int|string, severityNumber: int, severityText: string, bucket: \App\Services\Logs\SeverityLevel}>}> $systems
     * @var array{query: string, asText: array|null, asNumber: array|null, native: list<array>} $lookup
     * @var bool $example
     */

    // Spelled out in full so the stylesheet build can see every class.
    $tone = [
        'trace' => 'text-severity-trace',
        'debug' => 'text-severity-debug',
        'info' => 'text-severity-info',
        'warn' => 'text-severity-warn',
        'error' => 'text-severity-error',
        'fatal' => 'text-severity-fatal',
    ];

    $level = ['level' => e($lookup['query'])];
@endphp

<x-tools.page route="tools.log-levels"
              :title="__('tools/log-levels.title')"
              :description="__('tools/log-levels.description')"
              :heading="__('tools/log-levels.heading')"
              :answer="__('tools/log-levels.answer')"
              :faq="ToolText::faq('log-levels')">
    <form method="GET"
          action="{{ public_route('tools.log-levels') }}"
          data-tool-form
          class="grid gap-6">
        <div class="grid max-w-xl gap-2">
            <label for="level-query"
                   class="text-sm font-medium">{{ __('tools/log-levels.field') }}</label>
            <div class="flex gap-2">
                <input id="level-query"
                       name="level"
                       type="text"
                       autocomplete="off"
                       spellcheck="false"
                       placeholder="{{ __('tools/log-levels.placeholder') }}"
                       value="{{ $example ? '' : $lookup['query'] }}"
                       class="w-full rounded-md border border-input bg-background px-3 py-2 font-mono text-sm">
                <x-tools.submit class="shrink-0">{{ __('tools/log-levels.submit') }}</x-tools.submit>
            </div>
        </div>

        <div data-tool-result
             aria-live="polite"
             class="grid gap-3">
            @if ($example)
                <p class="text-sm text-muted-foreground"
                   data-test="level-example">{!! __('tools/log-levels.result.example', $level) !!}</p>
            @endif

            @if (! $lookup['asText'] && ! $lookup['asNumber'] && $lookup['native'] === [])
                <p class="text-sm text-muted-foreground"
                   data-test="level-none">{!! __('tools/log-levels.result.none', $level) !!}</p>
            @else
                <ul class="divide-y divide-border rounded-xl border border-border bg-background text-sm">
                    @if ($lookup['asText'])
                        <li class="flex flex-wrap items-baseline justify-between gap-2 px-4 py-3">
                            <span>{!! __('tools/log-levels.result.as_text', $level) !!}</span>
                            <span class="font-mono {{ $tone[$lookup['asText']['bucket']->value] }}">{{ $lookup['asText']['severityText'] }} · {{ $lookup['asText']['severityNumber'] }}</span>
                        </li>
                    @endif
                    @if ($lookup['asNumber'])
                        <li class="flex flex-wrap items-baseline justify-between gap-2 px-4 py-3">
                            <span>{!! __('tools/log-levels.result.as_number', $level) !!}</span>
                            <span class="font-mono {{ $tone[$lookup['asNumber']['bucket']->value] }}">{{ $lookup['asNumber']['severityText'] }}</span>
                        </li>
                    @endif
                    @foreach ($lookup['native'] as $match)
                        <li class="flex flex-wrap items-baseline justify-between gap-2 px-4 py-3">
                            <span>{{ $match['system'] }}: <span class="font-mono">{{ $match['name'] }}</span> = <span class="font-mono">{{ $match['value'] }}</span></span>
                            <span class="font-mono {{ $tone[$match['bucket']->value] }}">{{ $match['severityText'] }} · {{ $match['severityNumber'] }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </form>

    <div class="mt-10 grid gap-6 md:grid-cols-2">
        @foreach ($systems as $key => $system)
            <div class="overflow-hidden rounded-xl border border-border bg-background"
                 id="{{ $key }}">
                <h2 class="border-b border-border px-4 py-3 text-sm font-semibold">{{ $system['label'] }}</h2>
                <table class="w-full text-sm">
                    <thead class="text-left text-xs text-muted-foreground">
                        <tr>
                            <th class="px-4 py-2 font-medium">{{ __('tools/log-levels.table.level') }}</th>
                            <th class="px-4 py-2 font-medium">{{ __('tools/log-levels.table.value') }}</th>
                            <th class="px-4 py-2 text-right font-medium">OpenTelemetry</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border font-mono">
                        @foreach ($system['levels'] as $row)
                            <tr>
                                <td class="px-4 py-2">{{ $row['name'] }}</td>
                                <td class="px-4 py-2 text-muted-foreground">{{ $row['value'] }}</td>
                                <td class="px-4 py-2 text-right {{ $tone[$row['bucket']->value] }}">{{ $row['severityText'] }} · {{ $row['severityNumber'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endforeach
    </div>

    <x-slot:explainer>
        <x-tools.prose :blocks="__('tools/log-levels.explainer', ['home' => route('home')])" />
    </x-slot:explainer>
</x-tools.page>
