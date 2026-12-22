@php
    use App\Services\Tools\ToolText;

    /**
     * @var \App\Services\Tools\TimestampConversion $conversion
     * @var list<string> $timezones
     * @var array<string, string> $units
     */
    $languages = [
        ['JavaScript', "<code>Date.parse('2026-12-10T14:30:00Z') / 1000</code>"],
        ['Python', '<code>int(datetime(2026, 12, 10, 14, 30, tzinfo=timezone.utc).timestamp())</code>'],
        ['PHP', "<code>(new DateTimeImmutable('2026-12-10 14:30:00 UTC'))-&gt;getTimestamp()</code>"],
        ['Go', '<code>time.Date(2026, time.December, 10, 14, 30, 0, 0, time.UTC).Unix()</code>'],
        ['ClickHouse', "<code>toUnixTimestamp('2026-12-10 14:30:00', 'UTC')</code>"],
        ['Shell (GNU date)', "<code>date -u -d '2026-12-10 14:30:00' +%s</code>"],
    ];
@endphp

<x-tools.page route="tools.timestamp"
              :title="__('tools/timestamp.title')"
              :description="__('tools/timestamp.description')"
              :heading="__('tools/timestamp.heading')"
              :intro="__('tools/timestamp.intro')"
              :faq="ToolText::faq('timestamp')">
    <form method="GET"
          action="{{ public_route('tools.timestamp') }}"
          data-tool-form
          class="grid gap-6">
        <div class="grid gap-4 sm:grid-cols-[minmax(0,1fr)_10rem_14rem]">
            <div class="grid content-start gap-2">
                <label for="timestamp-value"
                       class="text-sm font-medium">{{ __('tools/timestamp.fields.value') }}</label>
                <input id="timestamp-value"
                       name="value"
                       type="text"
                       autocomplete="off"
                       spellcheck="false"
                       placeholder="{{ __('tools/timestamp.fields.placeholder') }}"
                       value="{{ $conversion->input }}"
                       class="w-full rounded-md border border-input bg-background px-3 py-2 font-mono text-sm">
            </div>
            <div class="grid content-start gap-2">
                <label for="timestamp-unit"
                       class="text-sm font-medium">{{ __('tools/timestamp.fields.unit') }}</label>
                <select id="timestamp-unit"
                        name="unit"
                        class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm">
                    @foreach ($units as $key => $label)
                        <option value="{{ $key }}"
                                @selected(request('unit', 'auto') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="grid content-start gap-2">
                <label for="timestamp-tz"
                       class="text-sm font-medium">{{ __('tools/timestamp.fields.timezone') }}</label>
                <select id="timestamp-tz"
                        name="tz"
                        class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm">
                    @foreach ($timezones as $zone)
                        <option value="{{ $zone }}"
                                @selected($conversion->timezone->getName() === $zone)>{{ $zone }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <p class="text-sm text-muted-foreground"
           data-test="timestamp-examples">
            {{ __('tools/timestamp.examples.to_timestamp') }}
            <a {{ public_href('tools.timestamp', ['value' => '2026-12-10 14:30:00']) }}
               class="font-mono text-foreground underline underline-offset-4">2026-12-10 14:30:00</a>.
            {{ __('tools/timestamp.examples.to_date') }}
            <a {{ public_href('tools.timestamp', ['value' => '1796913000']) }}
               class="font-mono text-foreground underline underline-offset-4">1796913000</a>.
            {{ __('tools/timestamp.examples.milliseconds') }}
            <a {{ public_href('tools.timestamp', ['value' => '1796913000000']) }}
               class="font-mono text-foreground underline underline-offset-4">1796913000000</a>.
        </p>

        <div>
            <x-tools.submit>{{ __('tools/timestamp.submit') }}</x-tools.submit>
        </div>

        <div data-tool-result
             aria-live="polite">
            @if ($conversion->isValid())
                @php
                    $numbers = [
                        ['s', $units['s'], $conversion->seconds()],
                        ['ms', $units['ms'], $conversion->milliseconds()],
                        ['us', $units['us'], $conversion->microseconds()],
                        ['ns', $units['ns'], $conversion->nanosecondsString()],
                    ];

                    $dates = [
                        ['iso', 'ISO 8601, UTC', $conversion->iso()],
                        ['zoned', 'ISO 8601, '.$conversion->timezone->getName(), $conversion->zoned()],
                        ['rfc', 'RFC 2822', $conversion->rfc2822()],
                    ];

                    // Whoever typed a date came for the number, so it leads.
                    $rows = $conversion->detectedUnit === 'date' ? [...$numbers, ...$dates] : [...$dates, ...$numbers];
                @endphp

                <p class="mb-4 text-sm text-muted-foreground"
                   data-test="timestamp-detected">
                    @if ($conversion->detectedUnit === 'now')
                        {{ __('tools/timestamp.result.now') }}
                    @else
                        {{ __('tools/timestamp.result.read_as.'.$conversion->detectedUnit, ['relative' => $conversion->relative()]) }}
                    @endif
                </p>

                <dl class="divide-y divide-border rounded-xl border border-border bg-background">
                    @foreach ([
                        ...$rows,
                        ['otlp', 'OTLP/JSON', '"timeUnixNano": "'.$conversion->nanosecondsString().'"'],
                        ['clickhouse', "ClickHouse DateTime64(9, 'UTC')", "'".$conversion->clickHouse()."'"],
                    ] as [$key, $label, $formatted])
                        @continue($key === 'zoned' && $conversion->timezone->getName() === 'UTC')
                        <div class="grid gap-1 px-4 py-3 sm:grid-cols-[14rem_minmax(0,1fr)_auto] sm:items-center sm:gap-4">
                            <dt class="text-xs text-muted-foreground">{{ $label }}</dt>
                            <dd id="timestamp-{{ $key }}"
                                class="font-mono text-sm break-all"
                                data-test="timestamp-{{ $key }}">{{ $formatted }}</dd>
                            <dd>
                                <x-tools.copy :target="'timestamp-'.$key" />
                            </dd>
                        </div>
                    @endforeach
                </dl>
            @else
                <p class="rounded-lg border border-border bg-background px-4 py-3 text-sm text-severity-error"
                   data-test="timestamp-error">{{ $conversion->error }}</p>
            @endif
        </div>
    </form>

    <x-slot:explainer>
        <x-tools.prose :blocks="__('tools/timestamp.explainer', ['home' => route('home')])"
                       :tables="['languages' => $languages]" />
    </x-slot:explainer>
</x-tools.page>
