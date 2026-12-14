<x-layouts.app
    title="Tableau de bord"
    eyebrow="Espace d'administration"
    :description=null>

    <x-dashboard.statistics
        label="Résumé des utilisateurs"
        title="Statistiques globales des utilisateurs"
        :items="[
            ['label' => 'Utilisateurs total', 'value' => number_format($userTotal)],
            ['label' => 'Utilisateurs actifs', 'value' => number_format($user_actif)],
            ['label' => 'Utilisateurs désactivés', 'value' => $user_inactif === 0 ? 'Aucun' : number_format($user_inactif)],
        ]"
    />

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

            <a class="app-module-card" href="{{ route('admin.audit-logs.index') }}">
                <h2>Journaux d'activité</h2>
                <p>Consulter les changements effectués par les administrateurs.</p>
                <span class="app-module-action">Accéder au journal</span>
            </a>
            <a href="{{ route('admin.categories.index') }}" class="app-module-card" aria-label="Catégorie">
                <h2>Catégories</h2>
                <p>Créer les catégories globales.</p>
                    <span class  ="app-module-action">Accéder au module</span>

            </a>
        </div>
    </section>
</x-layouts.app>
