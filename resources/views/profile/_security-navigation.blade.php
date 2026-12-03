<nav class="security-section-nav" aria-label="Navigation Sécurité et appareils">
    <a
        class="security-section-nav__link{{ $activeSection === 'password' ? ' is-active' : '' }}"
        href="{{ route('profile.security') }}"
        @if ($activeSection === 'password') aria-current="page" @endif
    >
        Mot de passe
    </a>
    <a
        class="security-section-nav__link{{ $activeSection === 'sessions' ? ' is-active' : '' }}"
        href="{{ route('profile.sessions') }}"
        @if ($activeSection === 'sessions') aria-current="page" @endif
    >
        Sessions
    </a>
</nav>
