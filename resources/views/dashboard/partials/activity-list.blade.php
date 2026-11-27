@if ($activities->isEmpty())
    <div class="dashboard-empty-state">
        <span class="dashboard-empty-state__mark" aria-hidden="true">—</span>
        <h3>Aucune activité à afficher</h3>
        <p>{{ $emptyMessage }}</p>
    </div>
@else
    <div class="dashboard-activity-list">
        @foreach ($activities as $activity)
            @php
                [$statusLabel, $statusClass] = match ($activity->status) {
                    'DRAFT' => ['Brouillon', 'dashboard-badge--draft'],
                    'PUBLISHED' => ['Publiée', 'dashboard-badge--published'],
                    'ARCHIVED' => ['Archivée', 'dashboard-badge--archived'],
                    default => ['Statut non défini', 'dashboard-badge--neutral'],
                };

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
                            <span class="dashboard-badge {{ $statusClass }}">{{ $statusLabel }}</span>
                            <span class="dashboard-badge {{ $priorityClass }}">{{ $priorityLabel }}</span>
                            @if ($activity->category)
                                @php
                                    $categoryColor = preg_match('/\A#[0-9a-fA-F]{6}(?:[0-9a-fA-F]{2})?\z/', (string) $activity->category->color)
                                        ? $activity->category->color
                                        : '#64748B';
                                @endphp
                                <span class="dashboard-badge dashboard-badge--category">
                                    <span
                                        aria-hidden="true"
                                        style="display:inline-block;width:.55rem;height:.55rem;margin-right:.35rem;border:1px solid #64748b;border-radius:50%;background-color:{{ $categoryColor }}"
                                    ></span>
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
                            <dt>Créée par</dt>
                            <dd>
                                @if ($activity->creator)
                                    {{ $activity->creator->firstname }} {{ $activity->creator->name }} {{ $activity->creator->role ? '('.$activity->creator->role->name.')' : '' }}
                                @else
                                    Utilisateur indisponible
                                @endif
                            </dd>
                        </div>
                    </dl>
                </div>

                @can('manage',$activity)
                    <aside class="dashboard-activity-card__actions" aria-label="Actions pour {{ $activity->title }}">
                        <h4>Actions</h4>
                        <div class="dashboard-activity-card__action-list">
                            @if ($activity->status === 'DRAFT')
                                <form
                                    method="POST"
                                    action="{{ $user->isSg() ? route('sg.activities.publish', ['direction' => $directionSelected, 'activity_id' => $activity->id]) : route('director.activities.publish', ['activity_id' => $activity->id]) }}"
                                >
                                    @csrf
                                    <button class="dashboard-action-button" type="submit">Publier</button>
                                </form>
                            @endif
                            <button class="dashboard-action-button" type="button">Reporter</button>
                            <button class="dashboard-action-button" type="button">
                                <a class="app-button app-button--primary" href="{{ $user->isSg() ? route('sg.activities.updateFormulaire', ['direction' => $directionSelected, 'activity_id' => $activity->id]) : route('director.activities.updateFormulaire', ['activity_id' => $activity->id]) }}">
                                    Modifier
                                </a>
                            </button>
                            <form
                                method="POST"
                                action="{{ $user->isSg() ? route('sg.activities.archive', ['direction' => $directionSelected, 'activity_id' => $activity->id]) : route('director.activities.archive', ['activity_id' => $activity->id]) }}"
                            >
                                @csrf
                                @method('PATCH')
                                <button class="dashboard-action-button" type="submit">Archiver</button>
                            </form>
                            <form
                                method="POST"
                                action="{{ $user->isSg() ? route('sg.activities.delete', ['direction' => $directionSelected, 'activity_id' => $activity->id]) : route('director.activities.delete', ['activity_id' => $activity->id]) }}"
                            >
                                @csrf
                                @method('DELETE')
                                <button class="dashboard-action-button" type="submit">Supprimer</button>
                            </form>
                        </div>
                        
                    </aside>
                @endcan
            </article>
        @endforeach
    </div>

    @if ($activities->hasPages())
        <div class="app-pagination">
            {{ $activities->links() }}
        </div>
    @endif
@endif
