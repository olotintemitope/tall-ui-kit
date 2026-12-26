{{--
    Inline page-level notice, flat (no shadow, no icon): a 1px border all round in a
    light tone of the status colour, a very light tinted fill and the message in an
    AA tone (danger red-800 on red-50, warning amber-900 on amber-50, success
    emerald-800 on emerald-50, neutral ink on panel-footer). No coloured edge; the
    same convention as toasts.
    Props: tone (danger | warning | success | info | neutral; `error` is read as danger;
    `variant` is an alias of `tone`, matching x-ui.badge and toasts). Slot: message, may include
    an x-ui.button variant="link" action and may open with an x-ui.icon: the icon stands
    one line of text tall (20px wide unless sized), level with the first line, and a long
    message wraps beside it, never below. Danger is role="alert", the rest "status".
--}}
@props(['tone' => 'neutral', 'variant' => null])

@php
    $tone = $variant ?? $tone;
    $tone = $tone === 'error' ? 'danger' : $tone;
    $tones = [
        'danger' => 'border-danger-edge bg-danger-tint text-danger-strong',
        'warning' => 'border-warning-edge bg-warning-tint text-warning-strong',
        'success' => 'border-success-edge bg-success-tint text-success-strong',
        'info' => 'border-info-edge bg-info-tint text-info-strong',
        'neutral' => 'border-line bg-panel-footer text-ink',
    ];
@endphp

<div role="{{ $tone === 'danger' ? 'alert' : 'status' }}" {{ $attributes->class(['type-body flex flex-wrap items-baseline gap-x-2 gap-y-1 rounded-md border px-3 py-2.5', $tones[$tone] ?? $tones['neutral'], '[&>svg]:h-lh [&>svg]:self-start [&>svg:not([class*=size-],[class*=w-])]:w-5 [&:has(>svg:first-child)]:flex-nowrap']) }} data-alert="{{ $tone }}">
    {{ $slot }}
</div>
