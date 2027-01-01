<?php

use Illuminate\Support\Facades\Blade;

/* x-ui.editor, x-ui.field info and the wizard's step choices. What typing does is checked in the browser. */

it('draws a writing box that is wired to its field', function () {
    $html = Blade::render('<x-ui.field label="Instructions" name="instructions" hint="Shown first" required><x-ui.editor wire:model="instructions" height="lg" /></x-ui.field>');
    expect($html)->toContain('x-data="uiEditor(')->toContain('wire:model="instructions"')->toContain('x-modelable="value"')
        ->toContain('id="field-instructions"')->toContain('for="field-instructions"')->toContain('field-instructions-hint')
        ->toContain('data-height="lg"')->toContain('w-full')->toContain('aria-required="true"')->toContain('role="toolbar"')
        ->not->toContain('type="hidden"');
    foreach (['Heading', 'Bold', 'Link', 'Bullet list', 'Numbered list', 'Undo'] as $tool) {
        expect($html)->toContain('aria-label="'.$tool.'"');
    }
    expect(substr_count($html, 'tabindex="0"'))->toBe(1);
});

it('posts its value in a plain form, escaped, and shows a refused save', function () {
    $html = Blade::render('<x-ui.editor name="body" label="Body" :value="$body" />', ['body' => '<div>Hi "you"</div>']);
    expect($html)->toContain('<input type="hidden" name="body" value="&lt;div&gt;Hi &quot;you&quot;&lt;/div&gt;"')->toContain('aria-label="Body"');

    $html = Blade::render('<x-ui.field label="Body" name="body" error="Write something."><x-ui.editor /></x-ui.field>');
    expect($html)->toContain('border-danger')->toContain('Write something.')->toContain('field-body-error');
});

it('puts an explanation beside a label, and nothing when there is none', function (string $inline) {
    $html = Blade::render('<x-ui.field '.$inline.' label="JAMB number" name="jamb" info="On your slip."><x-ui.input /></x-ui.field>');
    expect($html)->toContain('aria-label="More about JAMB number"')->toContain('On your slip.')->toContain('role="tooltip"');
    expect(preg_match('/<label[^>]*>(.*?)<\/label>/s', $html, $label))->toBe(1)->and($label[1])->not->toContain('<button');
    expect(Blade::render('<x-ui.field '.$inline.' label="Name" name="n"><x-ui.input /></x-ui.field>'))->not->toContain('data-field-info');
})->with(['', 'inline']);

it('takes steps down the side, each with its own information', function () {
    $steps = '[["label" => "Child", "info" => "As on the certificate."], ["label" => "Parents", "description" => "Who we call"], "Papers"]';
    $html = Blade::render('<x-ui.form-layout.wizard orientation="vertical" :steps=\''.$steps.'\' :current="1">x</x-ui.form-layout.wizard>');
    expect($html)->toContain('data-stepper="vertical"')->toContain('As on the certificate.')->toContain('Who we call')->toContain('Papers')->toContain('data-wizard-compact');
    expect(Blade::render('<x-ui.form-layout.wizard :steps=\''.$steps.'\' :current="2">x</x-ui.form-layout.wizard>'))
        ->toContain('data-stepper="inline"')->not->toContain('As on the certificate.')->not->toContain('data-wizard-intro');
    expect(Blade::render('<x-ui.form-layout.wizard :steps=\''.$steps.'\' :current="1"><x-slot:intro><b>Rich</b></x-slot:intro> x</x-ui.form-layout.wizard>'))
        ->toContain('<b>Rich</b>')->not->toContain('As on the certificate.');
});
