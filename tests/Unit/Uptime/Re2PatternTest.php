<?php

use App\Services\Uptime\Re2Pattern;

it('accepts what RE2 has', function (string $pattern) {
    expect(Re2Pattern::unsupported($pattern))->toBeNull();
})->with([
    'plain' => '"status":\s*"ok"',
    'slashes' => 'https?:\/\/[^\/]+/up',
    'groups' => '(?:a|b)(?P<name>c)(?<other>d)',
    'flags' => '(?i)ok(?s-i:.)(?-s)',
    'lazy repeats' => 'a*?b+?c??d{2,5}?',
    'a repeated group' => '(?:ab)+c*',
    'classes' => '[[:alpha:]\d_-]+[]a][^]b][(?=]',
    'escapes' => '\bfoo\.\(\?=\$\x41\pL\p{Greek}\z',
    'a quoted run' => '\Q(?=x)++\E+',
    'octal' => '\101',
    'a literal brace' => 'a{b}+{,3}',
]);

it('names what RE2 lacks', function (string $pattern, string $what) {
    expect(Re2Pattern::unsupported($pattern))->toContain($what);
})->with([
    'lookahead' => ['foo(?=bar)', 'lookaround'],
    'negative lookahead' => ['foo(?!bar)', 'lookaround'],
    'lookbehind' => ['(?<=foo)bar', 'lookaround'],
    'negative lookbehind' => ['(?<!foo)bar', 'lookaround'],
    'backreference' => ['(a)\1', 'backreferences'],
    'named backreference' => ['(?<x>a)\k<x>', 'backreferences'],
    'python backreference' => ['(?P<x>a)(?P=x)', 'groups'],
    'atomic group' => ['(?>a+)b', 'groups'],
    'recursion' => ['(a(?R)?b)', 'groups'],
    'conditional' => ['(a)?(?(1)b|c)', 'groups'],
    'extended flag' => ['(?x)a b', 'groups'],
    'possessive' => ['a++b', 'possessive'],
    'stacked' => ['a{2}{3}', 'stacked'],
    'end anchor' => ['ok\Z', '\Z'],
    'word boundary in a class' => ['[\b]', '\b'],
    'a huge count' => ['a{2000}', 'repeat count'],
    'a verb' => ['(*UTF8)a', 'verbs'],
]);
