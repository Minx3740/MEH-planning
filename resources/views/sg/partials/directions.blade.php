@if ($directions->isEmpty())
    <div class="dashboard-empty-state">
        <span class="dashboard-empty-state__mark" aria-hidden="true">—</span>
        <h3>Aucune direction à afficher</h3>
        <p>Les directions disponibles apparaîtront ici.</p>
    </div>
@else
    <div class="dashboard-direction-groups">
        @foreach ($directions->groupBy(function ($direction) {
            return $direction->group?->name ?? 'Sans groupe';
        }) as $groupName => $directionsInGroup)
            <section class="dashboard-direction-group" aria-labelledby="group-{{ $loop->index }}">
                <h3 id="group-{{ $loop->index }}">{{ $groupName }}</h3>

                <div class="dashboard-direction-grid">
                    @foreach ($directionsInGroup as $directionItem)
                        @php($director = $directionItem->users->first())

                        <a
                            class="dashboard-direction-card"
                            href="{{ route('sg.directions.show', $directionItem) }}"
                        >
                            <span class="dashboard-direction-card__eyebrow">Direction</span>
                            <h4>{{ $directionItem->name }}</h4>
                            <p>
                                @if ($director)
                                    {{ $director->firstname }} {{ $director->name }}
                                @else
                                    Aucun directeur actif affecté
                                @endif
                            </p>
                            <div class="dashboard-direction-card__footer">
                                <span>{{ number_format((int) $directionItem->active_activities_count) }} activité(s)</span>
                                <span aria-hidden="true">→</span>
                            </div>
                        </a>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>
@endif
