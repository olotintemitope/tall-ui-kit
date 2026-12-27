{{--
    Export menu for a Livewire component using App\Livewire\Concerns\WithExports.
    Trigger: an outline sm button (download icon, "Export", chevron) that keeps its
    width and shows a spinner while the export runs. Levels:
      CSV          > Current view (filtered), All records, Selected rows (with a selection)
      PDF          > Summary report, Detailed report
      Date range   > All dates, This month, Last month, Last 90 days, Custom... (dialog)
      Choose columns... (x-ui.export-columns), hint "8 of 12 columns"
    Props: name (prefix for the dialogs, default "export"), columns (exportColumnOptions(),
    true to fetch them with $wire.exportColumnOptions() when the menu is first opened,
    which keeps the page's own queries unchanged, or null to hide the picker), rows (current view count, hint), total (all records
    count, hint), selection (name of the Livewire array property holding selected ids),
    formats (csv, pdf), ranges (show the date range level), range (initial preset or
    null for all dates), align, label.
    Calls $wire.export(format, scope, range, columns); the server toasts "Export ready"
    or "We'll email you when it's ready".
--}}
@props([
    'name' => 'export',
    'columns' => null,
    'rows' => null,
    'total' => null,
    'selection' => null,
    'formats' => ['csv', 'pdf'],
    'ranges' => true,
    'range' => null,
    'align' => 'right',
    'label' => __('Export'),
])

@php
    use TallUiKit\Support\Exports\ExportRange;

    $presets = ['all' => __('All dates')] + collect(ExportRange::PRESETS)->except('custom')->map(fn (string $label): string => __($label))->all();
    $range = is_string($range) && array_key_exists($range, $presets) ? $range : 'all';
    $count = fn (?int $n): ?string => $n === null ? null : trans_choice('{1} :count row|[0,*] :count rows', $n, ['count' => number_format($n)]);
    $lazy = $columns === true;
    $columns = is_array($columns) ? array_values($columns) : ($lazy ? [] : null);
    $checked = $columns === null ? 0 : collect($columns)->where('checked', true)->count();
    $config = [
        'preset' => $range,
        'presets' => $presets,
        'selection' => $selection ?: null,
        'columnsChecked' => $checked,
        'columnsTotal' => $columns === null ? 0 : count($columns),
        'columnsLoaded' => ! $lazy,
        'dialogs' => ['range' => $name.'-range', 'columns' => $name.'-columns'],
    ];
@endphp

<div
    x-data="uiExportMenu(@uiJs($config))"
    @if ($lazy) x-on:pointerenter.once="loadColumns()" x-on:focusin.once="loadColumns()" @endif
    data-export-menu="{{ $name }}"
    {{ $attributes->class(['inline-flex']) }}
>
    <x-ui.dropdown :align="$align" width="w-max min-w-60 max-w-[calc(100vw-2rem)]">
        <x-slot:trigger>
            <x-ui.button variant="outline" size="sm" loading="export" data-export-trigger>
                <x-ui.icon name="download" />
                {{ $label }}
                <x-ui.icon name="chevron-down" class="text-ink-muted" />
            </x-ui.button>
        </x-slot:trigger>

        @if (in_array('csv', $formats, true))
            <x-ui.dropdown.sub label="CSV" data-export-level="csv">
                <x-ui.dropdown.item :hint="$count($rows)" x-on:click="runExport('csv', 'filtered')" data-export="csv-filtered">{{ __('Current view (filtered)') }}</x-ui.dropdown.item>
                <x-ui.dropdown.item :hint="$count($total)" x-on:click="runExport('csv', 'all')" data-export="csv-all">{{ __('All records') }}</x-ui.dropdown.item>
                @if ($selection)
                    <x-ui.dropdown.item x-show="selectedCount > 0" x-cloak x-on:click="runExport('csv', 'selected')" data-export="csv-selected">
                        {{ __('Selected rows') }}
                        <x-slot:hint><span x-text="selectedCount === 1 ? @uiJs(__('1 row')) : $uiText(':count rows', { count: selectedCount.toLocaleString() })"></span></x-slot:hint>
                    </x-ui.dropdown.item>
                @endif
            </x-ui.dropdown.sub>
        @endif

        @if (in_array('pdf', $formats, true))
            <x-ui.dropdown.sub label="PDF" data-export-level="pdf">
                <x-ui.dropdown.item hint="Totals" x-on:click="runExport('pdf', 'summary')" data-export="pdf-summary">{{ __('Summary report') }}</x-ui.dropdown.item>
                <x-ui.dropdown.item hint="Table" x-on:click="runExport('pdf', 'detailed')" data-export="pdf-detailed">{{ __('Detailed report') }}</x-ui.dropdown.item>
            </x-ui.dropdown.sub>
        @endif

        @if ($ranges)
            <x-ui.dropdown.separator />
            <x-ui.dropdown.sub :label="__('Date range')" data-export-level="range">
                <x-slot:hint><span x-text="rangeLabel">{{ $presets[$range] }}</span></x-slot:hint>
                @foreach ($presets as $key => $presetLabel)
                    <x-ui.dropdown.item
                        role="menuitemradio"
                        data-keep-open
                        x-bind:aria-checked="preset === '{{ $key }}' ? 'true' : 'false'"
                        aria-checked="{{ $range === $key ? 'true' : 'false' }}"
                        x-on:click="choose('{{ $key }}')"
                        data-range="{{ $key }}"
                    >
                        {{ $presetLabel }}
                        <x-slot:hint><x-ui.icon name="check" class="text-ink" x-show="preset === '{{ $key }}'" /></x-slot:hint>
                    </x-ui.dropdown.item>
                @endforeach
                <x-ui.dropdown.item
                    role="menuitemradio"
                    x-bind:aria-checked="preset === 'custom' ? 'true' : 'false'"
                    aria-checked="false"
                    x-on:click="openCustom()"
                    data-range="custom"
                >
                    {{ __('Custom…') }}
                    <x-slot:hint><x-ui.icon name="check" class="text-ink" x-show="preset === 'custom'" x-cloak /></x-slot:hint>
                </x-ui.dropdown.item>
            </x-ui.dropdown.sub>
        @endif

        @if ($columns !== null)
            <x-ui.dropdown.separator />
            <x-ui.dropdown.item x-on:click="openColumns()" data-export="columns">
                {{ __('Choose columns…') }}
                <x-slot:hint><span x-text="columnsLoaded ? $uiText(':count of :total columns', { count: columnsChecked, total: columnsTotal }) : ''">@unless ($lazy){{ __(':count of :total columns', ['count' => $checked, 'total' => count($columns)]) }} @endunless</span></x-slot:hint>
            </x-ui.dropdown.item>
        @endif
    </x-ui.dropdown>

    @if ($ranges)
        <x-ui.dialog :name="$name.'-range'" :title="__('Custom date range')" :description="__('Dates are in Lagos time (WAT).')" width="sm">
            <div class="flex flex-col gap-4">
                <div class="grid grid-cols-2 gap-3">
                    <div class="flex flex-col gap-1.5">
                        <label for="{{ $name }}-range-from" class="type-field-label">{{ __('From') }}</label>
                        <x-ui.date id="{{ $name }}-range-from" x-model="draftFrom" width="full" x-bind:aria-invalid="rangeError ? 'true' : null" aria-describedby="{{ $name }}-range-error" />
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <label for="{{ $name }}-range-to" class="type-field-label">{{ __('To') }}</label>
                        <x-ui.date id="{{ $name }}-range-to" x-model="draftTo" width="full" x-bind:aria-invalid="rangeError ? 'true' : null" aria-describedby="{{ $name }}-range-error" />
                    </div>
                </div>
                <p id="{{ $name }}-range-error" class="type-caption text-danger-text!" x-show="rangeError" x-text="rangeError" aria-live="polite"></p>
            </div>
            <x-slot:footer>
                <x-ui.button variant="outline" size="sm" x-on:click="$dispatch('close-dialog', dialogs.range)">{{ __('Cancel') }}</x-ui.button>
                <x-ui.button size="sm" x-on:click="applyCustom()">{{ __('Apply range') }}</x-ui.button>
            </x-slot:footer>
        </x-ui.dialog>
    @endif

    @if ($columns !== null)
        <x-ui.export-columns :name="$name.'-columns'" :columns="$columns" :formats="$formats" />
    @endif
</div>
