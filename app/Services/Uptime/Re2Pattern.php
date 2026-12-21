<?php

namespace App\Services\Uptime;

/**
 * Whether a `regex` assertion will compile on the probe.
 *
 * `bilis-probe` compiles assertions with Go's `regexp`, which is RE2: no
 * lookaround, no backreferences, none of PCRE's other extensions. PHP can only
 * test a pattern against PCRE, so an expression that passes there may still
 * fail every run on the probe. This names the first thing in a pattern that
 * RE2 does not have; the caller still checks the pattern against PCRE, which
 * catches ordinary mistakes such as an unclosed group.
 *
 * Constructs are accepted from RE2's own list rather than rejected from
 * PCRE's, so an extension nobody thought of is refused, not let through. One
 * RE2 limit is not modelled: nested counts that multiply past 1,000.
 */
final class Re2Pattern
{
    private const MAX_REPEAT = 1000;

    /**
     * Escapes RE2 knows, outside and inside a character class.
     */
    private const ESCAPES = 'AbBzdDsSwWpPaftnrvx0';

    private const CLASS_ESCAPES = 'dDsSwWpPaftnrvx0';

    /**
     * What RE2 does not support in the pattern, or null when nothing is.
     */
    public static function unsupported(string $pattern): ?string
    {
        $length = strlen($pattern);
        $inClass = false;
        $afterRepeat = false;

        for ($i = 0; $i < $length; $i++) {
            $rest = substr($pattern, $i);

            if ($rest[0] === '\\') {
                if (! $inClass && str_starts_with($rest, '\\Q')) {
                    $end = strpos($pattern, '\\E', $i + 2);
                    $i = $end === false ? $length : $end + 1;
                    $afterRepeat = false;

                    continue;
                }

                $next = $rest[1] ?? '';

                if (ctype_alnum($next)
                    && ! str_contains($inClass ? self::CLASS_ESCAPES : self::ESCAPES, $next)
                    && preg_match('/^\\\\[1-7][0-7]/', $rest) !== 1
                ) {
                    return ctype_digit($next) || in_array($next, ['k', 'g'], true) ? "backreferences (\\{$next})" : "\\{$next}";
                }

                $i++;
                $afterRepeat = false;

                continue;
            }

            if ($inClass) {
                if (preg_match('/^\[:\^?[a-z]+:\]/', $rest, $posix) === 1) {
                    $i += strlen($posix[0]) - 1;
                } elseif ($rest[0] === ']') {
                    $inClass = false;
                }

                continue;
            }

            if ($rest[0] === '[') {
                $inClass = true;
                // A `]` straight after the opening bracket is a literal.
                $i += preg_match('/^\[\^?\]/', $rest, $open) === 1 ? strlen($open[0]) - 1 : 0;
                $afterRepeat = false;

                continue;
            }

            if (preg_match('/^(?:[*+?]|\{(\d+)(?:,(\d*))?\})/', $rest, $repeat) === 1) {
                if ($afterRepeat) {
                    return "possessive or stacked repeats ({$repeat[0]})";
                }

                if (max((int) ($repeat[1] ?? 0), (int) ($repeat[2] ?? 0)) > self::MAX_REPEAT) {
                    return 'a repeat count above '.self::MAX_REPEAT;
                }

                // One `?` after a repeat makes it lazy, which RE2 has.
                $i += strlen($repeat[0]) - 1 + (($pattern[$i + strlen($repeat[0])] ?? '') === '?' ? 1 : 0);
                $afterRepeat = true;

                continue;
            }

            if (str_starts_with($rest, '(?')
                && preg_match('/^\(\?(?:P?<[A-Za-z0-9_]+>|[imsU]*(?:-[imsU]+)?[:)])/', $rest) !== 1
            ) {
                return preg_match('/^\(\?<?[=!]/', $rest, $look) === 1 ? "lookaround ({$look[0]}…)" : substr($rest, 0, 3).'…) groups';
            }

            if (str_starts_with($rest, '(*')) {
                return 'verbs ((*…))';
            }

            // Past the whole opener, so its `?` is not read as a repeat.
            if (preg_match('/^\(\?(?:P?<[A-Za-z0-9_]+>|[imsU-]*[:)])/', $rest, $group) === 1) {
                $i += strlen($group[0]) - 1;
            }

            $afterRepeat = false;
        }

        return null;
    }
}
