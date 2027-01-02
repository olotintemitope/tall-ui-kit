{{--
    App sidebar (docs/ui-kit.md "Sidebar"). In a shell (`fixed`, the default) it is a
    fixed 240px rail that collapses to a 56px icon rail from lg, plus a mobile drawer
    (a native <dialog>: focus trap, Escape, scrim; open it with the
    `open-sidebar-drawer` window event). With :fixed="false" it is a static block for
    previews, collapsing at every width.
    Props: variant (dark | light | inset), collapsible (true), area (persists the
    collapse as localStorage.<prefix>sidebar_<area>, applied before paint by
    partials/shell/collapse-script; sections persist their open state under the same
    prefix), fixed (true), collapsed (initial state for static previews), label.
    columns (1 | 2): with 2, a group (and a collapsible section) is a module whose pages
    open in a second 224px column beside the sidebar, never under it. The page makes room
    for the second column while it belongs to a module (`--ui-sidebar-width`); browsing
    another module shows its pages there, and Escape or a click outside goes back. The
    second column can be put away (kept like the collapse); its module's icon brings it back. From
    lg to xl the first column is always the icon rail. The drawer holds both columns.
    Slots: header (x-ui.sidebar.header), nav (x-ui.sidebar.section, .item, .group),
    footer (x-ui.sidebar.account). Header and footer stay pinned while the nav scrolls.
    Keyboard: Up and Down move between nav items, Home and End jump. Collapse animates
    the width (150ms, ease-motion-in-out; instant under reduced motion), a measured
    exception to the transform-and-opacity rule. Focus mode hides it from lg.
    Page changes: `navigate` (true) puts wire:navigate on the items, the header's logo
    and the account menu's Settings, so only the main region changes. `persist` (a
    key, or true for "sidebar-<area>"; shell only) keeps this very element across
    wire:navigate (Livewire's x-persist): its nav scroll, collapse, open sections and
    tooltips survive, and resources/js/navigate.js re-marks the current item from the
    URL (SidebarTones::isActive's rule; `exact` lists the hrefs that match only
    exactly, default config('tall-ui-kit.sidebar.exact')). Put anything that changes the items (counts,
    badges, capabilities) into the key, so a page whose items differ swaps it.
--}}
@props(['variant' => 'light', 'collapsible' => true, 'area' => null, 'fixed' => true, 'collapsed' => false, 'label' => __('Sidebar'), 'navigate' => true, 'persist' => null, 'exact' => null, 'columns' => 1])

@php
    $tone = \TallUiKit\Support\SidebarTones::tones($variant);
    $twoColumns = (int) $columns === 2;
    $storageKey = $area ? config('tall-ui-kit.storage_prefix', 'tallui_').'sidebar_'.$area : null;
    // Fixed shells keep the rail choice per area in localStorage ($persist); previews start from the prop.
    $config = ['persistKey' => $fixed ? $storageKey : null, 'collapsed' => (bool) $collapsed, 'static' => ! $fixed, 'collapsible' => (bool) $collapsible, 'columns' => $twoColumns ? 2 : 1];
    $edge = $variant === 'light' ? 'border-r border-line' : 'dark:border-r dark:border-line';
    $persistKey = $fixed && $persist ? ($persist === true ? 'sidebar-'.($area ?? 'shell') : (string) $persist) : null;
    // The class sets navigate.js swaps when the current item changes after wire:navigate.
    $groupRail = $variant === 'dark'
        ? 'rail:bg-white/[0.10] rail:ring-1 rail:ring-inset rail:ring-white/40'
        : 'rail:bg-ink/[0.06] rail:ring-1 rail:ring-inset rail:ring-control-hover';
    $navTones = [
        'item' => $tone['item'],
        'itemActive' => $tone['itemActive'],
        'icon' => $tone['icon'],
        'iconActive' => $tone['iconActive'],
        'groupActive' => $tone['name'].' font-medium '.$groupRail,
    ];
@endphp

{{-- The persisted element is a plain wrapper: Livewire destroys and re-initialises the persisted element's own Alpine directives on every visit, which would leave its children bound to a stale scope. --}}
@if ($persistKey)<div x-persist="{{ $persistKey }}" class="contents" data-sidebar-persist>@endif
<div
    x-data="uiSidebar(@uiJs($config))"
    @if ($fixed)
        x-effect="markShell(collapsed, pagesHidden)"
        x-on:open-sidebar-drawer.window="openDrawer()"
        x-on:resize.window.debounce.150ms="resized()"
        class="contents"
        @if ($navigate)
            data-nav-sync
            data-nav-exact="{{ json_encode(array_values($exact ?? (array) config('tall-ui-kit.sidebar.exact', []))) }}"
            data-nav-tones="{{ json_encode($navTones) }}"
        @endif
    @else
        {{ $attributes->class(['flex']) }}
    @endif
    @if ($twoColumns)
        x-on:click.window="leaveModule($event)"
        x-on:keydown.escape.window="settle()"
    @endif
    data-sidebar="{{ $variant }}"
>
    @foreach ($fixed ? ['shell', 'drawer'] : ['static'] as $copy)
        @php
            $drawer = $copy === 'drawer';
            // Previews are not landmarks: a complementary landmark inside <main> is invalid.
            $tag = $drawer ? 'dialog' : ($copy === 'static' ? 'div' : 'aside');
        @endphp
        <{{ $tag }}
            data-sidebar-root="{{ $copy }}"
            @if ($twoColumns) data-sidebar-columns @endif
            @if ($copy === 'static') x-bind:data-collapsed="collapsed ? '' : null" @if ($collapsed) data-collapsed @endif @endif
            @if ($copy === 'shell') data-sidebar-rail @endif
            @if ($drawer)
                data-sidebar-drawer
                aria-label="{{ __('Menu') }}"
                x-on:click="drawerBackdrop($event)"
                x-on:click.capture="drawerLink($event)"
            @elseif ($copy === 'static')
                role="group"
                aria-label="{{ $label }}"
            @else
                aria-label="{{ $label }}"
            @endif
            @class([
                'group/sidebar flex-col',
                $tone['surface'],
                'w-60' => $copy !== 'drawer' && ! $twoColumns,
                // Module names are short; the room goes to the page.
                'w-52' => $copy !== 'drawer' && $twoColumns,
                'hidden lg:flex fixed inset-y-0 left-0 z-40 rail:w-14 transition-[width] duration-150 ease-motion-in-out motion-reduce:transition-none lg:focus-mode:invisible lg:focus-mode:w-0 lg:focus-mode:overflow-hidden lg:focus-mode:border-r-0' => $copy === 'shell',
                // The second column is laid out from the drawer's own box.
                'w-[368px]! max-w-[94vw]!' => $drawer && $twoColumns,
                'ui-drawer m-0 h-dvh max-h-dvh w-[272px] max-w-[85vw] p-0 open:flex lg:hidden' => $drawer,
                'flex h-[480px] rail:w-14 shrink-0 transition-[width] duration-150 ease-motion-in-out motion-reduce:transition-none' => $copy === 'static',
                'overflow-hidden' => $copy === 'static' && ! $twoColumns,
                'relative has-[[data-nav-home]]:mr-56' => $copy === 'static' && $twoColumns,
                $edge => $copy !== 'drawer' || $variant === 'light',
            ])
        >
            {{-- The drawer copy is a closed dialog on load: its Alpine starts later (data-ui-defer), at the latest when opening it moves focus inside. --}}
            <div @class(['flex h-full min-h-0 flex-col', $drawer && $twoColumns ? 'w-28' : 'w-full']) @if ($drawer) data-ui-defer @endif>
                @isset($header)
                    <div class="shrink-0">{{ $header }}</div>
                @endisset

                <nav
                    aria-label="{{ $label }} navigation"
                    x-on:keydown.down="moveNav($event, 1)"
                    x-on:keydown.up="moveNav($event, -1)"
                    x-on:keydown.home="moveNav($event, 'first')"
                    x-on:keydown.end="moveNav($event, 'last')"
                    @class(['min-h-0 flex-1 overflow-y-auto overscroll-contain no-scrollbar pb-4 rail:px-2', $drawer && $twoColumns ? 'px-1.5' : 'px-3'])
                    @if ($persistKey) wire:navigate:scroll @endif
                    data-sidebar-nav
                >
                    {{ $nav ?? $slot }}
                </nav>

                @isset($footer)
                    <div @class(['shrink-0 border-t p-2', $tone['line']])>{{ $footer }}</div>
                @endisset
            </div>
        </{{ $tag }}>
    @endforeach
</div>
@if ($persistKey)</div>@endif
