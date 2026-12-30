<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Blade;

function ranked(array $labels): string
{
    return Blade::render('<x-ui.chart type="bar-horizontal" title="Learners" :labels="$labels" :series="[[\'name\' => \'Learners\', \'points\' => range(1, count($labels))]]" />', ['labels' => $labels]);
}

it('gives long names their own line above the bar, and never a fixed row height for them to pile up in', function () {
    $html = ranked(array_fill(0, 12, 'Fundamentals of Financial Accounting for small shops'));

    expect($html)->toContain('data-chart-names="above"')->toContain('data-chart-rows="dense"')
        ->toContain('order-last w-full')->not->toMatch('/class="[^"]*\bh-6\b[^"]*"/')->not->toContain('w-32');
});

it('keeps short names beside their bar', function () {
    expect(ranked(['Lagos', 'Abuja']))->toContain('w-32')->not->toContain('data-chart-names');
});
