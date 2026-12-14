<x-layouts.app :title="$pageTitle" eyebrow="Activités partagées">
    @if (session('success'))
        <p class="status-message status-message--success" role="status">{{ session('success') }}</p>
    @endif

    @if ($share)
        @php
            $isExpired = $share->end_at === null || $share->end_at->isPast();
        @endphp
    @endif

    @if ($share)
        <section class="public-card public-card--wide" aria-labelledby="share-link-heading">
            <h2 id="share-link-heading">Lien actif</h2>
            <p>Le jeton n’est affiché qu’à votre demande. La rotation invalide immédiatement l’ancien lien.</p>
            @if ($share->status === 'ACTIVE' && ! $isExpired)
                <form method="POST" action="{{ route('director.shares.active-link', $share) }}" data-active-link-form>
                    @csrf
                    <button class="app-button app-button--primary" type="submit">Copier le lien actif</button>
                </form>
            @endif
            <p class="form-hint" data-share-link-status role="status"></p>
        </section>

        <section
            class="public-card public-card--wide"
            aria-labelledby="share-public-link-heading"
            data-share-link-panel
            @if (! $shareUrl) hidden @endif
        >
            <h2 id="share-public-link-heading">Lien à transmettre</h2>
            <p>La création d’un nouveau lien invalide immédiatement le précédent.</p>
            <div class="form-field">
                <label for="share-public-url">Lien public</label>
                <input class="form-control" id="share-public-url" type="url" readonly value="{{ $shareUrl ?? '' }}">
            </div>
            <button class="app-button app-button--primary" type="button" data-share-public-link hidden>
                Partager le lien
            </button>
            <button class="app-button app-button--secondary" type="button" data-copy-share-link>
                Copier le lien
            </button>
        </section>
    @endif

    @if ($share)
        @php
            $selectedActivityIds = collect(old('activities', $share->activities->pluck('id')->all()))
                ->map(static fn ($id): int => (int) $id)
                ->all();
        @endphp

        <section class="public-card public-card--wide">
            <p>
                État :
                <strong>
                    {{ $share->status === 'DISABLED' ? 'Désactivé' : ($isExpired ? 'Expiré' : 'Actif') }}
                </strong>
                · Expiration : {{ $share->end_at?->format('d/m/Y à H:i') ?? 'Non définie' }}
            </p>
            @if ($share->status === 'ACTIVE' && ! $isExpired)
                <form method="POST" action="{{ route('director.shares.status', $share) }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="DISABLED">
                    <button class="app-button app-button--secondary" type="submit">Désactiver le partage</button>
                </form>
            @endif

            @if ($share->status === 'ACTIVE' && ! $isExpired)
                <form method="POST" action="{{ route('director.shares.link', $share) }}">
                    @csrf
                    <button class="app-button app-button--secondary" type="submit">Générer un nouveau lien à partager</button>
                    <p>La création d’un nouveau lien invalide immédiatement le précédent. Le nouveau lien pourra ensuite être récupéré avec « Copier le lien actif ».</p>
                </form>
            @endif
        </section>
    @else
        @php
            $selectedActivityIds = collect(old('activities', []))
                ->map(static fn ($id): int => (int) $id)
                ->all();
        @endphp
    @endif

    <form
        class="public-card public-card--wide"
        method="POST"
        action="{{ $share ? route('director.shares.update', $share) : route('director.shares.store') }}"
    >
        @csrf
        @if ($share)
            @method('PUT')
        @endif

        <div class="form-field">
            <label for="share-title">Titre du partage</label>
            <input
                class="form-control"
                id="share-title"
                name="title"
                type="text"
                maxlength="200"
                required
                value="{{ old('title', $share?->title) }}"
            >
            @error('title')<p class="form-error" role="alert">{{ $message }}</p>@enderror
        </div>

        <div class="form-field">
            <label for="share-duration">Durée à compter de la création</label>
            <select class="form-control" id="share-duration" name="duration_hours" required>
                @foreach ([24 => '24 heures', 168 => '7 jours', 720 => '30 jours'] as $hours => $label)
                    <option
                        value="{{ $hours }}"
                        @selected((int) old('duration_hours', $share?->duration_hours ?? 24) === $hours)
                    >{{ $label }}</option>
                @endforeach
            </select>
            @error('duration_hours')<p class="form-error" role="alert">{{ $message }}</p>@enderror
        </div>

        @php
            $activityMonths = $activities
                ->filter(static fn ($activity): bool => $activity->start_at !== null)
                ->map(static fn ($activity): string => $activity->start_at->format('Y-m'))
                ->unique()
                ->sort()
                ->values();
        @endphp

        <section class="share-activity-selection" aria-labelledby="share-activities-heading">
            <div class="share-activity-selection__heading">
                <div>
                    <h2 id="share-activities-heading">Activités du partage</h2>
                    <p>La sélection est enregistrée maintenant. Les activités ajoutées ultérieurement ne seront pas incluses automatiquement.</p>
                </div>
                <strong data-selected-count aria-live="polite">{{ count($selectedActivityIds) }} sélectionnée(s)</strong>
            </div>

            <details class="share-activity-selector">
                <summary class="app-button app-button--secondary">Ajouter des activités ou modifier la sélection</summary>
                <div class="share-activity-selector__panel">
                    @if ($activities->isEmpty())
                        <p>Aucune activité publiée de votre direction n’est disponible.</p>
                    @else
                        <div class="share-activity-filters">
                            <div class="form-field">
                                <label for="activity-search">Rechercher par titre</label>
                                <input
                                    class="form-control"
                                    id="activity-search"
                                    type="search"
                                    placeholder="Saisir un titre"
                                    data-activity-search
                                >
                            </div>
                            <div class="form-field">
                                <label for="activity-month">Mois</label>
                                <select class="form-control" id="activity-month" data-activity-month>
                                    <option value="">Tous les mois</option>
                                    @foreach ($activityMonths as $month)
                                        <option value="{{ $month }}">
                                            {{ \Illuminate\Support\Carbon::createFromFormat('Y-m', $month)->locale('fr')->translatedFormat('F Y') }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-field">
                                <label for="activity-start-date">Du</label>
                                <input class="form-control" id="activity-start-date" type="date" data-activity-start>
                            </div>
                            <div class="form-field">
                                <label for="activity-end-date">Au</label>
                                <input class="form-control" id="activity-end-date" type="date" data-activity-end>
                            </div>
                        </div>

                        <div class="share-activity-selector__actions">
                            <span data-activity-results role="status">{{ $activities->count() }} activité(s)</span>
                            <div>
                                <button class="app-button app-button--secondary" type="button" data-select-matching>
                                    Sélectionner les résultats
                                </button>
                                <button class="app-button app-button--secondary" type="button" data-clear-matching>
                                    Désélectionner les résultats
                                </button>
                            </div>
                        </div>

                        <div class="share-activity-list" data-activity-list>
                            @foreach ($activities as $activity)
                                @php
                                    $activityDate = $activity->start_at?->format('Y-m-d');
                                    $activityMonth = $activity->start_at?->format('Y-m');
                                    $creatorName = $activity->creator
                                        ? trim($activity->creator->firstname.' '.$activity->creator->name)
                                        : 'Utilisateur indisponible';
                                @endphp
                                <label
                                    class="share-activity-option"
                                    for="share-activity-{{ $activity->id }}"
                                    data-activity-item
                                    data-title="{{ $activity->title }}"
                                    data-date="{{ $activityDate }}"
                                    data-month="{{ $activityMonth }}"
                                >
                                    <input
                                        id="share-activity-{{ $activity->id }}"
                                        name="activities[]"
                                        type="checkbox"
                                        value="{{ $activity->id }}"
                                        data-activity-checkbox
                                        @checked(in_array($activity->id, $selectedActivityIds, true))
                                    >
                                    <span>
                                        <strong>{{ $activity->title }}</strong>
                                        <span>{{ $activity->start_at?->format('d/m/Y') ?? 'Date non définie' }}</span>
                                        @if ($activity->category)
                                            <span>Catégorie : {{ $activity->category->name }}</span>
                                        @endif
                                        <span>Créée par {{ $creatorName }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        <p class="share-activity-list__empty" data-activity-empty hidden>Aucun résultat pour ces critères.</p>
                    @endif
                </div>
            </details>

            <div class="share-activity-selection__summary" aria-labelledby="share-selection-heading">
                <h3 id="share-selection-heading">Sélection à enregistrer</h3>
                <ul data-selected-list>
                    @foreach ($activities->whereIn('id', $selectedActivityIds) as $activity)
                        <li data-selected-item="{{ $activity->id }}">
                            {{ $activity->title }} · {{ $activity->start_at?->format('d/m/Y') ?? 'Date non définie' }}
                        </li>
                    @endforeach
                </ul>
                @if (count($selectedActivityIds) === 0)
                    <p data-selection-empty>Aucune activité sélectionnée.</p>
                @else
                    <p data-selection-empty hidden>Aucune activité sélectionnée.</p>
                @endif
            </div>
            @error('activities')<p class="form-error" role="alert">{{ $message }}</p>@enderror
            @error('activities.*')<p class="form-error" role="alert">{{ $message }}</p>@enderror
        </section>

        <div class="app-decision-actions">
            <button class="app-button app-button--primary" type="submit">
                {{ $share ? 'Enregistrer les modifications' : 'Créer le partage' }}
            </button>
            <a class="app-button app-button--secondary" href="{{ route('director.shares.index') }}">Annuler</a>
        </div>
    </form>

    @if ($share)
        <section class="public-card public-card--wide" aria-labelledby="share-visitors-heading">
            <h2 id="share-visitors-heading">Visiteurs identifiés</h2>
            @forelse ($share->visitors as $visitor)
                <article class="dashboard-activity-card">
                    <div class="dashboard-activity-card__content">
                        <strong>{{ $visitor->name }}</strong>
                        <p>{{ $visitor->email }}</p>
                        <p>Adresse confirmée le {{ $visitor->email_verified_at?->format('d/m/Y à H:i') }}</p>
                        @if ($visitor->revoked_at)
                            <p>Accès révoqué le {{ $visitor->revoked_at->format('d/m/Y à H:i') }}</p>
                        @endif
                    </div>
                    @if (! $visitor->revoked_at)
                        <form method="POST" action="{{ route('director.shares.visitors.revoke', [$share, $visitor]) }}">
                            @csrf
                            @method('DELETE')
                            <button class="app-button app-button--secondary" type="submit">Révoquer l’accès</button>
                        </form>
                    @endif
                </article>
            @empty
                <p>Aucun visiteur n’a encore confirmé son adresse e-mail.</p>
            @endforelse
        </section>

        <form method="POST" action="{{ route('director.shares.destroy', $share) }}">
            @csrf
            @method('DELETE')
            <button class="app-button app-button--secondary" type="submit">Supprimer le partage</button>
        </form>
    @endif

    @if ($share)
        @push('scripts')
            <script>
                const activeShareLinkForm = document.querySelector('[data-active-link-form]');
                const shareLinkPanel = document.querySelector('[data-share-link-panel]');
                const shareLinkInput = document.getElementById('share-public-url');
                const shareLinkStatus = document.querySelector('[data-share-link-status]');
                const nativeShareButton = document.querySelector('[data-share-public-link]');
                const copyShareButton = document.querySelector('[data-copy-share-link]');

                if (shareLinkInput.value) {
                    shareLinkPanel.hidden = false;
                }

                if (typeof navigator.share === 'function') {
                    nativeShareButton.hidden = false;
                    nativeShareButton.addEventListener('click', async () => {
                        try {
                            await navigator.share({
                                title: document.title,
                                url: shareLinkInput.value,
                            });
                            shareLinkStatus.textContent = 'Le partage du lien a été effectué.';
                        } catch (error) {
                            shareLinkStatus.textContent = error?.name === 'AbortError'
                                ? 'Le partage a été annulé.'
                                : 'Le partage a échoué. Vous pouvez copier le lien.';
                        }
                    });
                }

                copyShareButton?.addEventListener('click', async () => {
                    try {
                        if (! navigator.clipboard?.writeText) {
                            throw new Error('Clipboard API unavailable');
                        }

                        await navigator.clipboard.writeText(shareLinkInput.value);
                        shareLinkStatus.textContent = 'Lien copié.';
                    } catch {
                        shareLinkInput.focus();
                        shareLinkInput.select();
                        shareLinkStatus.textContent = 'La copie automatique a échoué. Le lien est sélectionné : copiez-le manuellement.';
                    }
                });

                activeShareLinkForm?.addEventListener('submit', async (event) => {
                    if (typeof fetch !== 'function') {
                        return;
                    }

                    event.preventDefault();
                    const button = activeShareLinkForm.querySelector('button[type="submit"]');
                    button.disabled = true;
                    shareLinkStatus.textContent = 'Récupération du lien actif…';

                    try {
                        const response = await fetch(activeShareLinkForm.action, {
                            method: 'POST',
                            credentials: 'same-origin',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': activeShareLinkForm.querySelector('input[name="_token"]').value,
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                        });
                        if (! response.ok) {
                            throw new Error('Unable to retrieve active share link');
                        }

                        const result = await response.json();
                        if (typeof result.url !== 'string') {
                            throw new Error('Invalid active share link response');
                        }

                        shareLinkInput.value = result.url;
                        shareLinkPanel.hidden = false;

                        try {
                            if (! navigator.clipboard?.writeText) {
                                throw new Error('Clipboard API unavailable');
                            }

                            await navigator.clipboard.writeText(result.url);
                            shareLinkStatus.textContent = 'Lien actif copié.';
                        } catch {
                            shareLinkInput.focus();
                            shareLinkInput.select();
                            shareLinkStatus.textContent = 'La copie automatique a échoué. Le lien est affiché et sélectionné : copiez-le manuellement.';
                        }
                    } catch {
                        shareLinkStatus.textContent = 'Le lien actif n’a pas pu être récupéré. Réessayez.';
                    } finally {
                        button.disabled = false;
                    }
                });
            </script>
        @endpush
    @endif

    @push('scripts')
        <script>
            const activitySelector = document.querySelector('.share-activity-selector');

            if (activitySelector?.querySelector('[data-activity-search]')) {
                const searchInput = activitySelector.querySelector('[data-activity-search]');
                const monthInput = activitySelector.querySelector('[data-activity-month]');
                const startInput = activitySelector.querySelector('[data-activity-start]');
                const endInput = activitySelector.querySelector('[data-activity-end]');
                const items = [...activitySelector.querySelectorAll('[data-activity-item]')];
                const resultCount = activitySelector.querySelector('[data-activity-results]');
                const emptyMessage = activitySelector.querySelector('[data-activity-empty]');
                const selectedCount = document.querySelector('[data-selected-count]');
                const selectedList = document.querySelector('[data-selected-list]');
                const selectionEmpty = document.querySelector('[data-selection-empty]');

                const normalizeText = (value) => value
                    .normalize('NFD')
                    .replace(/[\u0300-\u036f]/g, '')
                    .toLocaleLowerCase('fr');

                const visibleItems = () => items.filter((item) => ! item.hidden);

                const refreshSelectionSummary = () => {
                    const selected = items.filter((item) => item.querySelector('[data-activity-checkbox]').checked);
                    selectedCount.textContent = `${selected.length} activité(s) sélectionnée(s)`;
                    selectedList.replaceChildren();

                    for (const item of selected) {
                        const checkbox = item.querySelector('[data-activity-checkbox]');
                        const title = item.querySelector('strong').textContent.trim();
                        const date = item.dataset.date
                            ? new Date(`${item.dataset.date}T00:00:00`).toLocaleDateString('fr-FR')
                            : 'Date non définie';
                        const entry = document.createElement('li');
                        entry.textContent = `${title} · ${date}`;
                        entry.dataset.selectedItem = checkbox.value;
                        selectedList.append(entry);
                    }

                    selectionEmpty.hidden = selected.length > 0;
                };

                const filterActivities = () => {
                    const search = normalizeText(searchInput.value.trim());
                    let visibleCount = 0;

                    for (const item of items) {
                        const titleMatches = normalizeText(item.dataset.title).includes(search);
                        const monthMatches = ! monthInput.value || item.dataset.month === monthInput.value;
                        const date = item.dataset.date;
                        const startMatches = ! startInput.value || (date && date >= startInput.value);
                        const endMatches = ! endInput.value || (date && date <= endInput.value);
                        item.hidden = ! (titleMatches && monthMatches && startMatches && endMatches);
                        visibleCount += Number(! item.hidden);
                    }

                    resultCount.textContent = `${visibleCount} activité(s)`;
                    emptyMessage.hidden = visibleCount > 0;
                };

                searchInput.addEventListener('input', filterActivities);
                monthInput.addEventListener('change', filterActivities);
                startInput.addEventListener('change', filterActivities);
                endInput.addEventListener('change', filterActivities);
                activitySelector.querySelectorAll('[data-activity-checkbox]').forEach((checkbox) => {
                    checkbox.addEventListener('change', refreshSelectionSummary);
                });
                activitySelector.querySelector('[data-select-matching]')?.addEventListener('click', () => {
                    visibleItems().forEach((item) => {
                        item.querySelector('[data-activity-checkbox]').checked = true;
                    });
                    refreshSelectionSummary();
                });
                activitySelector.querySelector('[data-clear-matching]')?.addEventListener('click', () => {
                    visibleItems().forEach((item) => {
                        item.querySelector('[data-activity-checkbox]').checked = false;
                    });
                    refreshSelectionSummary();
                });

                refreshSelectionSummary();
            }
        </script>
    @endpush
</x-layouts.app>
