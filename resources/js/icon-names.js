/*
 * The name of an icon-only control, on hover and on keyboard focus. Every such button or link has to carry its name for
 * screen readers (aria-label); this shows it to everybody else, with no x-ui.tooltip wrapped round each one.
 *
 * Left alone: a control with words on it, a `title`, an open menu, a tip of its own (x-ui.tooltip, the sidebar rail) or
 * `data-no-tip` on it or around it. The tip is a manual popover, so it shows over a dialog, and it takes no clicks.
 * Escape, scrolling, pressing or leaving the control hides it. Touch never opens one.
 */
const CONTROL = 'button, a[href], [role="button"], summary';
const OWN_TIP = '[x-data="uiTooltip"], [data-no-tip], [x-data^="uiSidebar"]';
const WAIT = 350;

let tip = null;
let control = null;
let timer = null;

/** The name to show for a control, or '' when it needs none. */
export function iconName(element) {
    const name = (element.getAttribute('aria-label') ?? '').trim();
    if (! name || element.title || element.getAttribute('aria-expanded') === 'true' || ! element.querySelector('svg, img') || element.closest(OWN_TIP)) return '';
    const texts = document.createTreeWalker(element, NodeFilter.SHOW_TEXT);
    while (texts.nextNode()) {
        const holder = texts.currentNode.parentElement;
        // a count on a bell is not its name
        if (/[^\d+\s]/.test(texts.currentNode.textContent) && ! holder.closest('.sr-only, svg') && holder.getClientRects().length > 0) return '';
    }

    return name;
}

function hide() {
    clearTimeout(timer);
    control = null;
    if (tip?.isConnected && tip.matches(':popover-open')) tip.hidePopover();
}

function show(element, name) {
    if (! element.isConnected) return;
    if (! tip?.isConnected) {
        tip = document.createElement('div');
        tip.className = 'ui-icon-name';
        tip.setAttribute('popover', 'manual');
        // the control's own label already says it
        tip.setAttribute('aria-hidden', 'true');
        document.body.append(tip);
    }
    tip.textContent = name;
    tip.showPopover();
    const at = element.getBoundingClientRect();
    const own = tip.getBoundingClientRect();
    const left = Math.max(8, Math.min(at.left + at.width / 2 - own.width / 2, window.innerWidth - own.width - 8));
    tip.style.left = `${left}px`;
    tip.style.top = `${at.top < own.height + 14 ? at.bottom + 6 : at.top - own.height - 6}px`;
}

function reach(event, wait) {
    const element = event.target instanceof Element ? event.target.closest(CONTROL) : null;
    if (element !== null && element === control) return;
    hide();
    const name = element ? iconName(element) : '';
    if (! name) return;
    control = element;
    timer = setTimeout(() => show(element, name), wait);
}

if (typeof document !== 'undefined' && 'popover' in HTMLElement.prototype && ! window.uiIconNames) {
    window.uiIconNames = true;
    document.addEventListener('pointerover', (event) => { if (event.pointerType === 'mouse') reach(event, WAIT); });
    document.addEventListener('focusin', (event) => { if (event.target instanceof Element && event.target.matches(':focus-visible')) reach(event, 0); });
    ['focusout', 'pointerdown', 'scroll', 'livewire:navigating'].forEach((gone) => document.addEventListener(gone, hide, true));
    document.addEventListener('keydown', (event) => { if (event.key === 'Escape') hide(); }, true);
}
