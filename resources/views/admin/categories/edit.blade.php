<x-layouts.app
    title="Modifier une catégorie"
    eyebrow="Catégories"
    description="Modifiez les informations de cette catégorie d'activité."
>
    <x-form.errors />

    <section class="app-form-card" aria-label="Modification de la catégorie">
        @include('admin.categories._form', [
            'category' => $category,
            'directions' => $directions,
            'action' => route('admin.categories.update', $category),
            'method' => 'PUT',
        ])
    </section>
</x-layouts.app>
