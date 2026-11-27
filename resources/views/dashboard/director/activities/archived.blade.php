cha<x-layouts.app
    :title="$pageTitle"
    description="Consultez et restaurez les activités archivées de votre direction."
    eyebrow="Archives"
>
    <section class="dashboard-welcome">
        <a class="app-button app-button--secondary" href="{{ route('director.activities.index') }}">
            Retour aux activités
        </a>
    </section>

    <section class="dashboard-section" aria-labelledby="archived-activities-heading">
        <div class="dashboard-section__heading">
            <div>
                <p class="dashboard-section__eyebrow">{{ $direction->name }}</p>
                <h2 id="archived-activities-heading">Activités archivées</h2>
            </div>
            <span class="dashboard-section__count">
                {{ number_format($activities->total()) }} au total
            </span>
        </div>

        @if ($activities->isEmpty())
            <div class="dashboard-empty-state">
                <span class="dashboard-empty-state__mark" aria-hidden="true">—</span>
                <h3>Aucune activité archivée</h3>
                <p>Les activités que vous archivez apparaîtront ici.</p>
            </div>
        @else
            <div class="dashboard-activity-list">
                @foreach ($activities as $activity)
                    @php
                        [$priorityLabel, $priorityClass] = match ($activity->priority) {
                            'HIGH' => ['Priorité haute', 'dashboard-badge--high'],
                            'LOW' => ['Priorité basse', 'dashboard-badge--low'],
                            default => ['Priorité normale', 'dashboard-badge--normal'],
                        };

                        $dateLabel = $activity->start_at?->format('d/m/Y') ?? 'À planifier';

                        if ($activity->end_at !== null && $activity->start_at !== null
                            && $activity->end_at->toDateString() !== $activity->start_at->toDateString()) {
                            $dateLabel .= ' – '.$activity->end_at->format('d/m/Y');
                        }

                        if ($activity->has_time && $activity->start_at !== null) {
                            $dateLabel .= ' · '.$activity->start_at->format('H:i');
                        }
                    @endphp
                    <article class="dashboard-activity-card">
                        <div class="dashboard-activity-card__content">
                            <div class="dashboard-activity-card__main">
                                <div class="dashboard-activity-card__badges">
                                    <span class="dashboard-badge dashboard-badge--archived">Archivée</span>
                                    <span class="dashboard-badge {{ $priorityClass }}">{{ $priorityLabel }}</span>
                                    @if ($activity->category)
                                        <span class="dashboard-badge dashboard-badge--category">
                                            {{ $activity->category->name }}
                                        </span>
                                    @endif
                                </div>

                                <h3>{{ $activity->title }}</h3>

                                @if ($activity->description)
                                    <p class="dashboard-activity-card__description">{{ $activity->description }}</p>
                                @endif
                            </div>

                            <dl class="dashboard-activity-card__details">
                                <div>
                                    <dt>Dates</dt>
                                    <dd>{{ $dateLabel }}</dd>
                                </div>
                                <div>
                                    <dt>Lieu</dt>
                                    <dd>{{ $activity->location ?: 'Non précisé' }}</dd>
                                </div>
                                <div>
                                    <dt>Archivée le</dt>
                                    <dd>{{ $activity->archived_at?->format('d/m/Y H:i') ?? 'Date inconnue' }}</dd>
                                </div>
                            </dl>
                        </div>

                        <aside class="dashboard-activity-card__actions" aria-label="Actions pour {{ $activity->title }}">
                            <h4>Actions</h4>
                            <div class="dashboard-activity-card__action-list">
                                <form
                                    method="POST"
                                    action="{{ route('director.activities.unarchive', ['activity_id' => $activity->id]) }}"
                                >
                                    @csrf
                                    @method('PATCH')
                                    <button class="dashboard-action-button" type="submit">Restaurer</button>
                                </form>

                                <form
                                    method="POST"
                                    action="{{ route('director.activities.delete', ['activity_id' => $activity->id]) }}"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button class="dashboard-action-button" type="submit">Supprimer</button>
                                </form>
                            </div>
                        </aside>
                    </article>
                @endforeach
            </div>

            @if ($activities->hasPages())
                <div class="app-pagination">
                    {{ $activities->links() }}
                </div>
            @endif
        @endif
    </section>
</x-layouts.app>
