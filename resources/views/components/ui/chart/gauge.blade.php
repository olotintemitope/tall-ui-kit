{{--
    One figure against its range, drawn as a half ring with the value in the middle: a
    pass rate, a reliability coefficient, a licence's use. Use it for a headline KPI
    that has a known range and a "good" end; for a row in a list use x-ui.meter, which
    reads the same regions in less space.

    The regions follow x-ui.meter exactly (`low`, `high`, `optimum`, the HTML <meter>
    rules): the value in the optimum's region is Good and draws in success, the next
    region Fair in warning, the far one Poor in danger, and the word prints under the
    value so colour is never the only cue. With no thresholds the arc is chart-1 and no
    word shows. `target` adds a tick on the ring at that value (last diet's rate, a
    pass mark), named in the accessible name.

    Server-rendered SVG, no script. role="meter" with aria-valuemin, aria-valuemax,
    aria-valuenow and aria-valuetext ("68.2%, Good").

    Props: value, min (0), max (100), low, high, optimum, label (required: the name
    above the ring and in the accessible name), valueText (replaces the printed value),
    format (percent: value is a share of the range | number), words ([good, fair,
    poor]; false hides them), target, targetLabel ("Last diet"), size (sm | default |
    lg), caption (a meta line under the ring).
--}}
@props([
    'value' => 0,
    'min' => 0,
    'max' => 100,
    'low' => null,
    'high' => null,
    'optimum' => null,
    'label' => __('Gauge'),
    'valueText' => null,
    'format' => 'percent',
    'words' => [__('Good'), __('Fair'), __('Poor')],
    'target' => null,
    'targetLabel' => __('Target'),
    'size' => 'default',
    'caption' => null,
])

@php
    $value = is_numeric($value) ? $value + 0 : 0;
    $span = max(1e-9, $max - $min);
    $share = max(0, min(1, ($value - $min) / $span));
    $graded = $low !== null || $high !== null || $optimum !== null;

    $tone = 'chart-1';
    $word = null;
    if ($graded) {
        $lowV = $low ?? $min;
        $highV = $high ?? $max;
        $optV = $optimum ?? $max;
        $region = fn ($v) => $v < $lowV ? 'low' : ($v > $highV ? 'high' : 'mid');
        $distance = match (true) {
            $region($value) === $region($optV) => 0,
            ($region($value) === 'mid') || ($region($optV) === 'mid') => 1,
            default => 2,
        };
        $tone = ['success-text', 'warning-text', 'danger-text'][$distance];
        $word = is_array($words) ? ($words[$distance] ?? null) : null;
    }

    $shown = $valueText ?? ($format === 'percent'
        ? rtrim(rtrim(number_format($share * 100, 1), '0'), '.').'%'
        : \TallUiKit\Support\Format::number($value, floor($value) == $value ? 0 : 2));

    // A half ring from 9 to 3 o'clock, radius 40 in a 100 x 56 box; pathLength 100 makes
    // the dash lengths shares of the range.
    $arc = 'M10 50 A40 40 0 0 1 90 50';
    $filled = round($share * 100, 3);

    $tick = null;
    if (is_numeric($target)) {
        $t = max(0, min(1, ($target - $min) / $span));
        $angle = M_PI * (1 - $t);
        $tick = [
            'x1' => round(50 + 34 * cos($angle), 2), 'y1' => round(50 - 34 * sin($angle), 2),
            'x2' => round(50 + 46 * cos($angle), 2), 'y2' => round(50 - 46 * sin($angle), 2),
        ];
        $targetShown = $format === 'percent'
            ? rtrim(rtrim(number_format($t * 100, 1), '0'), '.').'%'
            : \TallUiKit\Support\Format::number($target, floor($target) == $target ? 0 : 2);
    }

    $box = ['sm' => 'w-28', 'lg' => 'w-56'][$size] ?? 'w-40';
    $figure = ['sm' => 'type-label', 'lg' => 'type-figure'][$size] ?? 'type-figure';
    $valueTextAria = trim($shown.($word ? ', '.$word : '').($tick ? ', '.$targetLabel.' '.$targetShown : ''));
@endphp

<div {{ $attributes->class(['flex min-w-0 flex-col items-center gap-1']) }} data-chart-gauge data-gauge-tone="{{ $tone }}">
    <p class="type-label wrap-anywhere text-center">{{ $label }}</p>
    <div
        class="relative {{ $box }}"
        role="meter"
        aria-label="{{ $label }}"
        aria-valuemin="{{ $min }}"
        aria-valuemax="{{ $max }}"
        aria-valuenow="{{ $value }}"
        aria-valuetext="{{ $valueTextAria }}"
    >
        <svg class="block w-full forced-color-adjust-none" viewBox="0 0 100 56" aria-hidden="true" focusable="false">
            <path d="{{ $arc }}" fill="none" style="stroke:var(--color-chart-grid)" stroke-width="9" stroke-linecap="butt" pathLength="100" />
            @if ($filled > 0)
                <path d="{{ $arc }}" fill="none" style="stroke:var(--color-{{ $tone }})" stroke-width="9" stroke-linecap="butt" pathLength="100" stroke-dasharray="{{ $filled }} 100" data-gauge-value />
            @endif
            @if ($tick)
                <line x1="{{ $tick['x1'] }}" y1="{{ $tick['y1'] }}" x2="{{ $tick['x2'] }}" y2="{{ $tick['y2'] }}" style="stroke:var(--color-ink, currentColor)" stroke-width="1.5" data-gauge-target />
            @endif
        </svg>
        <div class="absolute inset-x-0 bottom-0 flex flex-col items-center" aria-hidden="true">
            <span class="{{ $figure }} text-ink">{{ $shown }}</span>
        </div>
    </div>
    @if ($word || $tick || $caption)
        <p class="type-meta text-center" aria-hidden="true">
            @if ($word)<span style="color: var(--color-{{ $tone }})" class="font-medium">{{ $word }}</span>@endif
            @if ($word && ($tick || $caption)) · @endif
            @if ($tick){{ $targetLabel }} {{ $targetShown }}@endif
            @if ($tick && $caption) · @endif
            @if ($caption){{ $caption }}@endif
        </p>
    @endif
</div>
