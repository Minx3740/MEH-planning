<x-layouts.public :title="$share->title">
    <section class="public-card public-card--wide">
        <p class="public-eyebrow">Partage d’activité MEH</p>
        <h1>{{ $share->title }}</h1>
        <p>Consultation en lecture seule · Adresse confirmée : {{ $visitor->email }}</p>

        @forelse ($activitiesByMonth as $month => $activities)
            <section class="dashboard-section" aria-labelledby="share-month-{{ $loop->index }}">
                <h2 id="share-month-{{ $loop->index }}">
                    {{ $month === 'sans-date' ? 'Sans date' : $activities->first()->start_at->locale('fr')->translatedFormat('F Y') }}
                </h2>

                @foreach ($activities as $activity)
                    <article class="dashboard-activity-card">
                        <header class="dashboard-activity-card__top">
                            <h3>{{ $activity->title }}</h3>
                            <span class="dashboard-badge dashboard-badge--published">Publiée</span>
                        </header>
                        <dl class="dashboard-activity-card__details">
                            <div>
                                <dt>Date</dt>
                                <dd>
                                    {{ $activity->start_at?->format('d/m/Y') ?? 'Non définie' }}
                                    @if ($activity->has_time && $activity->start_at)
                                        · {{ $activity->start_at->format('H:i') }}
                                    @endif
                                    @if ($activity->end_at)
                                        – {{ $activity->end_at->format($activity->has_time ? 'd/m/Y · H:i' : 'd/m/Y') }}
                                    @endif
                                </dd>
                            </div>
                            @if ($activity->location)
                                <div><dt>Lieu</dt><dd>{{ $activity->location }}</dd></div>
                            @endif
                        </dl>

                        @if ($activity->description)
                            <p>{{ $activity->description }}</p>
                        @endif

                        @if ($activity->attachments->isNotEmpty())
                            <section aria-label="Ressources de l’activité">
                                <h4>Ressources</h4>
                                <ul>
                                    @foreach ($activity->attachments as $attachment)
                                        <li>
                                            @if ($attachment->isFile())
                                                <a href="{{ route('public-shares.attachments.download', ['shareToken' => $shareToken, 'attachment' => $attachment->id]) }}">
                                                    Télécharger {{ $attachment->title }}
                                                </a>
                                            @elseif ($attachment->isLink())
                                                <a href="{{ $attachment->url }}" target="_blank" rel="noopener noreferrer">
                                                    {{ $attachment->title }}
                                                </a>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            </section>
                        @endif
                    </article>
                @endforeach
            </section>
        @empty
            <p>Aucune activité publiée n’est actuellement incluse dans ce partage.</p>
        @endforelse
    </section>
</x-layouts.public>
