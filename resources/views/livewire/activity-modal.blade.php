<div>
    <div class="activity-modal-loading" wire:loading.flex role="status" aria-live="polite">
        <span class="activity-modal-loading__message">Chargement des détails…</span>
    </div>

    <div
        class="activity-modal__backdrop"
        x-data
        x-cloak
        x-show="$wire.isOpen"
        x-trap.inert.noscroll="$wire.isOpen"
        x-on:keydown.escape.window="$wire.isOpen && $wire.close()"
        x-on:click.self="$wire.close()"
    >
        <section
            class="activity-modal__panel"
            role="dialog"
            aria-modal="true"
            aria-labelledby="activity-modal-title"
            tabindex="-1"
        >
            <header class="activity-modal__header">
                <h2 id="activity-modal-title">
                    {{ $activity?->title ?? 'Détails de l’activité' }}
                </h2>
                <button
                    class="app-button app-button--secondary activity-modal__close"
                    type="button"
                    wire:click="close"
                >
                    Fermer
                </button>
            </header>

            @if ($errorMessage)
                <p class="activity-modal__error" role="alert">{{ $errorMessage }}</p>
            @elseif ($activity)
                <div class="activity-modal__content">
                    @if ($activity->description)
                        <section class="activity-modal__section">
                            <h3>Description</h3>
                            <p class="activity-modal__description">{{ $activity->description }}</p>
                        </section>
                    @endif

                    <dl class="activity-modal__details">
                        @if ($activity->category)
                            <div>
                                <dt>Catégorie</dt>
                                <dd>{{ $activity->category->name }}</dd>
                            </div>
                        @endif

                        @if ($activity->start_at)
                            <div>
                                <dt>Date de début</dt>
                                <dd>{{ $activity->start_at->format($activity->has_time ? 'd/m/Y à H:i' : 'd/m/Y') }}</dd>
                            </div>
                        @endif

                        @if ($activity->end_at)
                            <div>
                                <dt>Date de fin</dt>
                                <dd>{{ $activity->end_at->format($activity->has_time ? 'd/m/Y à H:i' : 'd/m/Y') }}</dd>
                            </div>
                        @endif

                        @if ($activity->location)
                            <div>
                                <dt>Lieu</dt>
                                <dd>{{ $activity->location }}</dd>
                            </div>
                        @endif

                        @if ($activity->priority)
                            @php
                                $priorityLabel = match ($activity->priority) {
                                    'HIGH' => 'Élevée',
                                    'LOW' => 'Faible',
                                    default => 'Normale',
                                };
                            @endphp
                            <div>
                                <dt>Priorité</dt>
                                <dd>{{ $priorityLabel }}</dd>
                            </div>
                        @endif
                    </dl>

                    <section class="activity-modal__section">
                        <h3>Responsables</h3>
                        @if ($activity->people->isNotEmpty())
                            <ul class="activity-modal__people">
                                @foreach ($activity->people as $person)
                                    <li>
                                        <span>{{ $person->full_name }}</span>
                                        <span>
                                            {{ $person->person_type === 'DEPARTMENT' ? 'Service' : 'Personne' }}
                                        </span>
                                        @if ($person->participation_role)
                                            <span>{{ $person->participation_role }}</span>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <p>Aucun responsable renseigné.</p>
                        @endif
                    </section>
                </div>

                <footer class="activity-modal__actions">
                    @can('update', $activity)
                        <a
                            class="app-button app-button--primary"
                            href="{{ route('director.activities.updateFormulaire', ['activity_id' => $activity->id]) }}"
                        >
                            Modifier
                        </a>
                    @endcan
                </footer>
            @endif
        </section>
    </div>
</div>
