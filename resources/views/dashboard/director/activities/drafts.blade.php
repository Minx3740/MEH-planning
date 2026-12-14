<x-layouts.app
    :title="$pageTitle"
    eyebrow="Brouillons"
>
    <section class="dashboard-section" aria-labelledby="draft-activities-heading">
        <div class="dashboard-section__heading">
            <div>
                <p class="dashboard-section__eyebrow">{{ $direction->name }}</p>
                <h2 id="draft-activities-heading">Activités en brouillon</h2>
            </div>
            <span class="dashboard-section__count">
                {{ number_format($activities->total()) }} au total
            </span>
        </div>

        @include('dashboard.partials.activity-list', [
            'activities' => $activities,
            'emptyMessage' => 'Vous n’avez actuellement aucune activité en brouillon.',
        ])
    </section>
</x-layouts.app>
