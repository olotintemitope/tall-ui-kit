{{--
    A writing box that shows the text as it will look: headings, bold, italic, strikethrough,
    links, a quote, bullets and numbers, undo and redo (docs/components/forms.md, "Editor").
    Bind the HTML with wire:model / x-model on the component; plain forms: `name` posts it.

        <x-ui.field label="Instructions" name="instructions">
            <x-ui.editor wire:model="instructions" height="lg" />
        </x-ui.field>

    The script is opt-in, because it needs the `trix` package: import
    `resources/js/editor.js` from the app's entry after the kit's index.js. Trix itself
    loads the first time an editor is on the page.

    The value is what a browser sent: sanitise it on the server before it is stored or
    printed, and print it inside x-ui.prose. Files and pictures are refused.

    Props: value (initial HTML, without a binding), height (sm 160px | default 240px |
    lg 360px: where it starts; it grows with the text to 640px, then scrolls), placeholder, width (default full),
    label (accessible name outside x-ui.field), invalid, disabled, name, id.
--}}
@props(['value' => '', 'height' => 'default', 'placeholder' => null, 'invalid' => null, 'disabled' => false, 'label' => null])
@aware(['name' => null, 'id' => null, 'hint' => null, 'error' => null, 'required' => false, 'width' => null])

@php
    use TallUiKit\Support\FormControl;

    $fieldName = $name ?? FormControl::model($attributes);
    $controlId = FormControl::id($attributes->get('id', FormControl::inheritedId($id)), $fieldName) ?? 'editor-'.substr(md5($label.$placeholder), 0, 6);
    $message = FormControl::error($errors ?? null, $fieldName, $error);
    $isInvalid = $invalid ?? (bool) $message;
    $bound = $attributes->whereStartsWith(['wire:model', 'x-model']);
    $groups = [
        [['heading', 'heading-2', __('Heading')], ['subheading', 'heading-3', __('Small heading')]],
        [['bold', 'bold', __('Bold')], ['italic', 'italic', __('Italic')], ['strike', 'strikethrough', __('Strikethrough')], ['href', 'link', __('Link')]],
        [['bullet', 'list', __('Bullet list')], ['number', 'list-ordered', __('Numbered list')], ['quote', 'quote', __('Quote')]],
        [['undo', 'undo-2', __('Undo')], ['redo', 'redo-2', __('Redo')]],
    ];
@endphp

<div
    x-data="uiEditor(@uiJs(['id' => $controlId, 'disabled' => (bool) $disabled]))"
    data-value="{{ $value }}"
    x-modelable="value"
    {{ $bound }}
    {{ $attributes->only('class')->class([
        'min-w-0 rounded-md border bg-surface transition-[border-color,box-shadow] duration-100',
        FormControl::width($width, 'full'),
        'border-dashed bg-surface-subtle' => $disabled,
        'border-danger focus-within:ring-2 focus-within:ring-danger/20' => $isInvalid,
        'border-control hover:border-control-hover focus-within:border-focus focus-within:ring-2 focus-within:ring-primary/20' => ! $isInvalid,
    ]) }}
    data-editor
    data-control-box
>
    <div wire:ignore>
        <div
            role="toolbar"
            aria-label="{{ __('Text style') }}"
            aria-controls="{{ $controlId }}"
            x-on:keydown="toolbarKey($event)"
            class="flex flex-wrap items-center gap-x-2 gap-y-1 border-b border-line px-1.5 py-1"
            data-editor-toolbar
        >
            @foreach ($groups as $g => $group)
                <div class="flex items-center gap-0.5" role="presentation">
                    @foreach ($group as $i => [$tool, $icon, $name_])
                        <button
                            type="button"
                            aria-label="{{ $name_ }}"
                            tabindex="{{ $g + $i === 0 ? 0 : -1 }}"
                            @disabled($disabled)
                            @if (! in_array($tool, ['undo', 'redo'], true)) aria-pressed="false" @endif
                            x-on:mousedown.prevent
                            x-on:click="use(@uiJs($tool))"
                            class="ui-editor-tool focus-ring"
                            data-editor-tool="{{ $tool }}"
                        ><x-ui.icon :name="$icon" class="size-4" /></button>
                    @endforeach
                </div>
            @endforeach
        </div>

        <div x-show="linking" x-cloak class="flex flex-wrap items-center gap-2 border-b border-line px-3 py-2" x-on:keydown.escape="closeLink($event)" data-editor-link>
            <input
                x-ref="link"
                x-model="address"
                type="text"
                inputmode="url"
                autocomplete="off"
                aria-label="{{ __('Web address') }}"
                placeholder="https://"
                x-bind:aria-invalid="linkProblem ? 'true' : null"
                aria-describedby="{{ $controlId }}-link-note"
                x-on:keydown.enter.prevent="applyLink()"
                class="h-8 min-w-40 flex-1 rounded-md border border-control bg-surface px-2.5 font-body text-body text-ink outline-none placeholder:text-ink-muted focus:border-focus focus:ring-2 focus:ring-primary/20"
            />
            <x-ui.button size="sm" type="button" variant="outline" x-on:click="applyLink()">{{ __('Add link') }}</x-ui.button>
            <x-ui.button size="sm" type="button" variant="ghost" x-show="linked" x-on:click="removeLink()">{{ __('Remove link') }}</x-ui.button>
            <p id="{{ $controlId }}-link-note" class="type-caption text-danger-text! w-full empty:hidden" aria-live="polite" x-text="linkProblem"></p>
        </div>

        {{-- Trix writes its own toolbar unless it is handed one; the buttons above are the toolbar. --}}
        <trix-toolbar id="{{ $controlId }}-trix" hidden><span></span></trix-toolbar>
        <trix-editor
            x-ref="editor"
            id="{{ $controlId }}"
            toolbar="{{ $controlId }}-trix"
            role="textbox"
            aria-multiline="true"
            @if ($label) aria-label="{{ $label }}" @endif
            @if ($required) aria-required="true" @endif
            @if ($placeholder) placeholder="{{ $placeholder }}" @endif
            data-height="{{ in_array($height, ['sm', 'lg'], true) ? $height : 'default' }}"
            class="prose-kit ui-editor-text block max-h-160 overflow-y-auto outline-none"
        ></trix-editor>
    </div>

    {{-- Outside wire:ignore, so a refused save reaches the box. --}}
    <span class="hidden" x-effect="wire(@uiJs($isInvalid), @uiJs(FormControl::describedBy($controlId, filled($hint) && ! $message, (bool) $message)))"></span>
    @if ($name && $bound->isEmpty())
        <input type="hidden" name="{{ $name }}" value="{{ $value }}" x-bind:value="value">
    @endif
</div>
