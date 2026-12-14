<x-layouts.app
    title="Utilisateurs"
    eyebrow="Administration"
    description="Consultez les comptes et filtrez la liste selon les critères disponibles."
>
    <x-ui.status-message />
    <x-form.errors />

    <div class="app-page-actions">
        <a class="app-button app-button--primary" href="{{ route('admin.users.create') }}">Créer un compte</a>
        <a class="app-button app-button--secondary" href="{{ route('admin.account-requests.index') }}">Demandes de comptes</a>
    </div>

    <livewire:admin.user-table />
</x-layouts.app>
