@php
    /**
     * @var \App\Services\Tools\TimestampConversion $conversion
     * @var list<string> $timezones
     * @var array<string, string> $units
     */

    $unitNames = ['s' => 'seconds', 'ms' => 'milliseconds', 'us' => 'microseconds', 'ns' => 'nanoseconds', 'date' => 'a date', 'now' => 'now'];

    $faq = [
        ['How do I convert a date to a Unix timestamp?', 'Type the date into the converter, pick the time zone it was written in, and read the Seconds row. 2026-12-10 14:30:00 UTC is 1796913000. A date that carries its own offset, such as 2026-12-10T15:30:00+01:00, is read with that offset whatever zone is selected.'],
        ['Is my timestamp in seconds, milliseconds or nanoseconds?', 'Count the digits. For any date between 2001 and 2286, seconds have 10 digits, milliseconds 13, microseconds 16 and nanoseconds 19.'],
        ['What is POSIX time?', 'The same thing as Unix time or epoch time: the number of seconds since 1970-01-01 00:00:00 UTC, with every day counted as exactly 86,400 seconds. Leap seconds are not counted.'],
        ['What is the current epoch time?', 'Leave the field empty and the converter shows the current time in every unit, read from our server when the result was rendered.'],
        ['Does a Unix timestamp have a time zone?', 'No. It names one instant, and that instant has the same number everywhere. A time zone only matters when you turn a written date into a timestamp, or a timestamp back into a local date.'],
        ['What happens to Unix timestamps in 2038?', 'A signed 32-bit integer runs out at 2147483647, which is 2038-01-19 03:14:07 UTC. Systems that store the seconds in 64 bits are not affected.'],
    ];

    $faqData = [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => array_map(fn (array $item): array => [
            '@type' => 'Question',
            'name' => $item[0],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item[1]],
        ], $faq),
    ];
@endphp

<x-tools.page route="tools.timestamp"
              title="Unix timestamp converter: date to epoch and back"
              description="Convert a date to a Unix timestamp, or an epoch timestamp to a date, in seconds, milliseconds, microseconds and nanoseconds. Any time zone."
              heading="Unix timestamp converter: date to epoch, epoch to date"
              intro="Type a date to get its Unix timestamp, or paste an epoch timestamp to get the date. The unit is detected from the number's length, and you get every unit at once, exact to the nanosecond.">
    <form method="GET"
          action="{{ route('tools.timestamp') }}"
          data-tool-form
          class="grid gap-6">
        <div class="grid gap-4 sm:grid-cols-[minmax(0,1fr)_10rem_14rem]">
            <div class="grid content-start gap-2">
                <label for="timestamp-value"
                       class="text-sm font-medium">Timestamp or date</label>
                <input id="timestamp-value"
                       name="value"
                       type="text"
                       autocomplete="off"
                       spellcheck="false"
                       placeholder="2026-12-10 14:30:00 or 1796913000 — empty for now"
                       value="{{ $conversion->input }}"
                       class="w-full rounded-md border border-input bg-background px-3 py-2 font-mono text-sm">
            </div>
            <div class="grid content-start gap-2">
                <label for="timestamp-unit"
                       class="text-sm font-medium">Unit</label>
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
                       class="text-sm font-medium">Time zone</label>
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
            Date to timestamp:
            <a href="{{ route('tools.timestamp', ['value' => '2026-12-10 14:30:00']) }}"
               class="font-mono text-foreground underline underline-offset-4">2026-12-10 14:30:00</a>.
            Timestamp to date:
            <a href="{{ route('tools.timestamp', ['value' => '1796913000']) }}"
               class="font-mono text-foreground underline underline-offset-4">1796913000</a>.
        </p>

        <div>
            <button type="submit"
                    data-tool-submit
                    class="rounded-md bg-primary px-5 py-2.5 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90">
                Convert
            </button>
        </div>

        <div data-tool-result
             aria-live="polite">
            @if ($conversion->isValid())
                @php
                    $numbers = [
                        ['s', 'Seconds', $conversion->seconds()],
                        ['ms', 'Milliseconds', $conversion->milliseconds()],
                        ['us', 'Microseconds', $conversion->microseconds()],
                        ['ns', 'Nanoseconds', $conversion->nanosecondsString()],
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
                        The current time, when this page was rendered.
                    @else
                        Read as {{ $unitNames[$conversion->detectedUnit] ?? $conversion->detectedUnit }} — {{ $conversion->relative() }}.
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
                                <button type="button"
                                        data-copy="timestamp-{{ $key }}"
                                        hidden
                                        class="rounded-md border border-border px-2.5 py-1 text-xs text-muted-foreground transition-colors hover:text-foreground">
                                    <span data-copy-idle>Copy</span>
                                    <span data-copy-done
                                          hidden
                                          class="text-severity-debug">Copied</span>
                                </button>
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
        <script type="application/ld+json"
                nonce="{{ $cspNonce ?? '' }}">{!! json_encode($faqData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>

        <h2>Convert a date to a Unix timestamp in code</h2>
        <p>
            Each line gives <code>1796913000</code>, the timestamp of 2026-12-10 14:30:00 UTC. Name the time zone
            every time: JavaScript and Python, for example, read a date and time without one in the machine's local zone, so
            the same code can give one number on a laptop and another on a server.
        </p>
        <table>
            <thead>
                <tr><th>Language</th><th>Date to timestamp, in seconds</th></tr>
            </thead>
            <tbody>
                <tr><td>JavaScript</td><td><code>Date.parse('2026-12-10T14:30:00Z') / 1000</code></td></tr>
                <tr><td>Python</td><td><code>int(datetime(2026, 12, 10, 14, 30, tzinfo=timezone.utc).timestamp())</code></td></tr>
                <tr><td>PHP</td><td><code>(new DateTimeImmutable('2026-12-10 14:30:00 UTC'))->getTimestamp()</code></td></tr>
                <tr><td>Go</td><td><code>time.Date(2026, time.December, 10, 14, 30, 0, 0, time.UTC).Unix()</code></td></tr>
                <tr><td>ClickHouse</td><td><code>toUnixTimestamp('2026-12-10 14:30:00', 'UTC')</code></td></tr>
                <tr><td>Shell (GNU date)</td><td><code>date -u -d '2026-12-10 14:30:00' +%s</code></td></tr>
            </tbody>
        </table>

        <h2>Which unit is my timestamp in?</h2>
        <p>
            Count the digits. A Unix timestamp for any date between 2001 and 2286 has 10 digits in seconds, 13 in
            milliseconds, 16 in microseconds and 19 in nanoseconds. The converter uses the same rule — up to 11
            digits is seconds, 12–14 milliseconds, 15–17 microseconds, anything longer nanoseconds — and you can
            override it with the unit picker when a value is ambiguous.
        </p>
        <table>
            <thead>
                <tr><th>Unit</th><th>Digits today</th><th>Where you meet it</th></tr>
            </thead>
            <tbody>
                <tr><td>Seconds</td><td>10</td><td><code>date +%s</code>, PHP <code>time()</code>, Python <code>int(time.time())</code>, JWT <code>exp</code></td></tr>
                <tr><td>Milliseconds</td><td>13</td><td>JavaScript <code>Date.now()</code>, Java <code>System.currentTimeMillis()</code></td></tr>
                <tr><td>Microseconds</td><td>16</td><td>PostgreSQL internals, Python <code>time.time_ns() // 1000</code></td></tr>
                <tr><td>Nanoseconds</td><td>19</td><td>OpenTelemetry <code>timeUnixNano</code>, Go <code>UnixNano()</code>, <code>date +%s%N</code></td></tr>
            </tbody>
        </table>

        <h2>Nanoseconds in OpenTelemetry</h2>
        <p>
            OTLP carries every time as <code>fixed64</code> nanoseconds since the epoch — <code>timeUnixNano</code>
            on a log record, <code>startTimeUnixNano</code> and <code>endTimeUnixNano</code> on a span. In OTLP/JSON
            the value is written as a <em>string</em>, because a 19-digit integer does not fit in a JavaScript
            number: <code>1760020200123456789</code> parsed as a double comes back as <code>1760020200123456800</code>.
            This converter never passes the value through a float, so the last digits survive. The field is
            unsigned, so dates before 1970 cannot be expressed, and the largest value a signed 64-bit integer holds
            is 2262-04-11.
        </p>

        <h2>Storing them</h2>
        <p>
            ClickHouse keeps nanosecond time in <code>DateTime64(9)</code>, which is what the OpenTelemetry
            exporter's tables use and what <a href="{{ route('home') }}">Bilis</a> stores logs, spans and metrics
            in. The literal on the last line above can be pasted straight into a query's <code>WHERE</code>.
        </p>

        <h2>Questions</h2>
        @foreach ($faq as [$question, $answer])
            <h3>{{ $question }}</h3>
            <p>{{ $answer }}</p>
        @endforeach
    </x-slot:explainer>
</x-tools.page>
