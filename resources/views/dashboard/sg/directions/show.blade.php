<x-layouts.app
    :title="$pageTitle"
    :description="$directionSelected->group?->name ?? 'Direction'"
    eyebrow="Détail d’une direction"
>
    <nav class="dashboard-breadcrumbs" aria-label="Fil d’Ariane">
        <a href="{{ route('sg.directions.index') }}">Voir les directions</a>
        <span aria-hidden="true">/</span>
        <span aria-current="page">{{ $directionSelected->name }}</span>
    </nav>

    <section class="dashboard-welcome dashboard-welcome--detail">
        <div>
            <p class="dashboard-welcome__eyebrow">
                {{ $directionSelected->group?->name ?? 'Sans groupe' }}
            </p>
            <h2>{{ $directionSelected->name }}</h2>
            <p>
                Directeur :
                @if ($directeur)
                    {{ $directeur->firstname }} {{ $directeur->name }}
                @else
                    Aucun directeur actif affecté
                @endif
            </p>
        </div>
        <a class="app-button app-button--primary" href="{{ route('sg.activities.create', $directionSelected) }}">
            Ajouter une activité
        </a>
    </section>

    @include('sg.partials.activities')
</x-layouts.app>
