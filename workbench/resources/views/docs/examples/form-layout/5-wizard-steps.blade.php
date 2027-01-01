{{-- Wizard with its steps down the side, each with its own information --}}
<x-ui.code-block label="resources/views/livewire/apply.blade.php" copy>{{ implode("\n", [
    '<'.'x-ui.form-layout.wizard',
    '    orientation="vertical"',
    '    :steps="[',
    '        [\'label\' => \'The child\', \'info\' => \'Use the names on the birth certificate.\'],',
    '        [\'label\' => \'Parents\', \'description\' => \'Who we call\'],',
    '        \'Documents\',',
    '    ]"',
    '    :current="$step"',
    '>',
    '    <'.'x-slot:intro><'.'x-ui.prose>{!! $cleanInfo !!}</'.'x-ui.prose></'.'x-slot:intro>',
    '    ...',
    '</'.'x-ui.form-layout.wizard>',
]) }}</x-ui.code-block>
