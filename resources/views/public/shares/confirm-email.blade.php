<x-layouts.public :title="'Confirmer l’adresse e-mail'">
    <section class="public-card public-card--wide">
        <p class="public-eyebrow">Partage d’activité MEH</p>
        <h1>Confirmer votre adresse e-mail</h1>
        <p>Confirmez l’adresse <strong>{{ $visitor->email }}</strong> pour accéder au partage « {{ $share->title }} ».</p>
        <p>Ce lien est à usage unique et expire une heure après son envoi.</p>
        <form method="POST" action="{{ route('public-shares.confirm', ['shareToken' => $shareToken, 'verificationToken' => $verificationToken]) }}">
            @csrf
            <button class="app-button app-button--primary" type="submit">Confirmer mon adresse e-mail</button>
        </form>
    </section>
</x-layouts.public>
