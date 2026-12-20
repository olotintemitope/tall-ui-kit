{{-- Heatmap and funnel --}}
<div class="grid gap-6 lg:grid-cols-2">
    <x-ui.chart
        type="heatmap"
        title="Integrity signals by centre"
        row-header="Centre"
        :labels="['Focus lost', 'Network lost', 'Full screen exited', 'Second display']"
        :rows="[
            ['label' => 'Ikeja', 'values' => [41, 12, 6, 0]],
            ['label' => 'Yaba', 'values' => [55, 40, 9, 2]],
            ['label' => 'Abuja', 'values' => [22, 8, 3, 0]],
            ['label' => 'Port Harcourt', 'values' => [61, 74, 15, 4]],
        ]"
    />
    <x-ui.chart
        type="funnel"
        title="Candidates, registration to result"
        :labels="['Registered', 'Identity verified', 'Started', 'Submitted', 'Marked', 'Released']"
        :series="[['name' => 'Candidates', 'points' => [4812, 4690, 4495, 4471, 4257, 3120]]]"
    />
</div>
