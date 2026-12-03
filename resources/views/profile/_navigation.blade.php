<nav class="personal-space-nav" aria-label="Navigation de l’espace personnel">
    <p class="personal-space-nav__heading">Espace personnel</p>
    <ul class="personal-space-nav__list">
        <li>
            <a
                class="personal-space-nav__link{{ $activeSection === 'profile' ? ' is-active' : '' }}"
                href="{{ route('profile.show') }}"
                @if ($activeSection === 'profile') aria-current="page" @endif
            >
                Mon profil
            </a>
        </li>
        <li>
            <a
                class="personal-space-nav__link{{ $activeSection === 'security' ? ' is-active' : '' }}"
                href="{{ route('profile.security') }}"
                @if ($activeSection === 'security') aria-current="page" @endif
            >
                Sécurité et appareils
            </a>
        </li>
        <li class="personal-space-nav__logout">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="personal-space-nav__link" type="submit">Déconnexion</button>
            </form>
        </li>
    </ul>
</nav>
