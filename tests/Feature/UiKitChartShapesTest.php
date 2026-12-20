<?php

use Illuminate\Support\Facades\Blade;

/*
| The shaped chart types: donut and pie, gauge, heatmap and funnel, on their own and
| through x-ui.chart and x-ui.card.chart.
*/

beforeEach(function () {
    $this->withoutVite();
});

describe('donut and pie', function () {
    it('draws one arc per part with shares that add up to the ring', function () {
        $html = Blade::render('<x-ui.chart.donut label="Outcomes" :segments="$s" />', ['s' => [
            ['label' => 'Passed', 'value' => 75],
            ['label' => 'Failed', 'value' => 25],
        ]]);

        expect($html)->toContain('data-chart-donut="donut"')
            ->toContain('aria-label="Outcomes: Passed 75 (75%), Failed 25 (25%)"')
            ->and(substr_count($html, 'data-chart-arc'))->toBe(2)
            // r gives a 100-unit circumference; each part loses its 1-unit gap.
            ->and($html)->toContain('stroke-dasharray="74 26"')
            ->toContain('stroke-dasharray="24 76"')
            ->toContain('stroke-dashoffset="-75"')
            // Default palette, in order.
            ->toContain('stroke:var(--color-chart-1)')
            ->toContain('stroke:var(--color-chart-accent)')
            // Total in the ring.
            ->toMatch('/type-figure text-ink">100</');
    });

    it('keeps zero parts in the legend but draws nothing for them', function () {
        $html = Blade::render('<x-ui.chart.donut :segments="$s" />', ['s' => [
            ['label' => 'Passed', 'value' => 10],
            ['label' => 'Voided', 'value' => 0],
        ]]);

        expect(substr_count($html, 'data-chart-arc'))->toBe(1)
            ->and($html)->toContain('Voided')
            // A single part fills the whole ring, no gap.
            ->toContain('stroke-dasharray="100 0"');
    });

    it('lets the legend wrap under the ring on a narrow card instead of squeezing it', function () {
        $html = Blade::render('<x-ui.chart.donut :segments="[[\'label\' => \'Passed\', \'value\' => 3]]" />');

        expect($html)->toContain('flex min-w-0 flex-wrap')
            ->toContain('min-w-48 flex-1');
    });

    it('shows the empty message when every part is zero', function () {
        $html = Blade::render('<x-ui.chart.donut :segments="[[\'label\' => \'A\', \'value\' => 0]]" empty="No candidates yet." />');

        expect($html)->toContain('No candidates yet.')->not->toContain('data-chart-arc');
    });

    it('draws a pie as a filled circle with no centre figure', function () {
        $html = Blade::render('<x-ui.chart.donut variant="pie" :segments="[[\'label\' => \'A\', \'value\' => 1], [\'label\' => \'B\', \'value\' => 1]]" />');

        expect($html)->toContain('data-chart-donut="pie"')
            ->toContain('stroke-width="21"')
            ->not->toContain('type-figure');
    });

    it('refuses a sixth part in testing', function () {
        $parts = array_map(fn (int $i): array => ['label' => "P{$i}", 'value' => 1], range(1, 6));

        Blade::render('<x-ui.chart.donut :segments="$s" />', ['s' => $parts]);
    })->throws(Exception::class, 'at most 5 parts');

    it('is reachable as x-ui.chart type donut, with per-part tokens and the data table', function () {
        $html = Blade::render('<x-ui.chart type="donut" title="Outcomes" caption="candidates" :labels="[\'Passed\', \'Failed\']" :series="[[\'name\' => \'Candidates\', \'points\' => [3, 1], \'tokens\' => [\'chart-2\', \'chart-3\']]]" />');

        expect($html)->toContain('data-ui-chart="donut"')
            ->toContain('stroke:var(--color-chart-2)')
            ->toContain('stroke:var(--color-chart-3)')
            ->toContain('candidates')
            ->toContain('data-chart-table')
            // No auto summary figure above a shaped chart: the ring carries the total.
            ->not->toContain('data-chart-summary');
    });
});

describe('gauge', function () {
    it('fills the share of the range and names the region like a meter', function () {
        $html = Blade::render('<x-ui.chart.gauge label="Pass rate" :value="68.2" :low="50" :high="65" :optimum="100" :target="70.3" target-label="Last diet" />');

        expect($html)->toContain('role="meter"')
            ->toContain('aria-valuenow="68.2"')
            ->toContain('aria-valuetext="68.2%, Good, Last diet 70.3%"')
            ->toContain('stroke-dasharray="68.2 100"')
            ->toContain('data-gauge-tone="success-text"')
            ->toContain('data-gauge-target');
    });

    it('marks a value in the far region as Poor', function () {
        $html = Blade::render('<x-ui.chart.gauge label="Reliability" :value="0.55" :max="1" :low="0.7" :high="0.8" :optimum="1" format="number" />');

        expect($html)->toContain('data-gauge-tone="danger-text"')
            ->toContain('Poor')
            ->toContain('0.55');
    });

    it('stays neutral with no thresholds and clamps past the range', function () {
        $html = Blade::render('<x-ui.chart.gauge label="Licence used" :value="140" />');

        expect($html)->toContain('data-gauge-tone="chart-1"')
            ->toContain('stroke-dasharray="100 100"')
            ->not->toContain('Good');
    });

    it('takes its value from the first point through x-ui.chart', function () {
        $html = Blade::render('<x-ui.chart type="gauge" label="Attendance" :series="[[\'points\' => [93.4]]]" />');

        expect($html)->toContain('data-ui-chart="gauge"')
            ->toContain('aria-valuenow="93.4"')
            ->not->toContain('data-chart-table');
    });
});

describe('heatmap', function () {
    it('is a real table with every value printed and shaded against the largest', function () {
        $html = Blade::render('<x-ui.chart.heatmap label="Signals" row-header="Centre" :labels="[\'Focus\', \'Network\']" :rows="$rows" />', ['rows' => [
            ['label' => 'Ikeja', 'values' => [40, 10]],
            ['label' => 'Yaba', 'values' => [20, null]],
        ]]);

        expect($html)->toContain('<caption class="sr-only">Signals</caption>')
            ->toContain('scope="row"')
            ->toContain('Centre')
            ->toContain('data-heat="100"')
            ->toContain('data-heat="25"')
            ->toContain('data-heat="50"')
            // Null: a dash and no shade.
            ->toContain('data-heat=""')
            ->toContain('–')
            // Dark cells switch to the surface colour for contrast.
            ->toContain('color: var(--color-surface)')
            ->not->toContain('linear-gradient');
    });

    it('shades each row against its own largest with scale row', function () {
        $html = Blade::render('<x-ui.chart.heatmap scale="row" :labels="[\'a\', \'b\']" :rows="$rows" />', ['rows' => [
            ['label' => 'Big', 'values' => [1000, 500]],
            ['label' => 'Small', 'values' => [4, 2]],
        ]]);

        expect(substr_count($html, 'data-heat="100"'))->toBe(2)
            ->and(substr_count($html, 'data-heat="50"'))->toBe(2);
    });

    it('goes through x-ui.chart with rows', function () {
        $html = Blade::render('<x-ui.chart type="heatmap" title="Grid" :labels="[\'x\']" :rows="[[\'label\' => \'r\', \'values\' => [3]]]" />');

        expect($html)->toContain('data-ui-chart="heatmap"')->toContain('data-chart-heatmap');
    });
});

describe('funnel', function () {
    it('sizes each step against the first and marks the biggest drop', function () {
        $html = Blade::render('<x-ui.chart.funnel label="Candidates" :steps="$steps" />', ['steps' => [
            ['label' => 'Registered', 'value' => 1000],
            ['label' => 'Started', 'value' => 950],
            ['label' => 'Submitted', 'value' => 600],
            ['label' => 'Released', 'value' => 580],
        ]]);

        expect($html)->toContain('aria-label="Candidates: Registered 1,000 (100%), Started 950 (95%), Submitted 600 (60%), Released 580 (58%)"')
            ->toContain('width: 95%')
            ->toContain('&minus;350')
            ->toContain('63% carried on')
            ->and(substr_count($html, 'data-funnel-worst'))->toBe(1)
            ->and($html)->toContain('background-color: var(--color-chart-accent)');
    });

    it('goes through x-ui.chart and the chart card', function () {
        $html = Blade::render('<x-ui.card.chart type="funnel" title="Flow" :labels="[\'A\', \'B\']" :series="[[\'name\' => \'People\', \'points\' => [10, 4]]]" />');

        expect($html)->toContain('data-card-chart')
            ->toContain('data-ui-chart="funnel"')
            ->toContain('data-chart-funnel');
    });
});

it('still refuses an unknown type, now naming the shaped ones', function () {
    Blade::render('<x-ui.chart type="radar" :series="[]" />');
})->throws(Exception::class, 'donut, pie, gauge, heatmap, funnel');
