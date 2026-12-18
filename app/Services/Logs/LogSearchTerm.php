<?php

namespace App\Services\Logs;

/**
 * One condition of a parsed log search: `-service:api,worker`, `@http.status_code:>=500`, `timeout`.
 *
 * Values are what the reader wrote, unquoted and unescaped; `wildcard` says
 * whether a `*` in one stands for "anything" (a quoted `*` is literal).
 */
final readonly class LogSearchTerm
{
    public const string TEXT = 'text';

    public const string SERVICE = 'service';

    public const string LEVEL = 'level';

    public const string TRACE = 'trace';

    public const string SPAN = 'span';

    public const string ATTRIBUTE = 'attribute';

    /**
     * @param  self::TEXT|self::SERVICE|self::LEVEL|self::TRACE|self::SPAN|self::ATTRIBUTE  $field
     * @param  string|null  $key  the attribute key, for an attribute term
     * @param  '='|'>'|'>='|'<'|'<='  $operator
     * @param  non-empty-list<array{value: string, wildcard: bool}>  $values  any of these
     */
    public function __construct(
        public string $field,
        public ?string $key,
        public string $operator,
        public array $values,
        public bool $negated,
    ) {}

    /**
     * Whether the term only asks for the attribute to be there: `@user.id:*`.
     */
    public function isExistence(): bool
    {
        return $this->field === self::ATTRIBUTE
            && $this->operator === '='
            && count($this->values) === 1
            && $this->values[0]['wildcard']
            && trim($this->values[0]['value'], '*') === '';
    }

    /**
     * @return array{field: string, key: string|null, operator: string, values: list<array{value: string, wildcard: bool}>, negated: bool}
     */
    public function toArray(): array
    {
        return [
            'field' => $this->field,
            'key' => $this->key,
            'operator' => $this->operator,
            'values' => $this->values,
            'negated' => $this->negated,
        ];
    }
}
