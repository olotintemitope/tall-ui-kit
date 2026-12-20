<?php

use Livewire\Livewire;
use TallUiKit\Support\DataTable\Action;
use Workbench\App\Livewire\TableGallery;
use Workbench\App\DataTable\DemoPayment;

/*
 * A row action whose handler only opens a dialog or sheet has done nothing yet: before 0.9.28 the table still announced
 * "<action>: <row>" as a success (seen in LearnKasts as "End assignment: this Teacher" while the reason was still
 * being asked for).
 */
class DialogActionTable extends TableGallery
{
    protected function tableRowActions(): array
    {
        return [
            ...parent::tableRowActions(),
            Action::row('note', 'Add a note')->handle(fn (DemoPayment $p) => $this->dispatch('open-dialog', name: 'payment-note')),
            Action::row('quiet', 'Recheck')->handle(fn (DemoPayment $p): bool => false),
        ];
    }
}

it('stays quiet when a row action only opens a dialog, or returns false', function () {
    DemoPayment::query()->whereKey(12)->update(['flagged' => false]);

    Livewire::test(DialogActionTable::class)->call('loadTable')
        ->call('runRowAction', 'note', '12')->assertDispatched('open-dialog')->assertNotDispatched('toast');
    Livewire::test(DialogActionTable::class)->call('loadTable')
        ->call('runRowAction', 'quiet', '12')->assertNotDispatched('toast');
});

it('still announces a row action that did its work', function () {
    DemoPayment::query()->whereKey(12)->update(['flagged' => false]);

    Livewire::test(DialogActionTable::class)->call('loadTable')
        ->call('runRowAction', 'flag', '12')->assertDispatched('toast');
});
