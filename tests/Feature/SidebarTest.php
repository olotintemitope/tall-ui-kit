<?php

use Illuminate\Support\Facades\Blade;
use TallUiKit\Support\SidebarContrast;
use TallUiKit\Support\SidebarTones;

beforeEach(fn () => $this->withoutVite());

function sidebar(string $nav, string $props = 'variant="dark" :fixed="false"'): string
{
    return Blade::render("<x-ui.sidebar {$props}><x-slot:nav>{$nav}</x-slot:nav></x-ui.sidebar>");
}

it('shows a group as active and open when a child is the current page', function () {
    $html = sidebar('<x-ui.sidebar.section><x-ui.sidebar.group label="Payouts" icon="wallet"><x-ui.sidebar.item nested href="/a" label="Requests" :active="true" /><x-ui.sidebar.item nested href="/b" label="History" :active="false" /></x-ui.sidebar.group></x-ui.sidebar.section>');

    expect($html)->toMatch('/data-nav-group\s+data-active/')
        ->toContain('aria-expanded="true"')
        ->toContain('x-data="uiSidebarGroup(true)"');

    $closed = sidebar('<x-ui.sidebar.section><x-ui.sidebar.group label="Payouts"><x-ui.sidebar.item nested href="/a" label="Requests" :active="false" /></x-ui.sidebar.group></x-ui.sidebar.section>');
    expect($closed)->toContain('aria-expanded="false"')->not->toMatch('/data-nav-group\s+data-active/');
});

it('keeps disabled items legible, unlinked and explained', function () {
    $html = sidebar('<x-ui.sidebar.section><x-ui.sidebar.item icon="file-text" label="Statements" disabled reason="Opens after the first payout." /></x-ui.sidebar.section>', 'variant="light" :fixed="false"');

    expect($html)->toContain('aria-disabled="true"')->toContain('role="link"')
        ->toContain('text-ink-muted cursor-not-allowed')->toContain('decoration-dashed')
        ->toContain('Opens after the first payout.')->toMatch('/aria-describedby="nav-reason-/')
        ->not->toMatch('/href="#"/')->not->toMatch('/\bopacity-\d/');
});

it('renders the New tag and badges, and tooltips for the rail', function () {
    $html = sidebar('<x-ui.sidebar.section><x-ui.sidebar.item href="/t" icon="house" label="Transactions" new /><x-ui.sidebar.item href="/a" icon="gavel" label="Appeals" badge="3 late" badge-variant="danger" /></x-ui.sidebar.section>');

    expect($html)->toContain('data-nav-new')->toContain('>New<')->toContain('data-nav-badge')->toContain('3 late')
        ->toContain('role="tooltip"')->toContain('railed($el)');
});

it('persists the sidebar and its sections per area', function () {
    $html = Blade::render('<x-ui.sidebar variant="light" area="curator"><x-slot:nav><x-ui.sidebar.section label="Finance" key="finance" collapsible><x-ui.sidebar.item href="/f" label="Fees" :active="false" /></x-ui.sidebar.section></x-slot:nav></x-ui.sidebar>');

    expect($html)->toContain('&quot;persistKey&quot;:&quot;tallui_sidebar_curator&quot;')
        ->toContain('&quot;open&quot;:true,&quot;persistKey&quot;:&quot;tallui_sidebar_curator_finance&quot;')
        ->toContain('data-sidebar-rail')->toContain('data-sidebar-drawer')
        ->toContain('<dialog')->toContain('rail:w-14')->toContain('data-sidebar-section-toggle')
        ->toContain('x-collapse');
});

it('measures every sidebar state at AA', function () {
    foreach (SidebarContrast::rows() as $row) {
        foreach (['dark', 'light', 'inset'] as $variant) {
            expect($row[$variant])->toBeGreaterThanOrEqual($row['min'], "{$row['state']} on {$variant}");
        }
    }
});

it('navigates in-app items with wire:navigate and keeps external, disabled and reload items as plain links', function () {
    $html = sidebar('<x-ui.sidebar.section>'
        .'<x-ui.sidebar.item href="/admin/users" icon="users" label="Users" />'
        .'<x-ui.sidebar.item href="https://wa.me/1" icon="message-circle" label="WhatsApp" external />'
        .'<x-ui.sidebar.item icon="inbox" label="Requests" disabled reason="Not open yet." />'
        .'<x-ui.sidebar.item href="/l/report" icon="file-text" label="Report" reload />'
        .'</x-ui.sidebar.section>');

    expect(substr_count($html, 'wire:navigate'))->toBe(1)
        ->and($html)->toMatch('/href="\/admin\/users"\s+[^>]*wire:navigate/')
        ->toContain('data-nav-match');

    $off = sidebar('<x-ui.sidebar.section><x-ui.sidebar.item href="/admin/users" label="Users" /></x-ui.sidebar.section>', 'variant="dark" :fixed="false" :navigate="false"');
    expect($off)->not->toContain('wire:navigate');
});

it('persists the shell sidebar in a plain wrapper with the client sync data', function () {
    config(['tall-ui-kit.sidebar.exact' => ['/admin']]);
    $html = Blade::render('<x-ui.sidebar variant="dark" area="admin" persist="sidebar-admin-abc"><x-slot:header><x-ui.sidebar.header home="/admin" /></x-slot:header><x-slot:nav><x-ui.sidebar.section><x-ui.sidebar.group label="Money" icon="wallet"><x-ui.sidebar.item nested href="/admin/payouts" label="Payouts" /></x-ui.sidebar.group></x-ui.sidebar.section></x-slot:nav><x-slot:footer><x-ui.sidebar.account name="Ada" settings-href="/admin/settings" :areas="[[\'key\' => \'admin\', \'label\' => \'Admin\', \'href\' => \'/admin\'], [\'key\' => \'curator\', \'label\' => \'Curator\', \'href\' => \'/curator\']]" /></x-slot:footer></x-ui.sidebar>');

    // The wrapper carries no Alpine directives: Livewire re-initialises the persisted element itself.
    expect($html)->toMatch('/<div x-persist="sidebar-admin-abc" class="contents" data-sidebar-persist>\s*<div\s+x-data=/')
        ->toContain('data-nav-sync')
        ->toContain('data-nav-exact="[&quot;\/admin&quot;]"')
        ->toContain('data-nav-tones=')
        ->toContain('wire:navigate:scroll')
        ->toMatch('/data-nav-group\s+data-nav-match/')
        ->toMatch('/<a href="\/admin"\s+wire:navigate/')
        ->toMatch('/href="\/admin\/settings"[^>]*wire:navigate/')
        ->toMatch('/<a href="\/curator"(?![^>]*wire:navigate)[^>]*data-area-option="curator"/');

    $preview = sidebar('<x-ui.sidebar.section><x-ui.sidebar.item href="/x" label="X" /></x-ui.sidebar.section>');
    expect($preview)->not->toContain('x-persist')->not->toContain('data-nav-sync');
});

it('marks an absolute href on this host as the current page, as the browser does', function () {
    $this->get('/sites/acme');

    expect(SidebarTones::isActive('http://localhost/sites'))->toBeTrue()
        ->and(SidebarTones::isActive('http://localhost/billing'))->toBeFalse()
        ->and(SidebarTones::isActive('https://elsewhere.test/sites'))->toBeFalse()
        ->and(SidebarTones::isActive('/sites'))->toBeTrue();
});

/** A group of two pages in a two-column sidebar. */
function twoColumns(string $props, bool $current): string
{
    return sidebar(
        '<x-ui.sidebar.section><x-ui.sidebar.item href="/home" label="Home" :active="false" /><x-ui.sidebar.group label="Payouts and refunds" short="Payouts" icon="wallet"><x-ui.sidebar.item nested href="/a" label="Requests" :active="'.($current ? 'true' : 'false').'" /></x-ui.sidebar.group></x-ui.sidebar.section>',
        $props,
    );
}

it('opens a module in a second column beside the first when there are two', function () {
    $html = twoColumns('variant="dark" :fixed="false" columns="2"', current: true);

    expect($html)->toContain('data-sidebar-columns')->toMatch('/data-nav-group\s+data-nav-home/')
        ->toMatch('/data-nav-panel class="absolute inset-y-0 left-full/')->toContain('aria-expanded="true"')
        // Its pages are not indented under it.
        ->not->toContain('pl-9')->not->toContain('open && ! railed($el)" x-collapse')
        ->toContain('whitespace-nowrap sidebar-strip:block">Payouts</span>');

    // A page outside every module: no second column, so the page keeps its width.
    expect(twoColumns('variant="dark" :fixed="false" columns="2"', current: false))->not->toMatch('/data-nav-group\s+data-nav-home/')->toContain('x-cloak');
});

it('leaves a one-column sidebar as it was', function () {
    $html = twoColumns('variant="dark" :fixed="false"', current: true);

    expect($html)->not->toContain('data-sidebar-columns')->not->toContain('data-nav-panel class')->not->toMatch('/data-nav-group\s+data-nav-home/')
        ->not->toContain('sidebar-strip')->toContain('x-collapse')->toContain('pl-9');
});

it('makes a collapsible section a module in two columns, and only the one of the current page is open', function () {
    $nav = '<x-ui.sidebar.section label="Finance" icon="wallet" collapsible><x-ui.sidebar.item href="/a" label="Orders" :active="true" /></x-ui.sidebar.section>'
        .'<x-ui.sidebar.section label="Content" icon="book-open" collapsible><x-ui.sidebar.item href="/b" label="Blog" :active="false" /></x-ui.sidebar.section>';
    $html = sidebar($nav, 'variant="dark" :fixed="false" columns="2"');

    expect(preg_match_all('/data-nav-group\b/', $html))->toBe(2)->and(preg_match_all('/data-nav-group\s+data-nav-home/', $html))->toBe(1)
        ->and(sidebar($nav))->not->toContain('data-nav-group')->toContain('data-sidebar-section-toggle');
});

it('keeps room for the page title beside the actions, and puts them under it when there is none', function () {
    $html = Blade::render('<x-ui.page-header title="Registered candidates"><x-slot:actions><x-ui.button>Add</x-ui.button></x-slot:actions></x-ui.page-header>');

    expect($html)->toContain('sm:flex-wrap')->toContain('sm:basis-80')->not->toContain('sm:shrink-0" data-page-header-actions');
});

it('keeps the first of two columns as icons below 1440px, in the styles, the script and the collapse button alike', function () {
    $css = file_get_contents(__DIR__.'/../../resources/css/tall-ui-kit.css');

    expect(substr_count($css, '(64rem <= width < 90rem)'))->toBe(2)
        ->and(file_get_contents(__DIR__.'/../../resources/js/csp.js'))->toContain('(min-width: 64rem) and (max-width: 89.99rem)')
        ->and(twoColumns('variant="dark" :fixed="false" columns="2"', current: true))->toContain('data-sidebar-columns')
        ->and(file_get_contents(__DIR__.'/../../resources/views/components/ui/sidebar/header.blade.php'))->toContain('lg:max-[90rem]:hidden');
});

it('shows an arrow on a module, which has pages beside it, and none on a page of its own', function () {
    $html = twoColumns('variant="dark" :fixed="false" columns="2"', current: true);

    // One module, one arrow; it does not turn, because its pages open beside it.
    expect(substr_count($html, 'lucide-chevron-right') ?: substr_count($html, 'sidebar-strip:hidden text-white/60'))->toBe(1)
        ->and($html)->not->toContain('motion-chevron');
});

it('lets the pages of a module be put away, and keeps that from the first paint', function () {
    $html = twoColumns('variant="dark" columns="2" area="org"', current: true);

    expect($html)->toContain('data-nav-panel-hide')->toContain('aria-label="Hide pages"')->toContain('markShell(collapsed, pagesHidden)')
        ->and(twoColumns('variant="dark" area="org"', current: true))->not->toContain('data-nav-panel-hide')
        ->and(Blade::render('<x-ui.head area="org" />'))->toContain("sidebar_org_pages') === 'true') root.dataset.sidebarPages = 'hidden'")
        ->and(file_get_contents(__DIR__.'/../../resources/css/tall-ui-kit.css'))->toContain(":root[data-sidebar-pages='hidden'] [data-sidebar-root='shell'] [data-nav-home] > [data-nav-panel]");
});
