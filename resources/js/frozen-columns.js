/*
 * x-data-table, scroll layout: the second and third columns stay put with the first when the person freezes them (Columns
 * menu). The first is frozen by the table's own CSS. How far in the others sit depends on the widths before them, so they
 * are measured and written as rules to a stylesheet of their own: a Livewire morph cannot strip them, and no inline style
 * is needed (strict CSP). Below 640px only the first column stays, and never so many that less than half the box is left.
 */
const sheet = typeof CSSStyleSheet !== 'undefined' && 'adoptedStyleSheets' in Document.prototype ? new CSSStyleSheet() : null;
const sizes = typeof ResizeObserver !== 'undefined' ? new ResizeObserver(() => schedule()) : null;
let queued = false;

/** How many of the wanted columns can stay, given their widths (the checkbox column first) and the width of the box. */
export function columnsThatFit(wanted, widths, room, offset = 0) {
    let used = offset + (widths[0] ?? 0);
    let count = 1;
    while (count < wanted && count < widths.length - 1 && used + widths[count] <= room / 2) {
        used += widths[count];
        count += 1;
    }

    return count;
}

function rules(table) {
    const box = table.querySelector('.dt-scroll');
    const heads = [...(table.querySelector('thead tr')?.children ?? [])];
    if (! box || heads.length === 0) return '';
    const check = table.hasAttribute('data-has-check') ? 1 : 0;
    const widths = heads.slice(check).map((head) => head.getBoundingClientRect().width);
    let left = check ? heads[0].getBoundingClientRect().width : 0;
    const count = window.innerWidth < 640 ? 1 : columnsThatFit(Number(table.dataset.frozen), widths, box.clientWidth, left);
    const at = `[data-dt="${CSS.escape(table.dataset.dt)}"]`;
    let css = '';
    for (let column = 1; column <= count; column += 1) {
        const cell = `:nth-child(${column + check})`;
        // the first too: beside a checkbox column it sits exactly where that one ends
        css += `${at} tr > ${cell} { position: sticky; left: ${left}px; z-index: 1; } ${at} thead tr > ${cell} { z-index: 3; }`;
        if (column === count && box.scrollWidth > box.clientWidth) css += `${at} tr > ${cell} { border-right: 1px solid var(--color-line); }`;
        left += widths[column - 1] ?? 0;
    }

    return css;
}

function refresh() {
    queued = false;
    const tables = [...document.querySelectorAll('[data-dt][data-frozen]')];
    tables.forEach((table) => sizes?.observe(table));
    sheet.replaceSync(tables.map(rules).join('\n'));
}

function schedule() {
    if (queued || ! sheet) return;
    queued = true;
    requestAnimationFrame(refresh);
}

if (typeof document !== 'undefined' && sheet && ! window.uiFrozenColumns) {
    window.uiFrozenColumns = true;
    document.adoptedStyleSheets = [...document.adoptedStyleSheets, sheet];
    const hook = () => window.Livewire.hook('morphed', schedule);
    window.Livewire ? hook() : document.addEventListener('livewire:init', hook);
    document.addEventListener('livewire:navigated', schedule);
    document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', schedule) : schedule();
}
