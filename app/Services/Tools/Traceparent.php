<?php

namespace App\Services\Tools;

/**
 * A W3C Trace Context `traceparent` header, parsed or generated.
 *
 * `version-traceid-parentid-flags`, all lowercase hex. Version `00` is exactly
 * four fields; a higher version may append fields after them, which a reader
 * must ignore, and `ff` is forbidden. An all-zero trace or parent id is
 * invalid. Bit 0 of the flags is `sampled`; bit 1 is Level 2's `random`
 * (the right-most 7 bytes of the trace id were generated randomly).
 *
 * @see https://www.w3.org/TR/trace-context-2/#traceparent-header
 */
final class Traceparent
{
    private const PATTERN = '/^([0-9a-f]{2})-([0-9a-f]{32})-([0-9a-f]{16})-([0-9a-f]{2})(-.*)?$/';

    /**
     * @param  list<string>  $errors
     */
    private function __construct(
        public readonly string $input,
        public readonly ?string $version,
        public readonly ?string $traceId,
        public readonly ?string $parentId,
        public readonly ?string $flags,
        public readonly array $errors,
    ) {}

    /**
     * Parse what someone pasted: the bare value, or a whole `traceparent:` header line.
     */
    public static function parse(string $input): self
    {
        $value = trim($input);
        $value = (string) preg_replace('/^traceparent\s*:\s*/i', '', $value);
        $value = trim($value, " \t\"'");

        if ($value === '') {
            return new self($input, null, null, null, null, [ToolText::line('traceparent.errors.empty')]);
        }

        $lowered = strtolower($value);

        if (preg_match(self::PATTERN, $lowered, $parts) !== 1) {
            return new self($value, null, null, null, null, [self::shapeError($lowered)]);
        }

        [, $version, $traceId, $parentId, $flags] = $parts;
        $extra = $parts[5] ?? '';
        $errors = [];

        if ($value !== $lowered) {
            $errors[] = ToolText::line('traceparent.errors.uppercase');
        }

        if ($version === 'ff') {
            $errors[] = ToolText::line('traceparent.errors.version_ff');
        }

        if ($version === '00' && $extra !== '') {
            $errors[] = ToolText::line('traceparent.errors.extra_fields');
        }

        if (trim($traceId, '0') === '') {
            $errors[] = ToolText::line('traceparent.errors.zero_trace_id');
        }

        if (trim($parentId, '0') === '') {
            $errors[] = ToolText::line('traceparent.errors.zero_parent_id');
        }

        return new self($value, $version, $traceId, $parentId, $flags, $errors);
    }

    /**
     * A fresh, valid, sampled header with random ids.
     */
    public static function generate(bool $sampled = true): self
    {
        // Bit 1 (`random`) is honest here: every byte of the trace id is random.
        $flags = sprintf('%02x', ($sampled ? 0x01 : 0x00) | 0x02);

        return self::parse('00-'.self::randomHex(16).'-'.self::randomHex(8).'-'.$flags);
    }

    public function isValid(): bool
    {
        return $this->errors === [] && $this->traceId !== null;
    }

    /**
     * Whether the parts parsed at all, even if a rule about their values failed.
     */
    public function isParsed(): bool
    {
        return $this->traceId !== null;
    }

    public function header(): string
    {
        return implode('-', [$this->version, $this->traceId, $this->parentId, $this->flags]);
    }

    public function isSampled(): bool
    {
        return $this->flags !== null && (hexdec($this->flags) & 0x01) === 0x01;
    }

    public function isRandom(): bool
    {
        return $this->flags !== null && (hexdec($this->flags) & 0x02) === 0x02;
    }

    /**
     * Flag bits set beyond the two the spec defines.
     */
    public function unknownFlagBits(): int
    {
        return $this->flags === null ? 0 : (hexdec($this->flags) & ~0x03 & 0xFF);
    }

    /**
     * Name the first thing wrong with a value that is not shaped like a header.
     */
    private static function shapeError(string $value): string
    {
        $fields = explode('-', $value);

        if (count($fields) < 4) {
            return ToolText::line('traceparent.errors.too_few_fields', ['count' => count($fields)]);
        }

        $expectations = [
            ['version', 2],
            ['trace_id', 32],
            ['parent_id', 16],
            ['flags', 2],
        ];

        foreach ($expectations as $index => [$name, $length]) {
            $field = $fields[$index];

            if (strlen($field) !== $length) {
                return ToolText::line("traceparent.errors.length.{$name}", ['expected' => $length, 'actual' => strlen($field)]);
            }

            if (! ctype_xdigit($field)) {
                return ToolText::line("traceparent.errors.not_hex.{$name}");
            }
        }

        return ToolText::line('traceparent.errors.unparsable');
    }

    /**
     * @param  int<1, max>  $bytes
     */
    private static function randomHex(int $bytes): string
    {
        do {
            $hex = bin2hex(random_bytes($bytes));
        } while (trim($hex, '0') === '');

        return $hex;
    }
}
