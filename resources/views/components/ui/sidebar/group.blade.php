{{--
    An expandable parent with nested x-ui.sidebar.item children (one level deep, pass
    `nested` on them). The parent is a disclosure button (aria-expanded, a turning
    chevron, x-collapse height); it shows active (full-strength text at 500) when a
    child is active and starts open then. In the icon rail the children hide and the
    parent takes the active fill; clicking it expands the sidebar and the group.
    In a two-column sidebar (x-ui.sidebar columns="2") the children are a second column
    beside it, headed by the label, and the rail stays a rail.
    Props: label, icon, active (null: true when a child in the slot is the current
    page; then re-marked with its children after wire:navigate), open (null: follows
    active), count, short (a one-line name for the drawer's slim first column, when the
    label is too long for it; two-column sidebars only).
--}}
@aware(['variant' => 'light', 'columns' => 1])
@props(['label', 'icon' => null, 'active' => null, 'open' => null, 'count' => null, 'short' => null])

@php
    $tone = \TallUiKit\Support\SidebarTones::tones($variant);
    $twoColumns = (int) $columns === 2;
    $matched = $active === null;
    $active ??= str_contains((string) $slot, 'aria-current="page"');
    $open ??= $active;
    $railActive = $variant === 'dark'
        ? 'rail:bg-white/[0.10] rail:ring-1 rail:ring-inset rail:ring-white/40'
        : 'rail:bg-ink/[0.06] rail:ring-1 rail:ring-inset rail:ring-control-hover';
@endphp

<li x-data="uiSidebarGroup(@uiJs((bool) $open))" x-id="['sidebar-group']" data-nav-group @if ($twoColumns && $open) data-nav-home @endif @if ($active) data-active @endif @if ($matched) data-nav-match @endif>
    <button
        type="button"
        x-ref="link"
        x-on:click="toggleGroup($el)"
        x-bind:aria-expanded="{{ $twoColumns ? 'open' : 'open && ! railed($el)' }} ? 'true' : 'false'"
        x-bind:aria-controls="$id('sidebar-group')"
        x-bind:aria-label="railed($el) ? @uiJs($label) : null"
        aria-expanded="{{ $open ? 'true' : 'false' }}"
        x-on:mouseenter="tip = railed($el)"
        x-on:mouseleave="tip = false"
        x-on:focus="tip = railed($el)"
        x-on:blur="tip = false"
        x-on:keydown.escape="tip = false"
        data-nav-item
        @class([
            'group/nav flex min-h-8 py-1.5 w-full items-center gap-2.5 rounded-md px-2.5 text-left type-body transition-colors duration-100 focus-ring rail:justify-center rail:px-0',
            $tone['item'],
            $tone['name'].' font-medium '.$railActive => $active && ! $twoColumns,
            'min-h-10 gap-3 sidebar-strip:min-h-14 sidebar-strip:flex-col sidebar-strip:justify-center sidebar-strip:gap-1 sidebar-strip:px-1 sidebar-strip:text-center' => $twoColumns,
            $tone['module'] => $twoColumns && ($active || $open),
        ])
    >
        @if ($icon)
            <x-ui.icon :name="$icon" data-nav-icon :class="\Illuminate\Support\Arr::toCssClasses(['size-4 shrink-0', 'size-[18px]!' => $twoColumns, $tone['iconActive'] => $active, $tone['icon'] => ! $active])" />
        @endif
        {{-- Between words only, never inside one; the drawer's slim column shows the short name on one line. --}}
        <span @class(['flex-1 rail:hidden', 'wrap-anywhere' => ! $twoColumns, 'min-w-0 wrap-break-word sidebar-strip:flex-none sidebar-strip:max-w-full sidebar-strip:text-[12px] sidebar-strip:leading-4' => $twoColumns, 'sidebar-strip:hidden' => $twoColumns && $short])>{{ $label }}</span>
        @if ($twoColumns && $short)
            <span class="hidden text-[12px] leading-4 whitespace-nowrap sidebar-strip:block">{{ $short }}</span>
        @endif
        @if ($count !== null)
            <span @class(['shrink-0 font-mono text-[12px] leading-4 tabular-nums rail:hidden', $tone['count']]) data-nav-count>{{ number_format($count) }}</span>
        @endif
{{-- One column: it turns down, the pages open under it. Two: it stays, they open beside it (a page of its own has none). --}}
        <x-ui.icon name="chevron-right" :class="\Illuminate\Support\Arr::toCssClasses(['size-3.5 shrink-0 rail:hidden', 'motion-chevron' => ! $twoColumns, '-ml-2.5 -mr-1 sidebar-strip:hidden' => $twoColumns, $tone['chevron']])" />
    </button>

    <span x-show="tip" x-cloak x-transition.opacity.duration.100ms x-anchor.right.offset.10.fixed="$refs.link" role="tooltip" class="z-[60] w-max max-w-xs wrap-anywhere rounded-md bg-secondary px-2 py-1 font-body text-caption font-medium text-on-secondary pointer-events-none ring-1 ring-on-secondary/10">{{ $label }}</span>

    @if ($twoColumns)
        {{-- Laid out from the sidebar's own box (nothing between is positioned), so the nav's scroll never clips it. --}}
        <div x-bind:id="$id('sidebar-group')" x-show="open" @unless ($open) x-cloak @endunless data-nav-panel @class(['absolute inset-y-0 left-full z-10 flex w-56 max-w-none flex-col group-data-[sidebar-root=drawer]/sidebar:left-28 group-data-[sidebar-root=drawer]/sidebar:right-0 group-data-[sidebar-root=drawer]/sidebar:w-auto', $tone['panel']])>
            <div class="flex min-h-14 shrink-0 items-center justify-between gap-2 px-4 py-2">
                <p @class(['type-heading min-w-0 wrap-break-word', $tone['name']])>{{ $label }}</p>
                <button type="button" x-on:click="hidePages($el)" aria-label="{{ __('Hide pages') }}" title="{{ __('Hide pages') }}" data-nav-panel-hide @class(['hidden size-8 shrink-0 items-center justify-center rounded-md transition-colors duration-100 focus-ring group-data-[sidebar-root=shell]/sidebar:flex', $tone['control']])>
                    <x-ui.icon name="panel-left" class="size-4" />
                </button>
                <button type="button" x-on:click="closeDrawer()" aria-label="{{ __('Close menu') }}" @class(['hidden size-8 shrink-0 items-center justify-center rounded-md transition-colors duration-100 focus-ring group-data-[sidebar-root=drawer]/sidebar:flex', $tone['control']])>
                    <x-ui.icon name="x" class="size-4" />
                </button>
            </div>
            <ul class="flex min-h-0 flex-1 flex-col gap-px overflow-y-auto overscroll-contain no-scrollbar px-2 pb-4" aria-label="{{ $label }}">
                {{ $slot }}
            </ul>
        </div>
    @else
        <ul x-bind:id="$id('sidebar-group')" x-show="open && ! railed($el)" x-collapse.duration.150ms @unless ($open) x-cloak @endunless class="mt-px flex flex-col gap-px" aria-label="{{ $label }}">
            {{ $slot }}
        </ul>
    @endif
</li>
