<x-layouts.app
    title="Sécurité et appareils"
    eyebrow="Espace personnel"
    description="Modifiez le mot de passe de votre compte."
>
    <x-ui.status-message />
    <x-form.errors />

    <div class="personal-space">
        @include('profile._navigation', ['activeSection' => 'security'])

        <div class="personal-space__content">
            @include('profile._security-navigation', ['activeSection' => 'password'])

            <section class="app-decision-section" aria-labelledby="profile-password-title">
                <h2 class="app-section-heading" id="profile-password-title">Changement du mot de passe</h2>
                <div class="app-form-card">
                    <form class="app-form" method="POST" action="{{ route('profile.password.update') }}">
                        @csrf
                        @method('PATCH')

                        <div class="app-form-grid">
                            <x-form.field name="current_password" label="Mot de passe actuel" :required="true">
                                <div class="password-field">
                                    <input
                                        class="form-control password-field__input"
                                        id="current_password"
                                        name="current_password"
                                        type="password"
                                        autocomplete="current-password"
                                        required
                                    >
                                    <button
                                        class="password-field__toggle"
                                        type="button"
                                        aria-label="Afficher le mot de passe actuel"
                                        aria-controls="current_password"
                                        aria-pressed="false"
                                        data-password-toggle
                                        data-label-show="Afficher le mot de passe actuel"
                                        data-label-hide="Masquer le mot de passe actuel"
                                    >
                                        <svg data-password-icon="show" aria-hidden="true" viewBox="0 0 24 24">
                                            <path d="M2.25 12s3.5-6.5 9.75-6.5 9.75 6.5 9.75 6.5-3.5 6.5-9.75 6.5S2.25 12 2.25 12Z" />
                                            <circle cx="12" cy="12" r="3" />
                                        </svg>
                                        <svg data-password-icon="hide" aria-hidden="true" viewBox="0 0 24 24" hidden>
                                            <path d="M3 3l18 18M10.6 5.7A10.7 10.7 0 0 1 12 5.5c6.25 0 9.75 6.5 9.75 6.5a15.7 15.7 0 0 1-3.2 3.8M6.2 6.8C3.6 8.5 2.25 12 2.25 12s3.5 6.5 9.75 6.5a10 10 0 0 0 3-.45" />
                                            <path d="M9.9 9.9a3 3 0 0 0 4.2 4.2" />
                                        </svg>
                                    </button>
                                </div>
                            </x-form.field>

                            <x-form.field name="password" label="Nouveau mot de passe" :required="true">
                                <div class="password-field">
                                    <input
                                        class="form-control password-field__input"
                                        id="password"
                                        name="password"
                                        type="password"
                                        minlength="8"
                                        autocomplete="new-password"
                                        required
                                    >
                                    <button
                                        class="password-field__toggle"
                                        type="button"
                                        aria-label="Afficher le nouveau mot de passe"
                                        aria-controls="password"
                                        aria-pressed="false"
                                        data-password-toggle
                                        data-label-show="Afficher le nouveau mot de passe"
                                        data-label-hide="Masquer le nouveau mot de passe"
                                    >
                                        <svg data-password-icon="show" aria-hidden="true" viewBox="0 0 24 24">
                                            <path d="M2.25 12s3.5-6.5 9.75-6.5 9.75 6.5 9.75 6.5-3.5 6.5-9.75 6.5S2.25 12 2.25 12Z" />
                                            <circle cx="12" cy="12" r="3" />
                                        </svg>
                                        <svg data-password-icon="hide" aria-hidden="true" viewBox="0 0 24 24" hidden>
                                            <path d="M3 3l18 18M10.6 5.7A10.7 10.7 0 0 1 12 5.5c6.25 0 9.75 6.5 9.75 6.5a15.7 15.7 0 0 1-3.2 3.8M6.2 6.8C3.6 8.5 2.25 12 2.25 12s3.5 6.5 9.75 6.5a10 10 0 0 0 3-.45" />
                                            <path d="M9.9 9.9a3 3 0 0 0 4.2 4.2" />
                                        </svg>
                                    </button>
                                </div>
                            </x-form.field>

                            <x-form.field name="password_confirmation" label="Confirmer le nouveau mot de passe" :required="true">
                                <div class="password-field">
                                    <input
                                        class="form-control password-field__input"
                                        id="password_confirmation"
                                        name="password_confirmation"
                                        type="password"
                                        minlength="8"
                                        autocomplete="new-password"
                                        required
                                    >
                                    <button
                                        class="password-field__toggle"
                                        type="button"
                                        aria-label="Afficher la confirmation du mot de passe"
                                        aria-controls="password_confirmation"
                                        aria-pressed="false"
                                        data-password-toggle
                                        data-label-show="Afficher la confirmation du mot de passe"
                                        data-label-hide="Masquer la confirmation du mot de passe"
                                    >
                                        <svg data-password-icon="show" aria-hidden="true" viewBox="0 0 24 24">
                                            <path d="M2.25 12s3.5-6.5 9.75-6.5 9.75 6.5 9.75 6.5-3.5 6.5-9.75 6.5S2.25 12 2.25 12Z" />
                                            <circle cx="12" cy="12" r="3" />
                                        </svg>
                                        <svg data-password-icon="hide" aria-hidden="true" viewBox="0 0 24 24" hidden>
                                            <path d="M3 3l18 18M10.6 5.7A10.7 10.7 0 0 1 12 5.5c6.25 0 9.75 6.5 9.75 6.5a15.7 15.7 0 0 1-3.2 3.8M6.2 6.8C3.6 8.5 2.25 12 2.25 12s3.5 6.5 9.75 6.5a10 10 0 0 0 3-.45" />
                                            <path d="M9.9 9.9a3 3 0 0 0 4.2 4.2" />
                                        </svg>
                                    </button>
                                </div>
                            </x-form.field>
                        </div>

                        <div class="app-form-actions">
                            <button class="app-button app-button--primary" type="submit">Enregistrer le nouveau mot de passe</button>
                        </div>
                    </form>
                </div>
            </section>
        </div>
    </div>
</x-layouts.app>
