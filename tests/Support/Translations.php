<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Services\Localization\PublicPages;
use Illuminate\Support\Arr;

/**
 * The translated files on disk, for the tests that hold them to English.
 *
 * Read with plain PHP because Pest builds datasets before the application
 * boots. A locale is skipped only while its directory does not exist.
 */
final class Translations
{
    private const LOCALES = ['es', 'de', 'fr'];

    public static function root(string $path = ''): string
    {
        return dirname(__DIR__, 2).($path === '' ? '' : '/'.$path);
    }

    /**
     * Every English file below a directory with each locale that has started
     * on that directory: `[locale, file]`.
     *
     * @return array<string, array{0: string, 1: string}>
     */
    public static function languageFiles(): array
    {
        $cases = [];

        foreach (self::LOCALES as $locale) {
            if (! is_dir(self::root("lang/{$locale}"))) {
                continue;
            }

            foreach (glob(self::root('lang/en/*/*.php')) ?: [] as $path) {
                $file = basename(dirname($path)).'/'.basename($path);
                $cases["{$locale} {$file}"] = [$locale, $file];
            }
        }

        return $cases;
    }

    /**
     * The markdown each started locale has to have, or has: `[locale, path]`,
     * the path relative to `resources`, with `{locale}` left out.
     *
     * @return array<string, array{0: string, 1: string, 2: string}>
     */
    public static function markdownFiles(): array
    {
        $cases = [];

        foreach (self::LOCALES as $locale) {
            $expected = [
                'glossary' => array_map(basename(...), glob(self::root('resources/glossary/*.md')) ?: []),
                'blog' => ['2026-08-29-ingest-never-blames-the-client.md', '2026-08-31-bilis-traces-itself.md'],
            ];

            foreach ($expected as $kind => $files) {
                if (! is_dir(self::root("resources/{$kind}/{$locale}"))) {
                    continue;
                }

                $present = array_map(basename(...), glob(self::root("resources/{$kind}/{$locale}/*.md")) ?: []);

                foreach (array_unique([...$files, ...$present]) as $file) {
                    $cases["{$locale} {$kind}/{$file}"] = [$locale, $kind, $file];
                }
            }
        }

        return $cases;
    }

    /**
     * The strings of a language file by dotted key; an empty array counts as a
     * value, so a missing list is noticed.
     *
     * @return array<string, mixed>
     */
    public static function strings(string $locale, string $file): array
    {
        return Arr::dot(require self::root("lang/{$locale}/{$file}"));
    }

    /**
     * The `:placeholders` of a string, once each and sorted.
     *
     * @return list<string>
     */
    public static function placeholders(string $line): array
    {
        // English writes ":minutesm ago"; the unit is not part of the name.
        preg_match_all('/(?<![\w:\/]):([a-z][a-z_]*)/', str_replace(':minutesm', ':minutes m', $line), $matches);

        $names = array_unique($matches[1]);
        sort($names);

        return $names;
    }

    /**
     * The addresses a string links to, sorted.
     *
     * @return list<string>
     */
    public static function links(string $line): array
    {
        preg_match_all('/href="([^"]*)"|\]\(([^)\s]+)\)/', $line, $matches);

        $links = array_values(array_filter([...$matches[1], ...$matches[2]]));
        sort($links);

        return $links;
    }

    /**
     * A markdown body reduced to what a translation may not change: heading
     * levels, code fences with their language, and table rows with their width.
     *
     * @return list<string>
     */
    public static function outline(string $markdown): array
    {
        $outline = [];
        $fenced = false;

        foreach (explode("\n", $markdown) as $line) {
            if (preg_match('/^\s*```(\S*)/', $line, $matches) === 1) {
                if (! $fenced) {
                    $outline[] = 'code '.$matches[1];
                }

                $fenced = ! $fenced;
            } elseif (! $fenced && preg_match('/^(#{1,6})\s/', $line, $matches) === 1) {
                $outline[] = $matches[1];
            } elseif (! $fenced && preg_match('/^\|.*\|\s*$/', $line) === 1) {
                $outline[] = 'row '.preg_match_all('/(?<!\\\\)\|/', $line);
            }
        }

        return $outline;
    }

    /**
     * The sentences that call something open source without denying it.
     *
     * @return list<string>
     */
    public static function openSourceClaims(string $text): array
    {
        $claim = '/open[\s-]?source|código\s+abierto|fuente\s+abierta|software\s+libre|quell?offen|offene[rnms]?\s+Quell|freie\s+Software|code\s+(source\s+)?ouvert|logiciel\s+libre|sources?\s+ouvertes?/iu';
        $denial = '/\b(not|no|never|nunca|nicht|kein\w*|nie|pas|jamais|non)\b/iu';

        return array_values(array_filter(
            preg_split('/(?<=[.!?])\s+|\n{2,}/u', $text) ?: [],
            fn (string $sentence): bool => preg_match($claim, $sentence) === 1 && preg_match($denial, $sentence) !== 1,
        ));
    }

    /**
     * The locales with a language directory, for tests that request pages.
     *
     * @return list<string>
     */
    public static function started(): array
    {
        return array_values(array_filter(PublicPages::prefixed(), fn (string $locale): bool => is_dir(lang_path($locale))));
    }
}
