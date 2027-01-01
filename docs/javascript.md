# JavaScript

Alpine and Livewire come from `@livewireScripts`; the kit never imports Alpine. Its modules register stores, magics and `Alpine.data` components on `alpine:init`, so they use Livewire's Alpine instance.

## One entry

```js
// resources/js/app.js
import '../../vendor/olotintemitope/tall-ui-kit/resources/js/index.js';
```

Vite resolves `gsap` from your app's `node_modules`: `npm install gsap` (3.15 or later; free for commercial use under GSAP's standard licence). Your Tailwind entry must `@import` the kit CSS (see [theming.md](theming.md)) so the classes used in the kit's views, scripts and PHP are generated (`@source` lines in `tall-ui-kit.css` cover them).

## Per-feature modules

`index.js` imports these in order. Import a subset instead when a page needs less:

| Module | What it registers |
|---|---|
| `csp.js` | The components the views used to write inline, as named Alpine components and magics (`uiTooltip`, `uiDropdown`, `uiSegmented`, `uiTabs`, `uiSidebar`, `uiSwitch`, `uiOtp`, `uiExportMenu`, `$uiGuard`, `$uiPick`, ...), so every expression in the views reads under Alpine's CSP-safe build. See [CSP-safe Alpine](#csp-safe-alpine) |
| `color-scheme.js` | `window.uiColorScheme` (`get`, `set`, `resolved`, `allowed`), the `ui-color-scheme` window event (also on OS changes under system, and from other tabs), `uiThemeToggle` (x-ui.theme-toggle). See [Dark mode](theming.md) |
| `kit.js` | `privacy` store (x-ui.money masking, H shortcut), `dismissible` data, the `uiChart` component (`charts.js`) |
| `toasts.js` | `toasts` store, `$toast` magic, the `toast` browser event (Livewire `$this->dispatch('toast', ...)`); imports `toaster-layer.js` (toasts above modals) |
| `dialogs.js` | `uiDialog` (native `<dialog>`: open, close, busy, dirty guard, `open-dialog`/`open-confirm` events); imports `placement.js` |
| `ui.js` | focus helpers (`window.uiFocus`), `focusMode` and `progress` stores, `commandPalette`, `uiForm` (focus on the first error), `uiCopy`; imports `anchor.js` (lazy `x-anchor`), `defer.js` (`data-ui-defer`), `select.js` (`uiSelect`), `datepicker.js` (`uiDatePicker`, the date and time pickers; pure helpers in `date-core.js`), `forms.js` (HTML5 controls, media, form layouts), `checklist.js` (`uiChecklist`, the step-done morph hook), `navigate.js` (`wire:navigate` support: `<html>` state, the persisted sidebar's current item, history scroll, another area in full; `window.uiNavigate`) |
| `motion.js` | `window.uiMotion`: sliding tab and segmented indicator, count-ups, row flash, crossfade |
| `widgets.js` | `uiTagInput` (`tag-input.js`), `uiBanner` (`banner.js`), the avatar group tooltip (`avatar-group.js`, delegated), `uiUploadProgress` (`upload-progress.js`); lazy: `uiSlider` and `uiTree` load `slider-core.js` and `tree-core.js` with `import()` when one starts, and `sortable-core.js` loads when a page has an `x-ui.sortable` (1.4, 2.5 and 2.0 KB gzip). See [workflow](components/workflow.md) |
| `chat.js` | `uiComposer` (x-ui.chat.composer: Enter or Shift+Enter, grows to 6 rows, one Livewire call with an idempotency key), `uiThread` (x-ui.comment-thread: one reply box, collapse), `window.uiInboxKey` (inbox arrows); `uiChat` loads `chat-core.js` lazily (1.2 KB gzip: stick to bottom, "N new messages", older messages without a jump, announcements, the image dialog). See [chat and community](components/community.md) |
| `community.js` | Delegated listeners for likes, reactions (and the picker placed below), follows, share and poll votes; `community-core.js` (2.1 KB gzip) loads when a page has one. Optimistic with rollback on `false` |
| `files.js` | `uiFileManager` (x-ui.file-manager; `file-manager-core.js` loads lazily, 4 KB gzip: keys, pointer, selection, rename, drag and drop), the `X-Tall-Ui-Chrome` request header (the manager's toolbar, bulk bar and dialogs are sent once), `uiFilePreview` (zoom, Left and Right), `uiFile` (x-ui.file with the v0.9 props; `file-core.js` loads lazily, 4 KB gzip: per-file checks, paste, reorder, chunked uploads with resume). See [files](components/files.md) |
| `editor.js` | `uiEditor` (x-ui.editor). **Not in `index.js`**: run `npm install trix`, then import it after `index.js`. Trix itself loads with `import()` on the first page that has an editor |
| `placement.js` | `$revealBelow`: keeps popups below their trigger by scrolling, never flipping |
| `storage.js` | `storageKey(name)`: the prefixed storage key |

## Lazy and deferred behaviour (kept from the app)

- **GSAP is lazy.** `motion.js` loads `gsap` and `gsap/Flip` with `import()` the first time an indicator slides or a figure counts up, into their own chunks (about 27.6 KB and 9.3 KB gzip). Nothing animates until two frames after `alpine:initialized`.
- **`x-anchor` is lazy.** `anchor.js` wraps Alpine's anchor directive before Livewire registers it: Floating UI starts only when the floating element gets a box and stops when it is hidden.
- **Deferred sections.** Anything marked `data-ui-defer` is server-rendered but its Alpine and `wire:` directives start when it nears the viewport, gets focus or input, or in idle time. `window.uiDefer.flush()` starts everything (audits call it).

Sizes measured on the workbench build: the whole kit entry is 19.5 KB gzip, plus the lazy GSAP chunks. Budget: under 120 KB gzip for an app's main entry, excluding GSAP.

## Head script

Put `<x-ui.head />` in `<head>` (with `:area="'admin'"` in a shell that has a sidebar). It sets the storage prefix and applies the colour scheme (`html[data-color-scheme]`), privacy mode, sidebar collapse and focus mode before first paint, so nothing flashes. Put it before the stylesheet link.

## CSP-safe Alpine

The kit works under Alpine's CSP-safe build: Livewire's `'csp_safe' => true` (config/livewire.php), for apps whose Content-Security-Policy has no `'unsafe-eval'`. That build evaluates only what its own parser reads: property access, calls, assignments, ternaries, `&&` and `||`, object and array literals. It does not read arrow functions, methods in object literals, statements (`if`, `;`), `new`, template literals, `??`, `?.` or spread; it refuses globals (`window`, `document`, `JSON`, `Math`, `String`, ...), blocked DOM methods (`setAttribute`, `appendChild`, ...) and property assignments on DOM objects (`$el.value = ...`). The standard build reads the same expressions, so nothing changes for apps that keep it.

So in the kit's views every Alpine expression is one call or one simple expression, and anything longer is a named component or magic in `csp.js` (or the component's own module):

- Values from PHP go in with `@uiJs($value)` (or `{{ \TallUiKit\Support\Alpine::literal($value) }}` inside a component tag), a plain literal escaped for HTML. Laravel's `@js` and `Js::from()` print arrays as `JSON.parse('...')`, which the CSP build refuses.
- Handlers call methods with `$event`: `x-on:keydown.escape="escape($event)"`, not `if (open) { ... }`.
- Two things in one handler go in a method, or in an array literal in an example: `[$toast({ ... }), $dispatch('close-dialog', 'edit')]`.
- DOM changes go through a magic: `$uiIndeterminate($el, on)`, `$uiDescribedBy($el, id)`, `$uiRemoveClosest($el, 'li')`.

`composer csp` (`node scripts/csp-check.mjs`) checks every expression in the views with the parser copied out of Livewire's `livewire.csp.js`; `CspSafeAlpineTest` also renders every docs example and checks the HTML. Apps can run the script on their own rendered pages: `node vendor/olotintemitope/tall-ui-kit/scripts/csp-check.mjs page.html` (set `LIVEWIRE_CSP` to the app's `vendor/livewire/livewire/dist/livewire.csp.js`).

## Languages

The kit's own words ("Search", "Rows per page", "Choose a file") are English sentences used as translation keys, so an English page shows them as they are. The kit ships `lang/{es,fr,ha,ig,pcm,yo}.json`; the page follows `app()->getLocale()` with nothing to publish. To change a word, or add a language, put the English sentence in the app's own `lang/{locale}.json`: the app's line wins.

- In views and classes: `__('Remove :name', ['name' => $name])`. Whole sentences with slots, never pieces joined together, because word order differs. A count uses `trans_choice('{1} :count file|[2,*] :count files', $n, ['count' => $n])`.
- In scripts: `import { t } from './text.js'` and `t('Remove :name', { name })`. In an Alpine attribute: `$uiText('Remove :name', { name: name })`. `x-ui.head` prints the translations scripts need (`window.uiKitText`) when the page is not in English. Which sentences: `resources/lang-scripts.json`.
- Months and days come from Carbon in the page's language. A date field shows the same date from PHP and from the script, and reads a month typed in the page's language or in English. Numbers and exported files keep one format in every language.
- After adding or changing a sentence, run `KIT_WRITE_SENTENCES=/tmp/sentences.json vendor/bin/pest --filter="scripts show"` to refresh the script list, then add the sentence to every file in `lang/`. `TranslationsTest` fails while one is missing, a slot is lost, or English is written straight into a view.
