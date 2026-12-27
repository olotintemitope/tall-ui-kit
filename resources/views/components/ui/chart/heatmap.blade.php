{{--
    A grid of rows by columns where each cell's shade shows its size: integrity signals
    by centre and type, sittings by day and hour, scores by school and subject. Use it
    when the reader is hunting for the one hot cell in a grid; for one row of values use
    a bar chart.

    It is a real <table>, so it reads cell by cell with a screen reader and copies into
    a spreadsheet. Every cell prints its value; the shade is chart-1 mixed into the
    surface (color-mix), from none at the smallest value to full at the largest, and
    the text turns to the surface colour on the darkest cells so it keeps its contrast
    in both themes. A stepped scale under the grid (five swatches, no gradient) names the two ends. A null value prints a
    dash and takes no shade.

    Props: rows (list of {label, values: list of numbers|null}), labels (column names),
    label (caption, also the accessible name), rowHeader (first column's heading),
    format (number | percent | compact), scale (all: one scale for the grid | row:
    each row against its own largest, for rows of different sizes), empty.
--}}
@props([
    'rows' => [],
    'labels' => [],
    'label' => __('Heatmap'),
    'rowHeader' => __('Name'),
    'format' => 'number',
    'scale' => 'all',
    'empty' => __('Nothing to show.'),
])

@php
    use TallUiKit\Support\Format;

    $labels = array_values($labels);
    $grid = collect($rows)->values()->map(fn (array $r, int $i): array => [
        'label' => (string) ($r['label'] ?? $r['name'] ?? __('Row :number', ['number' => $i + 1])),
        'values' => array_map(fn ($v) => is_numeric($v) ? $v + 0 : null, array_values($r['values'] ?? $r['points'] ?? [])),
    ]);
    $all = $grid->flatMap(fn (array $r): array => array_filter($r['values'], fn ($v) => $v !== null));
    $isEmpty = $all->isEmpty() || $all->every(fn ($v): bool => (float) $v === 0.0);
    $globalMax = max(1e-9, (float) $all->max());
    $globalMin = min(0.0, (float) $all->min());
    $print = fn ($v): string => $v === null ? '–' : match ($format) {
        'percent' => Format::percent($v),
        'compact' => Format::compact($v),
        default => Format::number($v, floor($v) == $v ? 0 : 1),
    };
    $shadeOf = function ($v, array $row) use ($scale, $globalMax, $globalMin): ?int {
        if ($v === null) {
            return null;
        }
        $max = $scale === 'row' ? max(1e-9, (float) max(array_filter($row, fn ($x) => $x !== null) ?: [0])) : $globalMax;
        $min = $scale === 'row' ? 0.0 : $globalMin;

        return (int) round(max(0, min(1, ($v - $min) / max(1e-9, $max - $min))) * 100);
    };
@endphp

<div {{ $attributes->class(['min-w-0']) }} data-chart-heatmap>
    @if ($isEmpty)
        <p class="type-meta py-2">{{ $empty }}</p>
    @else
        <div class="overflow-x-auto">
            <table class="w-full border-separate border-spacing-0.5 text-left">
                <caption class="sr-only">{{ $label }}</caption>
                <thead>
                    <tr>
                        <th scope="col" class="type-caption px-2 py-1 text-left font-normal">{{ $rowHeader }}</th>
                        @foreach ($labels as $col)
                            <th scope="col" class="type-caption px-2 py-1 text-center font-normal">{{ $col }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($grid as $row)
                        <tr>
                            <th scope="row" class="type-body whitespace-nowrap px-2 py-1 pr-3 text-left font-normal">{{ $row['label'] }}</th>
                            @foreach ($labels as $c => $col)
                                @php
                                    $v = $row['values'][$c] ?? null;
                                    $shade = $shadeOf($v, $row['values']);
                                @endphp
                                <td
                                    class="type-numeric min-w-12 px-2 py-1.5 text-center forced-color-adjust-none"
                                    @if ($shade !== null)
                                        style="background-color: color-mix(in oklab, var(--color-chart-1) {{ max(4, $shade) }}%, var(--color-surface)); color: {{ $shade > 55 ? 'var(--color-surface)' : 'var(--color-ink)' }}"
                                    @endif
                                    data-heat="{{ $shade ?? '' }}"
                                >{{ $print($v) }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-2 flex items-center gap-2" aria-hidden="true" data-chart-scale>
            <span class="type-caption">{{ $scale === 'row' ? __('Lowest in row') : $print($globalMin) }}</span>
            <span class="flex gap-px forced-color-adjust-none">
                @foreach ([4, 25, 50, 75, 100] as $step)
                    <span class="h-2 w-4" style="background-color: color-mix(in oklab, var(--color-chart-1) {{ $step }}%, var(--color-surface))"></span>
                @endforeach
            </span>
            <span class="type-caption">{{ $scale === 'row' ? __('Highest in row') : $print($globalMax) }}</span>
        </div>
    @endif
</div>
