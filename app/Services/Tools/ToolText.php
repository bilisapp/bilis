<?php

namespace App\Services\Tools;

use Illuminate\Support\Number;

/**
 * The words and numbers the free tools print, in the current locale.
 *
 * Copy lives in `lang/{locale}/tools/*.php`, one file per tool. Numbers are
 * rounded half up before they are formatted, because the formatter on its own
 * rounds a tie to the even digit.
 */
final class ToolText
{
    /**
     * One line of `lang/{locale}/tools`, by its key below that folder.
     *
     * @param  array<string, string|int|float>  $replace
     */
    public static function line(string $key, array $replace = []): string
    {
        $line = __("tools/{$key}", $replace);

        return is_string($line) ? $line : $key;
    }

    /**
     * A line with a singular and a plural form.
     *
     * @param  array<string, string|int|float>  $replace
     */
    public static function choice(string $key, int $count, array $replace = []): string
    {
        return trans_choice("tools/{$key}", $count, $replace);
    }

    /**
     * A tool's questions and answers, in the shape `<x-public.faq>` takes.
     *
     * @param  array<string, string|int|float>  $replace
     * @return list<array{q: string, a: string}>
     */
    public static function faq(string $tool, array $replace = []): array
    {
        $entries = __("tools/{$tool}.faq", $replace);

        return is_array($entries) ? array_values($entries) : [];
    }

    public static function number(float $value, int $precision = 0): string
    {
        return (string) Number::format(round($value, $precision), precision: $precision, locale: app()->getLocale());
    }

    /**
     * A number with only the digits it needs: 500, 83.3, 0.0045.
     */
    public static function trimmed(float $value, ?int $precision = null): string
    {
        $size = abs($value);
        $precision ??= match (true) {
            $size >= 10 || $size === 0.0 => 1,
            $size >= 1 => 2,
            $size >= 0.01 => 4,
            default => 8,
        };

        return (string) Number::format(round($value, $precision), maxPrecision: $precision, locale: app()->getLocale());
    }

    /**
     * US dollars, with cents below a hundred.
     */
    public static function dollars(float $value): string
    {
        $precision = $value < 100 ? 2 : 0;

        return (string) Number::currency(round($value, $precision), in: 'USD', locale: app()->getLocale(), precision: $precision);
    }

    public static function gigabytes(float $value): string
    {
        return $value >= 1000
            ? self::number($value / 1000, 2).' TB'
            : self::number($value, $value < 10 ? 2 : 1).' GB';
    }

    /**
     * A large count as a phrase: 17,280,000 is "17.3 million". 10^9 is
     * `frame.billion`, whatever a language calls it.
     */
    public static function count(float $value): string
    {
        return match (true) {
            $value >= 1e9 => self::magnitude('frame.billion', $value / 1e9, 2),
            $value >= 1e6 => self::magnitude('frame.million', $value / 1e6, 1),
            default => self::number($value),
        };
    }

    /**
     * A decimal number of millions or billions. The plural goes with every
     * decimal ("1,0 millones", "1,0 Millionen") except in French, where it
     * starts at two ("1,5 million").
     */
    private static function magnitude(string $key, float $value, int $precision): string
    {
        $singular = app()->getLocale() === 'fr' && round($value, $precision) < 2;

        return self::choice($key, $singular ? 1 : 2, ['value' => self::number($value, $precision)]);
    }

    /**
     * Seconds as "14 h 24 min": whole seconds from a minute up, two decimals below.
     */
    public static function duration(float $seconds): string
    {
        if ($seconds < 59.995) {
            return self::line('frame.duration.seconds', ['count' => self::trimmed($seconds, 2)]);
        }

        $left = (int) round($seconds);
        $parts = [];

        foreach (['days' => 86_400, 'hours' => 3_600, 'minutes' => 60, 'seconds' => 1] as $unit => $size) {
            $count = intdiv($left, $size);
            $left %= $size;

            if ($count > 0) {
                $parts[] = self::line("frame.duration.{$unit}", ['count' => self::number($count)]);
            }
        }

        return implode(' ', $parts);
    }
}
