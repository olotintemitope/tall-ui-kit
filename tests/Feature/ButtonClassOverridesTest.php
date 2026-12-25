<?php

use Illuminate\Support\Facades\Blade;
use TallUiKit\Support\ClassOverrides;

/*
 * A caller's layout classes replace the button's own. Before, both landed on the
 * element and the stylesheet order picked the button's: a `w-full justify-between`
 * disclosure header rendered centred and a `block p-0` card link rendered as a padded
 * row, picture beside the title.
 */

function classesOf(string $html): array
{
    preg_match('/class="([^"]*)"/', $html, $m);

    return preg_split('/\s+/', trim($m[1] ?? ''));
}

it('lets a full-width header spread its content and align left', function () {
    $classes = classesOf(Blade::render('<x-ui.button variant="ghost" class="w-full justify-between text-left px-5 py-4">Completed</x-ui.button>'));

    expect($classes)->toContain('justify-between', 'text-left', 'px-5', 'py-4', 'inline-flex', 'items-center')
        ->not->toContain('justify-center', 'text-center', 'px-3', 'py-1.5');
});

it('lets a link that wraps a card be a block with no padding or minimum height', function () {
    $classes = classesOf(Blade::render('<x-ui.button variant="link" href="/c" class="block w-full p-0 text-left">Card</x-ui.button>'));

    expect($classes)->toContain('block', 'p-0', 'w-full', 'text-left')
        ->not->toContain('inline-flex', 'text-center');

    $sized = classesOf(Blade::render('<x-ui.button class="block p-0 min-h-0">Card</x-ui.button>'));
    expect($sized)->toContain('block', 'p-0', 'min-h-0')->not->toContain('inline-flex', 'px-3', 'py-1.5', 'min-h-9');
});

it('keeps every default when the caller only adds unrelated or breakpoint classes', function () {
    $plain = classesOf(Blade::render('<x-ui.button>Save</x-ui.button>'));
    $extra = classesOf(Blade::render('<x-ui.button class="mt-4 sm:block sm:justify-start">Save</x-ui.button>'));

    expect(array_values(array_diff($extra, ['mt-4', 'sm:block', 'sm:justify-start'])))->toBe($plain);
});

it('keeps overrides working on a loading button', function () {
    $classes = classesOf(Blade::render('<x-ui.button wire:click="go" loading="go" class="w-full justify-between">Go</x-ui.button>'));

    expect($classes)->toContain('justify-between', 'relative')->not->toContain('justify-center');
});

it('groups classes by what they set', function () {
    expect(ClassOverrides::apply(['inline-flex justify-center gap-1.5 px-3 py-1.5 h-9 w-9', ''], 'flex gap-x-4 py-0'))
        ->toBe('justify-center gap-1.5 px-3 h-9 w-9')
        ->and(ClassOverrides::apply('inline-flex px-3 py-1.5', 'p-2'))->toBe('inline-flex')
        ->and(ClassOverrides::apply('text-center text-body-strong', 'text-left'))->toBe('text-body-strong')
        ->and(ClassOverrides::apply('inline-flex', null))->toBe('inline-flex');
});
