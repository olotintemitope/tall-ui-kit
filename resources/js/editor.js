/*
 * x-ui.editor (docs/components/forms.md, "Editor"). Not part of index.js: it needs the
 * `trix` package, which an app without an editor should not have to install.
 *
 *   import '../../vendor/olotintemitope/tall-ui-kit/resources/js/index.js';
 *   import '../../vendor/olotintemitope/tall-ui-kit/resources/js/editor.js';
 *
 * Trix does the editing and loads on the first page that has an editor. The toolbar is
 * the kit's own: Trix's answers the mouse only, and has one heading.
 */

import { t } from './text.js';

let trix = null;

function loadTrix() {
    trix ??= import('trix').then((module) => {
        const Trix = module.default ?? window.Trix;
        const blocks = Trix.config.blockAttributes;
        // the page around the text has its own title, so headings start at h2
        blocks.heading ??= { tagName: 'h2', terminal: true, breakOnReturn: true, group: false };
        blocks.subheading ??= { tagName: 'h3', terminal: true, breakOnReturn: true, group: false };

        return Trix;
    });

    return trix;
}

/** A typed address as a link, or null: "school.ng" gets https, an email address mailto. */
export function linkAddress(typed) {
    const text = String(typed ?? '').trim();
    if (text === '' || /\s/.test(text)) return null;
    if (/^[^@:/]+@[^@/]+\.[^@/]+$/.test(text)) return `mailto:${text}`;
    if (/^(https?:\/\/.+|mailto:.+|tel:.+)$/i.test(text)) return text;
    if (/^[a-z][a-z0-9+.-]*:(?!\d)/i.test(text)) return null;

    return /^[^/]+\.[^/]+/.test(text) ? `https://${text}` : null;
}

document.addEventListener('alpine:init', () => {
    window.Alpine.data('uiEditor', (o = {}) => ({
        value: '',
        linking: false,
        linked: false,
        address: '',
        linkProblem: '',
        // declared here, or Alpine keeps it on the form around the field, where the next field overwrites it
        el: null,

        init() {
            const root = this.$root;
            const editor = this.$refs.editor;
            this.el = () => ({ root, editor });
            if (!this.value) this.value = root.dataset.value ?? '';

            editor.addEventListener('trix-initialize', () => this.start());
            editor.addEventListener('trix-change', () => this.changed());
            editor.addEventListener('trix-selection-change', () => this.mark());
            editor.addEventListener('trix-file-accept', (event) => event.preventDefault());
            // a picture pasted inside other text arrives as an attachment, not as a file
            editor.addEventListener('trix-attachment-add', (event) => event.attachment.remove());
            editor.addEventListener('keydown', (event) => this.shortcut(event), true);
            editor.addEventListener('blur', () => this.show());
            this.$watch('value', () => this.show());

            loadTrix().then(() => {
                if (editor.editor) this.start();
            });
        },

        start() {
            const { editor } = this.el();
            if (editor.uiReady) return;
            editor.uiReady = true;
            const label = document.getElementById(`${o.id}-label`);
            if (label) {
                editor.removeAttribute('aria-label');
                editor.setAttribute('aria-labelledby', label.id);
            }
            if (o.disabled) {
                editor.setAttribute('contenteditable', 'false');
                editor.setAttribute('aria-disabled', 'true');
            }
            this.show();
            this.mark();
        },

        /* Put a value that came from elsewhere into the box; never under someone who is typing. */
        show() {
            const { editor } = this.el();
            if (!editor.uiReady || document.activeElement === editor) return;
            const incoming = typeof this.value === 'string' ? this.value : '';
            if (incoming === (editor.uiShown ?? '')) return;
            editor.uiShown = incoming;
            editor.uiLoading = true;
            editor.editor.loadHTML(incoming);
            editor.uiLoading = false;
        },

        changed() {
            const { root, editor } = this.el();
            this.mark();
            if (!editor.uiReady || editor.uiLoading || editor.value === editor.uiShown) return;
            editor.uiShown = editor.value;
            this.value = editor.value;
            root.dispatchEvent(new Event('input', { bubbles: true }));
        },

        wire(invalid, describedBy) {
            const { editor } = this.el();
            invalid ? editor.setAttribute('aria-invalid', 'true') : editor.removeAttribute('aria-invalid');
            describedBy ? editor.setAttribute('aria-describedby', describedBy) : editor.removeAttribute('aria-describedby');
        },

        /* Show in the toolbar what the text at the cursor already is. */
        mark() {
            const { root, editor } = this.el();
            if (!editor.editor) return;
            root.querySelectorAll('[data-editor-tool]').forEach((button) => {
                const tool = button.dataset.editorTool;
                if (tool === 'undo' || tool === 'redo') {
                    const able = !o.disabled && (tool === 'undo' ? editor.editor.canUndo() : editor.editor.canRedo());
                    // aria-disabled, not disabled: the last undo must not drop the focus
                    able ? button.removeAttribute('aria-disabled') : button.setAttribute('aria-disabled', 'true');
                } else {
                    button.setAttribute('aria-pressed', editor.editor.attributeIsActive(tool) ? 'true' : 'false');
                }
            });
        },

        use(tool) {
            const { editor } = this.el();
            if (!editor.editor || o.disabled) return;
            if (tool === 'href') return this.openLink();
            if (tool === 'undo' || tool === 'redo') {
                if (tool === 'undo' ? editor.editor.canUndo() : editor.editor.canRedo()) editor.editor[tool]();
            } else {
                this.toggle(tool);
            }
            this.mark();
        },

        toggle(attribute) {
            const { editor } = this.el();
            const on = editor.editor.attributeIsActive(attribute);
            editor.editor.recordUndoEntry('Formatting', { context: editor.editor.getSelectedRange(), consolidatable: false });
            if (on) {
                editor.editor.deactivateAttribute(attribute);
            } else {
                // a line is one kind of thing: a heading made into a list stops being a heading
                if (['heading', 'subheading', 'bullet', 'number', 'quote'].includes(attribute)) {
                    ['heading', 'subheading', 'quote'].filter((other) => other !== attribute && editor.editor.attributeIsActive(other)).forEach((other) => editor.editor.deactivateAttribute(other));
                }
                editor.editor.activateAttribute(attribute);
            }
        },

        shortcut(event) {
            if (!(event.metaKey || event.ctrlKey) || event.altKey || event.shiftKey) return;
            const tool = { b: 'bold', i: 'italic', k: 'href' }[event.key.toLowerCase()];
            if (!tool) return;
            event.preventDefault();
            event.stopPropagation();
            this.use(tool);
        },

        /* One Tab stop; Left, Right, Home and End move between the tools. */
        toolbarKey(event) {
            const tools = [...this.el().root.querySelectorAll('[data-editor-tool]')];
            const at = tools.indexOf(document.activeElement);
            const to = { ArrowRight: (at + 1) % tools.length, ArrowLeft: (at - 1 + tools.length) % tools.length, Home: 0, End: tools.length - 1 }[event.key];
            if (at < 0 || to === undefined) return;
            event.preventDefault();
            tools.forEach((button, index) => button.setAttribute('tabindex', index === to ? '0' : '-1'));
            tools[to].focus();
        },

        openLink() {
            const { editor } = this.el();
            editor.uiRange = editor.editor.getSelectedRange();
            this.linked = editor.editor.attributeIsActive('href');
            this.address = this.linked ? String(editor.editor.composition.getCurrentAttributes().href ?? '') : '';
            this.linkProblem = '';
            this.linking = true;
            this.$nextTick(() => this.$refs.link.focus());
        },

        closeLink(event = null) {
            event?.preventDefault();
            event?.stopPropagation();
            const { editor } = this.el();
            this.linking = false;
            editor.focus();
            if (editor.uiRange) editor.editor.setSelectedRange(editor.uiRange);
        },

        applyLink() {
            const { editor } = this.el();
            const href = linkAddress(this.address);
            if (!href) {
                this.linkProblem = t('Enter a web address, like https://example.com');
                this.$refs.link.focus();

                return;
            }
            const typed = this.address.trim();
            this.closeLink();
            const [from, to] = editor.editor.getSelectedRange();
            editor.editor.recordUndoEntry('Link');
            if (from === to && !this.linked) {
                editor.editor.insertString(typed);
                editor.editor.setSelectedRange([from, from + typed.length]);
            }
            editor.editor.activateAttribute('href', href);
            editor.editor.setSelectedRange(from === to ? from + typed.length : to);
            this.mark();
        },

        removeLink() {
            this.closeLink();
            this.el().editor.editor.deactivateAttribute('href');
            this.mark();
        },
    }));
});
