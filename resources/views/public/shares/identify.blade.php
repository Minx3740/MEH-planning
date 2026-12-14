<x-layouts.public :title="$share->title">
    <section class="public-card public-card--wide">
        <p class="public-eyebrow">Partage d’activité MEH</p>
        <h1>{{ $share->title }}</h1>
        <p>Pour consulter ce partage, saisissez votre nom et votre adresse e-mail. Un lien de confirmation valable une heure vous sera envoyé.</p>
        <p>Le nom est une information déclarée par vous; seule l’adresse e-mail est vérifiée.</p>

        @if (session('status'))
            <p class="status-message" role="status">{{ session('status') }}</p>
        @endif

        <form method="POST" action="{{ route('public-shares.request-verification', ['shareToken' => $shareToken]) }}">
            @csrf
            <div class="form-field">
                <label for="visitor-name">Nom</label>
                <input class="form-control" id="visitor-name" name="name" type="text" maxlength="150" value="{{ old('name') }}" autocomplete="name" required>
                @error('name')<p class="form-error" role="alert">{{ $message }}</p>@enderror
            </div>
            <div class="form-field">
                <label for="visitor-email">Adresse e-mail</label>
                <input class="form-control" id="visitor-email" name="email" type="email" maxlength="191" value="{{ old('email') }}" autocomplete="email" required>
                @error('email')<p class="form-error" role="alert">{{ $message }}</p>@enderror
            </div>
            <button class="app-button app-button--primary" type="submit">Recevoir le lien de confirmation</button>
        </form>
    </section>
</x-layouts.public>
