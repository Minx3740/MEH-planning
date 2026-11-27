<x-layouts.app
    title="Sessions utilisateur"
    eyebrow="Gestion des utilisateurs"
    :description="'Sessions actives du compte de '.$user->firstname.' '.$user->name"
>
    <div class="app-page-actions">
        <a class="app-button app-button--secondary" href="{{ route('admin.users.show', $user) }}">Retour au compte</a>
        <a class="app-button app-button--secondary" href="{{ route('admin.users.index') }}">Retour aux utilisateurs</a>
    </div>

    <x-ui.status-message />

    @if ($sessions->isEmpty())
        <p class="app-empty-state">Aucune session active pour cet utilisateur.</p>
    @else
        <div class="app-table-scroll">
            <table class="app-table app-table--wide">
                <thead>
                    <tr>
                        <th scope="col">Identifiant</th>
                        <th scope="col">Appareil</th>
                        <th scope="col">Système</th>
                        <th scope="col">Navigateur</th>
                        <th scope="col">Adresse IP</th>
                        <th scope="col">Date de connexion</th>
                        <th scope="col">Dernière activité</th>
                        <th scope="col">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($sessions as $session)
                        <tr>
                            <td>{{ $session->id ?? '—' }}</td>
                            <td>{{ $session->device_type ?? 'Inconnu' }}</td>
                            <td>{{ $session->operating_system ?? 'Inconnu' }}</td>
                            <td>{{ $session->browser ?? 'Inconnu' }}</td>
                            <td>{{ $session->ip_address ?? '—' }}</td>
                            <td>{{ $session->connected_at?->format('d/m/Y H:i') ?? '—' }}</td>
                            <td>{{ $session->last_activity_at?->format('d/m/Y H:i') ?? '—' }}</td>
                            <td> 
                                @can('revokeSessions', $user)
                                    <form
                                        method="POST"
                                        action="{{ route('admin.users.revoke-session', [$user, $session->id]) }}"
                                        onsubmit="return confirm('Révoquer cette session active de ce compte ? Le compte ne sera pas désactivé.')"
                                    >
                                        @method('PATCH')
                                        @csrf
                                        <button class="app-button app-button--secondary" type="submit">Révoquer cette session</button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-layouts.app>
