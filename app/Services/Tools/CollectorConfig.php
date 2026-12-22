<?php

namespace App\Services\Tools;

use App\Services\Seo\StructuredData;

/**
 * An OpenTelemetry Collector configuration that ships to an OTLP/HTTP backend.
 *
 * Written for the contrib distribution, v0.151 or newer: that is where
 * `otlp_http`, `host_metrics` and `file_log` are all the current names (the
 * old ones are deprecated aliases). Batching sits in the exporter's sending
 * queue, not in the `batch` processor, which was deprecated in v0.167.
 *
 * The only free text that reaches the file is the endpoint, and it has to
 * match a strict list of URL characters first: no quote, newline, space or
 * `$`, so it can neither leave its YAML string nor name an environment
 * variable. The API key is never an input. The URL of a result is meant to be
 * shared, so the file names a variable instead.
 */
final readonly class CollectorConfig
{
    public const SIGNALS = ['logs', 'traces', 'metrics'];

    /** Receiver to the signals it can produce. */
    public const RECEIVERS = [
        'otlp' => ['logs', 'traces', 'metrics'],
        'host_metrics' => ['metrics'],
        'file_log' => ['logs'],
    ];

    public const KEY_VARIABLE = 'BILIS_API_KEY';

    public const DEFAULTS = ['memory' => 512, 'batch' => 8192, 'flush' => 200];

    private const ENDPOINT = '~^https?://(?:[a-z0-9](?:[a-z0-9.-]*[a-z0-9])?|\[[0-9a-f:]+\])(?::\d{1,5})?(?:/[a-z0-9._\~/-]*)?\z~i';

    /**
     * @param  list<string>  $signals
     * @param  list<string>  $receivers
     * @param  list<string>  $notes
     */
    private function __construct(
        public string $endpoint,
        public ?string $error,
        public array $notes,
        public array $signals,
        public array $receivers,
        public int $memoryMib,
        public int $batchItems,
        public int $flushMilliseconds,
        public bool $listensOnAllInterfaces,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     */
    public static function fromInput(array $input): self
    {
        [$endpoint, $error, $notes] = self::endpoint($input['endpoint'] ?? null);

        return new self(
            endpoint: $endpoint,
            error: $error,
            notes: $notes,
            signals: self::chosen($input['signals'] ?? null, self::SIGNALS) ?: self::SIGNALS,
            receivers: self::chosen($input['receivers'] ?? null, array_keys(self::RECEIVERS)) ?: ['otlp'],
            memoryMib: self::integer($input, 'memory', 64, 65_536),
            batchItems: self::integer($input, 'batch', 1, 100_000),
            flushMilliseconds: self::integer($input, 'flush', 10, 60_000),
            listensOnAllInterfaces: ($input['listen'] ?? null) === 'all',
        );
    }

    /**
     * Each chosen signal with the chosen receivers that produce it; a signal
     * nothing produces has no pipeline, because the Collector refuses one.
     *
     * @return array<string, non-empty-list<string>>
     */
    public function pipelines(): array
    {
        $pipelines = [];

        foreach ($this->signals as $signal) {
            $receivers = array_values(array_filter(
                $this->receivers,
                fn (string $receiver): bool => in_array($signal, self::RECEIVERS[$receiver] ?? [], true),
            ));

            if ($receivers !== []) {
                $pipelines[$signal] = $receivers;
            }
        }

        return $pipelines;
    }

    /**
     * What the file leaves out or changed, in sentences.
     *
     * @return list<string>
     */
    public function notes(): array
    {
        $notes = $this->notes;
        $pipelines = $this->pipelines();

        if ($pipelines === []) {
            return [...$notes, ToolText::line('collector-config.notes.nothing')];
        }

        foreach (array_diff($this->signals, array_keys($pipelines)) as $signal) {
            $notes[] = ToolText::line('collector-config.notes.signal', ['signal' => $signal]);
        }

        foreach (array_diff($this->receivers, array_merge(...array_values($pipelines))) as $receiver) {
            $notes[] = ToolText::line('collector-config.notes.receiver', ['receiver' => $receiver]);
        }

        return $notes;
    }

    /**
     * The file, or null when the endpoint was refused or no signal is left.
     */
    public function yaml(): ?string
    {
        $pipelines = $this->pipelines();

        if ($this->error !== null || $pipelines === []) {
            return null;
        }

        $receivers = array_intersect($this->receivers, array_merge(...array_values($pipelines)));
        $lines = ['receivers:'];

        foreach ($receivers as $receiver) {
            array_push($lines, ...$this->receiver($receiver));
        }

        array_push(
            $lines,
            '',
            'processors:',
            '  memory_limiter:',
            '    check_interval: 1s',
            "    limit_mib: {$this->memoryMib}",
            '    spike_limit_mib: '.$this->spikeMib(),
            '',
            'extensions:',
            '  file_storage:',
            '    directory: /var/lib/otelcol/storage',
            '    create_directory: true',
            '',
            'exporters:',
            '  otlp_http:',
            "    endpoint: \"{$this->endpoint}\"",
            '    headers:',
            '      Authorization: "Bearer ${env:'.self::KEY_VARIABLE.'}"',
            '    retry_on_failure:',
            '      enabled: true',
            '    sending_queue:',
            '      enabled: true',
            '      storage: file_storage',
            '      batch:',
            '        enabled: true',
            "        min_size: {$this->batchItems}",
            "        flush_timeout: {$this->flushMilliseconds}ms",
            '',
            'service:',
            '  extensions: [file_storage]',
            '  pipelines:',
        );

        foreach ($pipelines as $signal => $names) {
            array_push(
                $lines,
                "    {$signal}:",
                '      receivers: ['.implode(', ', $names).']',
                '      processors: [memory_limiter]',
                '      exporters: [otlp_http]',
            );
        }

        return implode("\n", $lines)."\n";
    }

    /**
     * The Collector's own recommendation: a fifth of the hard limit.
     */
    public function spikeMib(): int
    {
        return (int) round($this->memoryMib * 0.2);
    }

    /**
     * @return list<string>
     */
    private function receiver(string $receiver): array
    {
        $host = $this->listensOnAllInterfaces ? '0.0.0.0' : 'localhost';

        return match ($receiver) {
            'host_metrics' => [
                '  host_metrics:',
                '    collection_interval: 60s',
                '    scrapers:',
                '      cpu: {}',
                '      load: {}',
                '      memory: {}',
                '      disk: {}',
                '      filesystem: {}',
                '      network: {}',
            ],
            'file_log' => [
                '  file_log:',
                '    include: [/var/log/myapp/*.log]',
                '    storage: file_storage',
            ],
            default => [
                '  otlp:',
                '    protocols:',
                '      grpc:',
                "        endpoint: {$host}:4317",
                '      http:',
                "        endpoint: {$host}:4318",
            ],
        };
    }

    /**
     * @return array{string, string|null, list<string>}
     */
    private static function endpoint(mixed $input): array
    {
        $endpoint = is_string($input) ? trim($input) : '';

        if ($endpoint === '') {
            return [StructuredData::url('api'), null, []];
        }

        $endpoint = mb_substr($endpoint, 0, 300);

        if (preg_match('~^[a-z][a-z0-9+.-]*://~i', $endpoint) !== 1) {
            $endpoint = 'https://'.$endpoint;
        }

        if (preg_match(self::ENDPOINT, $endpoint) !== 1) {
            return [$endpoint, ToolText::line('collector-config.errors.endpoint'), []];
        }

        $port = parse_url($endpoint, PHP_URL_PORT);

        if ($port === false || parse_url($endpoint) === false) {
            return [$endpoint, ToolText::line('collector-config.errors.endpoint'), []];
        }

        $notes = [];
        $base = rtrim((string) preg_replace('~/v1/(?:logs|traces|metrics)/*\z~i', '', $endpoint, count: $stripped), '/');

        if ($stripped > 0) {
            $notes[] = ToolText::line('collector-config.notes.path');
        }

        if ($port === 4317) {
            $notes[] = ToolText::line('collector-config.notes.grpc');
        }

        if (stripos($base, 'http://') === 0) {
            $notes[] = ToolText::line('collector-config.notes.plaintext');
        }

        return [$base, null, $notes];
    }

    /**
     * The known options in what was sent, in our order; anything else is ignored.
     *
     * @param  list<string>  $options
     * @return list<string>
     */
    private static function chosen(mixed $input, array $options): array
    {
        $input = is_array($input) ? $input : [$input];

        return array_values(array_filter($options, fn (string $option): bool => in_array($option, $input, true)));
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  key-of<self::DEFAULTS>  $key
     */
    private static function integer(array $input, string $key, int $minimum, int $maximum): int
    {
        $value = $input[$key] ?? null;

        if (is_string($value)) {
            $value = str_replace([',', '_', ' '], '', $value);
        }

        return is_numeric($value)
            ? (int) max($minimum, min($maximum, round((float) $value)))
            : self::DEFAULTS[$key];
    }
}
