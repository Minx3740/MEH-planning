<x-layouts.app
    title="Sessions"
    eyebrow="Sécurité et appareils"
    description="Consultez les sessions associées à votre compte."
>
    <div class="personal-space">
        @include('profile._navigation', ['activeSection' => 'security'])

        <div class="personal-space__content">
            @include('profile._security-navigation', ['activeSection' => 'sessions'])

            <section class="app-decision-section" aria-labelledby="profile-sessions-title">
                <h2 class="app-section-heading" id="profile-sessions-title">Sessions de votre compte</h2>
                <p>Les sessions et les informations actuellement enregistrées.</p>

                @if ($sessions->isEmpty())
                    <p class="app-empty-state">Aucune session enregistrée pour votre compte.</p>
                @else
                    <div class="app-table-scroll">
                        <table class="app-table app-table--wide">
                            <thead>
                                <tr>
                                    <th scope="col">Session</th>
                                    <th scope="col">Appareil et navigateur</th>
                                    <th scope="col">Système</th>
                                    <th scope="col">Adresse IP</th>
                                    <th scope="col">Connexion</th>
                                    <th scope="col">Dernière activité</th>
                                    <th scope="col">État</th>
                                    <th scope="col">Signalement</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($sessions as $session)
                                    <tr>
                                        <td>
                                            {{ $session->id }}
                                            @if ($currentSession?->is($session))
                                                <br><span class="app-status-badge app-status-badge--active">Session actuelle</span>
                                            @endif
                                        </td>
                                        <td>{{ $session->device_type ?? 'Inconnu' }} · {{ $session->browser ?? 'Inconnu' }}</td>
                                        <td>{{ $session->operating_system ?? 'Inconnu' }}</td>
                                        <td>{{ $session->ip_address ?? '—' }}</td>
                                        <td>{{ $session->connected_at?->format('d/m/Y H:i') ?? '—' }}</td>
                                        <td>{{ $session->last_activity_at?->format('d/m/Y H:i') ?? '—' }}</td>
                                        <td>
                                            @if ($session->status === 'ACTIVE')
                                                <span class="app-status-badge app-status-badge--active">Active</span>
                                            @else
                                                <span class="app-status-badge app-status-badge--inactive">Révoquée</span>
                                            @endif
                                        </td>
                                        <td>
                                            <button
                                                class="app-button app-button--secondary"
                                                type="button"
                                                disabled
                                                title="Fonctionnalité prévue dans une prochaine version"
                                            >
                                                Signaler
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>
    </div>
</x-layouts.app>
