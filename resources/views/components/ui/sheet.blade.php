{{--
    A side sheet on the native <dialog>: slides in from the right (200ms, ease-motion-out;
    instant under reduced motion), 480px (`md`), 640px (`lg`), 960px (`xl`) or 1400px
    (`full`, for a form with a table in it), never more than 96% of the screen; full width on phones.
    A dialog is for a confirmation or a few fields. Anything longer is a sheet.
    Same events, focus and busy rules as x-ui.dialog; the backdrop closes it.
    Props: name, title, description, size (md | lg | xl | full), dismissible (true).
    Slots: default (scrolling body), footer, header (after the title).
--}}
@props(['name', 'title', 'description' => null, 'size' => 'md', 'dismissible' => true])

<x-ui.dialog.base :name="$name" :title="$title" :description="$description" kind="sheet" :sheet-size="$size" :dismissible="$dismissible" id-prefix="sheet" {{ $attributes }}>
    @isset($header)
        <x-slot:header>{{ $header }}</x-slot:header>
    @endisset
    {{ $slot }}
    @isset($footer)
        <x-slot:footer>{{ $footer }}</x-slot:footer>
    @endisset
</x-ui.dialog.base>
