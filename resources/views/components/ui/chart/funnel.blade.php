{{--
    Steps a population passes through, each smaller than the last: registered, verified,
    started, submitted, marked, released. Each step is a centred bar sized against the
    first step, with its count, and between steps the number lost and the share that
    carried on. The step that loses the most is marked in the accent, so the leak is
    found without reading every row.

    Plain markup, no script. The accessible name lists every step with its count and
    the share of the first step that reached it.

    Props: steps (list of {label, value}), label (accessible name), format (number |
    compact), empty, highlight (bool: mark the biggest drop; default true).
--}}
@props([
    'steps' => [],
    'label' => __('Funnel'),
    'format' => 'number',
    'empty' => __('Nothing to show.'),
    'highlight' => true,
])

@php
    use TallUiKit\Support\Format;

    $rows = collect($steps)->values()->map(fn (array $s, int $i): array => [
        'label' => (string) ($s['label'] ?? $s['name'] ?? __('Step :number', ['number' => $i + 1])),
        'value' => max(0, is_numeric($s['value'] ?? null) ? $s['value'] + 0 : 0),
    ]);
    $first = (float) ($rows->first()['value'] ?? 0);
    $print = fn ($v): string => $format === 'compact' ? Format::compact($v) : Format::number($v);
    $ofFirst = fn ($v): string => $first > 0 ? round($v / $first * 100).'%' : '0%';

    $drops = $rows->map(fn (array $r, int $i): float => $i === 0 ? 0.0 : max(0, $rows[$i - 1]['value'] - $r['value']));
    $worst = $highlight && $drops->max() > 0 ? $drops->search($drops->max()) : null;
    $summary = $rows->map(fn (array $r): string => $r['label'].' '.$print($r['value']).' ('.$ofFirst($r['value']).')')->implode(', ');
@endphp

<div {{ $attributes->class(['min-w-0']) }} data-chart-funnel>
    @if ($first <= 0)
        <p class="type-meta py-2">{{ $empty }}</p>
    @else
        <ol class="flex flex-col" role="img" aria-label="{{ $label }}: {{ $summary }}">
            @foreach ($rows as $i => $r)
                @if ($i > 0)
                    <li class="flex items-center justify-center gap-2 py-0.5" aria-hidden="true" @if ($worst === $i) data-funnel-worst @endif>
                        <span class="type-caption" @if ($worst === $i) style="color: var(--color-chart-accent)" @endif>
                            &minus;{{ $print($drops[$i]) }} · {{ $rows[$i - 1]['value'] > 0 ? round($r['value'] / $rows[$i - 1]['value'] * 100) : 0 }}% carried on
                        </span>
                    </li>
                @endif
                <li class="grid grid-cols-[8rem_minmax(0,1fr)_5rem] items-center gap-3" aria-hidden="true">
                    <span class="type-body wrap-anywhere">{{ $r['label'] }}</span>
                    <span class="flex h-5 justify-center bg-surface-muted">
                        <span class="block h-full forced-color-adjust-none" style="width: {{ $r['value'] > 0 ? max(1, round($r['value'] / $first * 100, 1)) : 0 }}%; background-color: var(--color-{{ $worst === $i ? 'chart-accent' : 'chart-1' }})"></span>
                    </span>
                    <span class="type-numeric text-right text-ink">{{ $print($r['value']) }}</span>
                </li>
            @endforeach
        </ol>
    @endif
</div>
