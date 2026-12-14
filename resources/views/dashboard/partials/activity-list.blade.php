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

                $currentStartLabel = $activity->start_at?->format($activity->has_time ? 'd/m/Y · H:i' : 'd/m/Y') ?? 'À planifier';
                $currentEndLabel = $activity->end_at?->format($activity->has_time ? 'd/m/Y · H:i' : 'd/m/Y') ?? 'À planifier';
            @endphp

            <article class="dashboard-activity-card dashboard-activity-card--actions-top">
                <header class="dashboard-activity-card__top">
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
                        @if ($user->isSg() && (int) $activity->created_by !== (int) $user->getKey())
                            <span
                                class="dashboard-badge dashboard-badge--neutral"
                                title="Activité en lecture seule — vous ne pouvez pas la gérer"
                                aria-label="Activité en lecture seule — vous ne pouvez pas la gérer"
                            >
                                <i data-lucide="lock" aria-hidden="true"></i>
                            </span>
                        @endif
                    </div>

                    @if ($user->isDirector() && $activity->status === 'PUBLISHED')
                        <div class="dashboard-activity-card__quick-actions">
                            <a
                                class="dashboard-action-button dashboard-action-button--compact dashboard-action-button--link"
                                href="{{ route('director.shares.activity.create', ['activity' => $activity->id]) }}"
                            >
                                <i data-lucide="share-2" aria-hidden="true"></i>
                                Ajouter à un partage
                            </a>
                        </div>
                    @endif

                    @can('manage', $activity)
                        <div class="dashboard-activity-card__quick-actions" role="group" aria-label="Actions pour {{ $activity->title }}">
                            @if ($activity->status === 'DRAFT')
                                <form
                                    method="POST"
                                    action="{{ $user->isSg() ? route('sg.activities.publish', ['direction' => $directionSelected, 'activity_id' => $activity->id]) : route('director.activities.publish', ['activity_id' => $activity->id]) }}"
                                >
                                    @csrf
                                    <button class="dashboard-action-button dashboard-action-button--compact" type="submit">
                                        <i data-lucide="send" aria-hidden="true"></i>
                                        Publier
                                    </button>
                                </form>
                            @endif
                            <details class="dashboard-activity-card__report">
                                <summary class="dashboard-action-button dashboard-action-button--compact dashboard-activity-card__report-trigger">
                                    <i data-lucide="calendar-clock" aria-hidden="true"></i>
                                    Reporter
                                </summary>
                                <section
                                    class="dashboard-activity-card__report-panel"
                                    aria-labelledby="activity-report-title-{{ $activity->id }}"
                                >
                                    <h4 id="activity-report-title-{{ $activity->id }}">Reporter l’activité</h4>

                                    <div class="dashboard-activity-card__current-schedule">
                                        <p>Horaire actuel</p>
                                        <dl>
                                            <div>
                                                <dt>Début</dt>
                                                <dd>{{ $currentStartLabel }}</dd>
                                            </div>
                                            <div>
                                                <dt>Fin</dt>
                                                <dd>{{ $currentEndLabel }}</dd>
                                            </div>
                                        </dl>
                                    </div>

                                    <fieldset
                                        class="dashboard-activity-card__report-fields"
                                        aria-describedby="activity-report-note-{{ $activity->id }}"
                                    >
                                        <legend>Nouvel horaire</legend>
                                        <div class="dashboard-activity-card__report-grid">
                                            <div class="form-field">
                                                <label for="report-start-date-{{ $activity->id }}">Nouvelle date de début</label>
                                                <input
                                                    class="form-control"
                                                    id="report-start-date-{{ $activity->id }}"
                                                    type="date"
                                                    value="{{ $activity->start_at?->format('Y-m-d') }}"
                                                >
                                            </div>
                                            <div class="form-field">
                                                <label for="report-end-date-{{ $activity->id }}">Nouvelle date de fin</label>
                                                <input
                                                    class="form-control"
                                                    id="report-end-date-{{ $activity->id }}"
                                                    type="date"
                                                    value="{{ $activity->end_at?->format('Y-m-d') }}"
                                                >
                                            </div>
                                            <div class="form-field">
                                                <label for="report-start-time-{{ $activity->id }}">Nouvelle heure de début</label>
                                                <input
                                                    class="form-control"
                                                    id="report-start-time-{{ $activity->id }}"
                                                    type="time"
                                                    value="{{ $activity->has_time ? $activity->start_at?->format('H:i') : '' }}"
                                                >
                                            </div>
                                            <div class="form-field">
                                                <label for="report-end-time-{{ $activity->id }}">Nouvelle heure de fin</label>
                                                <input
                                                    class="form-control"
                                                    id="report-end-time-{{ $activity->id }}"
                                                    type="time"
                                                    value="{{ $activity->has_time ? $activity->end_at?->format('H:i') : '' }}"
                                                >
                                            </div>
                                        </div>
                                        <p id="activity-report-note-{{ $activity->id }}">
                                            Ces champs sont modifiables pour préparer le report ; aucune modification n’est enregistrée.
                                        </p>
                                    </fieldset>
                                </section>
                            </details>

                            <a
                                class="dashboard-action-button dashboard-action-button--compact dashboard-action-button--link"
                                href="{{ $user->isSg() ? route('sg.activities.updateFormulaire', ['direction' => $directionSelected, 'activity_id' => $activity->id]) : route('director.activities.updateFormulaire', ['activity_id' => $activity->id]) }}"
                            >
                                    <i data-lucide="pencil" aria-hidden="true"></i>
                                    Modifier
                            </a>

                            <details class="dashboard-activity-card__more-actions">
                                <summary
                                    class="dashboard-activity-card__more-trigger"
                                    aria-label="Autres actions pour {{ $activity->title }}"
                                >
                                    <i data-lucide="more-horizontal" aria-hidden="true"></i>
                                </summary>
                                <div class="dashboard-activity-card__more-menu">
                                    <form
                                        method="POST"
                                        action="{{ $user->isSg() ? route('sg.activities.archive', ['direction' => $directionSelected, 'activity_id' => $activity->id]) : route('director.activities.archive', ['activity_id' => $activity->id]) }}"
                                    >
                                        @csrf
                                        @method('PATCH')
                                        <button class="dashboard-activity-card__menu-item" type="submit"><i data-lucide="archive" aria-hidden="true"></i> Archiver</button>
                                    </form>
                                    <form
                                        method="POST"
                                        action="{{ $user->isSg() ? route('sg.activities.delete', ['direction' => $directionSelected, 'activity_id' => $activity->id]) : route('director.activities.delete', ['activity_id' => $activity->id]) }}"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button class="dashboard-activity-card__menu-item dashboard-activity-card__menu-item--danger" type="submit"> <i data-lucide="trash-2" aria-hidden="true"></i> Supprimer</button>
                                    </form>
                                </div>
                            </details>
                        </div>
                    @endcan
                </header>

                <div class="dashboard-activity-card__content">
                    <div class="dashboard-activity-card__main">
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
            </article>
        @endforeach
    </div>

    @if ($activities->hasPages())
        <div class="app-pagination">
            {{ $activities->links() }}
        </div>
    @endif
@endif
