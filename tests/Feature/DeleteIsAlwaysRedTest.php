<?php

use Illuminate\Support\Facades\Blade;
use TallUiKit\Support\DataTable\Action;

/*
 * A delete is always red (owner, 20 Dec 2026: "Delete button should always be danger"). Before 0.9.29 x-ui.button only
 * knew `destructive` and x-ui.dropdown.item only knew `danger`, and each drew the other's word in its normal colour: in
 * LearnKasts 22 Delete buttons written variant="danger" came out in the primary accent.
 */
it('draws variant danger on a button in the same red as destructive', function () {
    $danger = Blade::render('<x-ui.button variant="danger">Delete</x-ui.button>');
    $destructive = Blade::render('<x-ui.button variant="destructive">Delete</x-ui.button>');

    expect($danger)->toContain('bg-danger text-on-danger')->not->toContain('bg-primary')
        ->and($danger)->toBe($destructive);
});

it('draws variant destructive on a menu item in the same red as danger', function () {
    expect(Blade::render('<x-ui.dropdown.item variant="destructive">Delete</x-ui.dropdown.item>'))
        ->toContain('text-danger-text')->not->toContain('text-ink hover:bg-surface-subtle');
});

it('draws a dialog action and a confirm button red for either word', function () {
    expect(Blade::render('<x-ui.dialog.base name="d" title="Delete file?"><x-slot:footer><x-ui.dialog.action variant="danger">Delete</x-ui.dialog.action></x-slot:footer></x-ui.dialog.base>'))
        ->toContain('bg-danger text-on-danger');
    expect(Blade::render('<x-ui.confirm name="c" title="Delete this?" confirm-label="Delete" variant="danger" />'))
        ->toContain('bg-danger text-on-danger');
});

it('draws a data-table delete action red even when it was not marked destructive', function () {
    expect(Action::row('delete', 'Delete')->isDanger())->toBeTrue()
        ->and(Action::row('remove-file', 'Delete file')->isDanger())->toBeTrue()
        ->and(Action::bulk('destroy_all', 'Remove')->isDanger())->toBeTrue()
        ->and(Action::row('open', 'Open')->isDanger())->toBeFalse()
        ->and(Action::row('deleted-view', 'Show deleted')->isDanger())->toBeFalse()
        ->and(Action::row('archive', 'Archive')->destructive('Archive?', 'It leaves the list.')->isDanger())->toBeTrue();
});
