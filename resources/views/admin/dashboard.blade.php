<x-layouts.app
    title="Tableau de bord"
    eyebrow="Espace d'administration"
    :description=null>

    <section aria-labelledby="statistic-title">
        <h2 class="app-section-heading" id="statistic-title">Statistiques globales des utilisateurs</h2>
        <div class="dashboard-stat-grid" aria-label="Résumé des utilisateurs">
            <article class="dashboard-stat-card">
                <span class="dashboard-stat-card__label">Utilisateurs total</span>
                <strong>{{ number_format($userTotal) }}</strong>
            </article>
            <article class="dashboard-stat-card">
                <span class="dashboard-stat-card__label">Utilisateurs actifs</span>
                <strong>{{ number_format($user_actif) }}</strong>
            </article>
            <article class="dashboard-stat-card">
                <span class="dashboard-stat-card__label">Utilisateurs désactivés</span>
                <strong>{{ $user_inactif === 0 ? 'Aucun' : number_format($user_inactif) }}</strong>
            </article>
        </div>
    </section>

    <section aria-labelledby="modules-title">
        <h2 class="app-section-heading" id="modules-title">Modules</h2>
        <div class="app-module-grid">
            <a class="app-module-card" href="{{ route('admin.users.index') }}">
                <h2>Gestion des utilisateurs</h2>
                <p>Consulter et gérer les comptes utilisateurs.</p>
                <span class="app-module-action">Accéder au module</span>
            </a>

            <a class="app-module-card" href="{{ route('admin.account-requests.index') }}">
                <h2>Demandes de comptes</h2>
                <p>Consulter les demandes de création de compte.</p>
                <span class="app-module-action">Accéder au module</span>
            </a>

            <article class="app-module-card">
                <h2>Groupes et directions</h2>
                <p>Consulter et gérer les groupes ainsi que leurs directions.</p>
                <div class="app-module-actions">
                    <a href="{{ route('admin.groups.index') }}">Groupes</a>
                    <a href="{{ route('admin.directions.index') }}">Directions</a>
                </div>
            </article>

            <article class="app-module-card" aria-label="Journaux d'activité, page à venir">
                <h2>Journaux d'activité</h2>
                <p>Ce module n'est pas encore disponible.</p>
                <span class="app-module-status">À venir</span>
            </article>
            <article class="app-module-card" aria-label="Catégorie">
                <h2>Catégories</h2>
                <p>Créer les catégories globales.</p>
                <div class ="app-module-action">
                    <a href="{{ route('admin.categories.index') }}">Accéder au module</a>
                </div>

        </article>
        </div>
    </section>
</x-layouts.app>
