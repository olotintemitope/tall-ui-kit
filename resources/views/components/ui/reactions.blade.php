{{--
    Reactions (docs/components/community.md, "Reactions"): a summary row of the reactions
    something has, each a toggle button with its symbol and count ("👍 3"; your own are
    pressed: aria-pressed, a `control-hover` edge and `surface-muted` fill), and an "Add
    reaction" button that opens a picker below it. Symbols are content here, not
    decoration: each has a text label ("Like") that is part of the button's name, and
    the picker shows the label under each symbol.

    The picker is a Popover API panel (light dismiss, Escape and the top layer for free),
    placed below its button and never flipped (the page scrolls to show it). Keyboard:
    opening focuses the first reaction; Arrow keys move, Home and End jump, Enter or Space
    picks, Escape closes and focus returns to the button. No Alpine per row: one delegated
    listener for the page (resources/js/community-core.js, loaded when a page has one).

    Picking or toggling updates the row at once (optimistic), then calls `action` with the
    subject and the reaction key, e.g. react('post-12', 'love'); a false return or a
    failed request puts the row back and shows a toast. Without `action` it dispatches a
    bubbling `ui-react` event, detail { subject, reaction, on }.

    Props: reactions (list of [key, count, mine]; keys from `options`, or the symbol itself,
    such as '❤️', which shows with the matching option's label), options (key =>
    [symbol, label]; Like, Love, Funny, Wow, Sad, Celebrate by default), action, subject
    (the thing reacted to, passed first to `action`), picker (true), size (sm 32px |
    md 36px), label ("Reactions": the group's name), id.
--}}
@props([
    'reactions' => [], 'options' => null, 'action' => null, 'subject' => null, 'picker' => true,
    'size' => 'md', 'label' => __('Reactions'), 'id' => null,
])

@php
    $options ??= [
        'like' => ['👍', __('Like')],
        'love' => ['❤️', __('Love')],
        'funny' => ['😂', __('Funny')],
        'wow' => ['😮', __('Wow')],
        'sad' => ['😢', __('Sad')],
        'celebrate' => ['🎉', __('Celebrate')],
    ];
    $id ??= 'reactions-'.substr(md5($label.$subject.json_encode($reactions)), 0, 8);
    // A reaction stored as its symbol ('❤️', what most chat APIs keep) shows too: it takes
    // the label of the option with that symbol, or "Reaction", and keeps its own key, so
    // toggling it sends back what the server stored. Plain unknown words stay hidden.
    $bare = fn (string $symbol): string => str_replace("\u{FE0F}", '', $symbol);
    $labelsBySymbol = collect($options)->mapWithKeys(fn ($o) => [$bare((string) $o[0]) => (string) $o[1]]);
    $shown = collect($reactions)
        ->filter(fn ($r) => (int) ($r['count'] ?? 0) > 0 && (string) ($r['key'] ?? '') !== '')
        ->map(function ($r) use ($options, $labelsBySymbol, $bare) {
            $key = (string) $r['key'];
            if (isset($options[$key])) {
                return $r + ['symbol' => $options[$key][0], 'name' => $options[$key][1]];
            }
            if (preg_match('/^[\x20-\x7E]*$/', $key) || mb_strlen($key) > 8) {
                return null;
            }

            return $r + ['symbol' => $key, 'name' => $labelsBySymbol[$bare($key)] ?? __('Reaction')];
        })
        ->filter()
        ->values();
@endphp

<div
    {{ $attributes->class(['ui-reactions flex min-w-0 flex-wrap items-center gap-1.5']) }}
    role="group"
    aria-label="{{ $label }}"
    id="{{ $id }}"
    data-reactions
    @if ($size === 'sm') data-size="sm" @endif
    @if ($action) data-action="{{ $action }}" @endif
    @if ($subject !== null) data-subject="{{ $subject }}" @endif
>@foreach ($shown as $r)<button type="button" class="ui-reaction" aria-pressed="{{ ! empty($r['mine']) ? 'true' : 'false' }}" data-reaction="{{ $r['key'] }}" data-count="{{ (int) $r['count'] }}" wire:key="{{ $id }}-{{ $r['key'] }}"><span class="text-[15px] leading-none" aria-hidden="true">{{ $r['symbol'] }}</span><span class="sr-only">{{ $r['name'] }}</span><span class="type-numeric text-ink" data-reaction-count>{{ \TallUiKit\Support\Format::compact((int) $r['count']) }}</span></button>@endforeach @if ($picker)<button type="button" class="ui-reaction-add" popovertarget="{{ $id }}-picker" aria-haspopup="true" aria-expanded="false" aria-label="{{ __('Add reaction') }}" data-reaction-trigger><x-ui.icon name="smile-plus" class="size-4" /></button><div id="{{ $id }}-picker" popover class="ui-reaction-picker m-0 rounded-lg border border-panel-border bg-popover p-1.5 shadow-popover" role="group" aria-label="{{ __('Choose a reaction') }}" data-reaction-picker><div class="grid grid-cols-3 gap-1 sm:grid-cols-6">@foreach ($options as $key => [$symbol, $name])<button type="button" class="ui-reaction-option" tabindex="{{ $loop->first ? 0 : -1 }}" data-reaction-pick="{{ $key }}"><span class="text-[18px] leading-6" aria-hidden="true">{{ $symbol }}</span><span class="type-caption text-ink-body">{{ $name }}</span></button>@endforeach</div></div>@endif</div>
