<x-layouts.app
    :title="$pageTitle"
    description="Consultez les directions et les activités de leur périmètre."
    eyebrow="Espace du Secrétariat général"
>
    <section class="dashboard-stat-grid" aria-label="Résumé des directions">
        <article class="dashboard-stat-card">
            <span class="dashboard-stat-card__label">Directions</span>
            <strong>{{ number_format($statistics['directions']) }}</strong>
            <span class="dashboard-stat-card__hint">Dans l’organisation</span>
        </article>
        <article class="dashboard-stat-card">
            <span class="dashboard-stat-card__label">Directeurs actifs</span>
            <strong>{{ number_format($statistics['directors']) }}</strong>
            <span class="dashboard-stat-card__hint">Affectés à une direction</span>
        </article>
        <article class="dashboard-stat-card">
            <span class="dashboard-stat-card__label">Activités actives</span>
            <strong>{{ number_format($statistics['activities']) }}</strong>
            <span class="dashboard-stat-card__hint">Hors activités archivées</span>
        </article>
    </section>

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
