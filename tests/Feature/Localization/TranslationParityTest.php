<?php

declare(strict_types=1);

use App\Services\Localization\PublicPages;
use App\Services\Markdown\FrontMatter;
use Illuminate\Support\Arr;
use Tests\Support\Translations;

/**
 * A translation says the same things in the same shape as English.
 */
it('has every key of the English language file, in the same shape', function (string $locale, string $file) {
    expect(Translations::root("lang/{$locale}/{$file}"))->toBeFile();

    $english = Translations::strings('en', $file);
    $translated = Translations::strings($locale, $file);

    expect(array_keys($translated))->toEqualCanonicalizing(array_keys($english));

    $problems = [];

    foreach ($english as $key => $line) {
        $other = $translated[$key];

        if (get_debug_type($line) !== get_debug_type($other)) {
            $problems[] = "{$key}: type";
        } elseif (is_string($line) && is_string($other)) {
            if (trim($other) === '') {
                $problems[] = "{$key}: empty";
            }

            if (Translations::placeholders($line) !== Translations::placeholders($other)) {
                $problems[] = "{$key}: placeholders ".implode(' ', Translations::placeholders($other));
            }

            // The one exception: French needs a singular for 1,5 and English does not.
            $forms = $file === 'tools/frame.php' && in_array($key, ['million', 'billion'], true);

            if (! $forms && substr_count($line, '|') !== substr_count($other, '|')) {
                $problems[] = "{$key}: plural forms";
            }

            if (Translations::links($line) !== Translations::links($other)) {
                $problems[] = "{$key}: links";
            }
        }
    }

    expect($problems)->toBe([]);
})->with(Translations::languageFiles());

it('keeps lists in the English order and length', function (string $locale, string $file) {
    $shape = function (mixed $value) use (&$shape): mixed {
        return is_array($value)
            ? (array_is_list($value) ? array_map($shape, $value) : array_map($shape, collect($value)->sortKeys()->all()))
            : null;
    };

    expect($shape(require Translations::root("lang/{$locale}/{$file}")))
        ->toBe($shape(require Translations::root("lang/en/{$file}")));
})->with(Translations::languageFiles());

it('keeps the structure of a translated markdown file', function (string $locale, string $kind, string $file) {
    $path = Translations::root("resources/{$kind}/{$locale}/{$file}");

    expect(Translations::root("resources/{$kind}/{$file}"))->toBeFile()
        ->and($path)->toBeFile();

    $english = FrontMatter::parse((string) file_get_contents(Translations::root("resources/{$kind}/{$file}")));
    $translated = FrontMatter::parse((string) file_get_contents($path));

    expect(Translations::outline($translated['body']))->toBe(Translations::outline($english['body']))
        ->and($translated['faq'])->toHaveCount(count($english['faq']))
        ->and(array_keys($translated['attributes']))->toEqualCanonicalizing(array_keys($english['attributes']))
        ->and(Translations::links($translated['body']))->toBe(Translations::links($english['body']));

    foreach (['date', 'author', 'draft', 'related', 'resources'] as $key) {
        expect($translated['attributes'][$key] ?? null)->toBe($english['attributes'][$key] ?? null, $key);
    }
})->with(Translations::markdownFiles());

it('never claims Bilis is open source, in any language', function () {
    $files = [
        ...glob(Translations::root('lang/*/*/*.php')) ?: [],
        ...glob(Translations::root('resources/{glossary,blog}/{es,de,fr}/*.md'), GLOB_BRACE) ?: [],
    ];

    expect($files)->not->toBeEmpty();

    foreach ($files as $file) {
        $texts = str_ends_with($file, '.php')
            ? array_filter(Arr::dot(require $file), is_string(...))
            : [(string) file_get_contents($file)];

        foreach ($texts as $text) {
            expect(Translations::openSourceClaims($text))->toBe([], $file);
        }
    }
});

it('recognises a claim and a denial', function (string $text, int $claims) {
    expect(Translations::openSourceClaims($text))->toHaveCount($claims);
})->with([
    ['Bilis is open source.', 1],
    ['Bilis es de código abierto.', 1],
    ['Bilis ist quelloffen.', 1],
    ['Bilis est un logiciel libre.', 1],
    ['It is source-available, which is not an open source licence.', 0],
    ['Bilis no es de código abierto.', 0],
    ['Das ist keine Open-Source-Lizenz.', 0],
    ["Ce n'est pas une licence open source.", 0],
]);

it('lists the same locales the tests hold to English', function () {
    expect(PublicPages::prefixed())->toBe(['es', 'de', 'fr']);
});
