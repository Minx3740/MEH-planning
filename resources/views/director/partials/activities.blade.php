<section class="dashboard-section" aria-labelledby="director-activities-heading">
    <div class="dashboard-section__heading">
        <div>
            <p class="dashboard-section__eyebrow">Planning de la direction</p>
            <h2 id="director-activities-heading">Activités récentes</h2>
        </div>
        <span class="dashboard-section__count">
            {{ number_format($activities->total()) }} au total
        </span>
    </div>

    @include('dashboard.partials.activity-list', [
        'activities' => $activities,
        'emptyMessage' => 'Aucune activité n’a encore été créée pour cette direction.',
    ])
</section>
