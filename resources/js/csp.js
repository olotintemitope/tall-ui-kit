/*
 * Components the kit's Blade views used to write inline, as named Alpine components.
 *
 * Alpine's CSP-safe build (Livewire's `csp_safe`, for pages whose Content-Security-Policy has no 'unsafe-eval')
 * evaluates only what its own parser reads: property access, calls, assignments, ternaries, object and array
 * literals. No arrow functions, methods in object literals, statements (`if`, `;`), `new`, template literals,
 * optional chaining or globals. So every expression in the views is one of those, and anything longer lives
 * here, registered by name on `alpine:init` (the same way ui.js does). The standard build reads them the same.
 * `scripts/csp-check.mjs` and CspSafeAlpineTest hold the views to it.
 */

import { dayMonth } from './date-core.js';
import { t } from './text.js';

document.addEventListener('alpine:init', () => {
    const Alpine = window.Alpine;

    /*
     * x-ui.segmented: a radiogroup. value is x-modelable; arrows move and select, skipping disabled segments;
     * only the selected segment (or the first enabled one when the value matches none) is in the tab order.
     */
    Alpine.data('uiSegmented', (initial = '', enabled = [], first = null) => ({
        value: initial,
        enabled,
        first,
        is(option) {
            return String(this.value) === String(option);
        },
        checked(option) {
            return this.is(option) ? 'true' : 'false';
        },
        indicator(option) {
            return this.is(option) ? '' : null;
        },
        tabStop(option) {
            const known = this.enabled.includes(String(this.value));
            return this.is(option) || (! known && String(option) === String(this.first)) ? 0 : -1;
        },
        pick(option) {
            this.value = option;
        },
        move(step) {
            const items = [...this.$el.closest('[role=radiogroup]').querySelectorAll('[role=radio]:not(:disabled)')];
            if (! items.length) return;
            const index = items.findIndex((item) => item.dataset.value === String(this.value));
            const next = items[(index + step + items.length) % items.length];
            this.value = next.dataset.value;
            next.focus();
        },
    }));

    /* x-ui.tooltip: shown on hover and focus, kept while hovered, closed by Escape (WCAG 1.4.13). */
    Alpine.data('uiTooltip', () => ({
        open: false,
        timer: null,
        init() {
            this.$nextTick(() => this.describe());
        },
        show() {
            clearTimeout(this.timer);
            this.open = true;
        },
        hide(delay = 100) {
            clearTimeout(this.timer);
            this.timer = setTimeout(() => { this.open = false; }, delay);
        },
        escape(event) {
            if (! this.open) return;
            event.preventDefault();
            event.stopPropagation();
            this.open = false;
        },
        describe() {
            const target = this.$refs.trigger.querySelector('a[href], button, input, textarea, [tabindex]:not([tabindex=\'-1\'])') ?? this.$refs.trigger;
            const id = this.$id('tooltip');
            const tip = document.getElementById(id);
            if (! tip || (target.getAttribute('aria-label') ?? '').trim() === tip.textContent.trim()) return;
            const ids = (target.getAttribute('aria-describedby') ?? '').split(' ').filter((x) => x && x !== id);
            target.setAttribute('aria-describedby', [...ids, id].join(' '));
        },
    }));


    /* x-ui.search: the clear button shows once there is text; Escape clears before it closes anything around it. */
    Alpine.data('uiSearch', () => ({
        filled: false,
        init() {
            this.$nextTick(() => this.sync());
        },
        sync() {
            this.filled = this.$refs.input.value !== '';
        },
        clear() {
            const input = this.$refs.input;
            input.value = '';
            input.dispatchEvent(new Event('input', { bubbles: true }));
            input.dispatchEvent(new Event('change', { bubbles: true }));
            this.filled = false;
            input.focus();
        },
        escape(event) {
            if (! this.filled) return;
            event.preventDefault();
            event.stopPropagation();
            this.clear();
        },
    }));


    /*
     * x-ui.dropdown: a menu button (APG). Arrows, Home and End move inside the menu or open submenu; Escape and a
     * picked item close it and return focus to the trigger; leaving it with Tab or a click outside closes it.
     */
    Alpine.data('uiDropdown', () => ({
        open: false,
        init() {
            this.$nextTick(() => {
                const button = this.$refs.trigger.querySelector('button, a, [tabindex]');
                if (! button) return;
                button.id ||= this.$id('menu-button');
                button.setAttribute('aria-haspopup', 'menu');
                button.setAttribute('aria-controls', this.$refs.panel.id);
                this.$refs.panel.setAttribute('aria-labelledby', button.id);
                this.$watch('open', (value) => button.setAttribute('aria-expanded', value ? 'true' : 'false'));
                button.setAttribute('aria-expanded', 'false');
            });
        },
        menuOf(el) {
            return el?.closest('[role=menu]') ?? this.$refs.panel;
        },
        itemsIn(menu) {
            return [...menu.querySelectorAll('[role^=menuitem]:not([disabled])')]
                .filter((item) => item.closest('[role=menu]') === menu && item.getClientRects().length > 0);
        },
        items() {
            return this.itemsIn(this.$refs.panel);
        },
        focusItem(item) {
            if (! item) return;
            this.$refs.panel.querySelectorAll('[role^=menuitem]').forEach((el) => el.setAttribute('tabindex', el === item ? '0' : '-1'));
            item.focus();
        },
        focusFirst(menu, last = false) {
            const items = this.itemsIn(menu);
            const real = items.filter((item) => ! item.hasAttribute('data-submenu-back'));
            this.focusItem(last ? items.at(-1) : (real[0] ?? items[0]));
        },
        show(focus = 'first') {
            this.open = true;
            if (focus) this.$nextTick(() => this.focusFirst(this.$refs.panel, focus === 'last'));
        },
        close(returnFocus = true) {
            if (! this.open) return;
            this.open = false;
            if (returnFocus) this.$refs.trigger.querySelector('button, a, [tabindex]')?.focus();
        },
        move(step) {
            const items = this.itemsIn(this.menuOf(document.activeElement));
            const index = items.indexOf(document.activeElement);
            this.focusItem(items[(index + step + items.length) % items.length]);
        },
        jump(last) {
            this.focusFirst(this.menuOf(document.activeElement), last);
        },
        escape(event) {
            if (! this.open) return;
            event.preventDefault();
            event.stopPropagation();
            this.close();
        },
        focusOut(event) {
            const root = this.$root;
            if (this.open && ! root.contains(event.relatedTarget) && ! (event.relatedTarget === null && event.target.getClientRects().length === 0)) this.close(false);
        },
        openFromKey(event) {
            if (! event.target.matches('button')) return;
            event.preventDefault();
            this.show('first');
        },
        picked(event) {
            if (event.target.closest('[role^=menuitem]:not([aria-haspopup]):not([data-submenu-back]):not([data-keep-open])')) this.close();
        },
    }));


    /* x-ui.dropdown.sub: a submenu beside its item (flipped left near the edge), drilled into on phones. */
    Alpine.data('uiDropdownSub', () => ({
        sub: false,
        flip: false,
        hoverTimer: null,
        get mobile() {
            return window.matchMedia('(max-width: 639.98px)').matches;
        },
        menuShown(open) {
            if (open) return;
            this.sub = false;
            this.flip = false;
        },
        openSub(focus = false) {
            clearTimeout(this.hoverTimer);
            const root = this.$root;
            [...root.parentElement.children].forEach((sibling) => {
                if (sibling !== root && sibling.matches('[data-submenu]')) window.Alpine.$data(sibling).closeSub(false);
            });
            if (! this.mobile) {
                const rect = root.getBoundingClientRect();
                const width = Math.max(this.$refs.subpanel.offsetWidth, 192);
                this.flip = rect.right + width + 8 > window.innerWidth && rect.left - width - 8 >= 0;
            }
            this.sub = true;
            if (focus) this.$nextTick(() => this.focusFirst(this.$refs.subpanel));
        },
        closeSub(focusTrigger = true) {
            clearTimeout(this.hoverTimer);
            if (! this.sub) return;
            this.$root.querySelectorAll('[data-submenu]').forEach((child) => window.Alpine.$data(child).closeSub(false));
            // Move focus before the panel hides, or the menu's focusout would close every level.
            if (focusTrigger) this.focusItem(this.$refs.subtrigger);
            this.sub = false;
            // Phones: the trigger is hidden while drilled in, so it can only take focus once shown.
            if (focusTrigger) this.$nextTick(() => { if (document.activeElement !== this.$refs.subtrigger) this.focusItem(this.$refs.subtrigger); });
        },
        hover(entering) {
            if (this.mobile || ! window.matchMedia('(hover: hover)').matches) return;
            clearTimeout(this.hoverTimer);
            this.hoverTimer = setTimeout(() => (entering ? this.openSub(false) : this.closeSub(false)), entering ? 80 : 160);
        },
    }));


    /* x-ui.tabs with links: the current tab is scrolled into the middle of a row that overflows. */
    Alpine.data('uiTabLinks', () => ({
        init() {
            requestAnimationFrame(() => {
                const el = this.$root;
                const current = el.querySelector('[aria-current=page]');
                if (current) el.scrollLeft = Math.max(0, current.offsetLeft - (el.clientWidth - current.offsetWidth) / 2);
            });
        },
    }));

    /*
     * x-ui.tabs (APG tabs, automatic activation): tab is x-modelable; arrows, Home and End move and select; only
     * the selected tab (or the first enabled one when the value matches none) is in the tab order.
     */
    Alpine.data('uiTabs', (initial = null, enabled = [], first = null) => ({
        tab: initial,
        enabled,
        first,
        init() {
            requestAnimationFrame(() => this.reveal());
            this.$watch('tab', () => this.$nextTick(() => this.reveal()));
        },
        tabs() {
            return [...this.$refs.list.querySelectorAll('[role=tab]:not(:disabled)')];
        },
        hasPanel(key) {
            return [...this.$root.querySelectorAll('[data-tab-panel]')].some((panel) => panel.dataset.tabPanel === key);
        },
        selected(key) {
            return this.tab === key ? 'true' : 'false';
        },
        tabStop(key) {
            return this.tab === key || (! this.enabled.includes(this.tab) && key === this.first) ? 0 : -1;
        },
        controls(key) {
            return this.hasPanel(key) ? this.$id('tabs', key + '-panel') : null;
        },
        pick(key) {
            this.tab = key;
        },
        focusTab(step) {
            const tabs = this.tabs();
            if (! tabs.length) return;
            const index = tabs.indexOf(document.activeElement);
            const next = step === 'first' ? tabs[0] : step === 'last' ? tabs[tabs.length - 1] : tabs[(index + step + tabs.length) % tabs.length];
            next.focus();
            this.tab = next.dataset.tab;
        },
        reveal() {
            const list = this.$refs.list;
            const current = list.querySelector('[aria-selected=true]');
            if (! current) return;
            if (current.offsetLeft < list.scrollLeft) list.scrollLeft = current.offsetLeft;
            else if (current.offsetLeft + current.offsetWidth > list.scrollLeft + list.clientWidth) list.scrollLeft = current.offsetLeft + current.offsetWidth - list.clientWidth;
        },
    }));


    /*
     * x-ui.sidebar: the rail (collapsed) state, kept per area in localStorage on a fixed shell, the phone drawer
     * (a modal dialog) and arrow keys between nav items.
     */
    Alpine.data('uiSidebar', function (config = {}) {
        return {
            collapsed: config.persistKey ? this.$persist(false).as(config.persistKey) : !! config.collapsed,
            static: !! config.static,
            collapsible: !! config.collapsible,
            columns: config.columns ?? 1,
            /* Two columns: the pages of the page's own module put away, for room. Their module's icon brings them back. */
            pagesHidden: config.persistKey && config.columns === 2 ? this.$persist(false).as(config.persistKey + '_pages') : false,
            init() {
                if (this.pagesHidden) this.$nextTick(() => this.settle());
            },
            hidePages(el) {
                const group = el.closest('[data-nav-group]');
                if (group.hasAttribute('data-nav-home')) this.pagesHidden = true;
                this.settle(group.closest('[data-sidebar-root]'));
                group.querySelector('[data-nav-item]').focus();
            },
            railed(el) {
                if (el && el.closest('[data-sidebar-root=drawer], [data-nav-panel]')) return false;
                if (this.static) return this.collapsed;
                if (this.columns === 2 && window.matchMedia('(min-width: 64rem) and (max-width: 89.99rem)').matches) return true;
                return this.collapsed && window.matchMedia('(min-width: 1024px)').matches;
            },
            /* Two columns: one module's pages at a time. Pressing the open one goes back to the page's own module. */
            showModule(group) {
                const root = group.closest('[data-sidebar-root]');
                const own = group.hasAttribute('data-nav-home') && root.dataset.sidebarRoot === 'shell';
                const wasOpen = window.Alpine.$data(group).open && ! (own && this.pagesHidden);
                if (own) this.pagesHidden = wasOpen;
                this.modules(root).forEach((other) => { window.Alpine.$data(other).open = other === group; });
                if (wasOpen) this.settle(root);
            },
            modules(root) {
                return [...root.querySelectorAll('[data-nav-group]')];
            },
            /* Back to the page's own module, or to none on a page outside them. The drawer always shows one. */
            settle(root = this.$root.querySelector('[data-sidebar-root=shell], [data-sidebar-root=static]')) {
                if (! root || this.columns !== 2) return;
                const groups = this.modules(root);
                const home = groups.find((group) => group.hasAttribute('data-nav-home')) ?? (root.dataset.sidebarRoot === 'drawer' ? groups[0] : null);
                const away = this.pagesHidden && root.dataset.sidebarRoot === 'shell';
                groups.forEach((group) => { window.Alpine.$data(group).open = group === home && ! away; });
            },
            leaveModule(event) {
                if (! event.target.closest('[data-sidebar-root]')) this.settle();
            },
            toggle() {
                if (this.collapsible) this.collapsed = ! this.collapsed;
            },
            expand() {
                this.collapsed = false;
            },
            markShell(collapsed, pagesHidden) {
                document.documentElement.dataset.sidebarPages = pagesHidden ? 'hidden' : 'shown';
                document.documentElement.dataset.sidebar = collapsed ? 'collapsed' : 'expanded';
            },
            openDrawer() {
                const drawer = this.$root.querySelector('[data-sidebar-drawer]');
                if (drawer && ! drawer.open) {
                    drawer.showModal();
                    this.settle(drawer);
                    (drawer.querySelector('[aria-current=page]') ?? drawer.querySelector('[data-nav-item]'))?.focus();
                }
            },
            closeDrawer() {
                this.$root.querySelector('[data-sidebar-drawer]')?.close();
            },
            openPalette() {
                this.closeDrawer();
                this.$dispatch('open-command-palette');
            },
            resized() {
                if (window.matchMedia('(min-width: 1024px)').matches) this.closeDrawer();
            },
            drawerBackdrop(event) {
                if (event.target === event.currentTarget) event.currentTarget.close();
            },
            drawerLink(event) {
                if (event.target.closest('a[href]')) event.currentTarget.close();
            },
            moveNav(event, step) {
                const nav = event.currentTarget;
                const items = [...nav.querySelectorAll('[data-nav-item]')].filter((el) => el.getClientRects().length > 0);
                const index = items.indexOf(document.activeElement);
                if (index === -1) return;
                event.preventDefault();
                const next = step === 'first' ? items[0] : step === 'last' ? items.at(-1) : items[(index + step + items.length) % items.length];
                next?.focus();
            },
        };
    });


    /* x-ui.sidebar.section: an optional collapsible heading, its state kept per area when persisted. */
    Alpine.data('uiSidebarSection', function (config = {}) {
        return {
            open: config.persistKey ? this.$persist(!! config.open).as(config.persistKey) : !! config.open,
        };
    });

    /* x-ui.sidebar.group: a disclosure of nav items; on the rail a press expands the sidebar and opens it. */
    Alpine.data('uiSidebarGroup', (open = false) => ({
        open,
        tip: false,
        toggleGroup(el) {
            if (this.columns === 2) {
                this.showModule(el.closest('[data-nav-group]'));
            } else if (this.railed(el)) {
                this.expand();
                this.open = true;
            } else {
                this.open = ! this.open;
            }
        },
    }));

    /* The command palette's shortcut as this platform writes it. */
    Alpine.data('uiShortcut', () => ({
        palette: /Mac|iPhone|iPad/.test(navigator.userAgent) ? '⌘K' : 'Ctrl K',
    }));


    /* $uiGuard($event): a capture-phase click guard; an aria-disabled or busy control does nothing and keeps focus. */
    // The kit's sentences in the reader's language, for a binding: $uiText(':count selected', { count: n }).
    Alpine.magic('uiText', () => t);
    Alpine.magic('uiGuard', (el) => (event) => {
        if (el.getAttribute('aria-disabled') === 'true' || el.getAttribute('aria-busy') === 'true') {
            event.preventDefault();
            event.stopImmediatePropagation();
        }
    });

    /* x-ui.table: a box that scrolls becomes a focusable, named region (only then). */
    Alpine.data('uiScrollRegion', () => ({
        scrolls: false,
        init() {
            const el = this.$root;
            this.observer = new ResizeObserver(() => {
                this.scrolls = el.scrollWidth > el.clientWidth + 1 || el.scrollHeight > el.clientHeight + 1;
            });
            this.observer.observe(el);
        },
        destroy() {
            this.observer?.disconnect();
        },
    }));

    /* x-data-table's bulk bar: its height as --dt-bulk-h, so scroll padding keeps focused rows above it. */
    Alpine.data('uiBulkMeasure', () => ({
        init() {
            const el = this.$root;
            const set = () => document.documentElement.style.setProperty('--dt-bulk-h', el.offsetHeight + 'px');
            set();
            el._dtRo = new ResizeObserver(set);
            el._dtRo.observe(el);
        },
        destroy() {
            this.$root._dtRo?.disconnect();
        },
    }));


    /* x-ui.switch: on is x-modelable; a press flips it and fires input and change, as a checkbox would. */
    Alpine.data('uiSwitch', (on = false) => ({
        on,
        flip(el) {
            this.on = ! this.on;
            this.$nextTick(() => {
                el.dispatchEvent(new Event('input', { bubbles: true }));
                el.dispatchEvent(new Event('change', { bubbles: true }));
            });
        },
    }));

    /* x-ui.timeline with a limit: Show more reveals the rest and moves focus to the first item it showed. */
    Alpine.data('uiTimeline', () => ({
        expanded: false,
        showAll() {
            this.expanded = true;
            this.$nextTick(() => this.$root.querySelector('[data-timeline-first-extra]')?.focus());
        },
    }));

    /* x-ui.load-more's end line takes focus when nothing else holds it (the last batch removed the button). */
    Alpine.data('uiLoadMoreDone', () => ({
        init() {
            if (! document.activeElement || document.activeElement === document.body) this.$root.focus({ preventScroll: true });
        },
    }));


    /*
     * $uiNameList(listbox, input): a listbox whose aria-labelledby points nowhere takes its name from the input's
     * label (or aria-label), without the required asterisk.
     */
    Alpine.magic('uiNameList', () => (listbox, input) => {
        if (listbox.hasAttribute('aria-label') || document.getElementById(listbox.getAttribute('aria-labelledby'))) return;
        const name = (input.labels?.[0]?.textContent ?? input.getAttribute('aria-label') ?? '').replace(/\s*\*\s*$/, '').trim();
        listbox.removeAttribute('aria-labelledby');
        if (name) listbox.setAttribute('aria-label', name);
    });


    /*
     * x-ui.otp: one box per digit, value (x-modelable) is the joined digits; typing or pasting fills forward,
     * Backspace on an empty box clears the one before, arrows move. Clearing the bound value clears the boxes.
     */
    Alpine.data('uiOtp', (length = 6) => ({
        length,
        value: '',
        digits: Array(length).fill(''),
        init() {
            this.$watch('value', (v) => {
                if (v === '' && this.digits.some((d) => d !== '')) {
                    this.digits = this.digits.map(() => '');
                    this.paint();
                    this.focusBox(0);
                }
            });
        },
        boxes() {
            return [...this.$root.querySelectorAll('[data-otp-digit]')];
        },
        paint() {
            this.boxes().forEach((box, i) => { box.value = this.digits[i]; });
        },
        focusBox(i) {
            const box = this.boxes()[i];
            box?.focus();
            box?.select();
        },
        selectBox(event) {
            event.target.select();
        },
        sync() {
            this.value = this.digits.join('');
            if (this.digits.every((d) => d !== '')) this.$nextTick(() => this.$dispatch('otp-complete'));
        },
        fill(index, raw) {
            const typed = String(raw ?? '').replace(/\D/g, '');
            if (typed === '') {
                if (String(raw ?? '') === '') this.digits[index] = '';
                this.paint();
                this.sync();
                return;
            }
            let cursor = index;
            for (const digit of typed) {
                if (cursor >= this.length) break;
                this.digits[cursor] = digit;
                cursor++;
            }
            this.paint();
            this.focusBox(Math.min(cursor, this.length - 1));
            this.sync();
        },
        key(index, event) {
            if (event.key === 'Backspace' && this.digits[index] === '' && index > 0) {
                event.preventDefault();
                this.digits[index - 1] = '';
                this.paint();
                this.focusBox(index - 1);
                this.sync();
            } else if (event.key === 'ArrowLeft' && index > 0) {
                event.preventDefault();
                this.focusBox(index - 1);
            } else if (event.key === 'ArrowRight' && index < this.length - 1) {
                event.preventDefault();
                this.focusBox(index + 1);
            }
        },
    }));


    /* $uiScaleX(percent): an upload bar's fill as a transform (null reads as empty). */
    Alpine.magic('uiScaleX', () => (percent) => 'transform: scaleX(' + ((percent ?? 0) / 100) + ')');

    /* x-ui.file (plain): the chosen files listed with image thumbnails; Remove drops one and keeps focus nearby. */
    Alpine.data('uiFileBasic', () => ({
        dragging: false,
        progress: null,
        files: [],
        read(input) {
            this.files.forEach((file) => file.url && URL.revokeObjectURL(file.url));
            this.files = Array.from(input.files || []).map((file, index) => ({ key: file.name + ':' + file.size + ':' + index, name: file.name, size: file.size, url: file.type.startsWith('image/') ? URL.createObjectURL(file) : null }));
        },
        remove(index) {
            const input = this.$refs.input;
            const transfer = new DataTransfer();
            Array.from(input.files).forEach((file, i) => { if (i !== index) transfer.items.add(file); });
            input.files = transfer.files;
            input.dispatchEvent(new Event('change', { bubbles: true }));
            this.$nextTick(() => {
                const buttons = this.$root.querySelectorAll('[data-file-remove]');
                (buttons[Math.min(index, buttons.length - 1)] ?? input).focus();
            });
        },
        destroy() {
            this.files.forEach((file) => file.url && URL.revokeObjectURL(file.url));
        },
        size(bytes) {
            return bytes < 1024 ? bytes + ' B' : bytes < 1048576 ? (bytes / 1024).toFixed(0) + ' KB' : (bytes / 1048576).toFixed(1) + ' MB';
        },
    }));


    /* $uiPick(map, key, fallback): map[key]; for an unknown key map[fallback] when that is a key, else fallback itself. */
    Alpine.magic('uiPick', () => (map, key, fallback = null) => {
        if (map && key in map) return map[key];
        if (map && fallback !== null && fallback in map) return map[fallback];
        return fallback;
    });

    /* $uiRemoveClosest(el, selector): removes the nearest matching ancestor (a server-drawn toast's Dismiss). */
    Alpine.magic('uiRemoveClosest', () => (el, selector) => el.closest(selector)?.remove());


    /* $uiInboxKey($event): the inbox list's arrow keys (chat.js, window.uiInboxKey). */
    Alpine.magic('uiInboxKey', () => (event) => window.uiInboxKey?.(event));


    /*
     * x-ui.export-columns: pick and order the columns of an export (drag, Alt+arrows or the arrow buttons), then
     * export them through the surrounding x-ui.export-menu, or announce them with the export-columns event.
     */
    Alpine.data('uiExportColumns', (config = {}) => ({
        columns: config.columns ?? [],
        committed: config.columns ?? [],
        format: config.format ?? 'csv',
        pickerName: config.pickerName ?? '',
        landscapeAfter: config.landscapeAfter ?? 8,
        suggestCsvAfter: config.suggestCsvAfter ?? 12,
        query: '',
        announcement: '',
        dragKey: null,
        get checkedCount() {
            return this.columns.filter((c) => c.checked).length;
        },
        get allChecked() {
            return this.columns.every((c) => c.checked);
        },
        get someChecked() {
            return this.columns.some((c) => c.checked);
        },
        get canExport() {
            return this.checkedCount > 0;
        },
        matches(column) {
            const q = this.query.trim().toLowerCase();
            return q === '' || column.heading.toLowerCase().includes(q) || (column.description ?? '').toLowerCase().includes(q);
        },
        toggleAll(checked) {
            this.columns = this.columns.map((c) => ({ ...c, checked: c.required ? true : checked }));
        },
        move(key, step) {
            const from = this.columns.findIndex((c) => c.key === key);
            const to = from + step;
            if (from < 0 || to < 0 || to >= this.columns.length) return;
            const next = [...this.columns];
            const [column] = next.splice(from, 1);
            next.splice(to, 0, column);
            this.columns = next;
            this.announcement = t(':name moved to position :position of :total.', { name: column.heading, position: to + 1, total: next.length });
            this.$nextTick(() => this.$root.querySelector('[data-column-handle=' + JSON.stringify(key) + ']')?.focus());
        },
        /* The arrow buttons keep focus on the pressed button; at an end it hands focus to the other arrow. */
        nudge(key, step) {
            this.move(key, step);
            this.$nextTick(() => {
                const row = this.$root.querySelector('[data-column=' + JSON.stringify(key) + ']');
                const same = row?.querySelector(step < 0 ? '[data-column-up]' : '[data-column-down]');
                const other = row?.querySelector(step < 0 ? '[data-column-down]' : '[data-column-up]');
                (same && same.getAttribute('aria-disabled') !== 'true' ? same : other)?.focus();
            });
        },
        nudgeUp(key, index) {
            if (index > 0) this.nudge(key, -1);
        },
        nudgeDown(key, index) {
            if (index < this.columns.length - 1) this.nudge(key, 1);
        },
        dragStart(event, key) {
            this.dragKey = key;
            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setData('text/plain', key);
            const row = event.target.closest('li');
            if (row) event.dataTransfer.setDragImage(row, 12, 16);
        },
        dragOver(event, key) {
            if (this.dragKey === null || this.dragKey === key) return;
            event.preventDefault();
            const from = this.columns.findIndex((c) => c.key === this.dragKey);
            const to = this.columns.findIndex((c) => c.key === key);
            this.move(this.dragKey, to - from);
        },
        dragEnd() {
            this.dragKey = null;
        },
        reset() {
            this.columns = [...this.columns]
                .sort((a, b) => a.position - b.position)
                .map((c) => ({ ...c, checked: c.default || c.required }));
            this.announcement = t('Columns reset to the default selection and order.');
        },
        restore() {
            this.columns = this.committed.map((c) => ({ ...c }));
            this.query = '';
        },
        openedFor(detail) {
            if (detail === this.pickerName || detail?.name === this.pickerName) this.restore();
        },
        loaded(detail) {
            if (detail?.name !== this.pickerName) return;
            this.committed = detail.columns;
            this.restore();
        },
        submit() {
            if (! this.canExport) return;
            const keys = this.columns.filter((c) => c.checked).map((c) => c.key);
            this.committed = this.columns.map((c) => ({ ...c }));
            this.$dispatch('close-dialog', this.pickerName);
            if (typeof this.runExport === 'function') {
                this.runExport(this.format, this.format === 'pdf' ? 'detailed' : 'filtered', keys);
            } else {
                window.dispatchEvent(new CustomEvent('export-columns', { detail: { name: this.pickerName, format: this.format, columns: keys } }));
            }
        },
    }));

    /* x-ui.export-menu: CSV and PDF exports of the current view, all records or the selection, over a date range. */
    Alpine.data('uiExportMenu', (config = {}) => ({
        preset: config.preset ?? 'all',
        presets: config.presets ?? {},
        selection: config.selection ?? null,
        from: '',
        to: '',
        draftFrom: '',
        draftTo: '',
        rangeError: '',
        columnsChecked: config.columnsChecked ?? 0,
        columnsTotal: config.columnsTotal ?? 0,
        columnsLoaded: config.columnsLoaded ?? true,
        columnsLoading: false,
        dialogs: config.dialogs ?? {},
        get selectedCount() {
            return this.selection ? (this.$wire[this.selection] ?? []).length : 0;
        },
        get rangeLabel() {
            if (this.preset !== 'custom') return this.presets[this.preset] ?? t('All dates');
            const fmt = (d) => dayMonth(d);
            return t(':from to :to', { from: fmt(this.from), to: fmt(this.to) });
        },
        rangePayload() {
            if (this.preset === 'all') return null;
            return this.preset === 'custom' ? { preset: 'custom', from: this.from, to: this.to } : { preset: this.preset };
        },
        choose(preset) {
            this.preset = preset;
            this.closeSub(true);
        },
        openCustom() {
            this.draftFrom = this.from;
            this.draftTo = this.to;
            this.rangeError = '';
            this.close(true);
            this.$dispatch('open-dialog', this.dialogs.range);
        },
        applyCustom() {
            if (! this.draftFrom || ! this.draftTo) {
                this.rangeError = t('Enter a start and an end date.');
                return;
            }
            if (this.draftFrom > this.draftTo) {
                this.rangeError = t('The start date must be on or before the end date.');
                return;
            }
            this.from = this.draftFrom;
            this.to = this.draftTo;
            this.preset = 'custom';
            this.rangeError = '';
            this.$dispatch('close-dialog', this.dialogs.range);
        },
        async loadColumns() {
            if (this.columnsLoaded || this.columnsLoading) return;
            this.columnsLoading = true;
            try {
                const options = await this.$wire.exportColumnOptions();
                this.columnsChecked = options.filter((c) => c.checked).length;
                this.columnsTotal = options.length;
                this.columnsLoaded = true;
                window.dispatchEvent(new CustomEvent('export-columns-load', { detail: { name: this.dialogs.columns, columns: options } }));
            } finally {
                this.columnsLoading = false;
            }
        },
        async openColumns() {
            this.close(true);
            await this.loadColumns();
            this.$dispatch('open-dialog', this.dialogs.columns);
        },
        runExport(format, scope, columns = null) {
            if (columns !== null) this.columnsChecked = columns.length;
            return this.$wire.export(format, scope, this.rangePayload(), columns);
        },
    }));


    /* $uiIndeterminate(checkbox, on): the mixed state (a DOM property the CSP-safe build will not assign). */
    Alpine.magic('uiIndeterminate', () => (checkbox, on) => {
        checkbox.indeterminate = !! on;
    });

    /* $uiDescribedBy(el, id): points aria-describedby at id, or removes it when id is null. */
    Alpine.magic('uiDescribedBy', () => (el, id) => {
        if (! el) return;
        if (id) el.setAttribute('aria-describedby', id);
        else el.removeAttribute('aria-describedby');
    });
});
