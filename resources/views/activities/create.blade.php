@php
    $isEditing = $activity instanceof \App\Models\Activity;
    $oldResponsibles = old('responsibles', []);
    $oldResponsibles = is_array($oldResponsibles) ? $oldResponsibles : [];
    $nextResponsibleIndex = 0;
    $hasOldResponsibles = false;

    foreach ($oldResponsibles as $responsibleIndex => $responsible) {
        if (is_numeric($responsibleIndex)) {
            $nextResponsibleIndex = max($nextResponsibleIndex, (int) $responsibleIndex + 1);
        }

        if (is_numeric($responsibleIndex) && is_array($responsible)) {
            $hasOldResponsibles = true;
        }
    }

    $oldLinks = old('links', []);
    $oldLinks = is_array($oldLinks) ? $oldLinks : [];
    $nextLinkIndex = 0;
    $hasOldLinks = false;

    foreach ($oldLinks as $linkIndex => $link) {
        if (is_numeric($linkIndex)) {
            $nextLinkIndex = max($nextLinkIndex, (int) $linkIndex + 1);
        }

        if (is_numeric($linkIndex) && is_array($link)) {
            $hasOldLinks = true;
        }
    }

    $isPublished = $isEditing && $activity->status === 'PUBLISHED';
    $hasTime = (string) old('has_time', $isEditing && ! $activity->has_time ? '0' : '1') === '1';
    $selectedCategoryId = old('category_id', $activity?->category_id);
    $selectedPriority = old('priority', $activity?->priority ?? 'NORMAL');
    $selectedStartDate = old('start_date', $activity?->start_at?->format('Y-m-d'));
    $selectedEndDate = old('end_date', $activity?->end_at?->format('Y-m-d'));
    $selectedStartTime = old('start_time', $activity?->start_at?->format('H:i'));
    $selectedEndTime = old('end_time', $activity?->end_at?->format('H:i'));
    $categoriesForSelect = collect($categories ?? [])
        ->filter(fn ($category) => (bool) data_get($category, 'is_active', false)
            && (data_get($category, 'direction_id') === null
                || (int) data_get($category, 'direction_id') === (int) $direction->id))
        ->values();
    $selectedCategoryIsAvailable = $selectedCategoryId === null
        || $selectedCategoryId === ''
        || $categoriesForSelect->contains(
            fn ($category) => (int) $category->id === (int) $selectedCategoryId,
        );
    $formAction = $isEditing
        ? ($user->isSg()
            ? route('sg.activities.update', ['direction' => $direction, 'activity_id' => $activity->id])
            : route('director.activities.update', ['activity_id' => $activity->id]))
        : ($user->isSg()
            ? route('sg.activities.store', $direction)
            : route('director.activities.store'));
@endphp

<x-layouts.app
    :title="$isEditing ? 'Modification d’une activité' : 'Nouvelle activité'"
    :description="$isEditing ? 'Modification d’une activité' : 'Création d’une activité'"
>
    <section class="activity-create" aria-label="{{ $isEditing ? 'Modification d’une activité' : 'Création d’une activité' }}">
        <header class="activity-create__heading">
            <div>
                <p class="activity-create__eyebrow">Planification</p>
                <h2 class="activity-create__title">{{ $isEditing ? 'Modifier une activité' : 'Créer une activité' }}</h2>
                @if ($isEditing)
                    <p class="activity-create__intro">
                        Modifiez les informations principales de cette activité. Les responsables et les ressources ne sont pas modifiables depuis ce formulaire.
                    </p>
                @else
                    <p class="activity-create__intro">
                        Renseignez les informations principales, puis ajoutez si besoin des responsables et des ressources.
                        L'activité sera enregistrée comme brouillon.
                    </p>
                @endif
            </div>
            <div class="activity-create__context" aria-label="Direction concernée">
                <span class="activity-create__context-label">Direction concernée</span>
                <strong>{{ $direction->name }}</strong>
                <span class="activity-create__context-note">Cette activité restera rattachée à cette direction.</span>
            </div>
        </header>

        @if ($errors->any())
            <div class="activity-create__error-summary" role="alert" aria-labelledby="activity-errors-title">
                <div class="activity-create__error-icon" aria-hidden="true">!</div>
                <div>
                    <p id="activity-errors-title">Certaines informations nécessitent votre attention.</p>
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        <form
            method="POST"
            enctype="multipart/form-data"
            class="app-form app-form-card activity-form"
            action="{{ $formAction }}"
            data-published="{{ $isPublished ? 'true' : 'false' }}"
        >
            @csrf
            @if ($isEditing)
                @method('PUT')
            @endif

            <nav class="activity-form__navigation" role="tablist" aria-label="{{ $isEditing ? 'Modification de l’activité' : 'Étapes de création' }}">
                <button
                    class="activity-form__tab"
                    id="activity-tab-general"
                    type="button"
                    role="tab"
                    aria-selected="true"
                    aria-controls="activity-panel-general"
                    data-activity-tab="general"
                >
                    <span class="activity-form__tab-number">1</span>
                    <span class="activity-form__tab-copy">
                        <strong>Informations générales</strong>
                        <small>Activité et planning</small>
                    </span>
                </button>
                <button
                    class="activity-form__tab"
                    id="activity-tab-responsibles"
                    type="button"
                    role="tab"
                    aria-selected="false"
                    aria-controls="activity-panel-responsibles"
                    tabindex="-1"
                    data-activity-tab="responsibles"
                >
                    <span class="activity-form__tab-number">2</span>
                    <span class="activity-form__tab-copy">
                        <strong>Responsables</strong>
                        <small>Personnes et services</small>
                    </span>
                </button>
                <button
                    class="activity-form__tab"
                    id="activity-tab-resources"
                    type="button"
                    role="tab"
                    aria-selected="false"
                    aria-controls="activity-panel-resources"
                    tabindex="-1"
                    data-activity-tab="resources"
                >
                    <span class="activity-form__tab-number">3</span>
                    <span class="activity-form__tab-copy">
                        <strong>Documents et liens</strong>
                        <small>Ressources utiles</small>
                    </span>
                </button>
            </nav>

            <div class="activity-form__progress" aria-hidden="true">
                <span data-activity-progress></span>
            </div>

            <div
                class="activity-form__panel"
                id="activity-panel-general"
                role="tabpanel"
                aria-labelledby="activity-tab-general"
                tabindex="0"
                data-activity-panel="general"
            >
                <section class="activity-form__section" aria-labelledby="activity-general-title">
                    <div class="activity-form__section-heading">
                        <div>
                            <p class="activity-form__section-kicker">{{ $isEditing ? 'Modification' : 'Étape 1 sur 3' }}</p>
                            <h2 id="activity-general-title">Informations de l'activité</h2>
                            <p>Les champs marqués d'un astérisque sont obligatoires.</p>
                        </div>
                    </div>

                    <div class="app-form-grid">
                        <div class="form-field--full">
                            <x-form.field name="title" label="Titre de l'activité" :required="true">
                                <input
                                    class="form-control"
                                    maxlength="200"
                                    type="text"
                                    id="title"
                                    name="title"
                                    value="{{ old('title', $activity?->title) }}"
                                    autocomplete="off"
                                    required
                                    aria-required="true"
                                    @if ($errors->has('title')) aria-invalid="true" aria-describedby="title-error" @endif
                                >
                            </x-form.field>
                        </div>

                        <div class="form-field--full">
                            <x-form.field name="description" label="Description">
                                <textarea
                                    class="form-control"
                                    id="description"
                                    name="description"
                                    rows="4"
                                    placeholder="Précisez le contexte ou les informations utiles à la compréhension de l'activité."
                                    @if ($errors->has('description')) aria-invalid="true" aria-describedby="description-error" @endif
                                >{{ old('description', $activity?->description) }}</textarea>
                            </x-form.field>
                        </div>

                        <x-form.field name="category_id" label="Catégorie">
                            <div class="activity-form__category-control">
                                <span class="activity-form__category-indicator" data-category-indicator aria-hidden="true"></span>
                                @if ($isEditing && ! $selectedCategoryIsAvailable)
                                    <p class="form-control">
                                        {{ $activity->category?->name ?? 'Catégorie indisponible' }}
                                        <span class="activity-form__field-hint">(non modifiable)</span>
                                    </p>
                                @else
                                    <select
                                        class="form-control"
                                        id="category_id"
                                        name="category_id"
                                        data-category-select
                                        @if ($errors->has('category_id')) aria-invalid="true" aria-describedby="category_id-error" @endif
                                    >
                                        <option value="" data-color="#cbd5df" @selected($selectedCategoryId === null || $selectedCategoryId === '')>
                                            Aucune catégorie
                                        </option>
                                        @foreach ($categoriesForSelect as $category)
                                            <option
                                                value="{{ $category->id }}"
                                                data-color="{{ $category->color }}"
                                                @selected((string) $selectedCategoryId === (string) $category->id)
                                            >
                                                {{ $category->name }}{{ $category->is_system ? ' — Catégorie système' : '' }}
                                            </option>
                                        @endforeach
                                    </select>
                                @endif
                            </div>
                            @if ($categoriesForSelect->isEmpty())
                                <p class="activity-form__field-hint">Aucune catégorie n'est disponible pour cette direction.</p>
                            @else
                                <p class="activity-form__field-hint">La catégorie est facultative. Les catégories système sont identifiées dans la liste.</p>
                            @endif
                        </x-form.field>

                        <x-form.field name="location" label="Lieu">
                            <input
                                class="form-control"
                                type="text"
                                id="location"
                                name="location"
                                value="{{ old('location', $activity?->location) }}"
                                maxlength="255"
                                autocomplete="off"
                                placeholder="Ex. : salle de réunion, site ou adresse"
                                @if ($errors->has('location')) aria-invalid="true" aria-describedby="location-error" @endif
                            >
                        </x-form.field>
                    </div>
                </section>

                <section class="activity-form__section" aria-labelledby="activity-schedule-title">
                    <div class="activity-form__section-heading">
                        <div>
                            <p class="activity-form__section-kicker">Planning</p>
                            <h2 id="activity-schedule-title">Dates et horaires</h2>
                            <p>{{ $isPublished ? 'Une date de début est obligatoire pour une activité publiée. Vous pouvez définir une période sur plusieurs jours.' : 'Les dates sont facultatives. Vous pouvez définir une période sur plusieurs jours.' }}</p>
                        </div>
                        @unless ($isPublished)
                            <span class="activity-form__optional">Facultatif</span>
                        @endunless
                    </div>

                    <div class="app-form-grid">
                        <x-form.field name="start_date" label="Date de début" :required="$isPublished">
                            <input
                                class="form-control"
                                type="date"
                                id="start_date"
                                name="start_date"
                                value="{{ $selectedStartDate }}"
                                @required($isPublished)
                                @if ($errors->has('start_date')) aria-invalid="true" aria-describedby="start_date-error" @endif
                            >
                        </x-form.field>

                        <x-form.field name="end_date" label="Date de fin">
                            <input
                                class="form-control"
                                type="date"
                                id="end_date"
                                name="end_date"
                                value="{{ $selectedEndDate }}"
                                @if ($isPublished && $selectedStartDate) min="{{ $selectedStartDate }}" @endif
                                @if ($errors->has('end_date')) aria-invalid="true" aria-describedby="end_date-error" @endif
                            >
                        </x-form.field>

                        <div class="activity-form__time-toggle">
                            <input type="hidden" name="has_time" value="0">
                            <input
                                type="checkbox"
                                id="has_time"
                                name="has_time"
                                value="1"
                                @checked($hasTime)
                                aria-controls="activity-time-fields"
                            >
                            <div>
                                <label for="has_time">Définir des horaires précis</label>
                                <p>Activez cette option uniquement si les heures sont confirmées.</p>
                            </div>
                        </div>

                        <div
                            class="app-form-grid activity-form__time-fields"
                            id="activity-time-fields"
                            data-time-fields
                            @if (! $hasTime) hidden @endif
                        >
                            <x-form.field name="start_time" label="Heure de début">
                                <input
                                    class="form-control"
                                    type="time"
                                    id="start_time"
                                    name="start_time"
                                    value="{{ $selectedStartTime }}"
                                    @disabled(! $hasTime)
                                    @required($hasTime)
                                    @if ($errors->has('start_time')) aria-invalid="true" aria-describedby="start_time-error" @endif
                                >
                            </x-form.field>

                            <x-form.field name="end_time" label="Heure de fin">
                                <input
                                    class="form-control"
                                    type="time"
                                    id="end_time"
                                    name="end_time"
                                    value="{{ $selectedEndTime }}"
                                    @disabled(! $hasTime)
                                    @required($hasTime)
                                    @if ($errors->has('end_time')) aria-invalid="true" aria-describedby="end_time-error" @endif
                                >
                            </x-form.field>
                        </div>
                    </div>
                </section>

                <section class="activity-form__section" aria-labelledby="activity-priority-title">
                    <div class="activity-form__section-heading">
                        <div>
                            <p class="activity-form__section-kicker">Organisation</p>
                            <h2 id="activity-priority-title">Priorité</h2>
                            <p>Choisissez le niveau de priorité de cette activité.</p>
                        </div>
                    </div>

                    <fieldset class="activity-form__priority" aria-describedby="priority-help">
                        <legend class="activity-form__visually-hidden">Niveau de priorité</legend>
                        <label class="activity-form__priority-option @if ($selectedPriority === 'LOW') is-selected @endif">
                            <input
                                type="radio"
                                name="priority"
                                value="LOW"
                                @checked($selectedPriority === 'LOW')
                                required
                                @if ($errors->has('priority')) aria-invalid="true" aria-describedby="priority-help priority-error" @else aria-describedby="priority-help" @endif
                            >
                            <span class="activity-form__priority-mark" aria-hidden="true"></span>
                            <span><strong>Basse</strong><small>Peut être planifiée ultérieurement</small></span>
                        </label>
                        <label class="activity-form__priority-option @if ($selectedPriority === 'NORMAL') is-selected @endif">
                            <input
                                type="radio"
                                name="priority"
                                value="NORMAL"
                                @checked($selectedPriority === 'NORMAL')
                                required
                                @if ($errors->has('priority')) aria-invalid="true" aria-describedby="priority-help priority-error" @else aria-describedby="priority-help" @endif
                            >
                            <span class="activity-form__priority-mark" aria-hidden="true"></span>
                            <span><strong>Normale</strong><small>Priorité habituelle</small></span>
                        </label>
                        <label class="activity-form__priority-option @if ($selectedPriority === 'HIGH') is-selected @endif">
                            <input
                                type="radio"
                                name="priority"
                                value="HIGH"
                                @checked($selectedPriority === 'HIGH')
                                required
                                @if ($errors->has('priority')) aria-invalid="true" aria-describedby="priority-help priority-error" @else aria-describedby="priority-help" @endif
                            >
                            <span class="activity-form__priority-mark" aria-hidden="true"></span>
                            <span><strong>Haute</strong><small>À traiter en priorité</small></span>
                        </label>
                    </fieldset>
                    <p class="activity-form__field-hint" id="priority-help">La priorité peut être modifiée ultérieurement.</p>
                    @error('priority')
                        <p class="form-error" id="priority-error" role="alert">{{ $message }}</p>
                    @enderror
                </section>
            </div>

            <section
                class="activity-form__section activity-form__panel"
                id="activity-panel-responsibles"
                role="tabpanel"
                aria-labelledby="activity-tab-responsibles"
                tabindex="0"
                data-activity-panel="responsibles"
                hidden
            >
                <div class="activity-form__section-heading activity-form__section-heading--actions">
                    <div>
                        <p class="activity-form__section-kicker">Étape 2 sur 3</p>
                        <h2 id="activity-responsibles-title">Responsables</h2>
                        <p>{{ $isEditing ? 'Responsables associés à cette activité.' : 'Ajoutez les personnes ou les services explicitement désignés pour cette activité.' }}</p>
                    </div>
                    @unless ($isEditing)
                        <button class="app-button app-button--secondary" type="button" data-add-responsible>
                            <span aria-hidden="true">+</span> Ajouter un responsable
                        </button>
                    @endunless
                </div>

                @if ($isEditing)
                    @forelse ($activity->people as $person)
                        <div class="activity-responsible-card">
                            <h3>{{ $person->full_name }}</h3>
                            <p>{{ $person->person_type === 'DEPARTMENT' ? 'Département / Service' : 'Personne' }}</p>
                            @if ($person->email)
                                <p>{{ $person->email }}</p>
                            @endif
                        </div>
                    @empty
                        <p class="activity-form__empty">Aucun responsable associé à cette activité.</p>
                    @endforelse
                @else
                    <p class="activity-form__empty" data-responsibles-empty @if ($hasOldResponsibles) hidden @endif>
                        <strong>Aucun responsable ajouté</strong>
                        <span>Cette étape est facultative. Vous pourrez ajouter un responsable à tout moment.</span>
                    </p>

                    <div
                        class="activity-form__responsibles"
                        id="activity-responsibles"
                        data-next-index="{{ $nextResponsibleIndex }}"
                    >
                        @foreach ($oldResponsibles as $index => $responsible)
                            @if (is_numeric($index) && is_array($responsible))
                                @php
                                    $index = (int) $index;
                                    $responsibleType = ($responsible['type'] ?? 'PERSON') === 'DEPARTMENT'
                                        ? 'DEPARTMENT'
                                        : 'PERSON';
                                    $responsibleNameLabel = $responsibleType === 'DEPARTMENT'
                                        ? 'Nom du département ou service'
                                        : 'Nom complet';
                                @endphp
                                <fieldset class="activity-responsible-card" data-responsible-item>
                                    <legend class="activity-responsible-card__legend">Responsable {{ $index + 1 }}</legend>
                                    <div class="activity-responsible-card__header">
                                        <h3 data-responsible-title>Responsable {{ $index + 1 }}</h3>
                                        <button
                                            class="app-button app-button--secondary activity-responsible-card__remove"
                                            type="button"
                                            data-remove-responsible
                                            aria-label="Supprimer le responsable {{ $index + 1 }}"
                                        >
                                            Supprimer
                                        </button>
                                    </div>
                                    <div class="app-form-grid">
                                        <div class="form-field">
                                            <label for="responsible-{{ $index }}-type">Type de responsable</label>
                                            <select
                                                class="form-control"
                                                id="responsible-{{ $index }}-type"
                                                name="responsibles[{{ $index }}][type]"
                                                data-responsible-type
                                                required
                                            >
                                                <option value="PERSON" @selected($responsibleType === 'PERSON')>Personne</option>
                                                <option value="DEPARTMENT" @selected($responsibleType === 'DEPARTMENT')>Département / Service</option>
                                            </select>
                                        </div>
                                        <div class="form-field">
                                            <label for="responsible-{{ $index }}-name" data-responsible-name-label>{{ $responsibleNameLabel }}</label>
                                            <input
                                                class="form-control"
                                                type="text"
                                                id="responsible-{{ $index }}-name"
                                                name="responsibles[{{ $index }}][name]"
                                                value="{{ $responsible['name'] ?? '' }}"
                                                maxlength="200"
                                                data-responsible-name
                                                required
                                                @if ($errors->has("responsibles.$index.name")) aria-invalid="true" aria-describedby="responsible-{{ $index }}-name-error" @endif
                                            >
                                            @error("responsibles.$index.name")
                                                <p class="form-error" id="responsible-{{ $index }}-name-error" role="alert">{{ $message }}</p>
                                            @enderror
                                        </div>
                                        <div class="form-field form-field--full">
                                            <label for="responsible-{{ $index }}-email">E-mail <span class="activity-form__optional-label">(facultatif)</span></label>
                                            <input
                                                class="form-control"
                                                type="email"
                                                id="responsible-{{ $index }}-email"
                                                name="responsibles[{{ $index }}][email]"
                                                value="{{ $responsible['email'] ?? '' }}"
                                                maxlength="191"
                                                autocomplete="email"
                                                @if ($errors->has("responsibles.$index.email")) aria-invalid="true" aria-describedby="responsible-{{ $index }}-email-error" @endif
                                            >
                                            @error("responsibles.$index.email")
                                                <p class="form-error" id="responsible-{{ $index }}-email-error" role="alert">{{ $message }}</p>
                                            @enderror
                                        </div>
                                    </div>
                                </fieldset>
                            @endif
                        @endforeach
                    </div>
                @endif
            </section>

            <section
                class="activity-form__section activity-form__panel"
                id="activity-panel-resources"
                role="tabpanel"
                aria-labelledby="activity-tab-resources"
                tabindex="0"
                data-activity-panel="resources"
                hidden
            >
                <div class="activity-form__section-heading">
                    <div>
                        <p class="activity-form__section-kicker">Étape 3 sur 3</p>
                        <h2 id="activity-resources-title">Documents et liens</h2>
                        <p>{{ $isEditing ? 'Ressources associées à cette activité.' : 'Ajoutez les fichiers et les ressources externes utiles à l’activité.' }}</p>
                    </div>
                    <span class="activity-form__optional">{{ $isEditing ? 'Lecture seule' : 'Facultatif' }}</span>
                </div>

                @if ($isEditing)
                    <div class="activity-form__resource-group">
                        <div class="activity-form__resource-heading">
                            <h3>Pièces jointes</h3>
                        </div>
                        @forelse ($activity->attachments->filter(fn ($attachment) => $attachment->isFile()) as $attachment)
                            <p>{{ $attachment->title }}</p>
                        @empty
                            <p class="activity-form__empty">Aucune pièce jointe associée à cette activité.</p>
                        @endforelse
                    </div>

                    <div class="activity-form__resource-group">
                        <div class="activity-form__resource-heading">
                            <h3>Liens utiles</h3>
                        </div>
                        @forelse ($activity->attachments->filter(fn ($attachment) => $attachment->isLink()) as $attachment)
                            <p>
                                <a href="{{ $attachment->url }}" target="_blank" rel="noopener noreferrer">
                                    {{ $attachment->title }}
                                </a>
                            </p>
                        @empty
                            <p class="activity-form__empty">Aucun lien associé à cette activité.</p>
                        @endforelse
                    </div>
                @else
                    <div class="activity-form__resource-group">
                    <div class="activity-form__resource-heading">
                        <div>
                            <h3>Pièces jointes</h3>
                            <p>20 Mo maximum par fichier et 100 Mo au total.</p>
                        </div>
                    </div>
                    <label class="activity-form__upload" for="activity-files">
                        <span class="activity-form__upload-icon" aria-hidden="true">↑</span>
                        <span class="activity-form__upload-copy">
                            <strong>Sélectionner des fichiers</strong>
                            <span>ou utilisez le bouton ci-dessous pour parcourir vos documents</span>
                        </span>
                        <input
                            class="activity-form__file-input"
                            id="activity-files"
                            name="attachments[]"
                            type="file"
                            accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.webp"
                            multiple
                            data-activity-files
                            aria-describedby="activity-file-help activity-file-feedback"
                        >
                    </label>
                    <p class="activity-form__hint" id="activity-file-help">
                        Formats acceptés : PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX, JPG, JPEG, PNG et WEBP.
                    </p>
                    <p
                        class="activity-form__file-feedback"
                        id="activity-file-feedback"
                        data-file-feedback
                        role="status"
                        aria-live="polite"
                    ></p>
                    <ul class="activity-form__file-list" data-file-list aria-label="Fichiers sélectionnés">
                        <li class="activity-form__file-empty" data-file-empty>Aucun fichier sélectionné.</li>
                    </ul>
                    <p class="activity-form__file-total">Volume total sélectionné <strong data-file-total>0 octet</strong></p>
                </div>

                    <div class="activity-form__resource-group">
                    <div class="activity-form__section-heading activity-form__section-heading--actions activity-form__resource-heading">
                        <div>
                            <h3>Liens utiles</h3>
                            <p>Référencez des ressources ou services externes liés à l'activité.</p>
                        </div>
                        <button class="app-button app-button--secondary" type="button" data-add-link>
                            <span aria-hidden="true">+</span> Ajouter un lien
                        </button>
                    </div>

                    <p class="activity-form__empty" data-links-empty @if ($hasOldLinks) hidden @endif>
                        <strong>Aucun lien ajouté</strong>
                        <span>Vous pourrez ajouter un lien de visioconférence ou une autre ressource externe.</span>
                    </p>
                    <div
                        class="activity-form__links"
                        id="activity-links"
                        data-next-index="{{ $nextLinkIndex }}"
                    >
                        @foreach ($oldLinks as $index => $link)
                            @if (is_numeric($index) && is_array($link))
                                <fieldset class="activity-link-card" data-link-item>
                                    <legend class="activity-responsible-card__legend">Lien {{ (int) $index + 1 }}</legend>
                                    <div class="activity-responsible-card__header">
                                        <h3 data-link-title>Ressource {{ (int) $index + 1 }}</h3>
                                        <button
                                            class="app-button app-button--secondary activity-responsible-card__remove"
                                            type="button"
                                            data-remove-link
                                            aria-label="Supprimer le lien {{ (int) $index + 1 }}"
                                        >
                                            Supprimer
                                        </button>
                                    </div>
                                    <div class="app-form-grid">
                                        <div class="form-field">
                                            <label for="activity-link-{{ $index }}-title">Titre du lien <span class="form-required" aria-hidden="true">*</span></label>
                                            <input
                                                class="form-control"
                                                id="activity-link-{{ $index }}-title"
                                                name="links[{{ $index }}][title]"
                                                type="text"
                                                value="{{ $link['title'] ?? '' }}"
                                                maxlength="200"
                                                required
                                                @if ($errors->has("links.$index.title")) aria-invalid="true" aria-describedby="activity-link-{{ $index }}-title-error" @endif
                                            >
                                            @error("links.$index.title")
                                                <p class="form-error" id="activity-link-{{ $index }}-title-error" role="alert">{{ $message }}</p>
                                            @enderror
                                        </div>
                                        <div class="form-field">
                                            <label for="activity-link-{{ $index }}-url">URL <span class="form-required" aria-hidden="true">*</span></label>
                                            <input
                                                class="form-control"
                                                id="activity-link-{{ $index }}-url"
                                                name="links[{{ $index }}][url]"
                                                type="url"
                                                value="{{ $link['url'] ?? '' }}"
                                                maxlength="2048"
                                                placeholder="https://"
                                                required
                                                @if ($errors->has("links.$index.url")) aria-invalid="true" aria-describedby="activity-link-{{ $index }}-url-error" @endif
                                            >
                                            @error("links.$index.url")
                                                <p class="form-error" id="activity-link-{{ $index }}-url-error" role="alert">{{ $message }}</p>
                                            @enderror
                                        </div>
                                    </div>
                                </fieldset>
                            @endif
                        @endforeach
                    </div>
                    </div>
                @endif
                </section>

            <div class="activity-form__step-controls" aria-label="Navigation entre les étapes">
                    <button class="app-button app-button--secondary" type="button" data-step-previous hidden>
                        Étape précédente
                    </button>
                    <span class="activity-form__step-counter" data-step-counter aria-live="polite">Étape 1 sur 3</span>
                    <button class="app-button app-button--secondary" type="button" data-step-next>
                        Continuer
                    </button>
            </div>

            <div class="app-form-actions activity-form__actions">
                <a
                    class="app-button app-button--secondary"
                    href="{{ $user->isSg() ? route('sg.directions.show', $direction) : route('director.activities.index') }}"
                >
                    Annuler
                </a>
                <button class="app-button app-button--primary" type="submit">
                    {{ $isEditing ? 'Enregistrer les modifications' : 'Enregistrer comme brouillon' }}
                </button>
            </div>
        </form>

        @unless ($isEditing)
            <template id="activity-responsible-template">
            <fieldset class="activity-responsible-card" data-responsible-item>
                <legend class="activity-responsible-card__legend">Responsable</legend>
                <div class="activity-responsible-card__header">
                    <h3 data-responsible-title>Responsable</h3>
                    <button
                        class="app-button app-button--secondary activity-responsible-card__remove"
                        type="button"
                        data-remove-responsible
                        aria-label="Supprimer ce responsable"
                    >
                        Supprimer
                    </button>
                </div>
                <div class="app-form-grid">
                    <div class="form-field">
                        <label for="responsible-__INDEX__-type">Type de responsable</label>
                        <select
                            class="form-control"
                            id="responsible-__INDEX__-type"
                            name="responsibles[__INDEX__][type]"
                            data-responsible-type
                            required
                        >
                            <option value="PERSON" selected>Personne</option>
                            <option value="DEPARTMENT">Département / Service</option>
                        </select>
                    </div>
                    <div class="form-field">
                        <label for="responsible-__INDEX__-name" data-responsible-name-label>Nom complet</label>
                        <input
                            class="form-control"
                            type="text"
                            id="responsible-__INDEX__-name"
                            name="responsibles[__INDEX__][name]"
                            maxlength="200"
                            data-responsible-name
                            required
                        >
                    </div>
                    <div class="form-field form-field--full">
                        <label for="responsible-__INDEX__-email">E-mail <span class="activity-form__optional-label">(facultatif)</span></label>
                        <input
                            class="form-control"
                            type="email"
                            id="responsible-__INDEX__-email"
                            name="responsibles[__INDEX__][email]"
                            maxlength="191"
                            autocomplete="email"
                        >
                    </div>
                </div>
            </fieldset>
            </template>

            <template id="activity-link-template">
            <fieldset class="activity-link-card" data-link-item>
                <legend class="activity-responsible-card__legend">Lien</legend>
                <div class="activity-responsible-card__header">
                    <h3 data-link-title>Ressource</h3>
                    <button
                        class="app-button app-button--secondary activity-responsible-card__remove"
                        type="button"
                        data-remove-link
                        aria-label="Supprimer ce lien"
                    >
                        Supprimer
                    </button>
                </div>
                <div class="app-form-grid">
                    <div class="form-field">
                        <label for="activity-link-__INDEX__-title">Titre du lien <span class="form-required" aria-hidden="true">*</span></label>
                        <input
                            class="form-control"
                            id="activity-link-__INDEX__-title"
                            name="links[__INDEX__][title]"
                            type="text"
                            maxlength="200"
                            required
                        >
                    </div>
                    <div class="form-field">
                        <label for="activity-link-__INDEX__-url">URL <span class="form-required" aria-hidden="true">*</span></label>
                        <input
                            class="form-control"
                            id="activity-link-__INDEX__-url"
                            name="links[__INDEX__][url]"
                            type="url"
                            maxlength="2048"
                            placeholder="https://"
                            required
                        >
                    </div>
                </div>
            </fieldset>
            </template>
        @endunless
        
    </section>

    <script>
        (() => {
            const form = document.querySelector('.activity-form');
            if (!form) {
                return;
            }

            const tabs = Array.from(form.querySelectorAll('[data-activity-tab]'));
            const panels = Array.from(form.querySelectorAll('[data-activity-panel]'));
            const progress = form.querySelector('[data-activity-progress]');
            const stepCounter = form.querySelector('[data-step-counter]');
            const previousButton = form.querySelector('[data-step-previous]');
            const nextButton = form.querySelector('[data-step-next]');
            const responsibleList = form.querySelector('#activity-responsibles');
            const responsibleTemplate = document.getElementById('activity-responsible-template');
            const addResponsibleButton = form.querySelector('[data-add-responsible]');
            const responsibleEmptyState = form.querySelector('[data-responsibles-empty]');
            const linksList = form.querySelector('#activity-links');
            const linkTemplate = document.getElementById('activity-link-template');
            const addLinkButton = form.querySelector('[data-add-link]');
            const linksEmptyState = form.querySelector('[data-links-empty]');
            const fileInput = form.querySelector('[data-activity-files]');
            const fileList = form.querySelector('[data-file-list]');
            const fileTotal = form.querySelector('[data-file-total]');
            const fileFeedback = form.querySelector('[data-file-feedback]');
            const hasTimeCheckbox = form.querySelector('#has_time');
            const timeFields = form.querySelector('[data-time-fields]');
            const startDateInput = form.querySelector('#start_date');
            const endDateInput = form.querySelector('#end_date');
            const startTimeInput = form.querySelector('#start_time');
            const endTimeInput = form.querySelector('#end_time');
            const isPublished = form.dataset.published === 'true';
            const categorySelect = form.querySelector('[data-category-select]');
            const categoryIndicator = form.querySelector('[data-category-indicator]');
            const priorityInputs = Array.from(form.querySelectorAll('[name="priority"]'));
            const selectedFiles = [];
            const maxFileSize = 20 * 1024 * 1024;
            const maxTotalSize = 100 * 1024 * 1024;
            const allowedExtensions = new Set([
                'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'jpg', 'jpeg', 'png', 'webp',
            ]);

            const selectStep = (selectedTab, focusTab = false) => {
                const selectedIndex = tabs.indexOf(selectedTab);
                const selectedStep = selectedTab.dataset.activityTab;

                tabs.forEach((tab, index) => {
                    const isSelected = tab === selectedTab;
                    tab.setAttribute('aria-selected', String(isSelected));
                    tab.tabIndex = isSelected ? 0 : -1;
                    tab.classList.toggle('is-complete', index < selectedIndex);
                });

                panels.forEach((panel) => {
                    panel.hidden = panel.dataset.activityPanel !== selectedStep;
                });

                if (progress) {
                    progress.style.width = `${((selectedIndex + 1) / tabs.length) * 100}%`;
                }

                if (stepCounter) {
                    stepCounter.textContent = `Étape ${selectedIndex + 1} sur ${tabs.length}`;
                }

                if (previousButton) {
                    previousButton.hidden = selectedIndex === 0;
                }

                if (nextButton) {
                    nextButton.hidden = selectedIndex === tabs.length - 1;
                }

                if (focusTab) {
                    selectedTab.focus();
                }
            };

            tabs.forEach((tab, index) => {
                tab.addEventListener('click', () => selectStep(tab));
                tab.addEventListener('keydown', (event) => {
                    let nextIndex = index;

                    if (event.key === 'ArrowRight') {
                        nextIndex = (index + 1) % tabs.length;
                    } else if (event.key === 'ArrowLeft') {
                        nextIndex = (index - 1 + tabs.length) % tabs.length;
                    } else if (event.key === 'Home') {
                        nextIndex = 0;
                    } else if (event.key === 'End') {
                        nextIndex = tabs.length - 1;
                    } else {
                        return;
                    }

                    event.preventDefault();
                    selectStep(tabs[nextIndex], true);
                });
            });

            previousButton?.addEventListener('click', () => {
                const selectedIndex = tabs.findIndex((tab) => tab.getAttribute('aria-selected') === 'true');
                if (selectedIndex > 0) {
                    selectStep(tabs[selectedIndex - 1], true);
                }
            });

            nextButton?.addEventListener('click', () => {
                const selectedIndex = tabs.findIndex((tab) => tab.getAttribute('aria-selected') === 'true');
                if (selectedIndex < tabs.length - 1) {
                    selectStep(tabs[selectedIndex + 1], true);
                }
            });

            form.addEventListener('invalid', (event) => {
                if (!(event.target instanceof HTMLElement)) {
                    return;
                }

                const panel = event.target.closest('[data-activity-panel]');
                const tab = tabs.find((candidate) => candidate.dataset.activityTab === panel?.dataset.activityPanel);

                if (panel?.hidden && tab) {
                    selectStep(tab);
                    event.target.focus();
                }
            }, true);

            const firstInvalidField = form.querySelector('[aria-invalid="true"]');
            const invalidPanel = firstInvalidField?.closest('[data-activity-panel]');
            const invalidTab = tabs.find((tab) => tab.dataset.activityTab === invalidPanel?.dataset.activityPanel);
            if (invalidTab) {
                selectStep(invalidTab);
            } else {
                selectStep(tabs[0]);
            }

            const updateTimeFields = () => {
                if (!hasTimeCheckbox || !timeFields) {
                    return;
                }

                timeFields.hidden = !hasTimeCheckbox.checked;
                timeFields.querySelectorAll('input').forEach((input) => {
                    input.disabled = !hasTimeCheckbox.checked;
                });
                updateScheduleConstraints();
            };

            const updateScheduleConstraints = () => {
                if (endDateInput) {
                    endDateInput.min = isPublished && startDateInput?.value ? startDateInput.value : '';
                }

                if (!endTimeInput || !isPublished || !hasTimeCheckbox?.checked) {
                    endTimeInput?.setCustomValidity('');
                    return;
                }

                const hasBothTimes = startTimeInput?.value && endTimeInput.value;
                const hasInvalidTimeRange = hasBothTimes && endTimeInput.value < startTimeInput.value;
                endTimeInput.setCustomValidity(
                    hasInvalidTimeRange ? 'L’heure de fin ne peut pas être antérieure à l’heure de début.' : '',
                );
            };

            hasTimeCheckbox?.addEventListener('change', updateTimeFields);
            startDateInput?.addEventListener('input', updateScheduleConstraints);
            startTimeInput?.addEventListener('input', updateScheduleConstraints);
            endTimeInput?.addEventListener('input', updateScheduleConstraints);
            updateScheduleConstraints();
            updateTimeFields();

            const updateCategoryIndicator = () => {
                if (!categorySelect || !categoryIndicator) {
                    return;
                }

                const selectedOption = categorySelect.selectedOptions[0];
                categoryIndicator.style.backgroundColor = selectedOption?.dataset.color || '#cbd5df';
            };

            categorySelect?.addEventListener('change', updateCategoryIndicator);
            updateCategoryIndicator();

            const updatePrioritySelection = () => {
                priorityInputs.forEach((input) => {
                    input.closest('.activity-form__priority-option')?.classList.toggle('is-selected', input.checked);
                });
            };

            priorityInputs.forEach((input) => input.addEventListener('change', updatePrioritySelection));
            updatePrioritySelection();

            const updateResponsible = (responsible) => {
                const typeSelect = responsible.querySelector('[data-responsible-type]');
                const nameLabel = responsible.querySelector('[data-responsible-name-label]');
                const nameInput = responsible.querySelector('[data-responsible-name]');
                const isDepartment = typeSelect?.value === 'DEPARTMENT';
                const label = isDepartment ? 'Nom du département ou service' : 'Nom complet';

                if (nameLabel) {
                    nameLabel.textContent = label;
                }

                if (nameInput) {
                    nameInput.placeholder = label;
                }
            };

            const updateResponsibleList = () => {
                if (!responsibleList) {
                    return;
                }

                const responsibles = responsibleList.querySelectorAll('[data-responsible-item]');
                responsibles.forEach((responsible, index) => {
                    const title = responsible.querySelector('[data-responsible-title]');
                    const legend = responsible.querySelector('legend');
                    const removeButton = responsible.querySelector('[data-remove-responsible]');

                    if (title) {
                        title.textContent = `Responsable ${index + 1}`;
                    }
                    if (legend) {
                        legend.textContent = `Responsable ${index + 1}`;
                    }
                    if (removeButton) {
                        removeButton.setAttribute('aria-label', `Supprimer le responsable ${index + 1}`);
                    }
                });

                if (responsibleEmptyState) {
                    responsibleEmptyState.hidden = responsibles.length > 0;
                }
            };

            responsibleList?.querySelectorAll('[data-responsible-item]').forEach(updateResponsible);
            updateResponsibleList();

            addResponsibleButton?.addEventListener('click', () => {
                if (!responsibleList || !responsibleTemplate) {
                    return;
                }

                const index = Number.parseInt(responsibleList.dataset.nextIndex || '0', 10);
                responsibleList.dataset.nextIndex = String(index + 1);
                responsibleList.insertAdjacentHTML(
                    'beforeend',
                    responsibleTemplate.innerHTML.replace(/__INDEX__/g, String(index)),
                );

                const responsible = responsibleList.lastElementChild;
                if (responsible) {
                    updateResponsible(responsible);
                    responsible.querySelector('[data-responsible-name]')?.focus();
                }
                updateResponsibleList();
            });

            responsibleList?.addEventListener('change', (event) => {
                if (event.target instanceof Element) {
                    const responsible = event.target.closest('[data-responsible-item]');
                    if (responsible) {
                        updateResponsible(responsible);
                    }
                }
            });

            responsibleList?.addEventListener('click', (event) => {
                if (!(event.target instanceof Element)) {
                    return;
                }

                const removeButton = event.target.closest('[data-remove-responsible]');
                const responsible = removeButton?.closest('[data-responsible-item]');
                if (responsible) {
                    responsible.remove();
                    updateResponsibleList();
                }
            });

            const updateLinksList = () => {
                if (!linksList) {
                    return;
                }

                const links = linksList.querySelectorAll('[data-link-item]');
                links.forEach((link, index) => {
                    const title = link.querySelector('[data-link-title]');
                    const legend = link.querySelector('legend');
                    const removeButton = link.querySelector('[data-remove-link]');

                    if (title) {
                        title.textContent = `Ressource ${index + 1}`;
                    }
                    if (legend) {
                        legend.textContent = `Lien ${index + 1}`;
                    }
                    if (removeButton) {
                        removeButton.setAttribute('aria-label', `Supprimer le lien ${index + 1}`);
                    }
                });

                if (linksEmptyState) {
                    linksEmptyState.hidden = links.length > 0;
                }
            };

            updateLinksList();

            addLinkButton?.addEventListener('click', () => {
                if (!linksList || !linkTemplate) {
                    return;
                }

                const index = Number.parseInt(linksList.dataset.nextIndex || '0', 10);
                linksList.dataset.nextIndex = String(index + 1);
                linksList.insertAdjacentHTML(
                    'beforeend',
                    linkTemplate.innerHTML.replace(/__INDEX__/g, String(index)),
                );
                linksList.lastElementChild?.querySelector('input')?.focus();
                updateLinksList();
            });

            linksList?.addEventListener('click', (event) => {
                if (!(event.target instanceof Element)) {
                    return;
                }

                const removeButton = event.target.closest('[data-remove-link]');
                const link = removeButton?.closest('[data-link-item]');
                if (link) {
                    link.remove();
                    updateLinksList();
                }
            });

            const formatFileSize = (size) => {
                if (size < 1024) {
                    return `${size} octet${size > 1 ? 's' : ''}`;
                }

                const units = ['Ko', 'Mo', 'Go'];
                let value = size / 1024;
                let unitIndex = 0;

                while (value >= 1024 && unitIndex < units.length - 1) {
                    value /= 1024;
                    unitIndex += 1;
                }

                return `${value.toLocaleString('fr-FR', { maximumFractionDigits: 2 })} ${units[unitIndex]}`;
            };

            const syncSelectedFiles = () => {
                if (!fileInput || !fileList || !fileTotal) {
                    return;
                }

                const transfer = new DataTransfer();
                selectedFiles.forEach((file) => transfer.items.add(file));
                fileInput.files = transfer.files;
                fileList.replaceChildren();

                if (selectedFiles.length === 0) {
                    const emptyItem = document.createElement('li');
                    emptyItem.className = 'activity-form__file-empty';
                    emptyItem.textContent = 'Aucun fichier sélectionné.';
                    fileList.append(emptyItem);
                }

                selectedFiles.forEach((file, index) => {
                    const item = document.createElement('li');
                    item.className = 'activity-form__file-item';

                    const details = document.createElement('span');
                    details.className = 'activity-form__file-details';
                    details.textContent = `${file.name} · ${formatFileSize(file.size)}`;

                    const removeButton = document.createElement('button');
                    removeButton.className = 'activity-form__file-remove';
                    removeButton.type = 'button';
                    removeButton.textContent = 'Retirer';
                    removeButton.setAttribute('aria-label', `Retirer le fichier ${file.name}`);
                    removeButton.dataset.fileIndex = String(index);

                    item.append(details, removeButton);
                    fileList.append(item);
                });

                const totalSize = selectedFiles.reduce((total, file) => total + file.size, 0);
                fileTotal.textContent = formatFileSize(totalSize);
            };

            fileInput?.addEventListener('change', () => {
                const messages = [];

                Array.from(fileInput.files || []).forEach((file) => {
                    const extension = file.name.split('.').pop()?.toLowerCase() || '';
                    const currentTotal = selectedFiles.reduce((total, selectedFile) => total + selectedFile.size, 0);

                    if (!allowedExtensions.has(extension)) {
                        messages.push(`${file.name} : format non autorisé.`);
                    } else if (file.size > maxFileSize) {
                        messages.push(`${file.name} dépasse la limite de 20 Mo.`);
                    } else if (currentTotal + file.size > maxTotalSize) {
                        messages.push(`${file.name} ferait dépasser la limite totale de 100 Mo.`);
                    } else {
                        selectedFiles.push(file);
                    }
                });

                if (fileFeedback) {
                    fileFeedback.textContent = messages.join(' ');
                    fileFeedback.classList.toggle('has-error', messages.length > 0);
                }

                syncSelectedFiles();
            });

            fileList?.addEventListener('click', (event) => {
                if (!(event.target instanceof Element)) {
                    return;
                }

                const removeButton = event.target.closest('[data-file-index]');
                if (!removeButton) {
                    return;
                }

                selectedFiles.splice(Number.parseInt(removeButton.dataset.fileIndex || '-1', 10), 1);
                syncSelectedFiles();
            });

            syncSelectedFiles();
        })();
    </script>

</x-layouts.app>
