<?php

use App\Models\Dashboard;
use App\Services\Metrics\MetricFilters;

test('the dashboards page is published, linked, and states the real limits', function () {
    $this->get(route('docs.show', ['section' => 'reference', 'page' => 'dashboards']))
        ->assertOk()
        ->assertSee('up to '.Dashboard::MAX_CARDS.' cards')
        ->assertSee(MetricFilters::MAX_RANGE_DAYS.' days');

    foreach (['getting-started/overview.md', 'ingestion/metrics.md'] as $path) {
        expect((string) file_get_contents(resource_path("docs/{$path}")))->toContain('/docs/reference/dashboards');
    }
});
