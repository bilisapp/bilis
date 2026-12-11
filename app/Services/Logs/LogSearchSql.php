<?php

namespace App\Services\Logs;

use App\Services\ClickHouse\ClickHouseParameters;

/**
 * Compiles {@see LogSearchTerm}s into predicates on `otel_logs`.
 *
 * Every key and value is bound, never spliced in. The result only ever
 * narrows: {@see LogQuery::conditions()} appends it behind the ProjectId and
 * window predicates (SCHEMA.md R4).
 */
final class LogSearchSql
{
    /**
     * A term made only of these characters is one whole token of the body index.
     *
     * No underscore: `splitByNonAlpha` splits on it, so `user_id` is two
     * tokens and looking it up as one matches nothing.
     */
    private const string TOKEN_PATTERN = '/^[A-Za-z0-9]{3,}$/D';

    /**
     * An attribute's value: the log record's own, else its resource's.
     */
    private const string ATTRIBUTE = 'if(mapContains(LogAttributes, {%1$s:String}), LogAttributes[{%1$s:String}], ResourceAttributes[{%1$s:String}])';

    /**
     * @param  list<LogSearchTerm>  $terms
     * @return array{0: list<string>, 1: array<string, scalar>}
     */
    public static function compile(array $terms): array
    {
        $conditions = [];
        $params = [];

        foreach ($terms as $index => $term) {
            $name = 'term'.$index;

            $condition = match ($term->field) {
                LogSearchTerm::TEXT => self::body($name, $term->values[0]['value'], $term->values[0]['wildcard'], $params),
                LogSearchTerm::SERVICE => self::anyOf('ServiceName', $name, $term, $params),
                LogSearchTerm::LEVEL => self::level($name, $term, $params),
                LogSearchTerm::TRACE => self::anyOf('TraceId', $name, $term, $params),
                LogSearchTerm::SPAN => self::anyOf('SpanId', $name, $term, $params),
                LogSearchTerm::ATTRIBUTE => self::attribute($name, $term, $params),
            };

            $conditions[] = $term->negated ? "NOT ({$condition})" : $condition;
        }

        return [$conditions, $params];
    }

    /**
     * The body search (SCHEMA.md R5), its value bound as `$name`.
     *
     * The expression has to be character for character the one `idx_lower_body`
     * is defined on, or the index is skipped. The tokenizer splits but does not
     * fold case, so both sides go through lower(). Anything that is not one
     * whole token is a substring match, written on the indexed expression
     * rather than as `Body ILIKE` so ClickHouse can still prune granules.
     *
     * @param  array<string, scalar>  $params
     */
    public static function body(string $name, string $value, bool $wildcard, array &$params): string
    {
        if (! $wildcard && preg_match(self::TOKEN_PATTERN, $value) === 1) {
            $params[$name] = $value;

            return "hasAnyTokens(lower(Body), [lower({{$name}:String})])";
        }

        $params[$name] = ClickHouseParameters::string('%'.self::likePattern($value, $wildcard).'%');

        return "lower(Body) LIKE lower({{$name}:String})";
    }

    /**
     * @param  array<string, scalar>  $params
     */
    private static function level(string $name, LogSearchTerm $term, array &$params): string
    {
        $ranges = [];

        foreach ($term->values as $index => $value) {
            $level = SeverityLevel::from($value['value']);
            $min = "{$name}Min{$index}";
            $max = "{$name}Max{$index}";

            [$range, $bounds] = match ($term->operator) {
                '>=' => ["SeverityNumber >= {{$min}:UInt8}", [$min]],
                '<' => ["SeverityNumber < {{$min}:UInt8}", [$min]],
                '>' => ["SeverityNumber > {{$max}:UInt8}", [$max]],
                '<=' => ["SeverityNumber <= {{$max}:UInt8}", [$max]],
                '=' => ["(SeverityNumber >= {{$min}:UInt8} AND SeverityNumber <= {{$max}:UInt8})", [$min, $max]],
            };

            foreach ($bounds as $bound) {
                $params[$bound] = $bound === $min ? $level->minimumSeverityNumber() : $level->maximumSeverityNumber();
            }

            $ranges[] = $range;
        }

        return '('.implode(' OR ', $ranges).')';
    }

    /**
     * @param  array<string, scalar>  $params
     */
    private static function attribute(string $name, LogSearchTerm $term, array &$params): string
    {
        $key = $name.'Key';
        $params[$key] = ClickHouseParameters::string((string) $term->key);

        if ($term->isExistence()) {
            return "(mapContains(LogAttributes, {{$key}:String}) OR mapContains(ResourceAttributes, {{$key}:String}))";
        }

        $value = sprintf(self::ATTRIBUTE, $key);

        if ($term->operator !== '=') {
            $params[$name] = (float) $term->values[0]['value'];

            // ifNull, so that negating the term is its complement: a value that
            // is not a number fails the comparison rather than vanishing.
            return "ifNull(toFloat64OrNull({$value}) {$term->operator} {{$name}:Float64}, 0)";
        }

        /*
         * A missing key reads as '' from either map, so an empty value would
         * also match every line without the attribute: `@user.id:""` asks for
         * one that is there and empty, so it has to say the key is present.
         */
        $matchesEmpty = in_array('', array_column(array_filter($term->values, fn (array $value): bool => ! $value['wildcard']), 'value'), true);
        $inRecord = $matchesEmpty ? "mapContains(LogAttributes, {{$key}:String}) AND " : '';
        $inResource = $matchesEmpty ? " AND mapContains(ResourceAttributes, {{$key}:String})" : '';

        return self::anyOf($value, $name, $term, $params, fn (string $values): string =>
            /*
             * Equality spells the fallback out as an OR, because ClickHouse can
             * use the bloom filters on both maps for that and for `if()` uses
             * none: 1M rows read against 8k on the live test's shape.
             */
            "(({$inRecord}LogAttributes[{{$key}:String}] IN {{$values}:Array(String)})"
            ." OR (NOT mapContains(LogAttributes, {{$key}:String}){$inResource} AND ResourceAttributes[{{$key}:String}] IN {{$values}:Array(String)}))");
    }

    /**
     * "Is any of the term's values": one IN for the plain ones, a LIKE per wildcard.
     *
     * @param  array<string, scalar>  $params
     * @param  (callable(string): string)|null  $equals  how equality is written, given the name of the bound list
     */
    private static function anyOf(string $expression, string $name, LogSearchTerm $term, array &$params, ?callable $equals = null): string
    {
        $equals ??= fn (string $values): string => "{$expression} IN {{$values}:Array(String)}";

        $exact = [];
        $matches = [];

        foreach ($term->values as $index => $value) {
            if (! $value['wildcard']) {
                $exact[] = $value['value'];

                continue;
            }

            $params["{$name}Like{$index}"] = ClickHouseParameters::string(self::likePattern($value['value'], true));
            $matches[] = "{$expression} LIKE {{$name}Like{$index}:String}";
        }

        if ($exact !== []) {
            $params[$name] = ClickHouseParameters::stringArray($exact);
            array_unshift($matches, $equals($name));
        }

        return count($matches) === 1 ? $matches[0] : '('.implode(' OR ', $matches).')';
    }

    /**
     * A value as a LIKE pattern that matches it literally, `*` aside.
     */
    private static function likePattern(string $value, bool $wildcard): string
    {
        $pattern = str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $value);

        return $wildcard ? str_replace('*', '%', $pattern) : $pattern;
    }
}
