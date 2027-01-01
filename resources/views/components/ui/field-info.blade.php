{{--
    The info button x-ui.field puts beside a label (its `info` prop). A button, so it is
    reached by keyboard and touch; the text is an x-ui.tooltip that describes it.
    It is as tall as the label's line, so it never touches the box under it; the area that
    takes a click or a tap is 24px.
    Props: text, about (the label it explains, for the button's name).
--}}
@props(['text', 'about' => null])

<x-ui.tooltip :text="$text">
    <button type="button" aria-label="{{ $about ? __('More about :label', ['label' => $about]) : __('More information') }}" class="relative inline-flex size-5 items-center justify-center rounded-full text-ink-muted before:absolute before:-inset-0.5 hover:text-ink focus-ring" data-field-info>
        <x-ui.icon name="info" class="size-4" />
    </button>
</x-ui.tooltip>
