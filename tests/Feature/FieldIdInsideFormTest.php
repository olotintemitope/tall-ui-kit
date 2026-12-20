<?php

/*
 * A control inside x-ui.field takes the field's id through @aware. A field given only a name passes no id, so before
 * 0.9.26 the control took the nearest ancestor's instead: inside <x-ui.form id="…"> every control got the form's id,
 * twenty controls shared one, and no label pointed at its own control (found in LearnKasts' curriculum editor).
 */

it('gives each control in a form with an id its own id, which its label points at', function () {
    $this->blade(<<<'BLADE'
        <x-ui.form id="profile-form" wire:submit="save">
            <x-ui.field label="Subject" name="subject"><x-ui.input wire:model="subject" /></x-ui.field>
            <x-ui.field label="Notes" name="notes"><x-ui.textarea wire:model="notes" /></x-ui.field>
            <x-ui.field label="Level" name="level"><x-ui.select wire:model="level" :options="['a' => 'A']" /></x-ui.field>
        </x-ui.form>
        BLADE)
        ->assertSee('for="field-subject"', false)->assertSee('for="field-notes"', false)->assertSee('for="field-level"', false);

    // the form keeps its id, alone; each control has the id its label names
    $html = (string) $this->blade('<x-ui.form id="profile-form"><x-ui.field label="Subject" name="subject"><x-ui.input wire:model="subject" /></x-ui.field><x-ui.field label="Notes" name="notes"><x-ui.textarea wire:model="notes" /></x-ui.field></x-ui.form>');
    expect(substr_count($html, 'id="profile-form"'))->toBe(1)
        ->and(preg_match('/<input[^>]*\\bid="field-subject"/', $html))->toBe(1)
        ->and(preg_match('/<textarea[^>]*\\bid="field-notes"/', $html))->toBe(1);
});

it('still gives a control the id its field was given', function () {
    $this->blade('<x-ui.form id="profile-form"><x-ui.field label="Email" name="email" id="work-email"><x-ui.input wire:model="email" /></x-ui.field></x-ui.form>')
        ->assertSee('for="work-email"', false)->assertSee('id="work-email"', false);
});

it('ignores a form id for a control without a field, using its own name', function () {
    $html = (string) $this->blade('<x-ui.form id="search-form"><x-ui.input name="q" /></x-ui.form>');

    expect(substr_count($html, 'id="search-form"'))->toBe(1)->and($html)->toContain('id="field-q"');
});

it('reads a table\'s scroll state through $data, so a Livewire redraw never throws "scrolls is not defined"', function () {
    $html = (string) $this->blade('<x-ui.table caption="Requests"><x-slot:head><x-ui.table.th>Name</x-ui.table.th></x-slot:head></x-ui.table>');

    expect($html)->toContain('x-bind:tabindex="$data.scrolls ? 0 : null"')
        ->not->toMatch('/x-bind:[a-z-]+="scrolls\b/');
});
