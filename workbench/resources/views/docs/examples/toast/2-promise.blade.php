{{-- A loading toast that resolves (in an app the promise is a Livewire call: $toast.promise($wire.export(), { ... })) --}}
<div x-data>
    <x-ui.button variant="outline" x-on:click="$toast.promise(
        $demoDelay(1500),
        { loading: 'Exporting 1,204 payouts', success: 'Export ready.', error: 'Export failed.' }
    )"><x-ui.icon name="download" /> Export payouts</x-ui.button>
</div>
