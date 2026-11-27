<section class="dashboard-section" aria-labelledby="sg-activities-heading">
    <div class="dashboard-section__heading">
        <div>
            <p class="dashboard-section__eyebrow">Planning</p>
            <h2 id="sg-activities-heading">Activités de la direction</h2>
        </div>
        <span class="dashboard-section__count">
            {{ number_format($activities->total()) }} au total
        </span>
    </div>

    @include('dashboard.partials.activity-list', [
        'activities' => $activities,
        'emptyMessage' => 'Aucune activité n’est encore enregistrée pour cette direction.',
    ])
</section>
