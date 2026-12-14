<x-layouts.app
    title="Journaux d'activité"
    eyebrow="Administration"
    description="Consultez les changements effectués par les administrateurs. Les entrées sont en lecture seule."
>
    <x-form.errors />

    <form class="app-filter-form app-filter-form--users" method="GET" action="{{ route('admin.audit-logs.index') }}">
        <x-form.field name="classification" label="Classification">
            <select class="form-control" id="classification" name="classification">
                <option value="">Toutes les classifications</option>
                @foreach ($classifications as $value => $label)
                    <option value="{{ $value }}" @selected(request('classification') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </x-form.field>

        <x-form.field name="date_from" label="Du">
            <input
                class="form-control"
                id="date_from"
                name="date_from"
                type="date"
                value="{{ request('date_from') }}"
            >
        </x-form.field>

        <x-form.field name="date_to" label="Au">
            <input
                class="form-control"
                id="date_to"
                name="date_to"
                type="date"
                value="{{ request('date_to') }}"
            >
        </x-form.field>

        <x-form.field name="actor_id" label="Administrateur">
            <select class="form-control" id="actor_id" name="actor_id">
                <option value="">Tous les administrateurs</option>
                @foreach ($administrators as $administrator)
                    <option value="{{ $administrator->id }}" @selected((string) request('actor_id') === (string) $administrator->id)>
                        {{ $administrator->firstname }} {{ $administrator->name }} — {{ $administrator->email }}
                    </option>
                @endforeach
            </select>
        </x-form.field>

        <div class="app-filter-actions">
            <button class="app-button app-button--primary" type="submit">Filtrer</button>
            @if (request()->filled('classification') || request()->filled('date_from') || request()->filled('date_to') || request()->filled('actor_id'))
                <a class="app-button app-button--secondary" href="{{ route('admin.audit-logs.index') }}">Effacer les filtres</a>
            @endif
        </div>
    </form>

    @if ($entries->isEmpty())
        <p class="app-empty-state">Aucune entrée ne correspond aux critères sélectionnés.</p>
    @else
        <div class="app-table-scroll">
            <table class="app-table app-table--wide">
                <thead>
                    <tr>
                        <th scope="col">Date et heure</th>
                        <th scope="col">Classification</th>
                        <th scope="col">Action</th>
                        <th scope="col">Administrateur</th>
                        <th scope="col">Cible</th>
                        <th scope="col">Valeurs avant / après</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($entries as $item)
                        @php($entry = $item['entry'])
                        <tr>
                            <td>{{ $entry->created_at?->format('d/m/Y H:i:s') ?? '—' }}</td>
                            <td>{{ $classifications[$entry->classification] ?? $entry->classification }}</td>
                            <td>{{ $item['action_label'] }}</td>
                            <td>{{ $item['actor_label'] }}</td>
                            <td>{{ $item['target_label'] }}</td>
                            <td>
                                <details>
                                    <summary>Voir les changements</summary>
                                    @foreach (['before' => 'Avant', 'after' => 'Après'] as $key => $label)
                                        @if (array_key_exists($key, $item['details']))
                                            <div>
                                                <strong>{{ $label }}</strong>
                                                @if (is_array($item['details'][$key]))
                                                    @if ($item['details'][$key] === [])
                                                        <p>Aucune valeur enregistrée.</p>
                                                    @else
                                                        <ul class="app-table-list">
                                                            @foreach ($item['details'][$key] as $field => $value)
                                                                <li>
                                                                    <strong>{{ $fieldLabels[$field] ?? $field }} :</strong>
                                                                    @if (is_bool($value))
                                                                        {{ $value ? 'Oui' : 'Non' }}
                                                                    @elseif ($value === null || $value === '')
                                                                        —
                                                                    @elseif (is_scalar($value))
                                                                        {{ $value }}
                                                                    @else
                                                                        Valeur non affichable
                                                                    @endif
                                                                </li>
                                                            @endforeach
                                                        </ul>
                                                    @endif
                                                @else
                                                    <p>Aucune valeur préalable.</p>
                                                @endif
                                            </div>
                                        @endif
                                    @endforeach
                                </details>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="app-pagination">
            {{ $entries->links() }}
        </div>
    @endif
</x-layouts.app>
