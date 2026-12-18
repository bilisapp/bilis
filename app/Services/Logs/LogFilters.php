<?php

namespace App\Services\Logs;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * The user supplied, already validated criteria for a log search.
 */
class LogFilters
{
    /**
     * The default window when the request does not specify one.
     */
    public const DEFAULT_RANGE_MINUTES = 60;

    /**
     * The number of rows a single page may contain.
     */
    public const LIMIT = 100;

    /**
     * @param  list<SeverityLevel>  $severities
     * @param  string|null  $query  the query bar's text, as typed
     * @param  list<LogSearchTerm>  $terms  what that text asks for; on top of the other filters
     * @param  string|null  $queryError  why the text could not be read, in which case nothing may be searched
     * @param  list<string>  $services  any of these service names; the alert rules' multi-service filter
     */
    public function __construct(
        public readonly ?string $project = null,
        public readonly ?string $service = null,
        public readonly array $severities = [],
        public readonly ?string $search = null,
        public readonly ?string $traceId = null,
        public readonly ?string $spanId = null,
        public readonly Carbon $from = new Carbon,
        public readonly Carbon $to = new Carbon,
        public readonly ?string $cursor = null,
        public readonly int $limit = self::LIMIT,
        public readonly array $services = [],
        public readonly ?string $query = null,
        public readonly array $terms = [],
        public readonly ?string $queryError = null,
    ) {}

    /**
     * Build the filters from the request query string, falling back to sane defaults.
     */
    public static function fromRequest(Request $request): self
    {
        /** @var array<string, mixed> $validated */
        $validated = $request->validate([
            'project' => ['nullable', 'string', 'max:255'],
            'service' => ['nullable', 'string', 'max:255'],
            'severity' => ['nullable', 'array'],
            'severity.*' => ['string', 'in:'.implode(',', SeverityLevel::values())],
            'search' => ['nullable', 'string', 'max:255'],
            'query' => ['nullable', 'string', 'max:'.LogSearchParser::MAX_LENGTH],
            /*
             * Trace and span ids are lowercase hex of a fixed width on the wire.
             * Pinning the shape here keeps a malformed one from reaching a
             * ClickHouse predicate that would scan for something that cannot
             * exist, and makes the "logs for this span" link unforgeable noise.
             */
            'trace_id' => ['nullable', 'string', 'regex:/^[0-9a-fA-F]{32}$/'],
            'span_id' => ['nullable', 'string', 'regex:/^[0-9a-fA-F]{16}$/'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'cursor' => ['nullable', 'date'],
        ]);

        $to = isset($validated['to']) ? Carbon::parse((string) $validated['to']) : Carbon::now();
        $from = isset($validated['from'])
            ? Carbon::parse((string) $validated['from'])
            : (clone $to)->subMinutes(self::DEFAULT_RANGE_MINUTES);

        if ($from->greaterThan($to)) {
            [$from, $to] = [$to, $from];
        }

        /** @var list<string> $severity */
        $severity = array_values($validated['severity'] ?? []);

        $query = self::trimmedOrNull($validated['query'] ?? null);
        $terms = [];
        $queryError = null;

        try {
            $terms = LogSearchParser::parse($query ?? '');
        } catch (LogSearchSyntaxError $error) {
            $queryError = $error->getMessage();
        }

        return new self(
            project: self::trimmedOrNull($validated['project'] ?? null),
            service: self::trimmedOrNull($validated['service'] ?? null),
            severities: array_values(array_filter(array_map(
                fn (string $value): ?SeverityLevel => SeverityLevel::tryFrom($value),
                $severity,
            ))),
            search: self::trimmedOrNull($validated['search'] ?? null),
            traceId: self::lowercasedOrNull($validated['trace_id'] ?? null),
            spanId: self::lowercasedOrNull($validated['span_id'] ?? null),
            from: $from,
            to: $to,
            cursor: isset($validated['cursor']) ? Carbon::parse((string) $validated['cursor'])->format('Y-m-d H:i:s.u') : null,
            limit: self::LIMIT,
            query: $query,
            terms: $terms,
            queryError: $queryError,
        );
    }

    /**
     * The filters as they should be handed back to the client.
     *
     * @return array{project: string|null, service: string|null, severity: list<string>, search: string|null, query: string|null, queryError: string|null, traceId: string|null, spanId: string|null, from: string, to: string, cursor: string|null}
     */
    public function toArray(): array
    {
        return [
            'project' => $this->project,
            'service' => $this->service,
            'severity' => array_map(fn (SeverityLevel $level): string => $level->value, $this->severities),
            'search' => $this->search,
            'query' => $this->query,
            'queryError' => $this->queryError,
            'traceId' => $this->traceId,
            'spanId' => $this->spanId,
            'from' => $this->from->toIso8601String(),
            'to' => $this->to->toIso8601String(),
            'cursor' => $this->cursor,
        ];
    }

    /**
     * Read a hex id as lowercase, which is the casing the ingest mappers store.
     */
    private static function lowercasedOrNull(mixed $value): ?string
    {
        $value = self::trimmedOrNull($value);

        return $value === null ? null : strtolower($value);
    }

    private static function trimmedOrNull(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }
}
