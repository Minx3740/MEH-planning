<x-layouts.app
    title="Mon profil"
    eyebrow="Espace personnel"
    description="Consultez et mettez à jour les informations autorisées de votre compte."
>
    <x-ui.status-message />
    <x-form.errors />

    <div class="personal-space">
        @include('profile._navigation', ['activeSection' => 'profile'])

        <div class="personal-space__content">
            <section class="app-decision-section" aria-labelledby="profile-personal-title">
                <h2 class="app-section-heading" id="profile-personal-title">Informations personnelles</h2>
                <div class="app-form-card">
                    <form class="app-form" method="POST" action="{{ route('profile.update') }}">
                        @csrf
                        @method('PATCH')

                        <div class="app-form-grid">
                            <x-form.field name="name" label="Nom" :required="true">
                                <input
                                    class="form-control"
                                    id="name"
                                    name="name"
                                    maxlength="100"
                                    value="{{ old('name', $user->name) }}"
                                    autocomplete="family-name"
                                    required
                                >
                            </x-form.field>

                            <x-form.field name="firstname" label="Prénom" :required="true">
                                <input
                                    class="form-control"
                                    id="firstname"
                                    name="firstname"
                                    maxlength="100"
                                    value="{{ old('firstname', $user->firstname) }}"
                                    autocomplete="given-name"
                                    required
                                >
                            </x-form.field>

                            <x-form.field name="email" label="Adresse e-mail">
                                <input
                                    class="form-control"
                                    id="email"
                                    type="email"
                                    value="{{ $user->email }}"
                                    autocomplete="email"
                                    readonly
                                >
                            </x-form.field>
                        </div>

                        <div class="app-form-actions">
                            <button class="app-button app-button--primary" type="submit">Enregistrer les informations</button>
                        </div>
                    </form>
                </div>
            </section>

            <section class="app-decision-section" aria-labelledby="profile-professional-title">
                <h2 class="app-section-heading" id="profile-professional-title">Informations professionnelles</h2>
                <div class="app-detail-card">
                    <dl class="app-detail-grid">
                        <div>
                            <dt>Rôle</dt>
                            <dd>{{ $user->role?->name ?? '—' }}{{ $user->role?->code ? ' ('.$user->role->code.')' : '' }}</dd>
                        </div>
                        <div>
                            <dt>Statut du compte</dt>
                            <dd>
                                @if ($user->status === 'ACTIVE')
                                    <span class="app-status-badge app-status-badge--active">Actif</span>
                                @else
                                    <span class="app-status-badge app-status-badge--inactive">Inactif</span>
                                @endif
                            </dd>
                        </div>
                        @if ($user->direction !== null)
                            <div>
                                <dt>Direction</dt>
                                <dd>{{ $user->direction->name }}</dd>
                            </div>
                        @endif
                    </dl>
                </div>
            </section>
        </div>
    </div>
</x-layouts.app>
