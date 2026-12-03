@props([
    'user',
    'sectionLabel',
    'perimeterLabel',
    'items',
])

<header class="app-topbar">
    <span class="app-topbar-context">
    {{ $perimeterLabel }}
    </span>

    <details class="app-mobile-navigation">
        <summary>Navigation</summary>
        <div class="app-mobile-navigation-panel">
            <x-app.navigation :items="$items" />
        </div>
    </details>

    <div class="app-topbar-user" data-user-menu>
        <button
            class="app-user-menu-trigger"
            type="button"
            aria-expanded="false"
            aria-controls="app-user-menu"
            aria-label="Menu du compte de {{ $user->firstname }} {{ $user->name }}"
            data-user-menu-toggle
        >
            <span class="app-avatar" aria-hidden="true">{{ mb_substr($user->firstname, 0, 1) }}{{ mb_substr($user->name, 0, 1) }}</span>
            <span class="app-user-name">{{ $user->firstname }} {{ $user->name }}</span>
        </button>

        <div class="app-user-menu-panel" id="app-user-menu" data-user-menu-panel hidden>
            <div class="app-user-menu-identity">
                <span class="app-avatar" aria-hidden="true">{{ mb_substr($user->firstname, 0, 1) }}{{ mb_substr($user->name, 0, 1) }}</span>
                <div>
                    <p class="app-user-menu-identity__name">{{ $user->firstname }} {{ $user->name }}</p>
                    @if ($user->role?->name)
                        <p class="app-user-menu-identity__role">{{ $user->role->name }}</p>
                    @endif
                </div>
            </div>

            <nav class="app-user-menu-links" aria-label="Menu du compte">
                <a href="{{ route('profile.show') }}">Mon profil</a>
                <a href="{{ route('profile.security') }}">Sécurité et appareils</a>
            </nav>

            <form class="app-user-menu-logout" method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit">Déconnexion</button>
            </form>
        </div>
    </div>
</header>
