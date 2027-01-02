<?php

use Illuminate\Support\Facades\Blade;

it('opens a sheet as wide as what it holds', function (string $size, string $width): void {
    expect(Blade::render('<x-ui.sheet name="paper" title="Edit question" size="'.$size.'">Body<x-slot:footer>Save</x-slot:footer></x-ui.sheet>'))
        ->toContain($width)
        ->toContain('data-dialog="sheet"')
        ->toContain('data-dialog-footer');
})->with([
    'sm is the narrow one, as on a dialog' => ['sm', 'sm:max-w-[480px]'],
    'md' => ['md', 'sm:max-w-[480px]'], 'lg' => ['lg', 'sm:max-w-[640px]'],
    'xl' => ['xl', 'sm:max-w-[min(960px,96vw)]'], 'full' => ['full', 'sm:max-w-[min(1400px,96vw)]'],
]);

it('opens a longer form as a sheet, guarded as in a dialog', function (): void {
    $form = '<x-ui.dialog.form name="school" title="Add a school" action="save" size="lg" %s>Fields</x-ui.dialog.form>';

    expect(Blade::render(sprintf($form, 'sheet')))->toContain('data-dialog="sheet"')->toContain('sm:max-w-[640px]')->toContain('data-dialog-discard')
        ->and(Blade::render(sprintf($form, '')))->toContain('data-dialog="dialog"')->toContain('sm:max-w-[720px]');
});

it('keeps the header slot of a dialog', function (): void {
    expect(Blade::render('<x-ui.sheet name="a" title="A"><x-slot:header>Step 1</x-slot:header>Body</x-ui.sheet>'))->toContain('Step 1');
});
