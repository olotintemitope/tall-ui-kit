{{-- Two columns: a module's pages open beside it --}}
<div class="relative overflow-hidden rounded-lg border border-line">
    <x-ui.sidebar variant="dark" :fixed="false" columns="2" label="Exams">
        <x-slot:header><x-ui.sidebar.header home="#" /></x-slot:header>
        <x-slot:nav>
            <x-ui.sidebar.section>
                <x-ui.sidebar.item href="#" icon="house" label="Dashboard" :active="false" />
                <x-ui.sidebar.group label="Candidates" icon="graduation-cap">
                    <x-ui.sidebar.item nested href="#" icon="users" label="Registered candidates" :active="true" />
                    <x-ui.sidebar.item nested href="#" icon="search" label="Find a candidate" :active="false" />
                </x-ui.sidebar.group>
                <x-ui.sidebar.group label="Support and moderation" short="Support" icon="life-buoy">
                    <x-ui.sidebar.item nested href="#" icon="ticket" label="Tickets" :active="false" />
                    <x-ui.sidebar.item nested href="#" icon="message-circle" label="Messages" :active="false" />
                </x-ui.sidebar.group>
            </x-ui.sidebar.section>
        </x-slot:nav>
    </x-ui.sidebar>
</div>
