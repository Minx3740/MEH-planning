<x-layouts.app
    :title="$operation === 'delete' ? 'Confirmer la suppression' : 'Confirmer l’archivage'"
    eyebrow="Activité partagée"
>
    <section class="public-card public-card--wide" aria-labelledby="confirm-share-removal-heading">
        <h2 id="confirm-share-removal-heading">Cette activité est incluse dans un ou plusieurs partages actifs</h2>
        <p>
            @if ($operation === 'delete')
                Si vous poursuivez la suppression logique de « {{ $activity->title }} », l’activité sera retirée de ces partages.
            @else
                Si vous poursuivez l’archivage de « {{ $activity->title }} », l’activité sera retirée de ces partages.
            @endif
            Une publication ou restauration ultérieure ne la réajoutera pas automatiquement.
        </p>
        <div class="app-decision-actions">
            <form
                method="POST"
                action="{{ $user->isSg()
                    ? route($operation === 'delete' ? 'sg.activities.delete' : 'sg.activities.archive', ['direction' => $direction, 'activity_id' => $activity->id])
                    : route($operation === 'delete' ? 'director.activities.delete' : 'director.activities.archive', ['activity_id' => $activity->id]) }}"
            >
                @csrf
                @method($operation === 'delete' ? 'DELETE' : 'PATCH')
                <input type="hidden" name="confirm_share_removal" value="1">
                <button class="app-button app-button--primary" type="submit">
                    {{ $operation === 'delete' ? 'Poursuivre la suppression et retirer des partages' : 'Poursuivre et retirer des partages' }}
                </button>
            </form>
            <a class="app-button app-button--secondary" href="{{ $user->isSg() ? route('sg.directions.show', $direction) : route('director.activities.index') }}">
                Annuler
            </a>
        </div>
    </section>
</x-layouts.app>
