{{-- Donut, pie and gauge --}}
<div class="grid gap-6 lg:grid-cols-3">
    <x-ui.chart
        type="donut"
        title="Outcomes"
        period="November 2026 diet"
        caption="candidates"
        :labels="['Passed', 'Failed', 'Awaiting marking', 'Absent']"
        :series="[['name' => 'Candidates', 'points' => [2903, 1354, 214, 317]]]"
    />
    <x-ui.chart
        type="pie"
        title="Invoices by status"
        :labels="['Paid', 'Open', 'Overdue']"
        :series="[['name' => 'Invoices', 'points' => [812, 264, 58]]]"
    />
    <x-ui.chart
        type="gauge"
        label="Pass rate"
        :series="[['points' => [68.2]]]"
        :low="50" :high="65" :optimum="100"
        :target="70.3" target-label="Last diet"
    />
</div>
