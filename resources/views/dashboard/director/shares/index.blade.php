<x-layouts.app :title="$pageTitle" eyebrow="Activités partagées">
    <section class="dashboard-welcome">
        <a class="app-button app-button--primary" href="{{ route('director.shares.create') }}">
            Créer un partage
        </a>
    </section>

    @if (session('success'))
        <p class="status-message status-message--success" role="status">{{ session('success') }}</p>
    @endif

    @forelse ($shares as $share)
        @php
            $isExpired = $share->end_at === null || $share->end_at->isPast();
            $statusLabel = $share->status === 'DISABLED'
                ? 'Désactivé'
                : ($isExpired ? 'Expiré' : 'Actif');
        @endphp
        <article class="dashboard-activity-card">
            <header class="dashboard-activity-card__top">
                <div>
                    <h2>{{ $share->title }}</h2>
                    <p>{{ $share->activities->count() }} activité(s) · {{ $share->verified_visitors_count }} visiteur(s) identifié(s)</p>
                </div>
                <span class="dashboard-badge {{ $statusLabel === 'Actif' ? 'dashboard-badge--published' : 'dashboard-badge--neutral' }}">
                    {{ $statusLabel }}
                </span>
            </header>
            <div class="dashboard-activity-card__content">
                <p>Expiration : {{ $share->end_at?->format('d/m/Y à H:i') ?? 'Non définie' }}</p>
                <p>
                    Activités :
                    @forelse ($share->activities as $activity)
                        {{ $loop->first ? '' : ', ' }}{{ $activity->title }}
                    @empty
                        Aucune activité
                    @endforelse
                </p>
            </div>
            <footer class="dashboard-activity-card__quick-actions">
                <a class="app-button app-button--secondary" href="{{ route('director.shares.edit', $share) }}">
                    Gérer le partage
                </a>
            </footer>
        </article>
    @empty
        <div class="dashboard-empty-state">
            <h2>Aucun partage</h2>
            <p>Créez un partage pour sélectionner les activités publiées accessibles par son lien privé.</p>
        </div>
    @endforelse

    @if ($shares->hasPages())
        <div class="app-pagination">{{ $shares->links() }}</div>
    @endif
</x-layouts.app>
