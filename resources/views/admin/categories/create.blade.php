<x-layouts.app
    title="Ajouter une catégorie"
    eyebrow="Catégories"
    description="Renseignez les informations de la nouvelle catégorie d'activité."
>
    <x-form.errors />

    <section class="app-form-card" aria-label="Nouvelle catégorie">
        @include('admin.categories._form', [
            'category' => $category,
            'directions' => $directions,
            'action' => route('admin.categories.store'),
            'method' => 'POST',
        ])
    </section>
</x-layouts.app>
