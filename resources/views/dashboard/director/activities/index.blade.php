<x-layouts.app
    :title="$pageTitle"
    eyebrow="Activités"
>

    <section class="dashboard-welcome">
        <a class="app-button app-button--primary" href="{{ route('director.activities.create') }}">
            <i data-lucide="plus"></i>
             Ajouter une activité
        </a>
    </section>

    <x-dashboard.statistics
        label="Résumé des activités"
        title="Vue d’ensemble des activités"
        :items="[
            ['label' => 'Activités actives', 'value' => number_format($activityStats['total']), 'hint' => 'Dans votre direction'],
            ['label' => 'À venir', 'value' => number_format($activityStats['upcoming']), 'hint' => 'Avec une date aujourd’hui ou ultérieure'],
            ['label' => 'Brouillons', 'value' => number_format($activityStats['drafts']), 'hint' => 'Activités à compléter ou publier'],
        ]"
    />

    @include('director.partials.activities')

    <section class="director-planning-dashboard">
        <div class="director-event"></div>
        <div id="calendar"></div>
        <script type="application/json" data-calendar-events>
            {!! Illuminate\Support\Js::encode($calendarEvents) !!}
        </script>
    </section>
    <livewire:activity-modal />
</x-layouts.app>
