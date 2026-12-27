{{--
    One strip of metrics divided by 1px `line` rules, no cards. It measures its own width:
    two cells per row when narrow (an odd last one takes the whole row), all on one row
    when they fit. One number alone takes the whole width: it never sits beside a blank box.
    Props: columns (cells per row when wide, 1 to 6). The strip counts its cells: fewer cells than
    columns share the whole width, and a last row that would be short is evened out (6 cells
    in rows of 4 become 3 and 3). Slot: x-ui.stat or x-ui.skeleton.stat cells.
--}}
@props(['columns' => 4])

@php
    $columnCount = in_array($columns, [1, 2, 3, 4, 5, 6], true) ? $columns : 4;
    $cellCount = substr_count((string) $slot, 'data-stat-cell');
    if ($cellCount > 0 && $cellCount % $columnCount !== 0) {
        $columnCount = match (true) {
            $cellCount < $columnCount, $cellCount === 5 => $cellCount,
            $cellCount % 3 === 0 => 3,
            $cellCount % 4 === 0 => 4,
            default => $columnCount,
        };
    }
    // By the strip's own width, not the screen's: the same strip sits in a full page and in half a card.
    $cells = [
        1 => 'grid-cols-1',
        2 => 'grid-cols-2',
        3 => 'grid-cols-2 @md:grid-cols-3',
        4 => 'grid-cols-2 @2xl:grid-cols-4',
        5 => 'grid-cols-2 @md:grid-cols-3 @3xl:grid-cols-5',
        6 => 'grid-cols-2 @md:grid-cols-3 @4xl:grid-cols-6',
    ][$columnCount];
@endphp

{{-- Every cell draws its right and bottom rule; the grid is 1px wider and taller than the strip, which clips
     the outer ones, so the strip's own border closes each row whatever the number of cells. --}}
<div {{ $attributes->class(['@container w-full overflow-hidden border-y border-l border-r border-line']) }} data-stat-strip data-columns="{{ $columnCount }}">
    <dl @class(['ui-stat-strip-grid -mr-px -mb-px grid w-[calc(100%+1px)] max-w-none', $cells, '@max-md:[&>*:last-child:nth-child(odd)]:col-span-2' => $columnCount > 1])>
        {{ $slot }}
    </dl>
</div>
