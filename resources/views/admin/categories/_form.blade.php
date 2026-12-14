@php
    $storedColor = (string) old('color', $category->color ?: '#64748B');
    $pickerColor = preg_match('/\A#[0-9a-fA-F]{6}/', $storedColor) === 1
        ? substr($storedColor, 0, 7)
        : '#64748B';
    $previewColor = preg_match('/\A#[0-9a-fA-F]{6}(?:[0-9a-fA-F]{2})?\z/', $storedColor) === 1
        ? $storedColor
        : $pickerColor;
@endphp

<form class="app-form" method="POST" action="{{ $action }}">
    @csrf
    @if ($method === 'PUT')
        @method('PUT')
    @endif

    <div class="app-form-grid">
        <x-form.field name="name" label="Nom de la catégorie" required>
            <input
                class="form-control"
                id="name"
                name="name"
                type="text"
                value="{{ old('name', $category->name) }}"
                maxlength="100"
                required
                @if ($errors->has('name')) aria-invalid="true" aria-describedby="name-error" @endif
            >
        </x-form.field>

        <x-form.field name="direction_id" label="Rattachement">
            <select
                class="form-control"
                id="direction_id"
                name="direction_id"
                @if ($errors->has('direction_id')) aria-invalid="true" aria-describedby="direction_id-error" @endif
            >
                <option value="" @selected(old('direction_id', $category->direction_id) === null)>Globale (ministère)</option>
                @foreach ($directions as $direction)
                    <option
                        value="{{ $direction->id }}"
                        @selected((string) old('direction_id', $category->direction_id) === (string) $direction->id)
                    >{{ $direction->name }}</option>
                @endforeach
            </select>
        </x-form.field>

        <x-form.field name="color" label="Couleur" required>
            <div class="color-input" >
                <input
                    class="color-input-choice"
                    id="color"
                    type="color"
                    value="{{ $pickerColor }}"
                    data-category-color-input
                    required
                    @if ($errors->has('color')) aria-invalid="true" aria-describedby="color-error" @endif
                >
                <input type="hidden" name="color" class =" from-control-color-input" value="{{ $previewColor }}" data-category-color-value
                >

                <span
                    data-category-color-preview
                    role="img"
                    aria-label="Aperçu de la couleur {{ $previewColor }}"
                    style="display:inline-block;margin-top:.5rem;padding:.3rem .6rem;border:1px solid #1087d6;border-radius:.375rem;background-color:{{ $previewColor }}"
                >{{ strtoupper($pickerColor) }}</span>
            </div>
        </x-form.field>

        <x-form.field name="is_active" label="Statut">
            <input type="hidden" name="is_active" value="0">
            <label>
                <input
                    id="is_active"
                    name="is_active"
                    type="checkbox"
                    value="1"
                    @checked((bool) old('is_active', $category->is_active ?? true))
                    @if ($errors->has('is_active')) aria-invalid="true" aria-describedby="is_active-error" @endif
                >
                Catégorie active
            </label>
        </x-form.field>

        <div class="form-field form-field--full">
            <x-form.field name="description" label="Description">
                <textarea
                    class="form-control"
                    id="description"
                    name="description"
                    rows="4"
                    @if ($errors->has('description')) aria-invalid="true" aria-describedby="description-error" @endif
                >{{ old('description', $category->description) }}</textarea>
            </x-form.field>
        </div>
    </div>

    <div class="app-form-actions">
        <button class="app-button app-button--primary" type="submit">
            {{ $method === 'PUT' ? 'Enregistrer les modifications' : 'Ajouter la catégorie' }}
        </button>
        <a class="app-button app-button--secondary" href="{{ route('admin.categories.index') }}">Annuler</a>
    </div>
</form>
