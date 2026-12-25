<?php

use Illuminate\Support\Facades\Blade;

/*
 * Chat APIs store a reaction as its emoji ('❤️'), not an option key ('love'). The row
 * used to drop every such reaction, so a chat full of reactions showed none.
 */

it('shows a reaction stored as its symbol, labelled from the matching option', function () {
    $html = Blade::render('<x-ui.reactions :reactions="$r" subject="9" :picker="false" />', [
        'r' => [['key' => '❤️', 'count' => 2, 'mine' => true], ['key' => '👍', 'count' => 1]],
    ]);

    expect($html)->toContain('data-reaction="❤️"', 'data-count="2"', 'aria-pressed="true"', '>Love<', 'data-reaction="👍"', '>Like<');
});

it('matches a symbol with or without the emoji variation selector', function () {
    $html = Blade::render('<x-ui.reactions :reactions="$r" :picker="false" />', ['r' => [['key' => "\u{2764}", 'count' => 1]]]);

    expect($html)->toContain('>Love<');
});

it('labels an emoji that is not an option and still hides unknown words', function () {
    $html = Blade::render('<x-ui.reactions :reactions="$r" :picker="false" />', [
        'r' => [['key' => '🔥', 'count' => 3], ['key' => 'party', 'count' => 5], ['key' => 'like', 'count' => 1]],
    ]);

    expect($html)->toContain('data-reaction="🔥"', '>Reaction<', 'data-reaction="like"')
        ->not->toContain('data-reaction="party"');
});
