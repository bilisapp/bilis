<?php

namespace App\Services\StatusPages;

/**
 * Numbers as a status page says them to someone who does not run the service.
 */
final class StatusWords
{
    /**
     * `less than a minute`, `47 minutes`, `1 hour 5 minutes`, `2 days 3 hours`.
     */
    public static function duration(int $seconds): string
    {
        if ($seconds < 60) {
            return 'less than a minute';
        }

        [$large, $largeUnit, $small, $smallUnit] = match (true) {
            $seconds < 3_600 => [intdiv($seconds, 60), 'minute', 0, ''],
            $seconds < 86_400 => [intdiv($seconds, 3_600), 'hour', intdiv($seconds % 3_600, 60), 'minute'],
            default => [intdiv($seconds, 86_400), 'day', intdiv($seconds % 86_400, 3_600), 'hour'],
        };

        return self::count($large, $largeUnit).($small > 0 ? ' '.self::count($small, $smallUnit) : '');
    }

    /**
     * `99.954%`. Truncated, never rounded: a page that lost a minute must not
     * read 100%.
     */
    public static function uptime(?float $percentage): string
    {
        if ($percentage === null) {
            return '–';
        }

        if ($percentage >= 100) {
            return '100%';
        }

        return number_format(floor(max(0, $percentage) * 1000 + 1e-6) / 1000, 3, '.', '').'%';
    }

    /**
     * Whether these services take "are": more than one, or one with a plural
     * name (Webhooks, Payments; not Status, Access or DNS).
     *
     * @param  list<string>  $names
     */
    public static function arePlural(array $names): bool
    {
        return count($names) > 1 || preg_match('/[A-Za-hj-rtv-z]s$/', $names[0] ?? '') === 1;
    }

    private static function count(int $number, string $unit): string
    {
        return $number.' '.$unit.($number === 1 ? '' : 's');
    }
}
