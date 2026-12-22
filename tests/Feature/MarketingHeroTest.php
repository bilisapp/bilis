<?php

use App\Services\Localization\PublicMenu;
use Illuminate\Support\Facades\File;
use Tests\Support\JsonLd;
use Tests\Support\VisibleFaq;

/** One section of the homepage, from its id to its closing tag. */
function homeSection(string $page, string $id): string
{
    $start = strpos($page, "id=\"{$id}\"");

    expect($start)->not->toBeFalse("the homepage has no #{$id}");

    return substr($page, $start, strpos($page, '</section>', $start) - $start);
}

test('the pre-paint ground matches the background token', function () {
    // The inline style paints before the stylesheet lands; if it disagrees
    // with --background the page flashes.
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('background-color: hsl(225 20% 97%)', false)
        ->assertSee('background-color: hsl(225 14% 8%)', false);
});

test('the hero makes the promise and offers both ways to run it', function () {
    $page = $this->get(route('home'))->assertOk()->getContent();

    $hero = substr($page, strpos($page, 'data-hero'));
    $hero = substr($hero, 0, strpos($hero, '</section>'));

    expect($hero)->toContain('Your agent reads the logs.')
        ->toContain('You own the server.')
        ->toContain('href="#own"')
        ->toContain('href="'.route('register').'"')
        ->toContain('/plates/anchovy.webp');
    expect(substr_count($page, '<h1'))->toBe(1);
});

test('the landing page loads the marketing bundle but never boots inertia', function () {
    $response = $this->get(route('home'))->assertOk();

    // The tag is either the dev server URL or the hashed build asset; both
    // carry the entry name, and neither may drag the Inertia root along.
    $response->assertSee('marketing', false);
    $response->assertDontSee('data-page=', false);
});

test('every section below the hero has a stable landmark', function () {
    $page = $this->get(route('home'))->assertOk()->getContent();

    foreach (['evening', 'own', 'included', 'compare', 'start'] as $section) {
        expect($page)->toContain("id=\"{$section}\" data-marketing-section");
    }

    expect(html($this->get(route('home'))))->not->toContain('public/home.')->not->toContain('public/chrome.');
});

test('the example outage says it is an example and names real tools', function () {
    $story = homeSection($this->get(route('home'))->assertOk()->getContent(), 'evening');

    expect($story)->toContain('An example outage.')
        ->toContain('bilis error-summary')
        ->toContain('bilis get-trace')
        ->and(substr_count($story, '<time'))->toBe(4);
});

test('the three commands are the ones in the README and can be copied', function () {
    $own = html_entity_decode(homeSection($this->get(route('home'))->assertOk()->getContent(), 'own'));

    expect($own)->toContain('data-copy="own-commands"')->toContain('id="own-commands"');

    preg_match('/<code id="own-commands">(.*?)<\/code>/s', $own, $commands);

    foreach (explode("\n", $commands[1]) as $command) {
        expect(File::get(base_path('README.md')))->toContain($command);
    }
});

test('the comparison follows the plan limits, dates its facts and names the trademark owner', function () {
    config(['plans.free.events_per_day' => 2_500_000]);

    $compare = html_entity_decode(homeSection($this->get(route('home'))->assertOk()->getContent(), 'compare'));

    expect($compare)->toContain('2,500,000 logs and spans a day')
        ->toContain('22 December 2026')
        ->toContain('Better Stack, Inc., which is not affiliated with Bilis')
        // The two rows Bilis loses stay on the page.
        ->toContain('Phone calls and on-call')
        ->toContain('Session replay, browser tests')
        ->not->toContain(':price');
});

test('the comparison date is written in the language of the page', function (string $locale, string $date) {
    expect($this->get(route("{$locale}.home"))->assertOk()->getContent())->toContain($date);
})->with([['de', '22. Dezember 2026'], ['es', '22 de diciembre de 2026'], ['fr', '22 décembre 2026']]);

test('every feature in the menu, the footer and the homepage leads to something that exists', function () {
    $page = $this->get(route('home'))->assertOk()->getContent();

    foreach ([...PublicMenu::features(), ...PublicMenu::learn()] as $items) {
        foreach ($items as $item) {
            expect($page)->toContain('href="'.public_route($item['page'], $item['params']).$item['fragment'].'"');

            $target = $this->get(public_route($item['page'], $item['params']))->assertOk()->getContent();

            if ($item['fragment'] !== '') {
                expect($target)->toContain('id="'.ltrim($item['fragment'], '#').'"');
            }

            if ($item['plate'] !== null) {
                expect(public_path($item['plate']['image']))->toBeFile();
            }
        }
    }
});

test('the homepage FAQ is visible, matches its structured data and follows the plan limits', function () {
    config(['plans.free.events_per_day' => 2_500_000]);

    $page = $this->get(route('home'))->assertOk()->getContent();

    VisibleFaq::assertMatches($page, 6);
    expect($page)->toContain('2,500,000 log records and spans a day')
        ->and(JsonLd::nodes($page))->toHaveKeys(['SoftwareApplication']);
});
