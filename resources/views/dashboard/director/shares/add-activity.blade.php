<x-layouts.app :title="$pageTitle" eyebrow="Activités partagées">
    <section class="public-card public-card--wide" aria-labelledby="share-activity-heading">
        <h2 id="share-activity-heading">Ajouter une activité à un partage</h2>
        <article class="share-activity-option">
            <div>
                <strong>{{ $activity->title }}</strong>
                <span>{{ $activity->start_at?->format('d/m/Y') ?? 'Date non définie' }}</span>
                @if ($activity->category)
                    <span>Catégorie : {{ $activity->category->name }}</span>
                @endif
                @if ($activity->creator)
                    <span>Créée par {{ $activity->creator->firstname }} {{ $activity->creator->name }}</span>
                @endif
            </div>
        </article>
    </section>

    <form
        class="public-card public-card--wide share-add-activity-form"
        method="POST"
        action="{{ route('director.shares.activity.store', ['activity' => $activity->id]) }}"
    >
        @csrf

        <div class="form-field">
            <label for="share-target">Où ajouter cette activité ?</label>
            <select class="form-control" id="share-target" name="target" required>
                <option value="new" @selected(old('target', 'new') === 'new')>Créer un nouveau partage</option>
                @if ($shares->isNotEmpty())
                    <option value="existing" @selected(old('target') === 'existing')>Choisir un partage existant</option>
                @endif
            </select>
            @error('target')<p class="form-error" role="alert">{{ $message }}</p>@enderror
        </div>

        @if ($shares->isNotEmpty())
            <div data-existing-share-fields>
                <div class="form-field">
                    <label for="share-existing">Partage actif</label>
                    <select class="form-control" id="share-existing" name="share_id">
                        <option value="">Choisir un partage</option>
                        @foreach ($shares as $share)
                            <option value="{{ $share->id }}" @selected((string) old('share_id') === (string) $share->id)>
                                {{ $share->title }} · expiration {{ $share->end_at?->format('d/m/Y à H:i') }}
                            </option>
                        @endforeach
                    </select>
                    @error('share_id')<p class="form-error" role="alert">{{ $message }}</p>@enderror
                </div>
            </div>
        @else
            <p>Aucun conteneur actif n’existe encore. Vous pouvez en créer un ci-dessous.</p>
        @endif

        <div data-new-share-fields>
            <div class="form-field">
                <label for="share-new-title">Titre du nouveau partage</label>
                <input
                    class="form-control"
                    id="share-new-title"
                    name="title"
                    type="text"
                    maxlength="200"
                    value="{{ old('title') }}"
                >
                @error('title')<p class="form-error" role="alert">{{ $message }}</p>@enderror
            </div>

            <div class="form-field">
                <label for="share-new-duration">Durée du nouveau partage</label>
                <select class="form-control" id="share-new-duration" name="duration_hours">
                    @foreach ([24 => '24 heures', 168 => '7 jours', 720 => '30 jours'] as $hours => $label)
                        <option value="{{ $hours }}" @selected((int) old('duration_hours', 24) === $hours)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
                @error('duration_hours')<p class="form-error" role="alert">{{ $message }}</p>@enderror
            </div>
        </div>

        <p class="form-hint">
            Seules les activités publiées de votre direction peuvent être ajoutées. Les activités futures ne seront pas ajoutées automatiquement.
        </p>

        <div class="app-decision-actions">
            <button class="app-button app-button--primary" type="submit">Ajouter l’activité</button>
            <a class="app-button app-button--secondary" href="{{ route('director.activities.index') }}">Annuler</a>
        </div>
    </form>

    @push('scripts')
        <script>
            const targetSelect = document.getElementById('share-target');
            const existingShareFields = document.querySelector('[data-existing-share-fields]');
            const newShareFields = document.querySelector('[data-new-share-fields]');

            if (targetSelect && existingShareFields && newShareFields) {
                const updateTargetFields = () => {
                    const isExisting = targetSelect.value === 'existing';
                    existingShareFields.hidden = ! isExisting;
                    newShareFields.hidden = isExisting;
                    existingShareFields.querySelector('select').required = isExisting;
                    newShareFields.querySelector('input').required = ! isExisting;
                    newShareFields.querySelector('select').required = ! isExisting;
                };

                targetSelect.addEventListener('change', updateTargetFields);
                updateTargetFields();
            }
        </script>
    @endpush
</x-layouts.app>
