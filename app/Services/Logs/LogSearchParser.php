<?php

namespace App\Services\Logs;

/**
 * Reads the log viewer's query language into {@see LogSearchTerm}s.
 *
 *     service:api,worker level:>=warn @http.status_code:>=500 -@http.route:/health* "connection refused"
 *
 * Terms are separated by whitespace and all have to match; a comma inside one
 * term is "any of". A word with no known field in front of it searches the
 * body, colons included, so a pasted `TypeError:` or URL needs no quoting. The
 * project is deliberately not a field: scope is resolved on the server.
 *
 * `resources/js/lib/logQuery.ts` is the same grammar in the browser (it colours
 * the field and refuses a bad query before it is sent). Both run the cases in
 * `tests/Fixtures/log-search/cases.json`: change one parser, change both.
 */
final class LogSearchParser
{
    public const int MAX_LENGTH = 1000;

    public const int MAX_TERMS = 20;

    private const string WHITESPACE = " \t\r\n";

    /**
     * Every accepted spelling of a field, and the field it means.
     */
    private const array FIELDS = [
        'service' => LogSearchTerm::SERVICE,
        'level' => LogSearchTerm::LEVEL,
        'severity' => LogSearchTerm::LEVEL,
        'trace' => LogSearchTerm::TRACE,
        'trace_id' => LogSearchTerm::TRACE,
        'span' => LogSearchTerm::SPAN,
        'span_id' => LogSearchTerm::SPAN,
    ];

    /**
     * @return list<LogSearchTerm>
     *
     * @throws LogSearchSyntaxError
     */
    public static function parse(string $query): array
    {
        $terms = [];
        $length = strlen($query);
        $at = 0;

        while (true) {
            $at += strspn($query, self::WHITESPACE, $at);

            if ($at >= $length) {
                return $terms;
            }

            $term = self::term($query, $at);

            if ($term === null) {
                continue;
            }

            $terms[] = $term;

            if (count($terms) > self::MAX_TERMS) {
                throw new LogSearchSyntaxError(sprintf('A query can hold %d terms.', self::MAX_TERMS));
            }
        }
    }

    /**
     * Read the term starting at `$at` and move past it. Null for an empty `""`.
     */
    private static function term(string $query, int &$at): ?LogSearchTerm
    {
        $negated = preg_match('/\G-[^- \t\r\n]/', $query, $match, 0, $at) === 1;
        $at += $negated ? 1 : 0;

        [$field, $key] = self::field($query, $at);

        if ($field === LogSearchTerm::TEXT) {
            $value = self::value($query, $at, self::WHITESPACE);

            if ($value['value'] === '') {
                return null;
            }

            // A body is always "anything, then this": a lone `*` can only mean itself.
            if (trim($value['value'], '*') === '') {
                $value['wildcard'] = false;
            }

            return new LogSearchTerm($field, null, '=', [$value], $negated);
        }

        $name = $field === LogSearchTerm::ATTRIBUTE ? '@'.$key : $field;
        $operator = match (substr($query, $at, 2)) {
            '>=' => '>=',
            '<=' => '<=',
            default => match ($query[$at] ?? '') {
                '>' => '>',
                '<' => '<',
                default => '=',
            },
        };
        $at += $operator === '=' ? 0 : strlen($operator);

        $values = [];

        do {
            $quoted = ($query[$at] ?? '') === '"';
            $value = self::value($query, $at, self::WHITESPACE.',');

            if ($value['value'] === '' && ! $quoted) {
                throw new LogSearchSyntaxError("{$name}: needs a value.");
            }

            $values[] = $value;
            $more = ($query[$at] ?? '') === ',';
            $at += $more ? 1 : 0;
        } while ($more);

        return new LogSearchTerm($field, $key, $operator, self::checked($field, $name, $operator, $values), $negated);
    }

    /**
     * The field a term opens with, or text when it opens with none we know.
     *
     * @return array{0: LogSearchTerm::*, 1: string|null}
     */
    private static function field(string $query, int &$at): array
    {
        if (preg_match('/\G@([^ \t\r\n:"]+):/', $query, $match, 0, $at) === 1) {
            $at += strlen($match[0]);

            return [LogSearchTerm::ATTRIBUTE, $match[1]];
        }

        if (preg_match('/\G([A-Za-z_]+):/', $query, $match, 0, $at) === 1) {
            $field = self::FIELDS[strtolower($match[1])] ?? null;

            if ($field !== null) {
                $at += strlen($match[0]);

                return [$field, null];
            }
        }

        return [LogSearchTerm::TEXT, null];
    }

    /**
     * Read one value: a quoted string, or everything up to a stop character.
     *
     * Only `\"` and `\\` are escapes, and only inside quotes, so
     * `App\Exceptions\Declined` is typed as it is logged.
     *
     * @return array{value: string, wildcard: bool}
     */
    private static function value(string $query, int &$at, string $stops): array
    {
        if (($query[$at] ?? '') !== '"') {
            $value = substr($query, $at, strcspn($query, $stops, $at));
            $at += strlen($value);

            return ['value' => $value, 'wildcard' => str_contains($value, '*')];
        }

        if (preg_match('/\G"((?:[^"\\\\]|\\\\.)*+)"/s', $query, $match, 0, $at) !== 1) {
            throw new LogSearchSyntaxError('A quote is never closed.');
        }

        $at += strlen($match[0]);

        return ['value' => (string) preg_replace('/\\\\(["\\\\])/', '$1', $match[1]), 'wildcard' => false];
    }

    /**
     * Check the values against what their field can hold, normalising them.
     *
     * @param  LogSearchTerm::*  $field
     * @param  non-empty-list<array{value: string, wildcard: bool}>  $values
     * @return non-empty-list<array{value: string, wildcard: bool}>
     */
    private static function checked(string $field, string $name, string $operator, array $values): array
    {
        if ($operator !== '=') {
            if (! in_array($field, [LogSearchTerm::LEVEL, LogSearchTerm::ATTRIBUTE], true)) {
                throw new LogSearchSyntaxError('Only level and @attributes can be compared.');
            }

            if (count($values) > 1) {
                throw new LogSearchSyntaxError('A comparison takes one value.');
            }

            if ($field === LogSearchTerm::ATTRIBUTE && preg_match('/^-?\d+(\.\d+)?$/D', $values[0]['value']) !== 1) {
                throw new LogSearchSyntaxError("{$name}: needs a number to compare with.");
            }
        }

        $normalize = match ($field) {
            LogSearchTerm::LEVEL => function (string $value) use ($name): string {
                $level = strtolower($value);
                $level = $level === 'warning' ? 'warn' : $level;

                return SeverityLevel::tryFrom($level) === null
                    ? throw new LogSearchSyntaxError("{$name}: takes trace, debug, info, warn, error or fatal.")
                    : $level;
            },
            LogSearchTerm::TRACE => fn (string $value): string => self::hexId($value, $name, 32),
            LogSearchTerm::SPAN => fn (string $value): string => self::hexId($value, $name, 16),
            default => null,
        };

        if ($normalize === null) {
            return $values;
        }

        return array_map(
            fn (array $value): array => ['value' => $normalize($value['value']), 'wildcard' => false],
            $values,
        );
    }

    /**
     * A trace or span id as the ingest mappers store it: lowercase, fixed width.
     */
    private static function hexId(string $value, string $name, int $width): string
    {
        if (strlen($value) !== $width || ! ctype_xdigit($value)) {
            throw new LogSearchSyntaxError("{$name}: takes a {$width}-character hex id.");
        }

        return strtolower($value);
    }
}
