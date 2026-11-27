<x-layouts.app
    :title="$pageTitle"
    description="Consultez les activités et le planning de votre direction."
    eyebrow="Activités"
>
    <section class="dashboard-welcome">
        <a class="app-button app-button--primary" href="{{ route('director.activities.create') }}">
            Ajouter une activité
        </a>
    </section>

    <section class="dashboard-stat-grid" aria-label="Résumé des activités">
        <article class="dashboard-stat-card">
            <span class="dashboard-stat-card__label">Activités actives</span>
            <strong>{{ number_format($activityStats['total']) }}</strong>
            <span class="dashboard-stat-card__hint">Dans votre direction</span>
        </article>
        <article class="dashboard-stat-card">
            <span class="dashboard-stat-card__label">À venir</span>
            <strong>{{ number_format($activityStats['upcoming']) }}</strong>
            <span class="dashboard-stat-card__hint">Avec une date aujourd’hui ou ultérieure</span>
        </article>
        <article class="dashboard-stat-card">
            <span class="dashboard-stat-card__label">Brouillons</span>
            <strong>{{ number_format($activityStats['drafts']) }}</strong>
            <span class="dashboard-stat-card__hint">Activités à compléter ou publier</span>
        </article>
    </section>

    @include('director.partials.activities')
</x-layouts.app>
