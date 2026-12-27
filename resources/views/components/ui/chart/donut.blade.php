{{--
    One whole split into parts, drawn as a ring (donut) or a filled circle (pie), with a
    legend beside it giving each part's count and share. Use it where the reader wants
    the share at a glance, in a dashboard tile or beside a headline figure. For a long
    or ranked list of parts use bar-horizontal; for a part of a whole in a table row use
    x-ui.segment-bar.

    Server-rendered SVG: each part is a stroke on one circle (stroke-dasharray), so the
    ring needs no path maths and no script. A 1-unit gap separates the parts of a donut
    so neighbours with close shades stay apart; parts at zero draw nothing but stay in
    the legend. The donut's centre shows the total, or `centre` and `caption`. The
    legend keeps at least 192px, so on a narrow card it wraps under the ring rather
    than squeezing its labels.

    Colours are chart tokens. Unset ones follow chart-1, chart-accent, chart-2, chart-3,
    chart-axis, so at most 5 parts; more throws in local and testing ("fold the rest
    into Other"). The accessible name lists every part with its count and share.

    Props: segments (list of {label, value, color?}), variant (donut | pie), label
    (accessible name), centre (text in the ring; default the total), caption (small
    line under it), size (sm 96px | default 144px | lg 192px), empty, legend (bool),
    format (number | percent: how values print in the legend).
--}}
@props([
    'segments' => [],
    'variant' => 'donut',
    'label' => __('Breakdown'),
    'centre' => null,
    'caption' => null,
    'size' => 'default',
    'empty' => __('Nothing to show.'),
    'legend' => true,
    'format' => 'number',
])

@php
    $palette = ['chart-1', 'chart-accent', 'chart-2', 'chart-3', 'chart-axis'];
    $strict = app()->environment('local', 'testing');

    if (count($segments) > count($palette) && $strict) {
        throw new InvalidArgumentException('x-ui.chart.donut: at most '.count($palette).' parts, got '.count($segments).'. Fold the rest into "Other".');
    }

    $parts = collect($segments)->take(count($palette))->values()->map(fn (array $s, int $i): array => [
        'label' => (string) ($s['label'] ?? $s['name'] ?? __('Part :number', ['number' => $i + 1])),
        'value' => max(0, is_numeric($s['value'] ?? null) ? $s['value'] + 0 : 0),
        'color' => preg_match('/^chart-[a-z0-9-]+$/', (string) ($s['color'] ?? $s['token'] ?? '')) ? ($s['color'] ?? $s['token']) : $palette[$i],
    ]);

    $total = $parts->sum('value');
    $share = fn (int|float $v): string => $total > 0 ? round($v / $total * 100).'%' : '0%';
    $print = fn (int|float $v): string => $format === 'percent' ? \TallUiKit\Support\Format::percent($v) : \TallUiKit\Support\Format::number($v);
    $pie = $variant === 'pie';

    // The ring: r chosen so the circumference is 100 units, so lengths are shares.
    // The pie: a stroke as wide as the circle's diameter on a circle of half the radius.
    $r = $pie ? 10.5 : 15.915494309189533;
    $circumference = 2 * M_PI * $r;
    $stroke = $pie ? 21 : 5.5;
    $gap = $parts->filter(fn (array $p): bool => $p['value'] > 0)->count() > 1 ? ($pie ? 0.6 : 1.0) : 0;

    $offset = 0.0;
    $arcs = [];
    foreach ($parts as $p) {
        if ($p['value'] <= 0) {
            continue;
        }
        $len = $p['value'] / max(1e-9, $total) * $circumference;
        $arcs[] = [
            'color' => $p['color'],
            'dash' => round(max(0.01, $len - $gap), 4).' '.round($circumference - max(0.01, $len - $gap), 4),
            'offset' => round(-$offset, 4),
            'title' => $p['label'].': '.$print($p['value']).' ('.$share($p['value']).')',
        ];
        $offset += $len;
    }

    $box = ['sm' => 'size-24', 'lg' => 'size-48'][$size] ?? 'size-36';
    $figure = ['sm' => 'type-label', 'lg' => 'type-figure'][$size] ?? 'type-figure';
    $summary = $parts->map(fn (array $p): string => $p['label'].' '.$print($p['value']).' ('.$share($p['value']).')')->implode(', ');
    $centreText = $centre ?? $print($total);
@endphp

<div {{ $attributes->class(['flex min-w-0 flex-wrap items-center gap-x-6 gap-y-3']) }} data-chart-donut="{{ $pie ? 'pie' : 'donut' }}">
    @if ($total <= 0)
        <p class="type-meta py-2">{{ $empty }}</p>
    @else
        <div class="relative shrink-0 {{ $box }}" role="img" aria-label="{{ $label }}: {{ $summary }}">
            <svg class="block size-full -rotate-90 forced-color-adjust-none" viewBox="0 0 42 42" aria-hidden="true" focusable="false">
                @unless ($pie)
                    <circle cx="21" cy="21" r="{{ $r }}" fill="none" style="stroke:var(--color-chart-grid)" stroke-width="{{ $stroke }}" />
                @endunless
                @foreach ($arcs as $arc)
                    <circle cx="21" cy="21" r="{{ $r }}" fill="none" style="stroke:var(--color-{{ $arc['color'] }})" stroke-width="{{ $stroke }}" stroke-dasharray="{{ $arc['dash'] }}" stroke-dashoffset="{{ $arc['offset'] }}" data-chart-arc><title>{{ $arc['title'] }}</title></circle>
                @endforeach
            </svg>
            @unless ($pie)
                <div class="absolute inset-0 flex flex-col items-center justify-center text-center" aria-hidden="true">
                    <span class="{{ $figure }} text-ink">{{ $centreText }}</span>
                    @if ($caption)
                        <span class="type-caption">{{ $caption }}</span>
                    @endif
                </div>
            @endunless
        </div>
        @if ($legend)
            <ul class="flex min-w-48 flex-1 flex-col gap-1.5" aria-hidden="true" data-chart-legend>
                @foreach ($parts as $p)
                    <li class="type-meta flex items-center gap-2">
                        <span class="inline-block size-2 shrink-0 forced-color-adjust-none" style="background-color: var(--color-{{ $p['color'] }})"></span>
                        <span class="min-w-0 flex-1 wrap-anywhere">{{ $p['label'] }}</span>
                        <span class="type-numeric text-ink">{{ $print($p['value']) }}</span>
                        <span class="type-numeric w-10 text-right">{{ $share($p['value']) }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    @endif
</div>
