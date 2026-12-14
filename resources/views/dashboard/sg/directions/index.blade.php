<x-layouts.app
    :title="$pageTitle"
    description="Consultez les directions et les activités de leur périmètre."
    eyebrow="Espace du Secrétariat général"
>
    <x-dashboard.statistics
        label="Résumé des directions"
        title="Vue d’ensemble des directions"
        :items="[
            ['label' => 'Directions', 'value' => number_format($statistics['directions']), 'hint' => 'Dans l’organisation'],
            ['label' => 'Directeurs actifs', 'value' => number_format($statistics['directors']), 'hint' => 'Affectés à une direction'],
            ['label' => 'Activités actives', 'value' => number_format($statistics['activities']), 'hint' => 'Hors activités archivées'],
        ]"
    />

    <section class="dashboard-section" aria-labelledby="sg-directions-heading">
        <div class="dashboard-section__heading">
            <div>
                <p class="dashboard-section__eyebrow">Organisation</p>
                <h2 id="sg-directions-heading">Directions</h2>
            </div>
            <span class="dashboard-section__count">
                {{ number_format($directions->count()) }} au total
            </span>
        </div>

        @include('sg.partials.directions')
    </section>
</x-layouts.app>
