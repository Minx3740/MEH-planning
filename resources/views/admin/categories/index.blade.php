<x-layouts.app
    title="Catégories"
    eyebrow="Administration"
    description="Consultez et gérez les catégories globales et celles rattachées aux directions."
>
    <x-ui.status-message />

    <div class="app-page-actions">
        <a class="app-button app-button--primary" href="{{ route('admin.categories.create') }}">Ajouter une catégorie</a>
    </div>

    <x-form.errors />

    @if ($categories->isEmpty())
        <p class="app-empty-state">Aucune catégorie n'est enregistrée.</p>
    @else
        <div class="app-table-scroll">
            <table class="app-table">
                <thead>
                    <tr>
                        <th scope="col">Nom</th>
                        <th scope="col">Couleur</th>
                        <th scope="col">Description</th>
                        <th scope="col">Type / direction</th>
                        <th scope="col">Statut</th>
                        <th scope="col">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($categories as $category)
                        @php
                            $categoryColor = preg_match('/\A#[0-9a-fA-F]{6}(?:[0-9a-fA-F]{2})?\z/', (string) $category->color)
                                ? $category->color
                                : '#64748B';
                        @endphp
                        <tr>
                            <td>{{ $category->name }}</td>
                            <td>
                                <span
                                    role="img"
                                    aria-label="Couleur {{ $categoryColor }}"
                                    style="display:inline-block;width:1.25rem;height:1.25rem;vertical-align:middle;border:1px solid #64748b;border-radius:50%;background-color:{{ $categoryColor }}"
                                ></span>
                                <span>{{ $categoryColor }}</span>
                            </td>
                            <td>{{ $category->description ?: '—' }}</td>
                            <td>
                                @if ($category->isGlobal())
                                    Globale (ministère)
                                @else
                                    Direction : {{ $category->direction?->name ?? 'Direction introuvable' }}
                                @endif
                            </td>
                            <td>
                                @if ($category->is_active)
                                    <span class="app-status-badge app-status-badge--active">Active</span>
                                @else
                                    <span class="app-status-badge app-status-badge--inactive">Inactive</span>
                                @endif
                            </td>
                            <td>
                                <a class="app-button app-button--secondary" href="{{ route('admin.categories.edit', $category) }}">Modifier</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="app-pagination">
            {{ $categories->links() }}
        </div>
    @endif
</x-layouts.app>
