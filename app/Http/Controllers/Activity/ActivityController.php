<?php

namespace App\Http\Controllers\Activity;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\ActivityAttachment;
use App\Models\ActivityCategory;
use App\Models\ActivityReschedule;
use App\Models\Direction;
use App\Models\User;
use App\Services\ActivityVersionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class ActivityController extends Controller
{
    public function create(Request $request, ?Direction $direction = null): View
    {
        $user = $request->user();

        if ($user->isSg()) {
            // Le SG doit avoir sélectionné une direction.
            abort_if($direction === null, 404);
        } elseif ($user->isDirector()) {
            // Le directeur utilise uniquement sa propre direction.
            $direction = $user->direction;

            abort_if($direction === null, 403);
        } else {
            abort(403);
        }

        // Vérifier que l'utilisateur peut accéder à cette direction.
        abort_unless($user->canAccessDirection($direction), 403);

        // Récupérer les catégories actives disponibles.
        $categories = ActivityCategory::query()
            ->where('is_active', true)
            ->where(function ($query) use ($direction) {
                $query->whereNull('direction_id')
                    ->orWhere('direction_id', $direction->id);
            })
            ->orderBy('name')
            ->get();

        return view('activities.create', [
            'user' => $user,
            'direction' => $direction,
            'categories' => $categories,
            'activity' => null,
        ]);
    }

    private const MAX_ATTACHMENT_SIZE = 20 * 1024 * 1024;

    private const MAX_ATTACHMENTS_TOTAL_SIZE = 100 * 1024 * 1024;

    // Valide puis enregistre une activité, sa version initiale, ses responsables et ses ressources.
    public function store(Request $request, ActivityVersionService $activityVersionService, ?Direction $direction = null,
    ): RedirectResponse {
        $user = $request->user();

        abort_unless($user instanceof User, 401);

        if ($user->isSg()) {
            abort_if($direction === null, 404);
        } elseif ($user->isDirector()) {
            $direction = $user->direction;

            abort_if($direction === null, 403);
        } else {
            abort(403);
        }

        abort_unless($user->canAccessDirection($direction), 403);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string'],
            'location' => ['nullable', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'has_time' => ['sometimes', 'boolean'],
            'start_time' => ['nullable', 'required_if:has_time,1', 'date_format:H:i'],
            'end_time' => ['nullable', 'required_if:has_time,1', 'date_format:H:i'],
            'priority' => ['required', 'in:LOW,NORMAL,HIGH'],
            'responsibles' => ['nullable', 'array'],
            'responsibles.*' => ['array:type,name,email'],
            'responsibles.*.type' => ['required', 'in:PERSON,DEPARTMENT'],
            'responsibles.*.name' => ['required', 'string', 'max:200'],
            'responsibles.*.email' => ['nullable', 'email', 'max:191'],
            'links' => ['nullable', 'array'],
            'links.*' => ['array:title,url'],
            'links.*.title' => ['required', 'string', 'max:200'],
            'links.*.url' => ['required', 'url:http,https', 'max:2048'],
            'attachments' => ['nullable', 'array'],
            'attachments.*' => [
                'file',
                'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png,webp',
                'extensions:pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png,webp',
                'max:20480',
            ],
        ]);

        if (! empty($validated['category_id'])) {
            $category = ActivityCategory::query()
                ->whereKey($validated['category_id'])
                ->where('is_active', true)
                ->where(function ($query) use ($direction): void {
                    $query->whereNull('direction_id')
                        ->orWhere('direction_id', $direction->id);
                })
                ->first();

            if ($category === null) {
                return back()
                    ->withErrors([
                        'category_id' => 'La catégorie sélectionnée est invalide ou indisponible.',
                    ])
                    ->withInput();
            }
        } else {
            $category = ActivityCategory::query()
                ->whereNull('direction_id')
                ->where('is_system', true)
                ->where('is_active', true)
                ->first();

            if ($category === null) {
                return back()
                    ->withErrors([
                        'category_id' => 'La catégorie système "Sans catégorie" est introuvable.',
                    ])
                    ->withInput();
            }
        }

        $files = $request->file('attachments', []);
        $totalFileSize = array_sum(array_map(
            static fn (UploadedFile $file): int => (int) $file->getSize(),
            $files,
        ));

        if ($totalFileSize > self::MAX_ATTACHMENTS_TOTAL_SIZE) {
            return back()
                ->withErrors([
                    'attachments' => 'La taille totale des fichiers ne peut pas dépasser 100 Mo.',
                ])
                ->withInput();
        }

        foreach ($files as $file) {
            if ((int) $file->getSize() > self::MAX_ATTACHMENT_SIZE) {
                return back()
                    ->withErrors([
                        'attachments' => 'Chaque fichier ne peut pas dépasser 20 Mo.',
                    ])
                    ->withInput();
            }

            if (mb_strlen($file->getClientOriginalName()) > 255) {
                return back()
                    ->withErrors([
                        'attachments' => 'Le nom d’un fichier ne peut pas dépasser 255 caractères.',
                    ])
                    ->withInput();
            }
        }

        $hasTime = $request->boolean('has_time');
        $startAt = ! empty($validated['start_date'])
            ? Carbon::parse($validated['start_date'].' '.($hasTime ? $validated['start_time'] : '00:00'))
            : null;
        $endAt = ! empty($validated['end_date'])
            ? Carbon::parse($validated['end_date'].' '.($hasTime ? $validated['end_time'] : '00:00'))
            : null;

        if ($endAt !== null && $startAt === null) {
            return back()
                ->withErrors([
                    'end_date' => 'Une date de fin ne peut pas être renseignée sans date de début.',
                ])
                ->withInput();
        }

        if ($startAt !== null && $endAt !== null && $endAt->lt($startAt)) {
            return back()
                ->withErrors([
                    'end_date' => 'La fin de l’activité ne peut pas être antérieure à son début.',
                ])
                ->withInput();
        }

        $storedPaths = [];

        try {
            DB::transaction(function () use (
                $direction,
                $user,
                $category,
                $validated,
                $hasTime,
                $startAt,
                $endAt,
                $files,
                $activityVersionService,
                &$storedPaths,
            ): void {
                $activity = $direction->activities()->create([
                    'created_by' => $user->id,
                    'category_id' => $category->id,
                    'title' => $validated['title'],
                    'description' => $validated['description'] ?? null,
                    'location' => $validated['location'] ?? null,
                    'start_at' => $startAt,
                    'end_at' => $endAt,
                    'has_time' => $hasTime,
                    'priority' => $validated['priority'],
                    'status' => 'DRAFT',
                ]);

                $activityVersionService->createBaseline($activity, $user);
                $this->createResponsibles($activity, $validated['responsibles'] ?? []);
                $this->createLinks($activity, $user, $validated['links'] ?? []);
                $this->storeFiles($activity, $user, $files, $storedPaths);
            });
        } catch (Throwable $exception) {
            $this->removeStoredFilesAfterFailure($storedPaths);

            throw $exception;
        }

        if ($user->isSg()) {
            return redirect()
                ->route('sg.directions.show', $direction)
                ->with('success', 'Activité créée avec succès.');
        }

        return redirect()
            ->route('director.activities.index')
            ->with('success', 'Activité créée avec succès.');
    }

    public function updateFormulaire(Request $request, string $activity_id): View
    {
        return $this->activityUpdateView($request, $activity_id, null);
    }

    public function updateSgFormulaire(Request $request, Direction $direction, string $activity_id): View
    {
        return $this->activityUpdateView($request, $activity_id, $direction);
    }

    private function activityUpdateView(Request $request, string $activity_id, ?Direction $direction): View
    {
        ['user' => $user, 'direction' => $direction, 'activity' => $activity] =
            $this->resolveActivityContext($request, $activity_id, $direction);
        $activity->load(['people', 'attachments', 'category']);

        $categories = ActivityCategory::query()
            ->where('is_active', true)
            ->where(function ($query) use ($direction) {
                $query->whereNull('direction_id')
                    ->orWhere('direction_id', $direction->id);
            })
            ->orderBy('name')
            ->get();

        return view('activities.create', [
            'user' => $user,
            'direction' => $direction,
            'activity' => $activity,
            'categories' => $categories,
        ]);
    }

    public function updateSg(Request $request, ActivityVersionService $activityVersionService, Direction $direction, string $activity_id,
    ): RedirectResponse {
        return $this->update($request, $activityVersionService, $activity_id, $direction);
    }

    // Modifie les champs suivis d’une activité et enregistre les différences dans son historique de versions.
    public function update(Request $request, ActivityVersionService $activityVersionService, string $activity_id, ?Direction $direction = null,
    ): RedirectResponse {
        ['user' => $user,
            'direction' => $direction,
            'activity' => $activity] =
            $this->resolveActivityContext($request, $activity_id, $direction, true);

        abort_if($activity->status === 'ARCHIVED', 403);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string'],
            'location' => ['nullable', 'string', 'max:255'],
            'category_id' => ['sometimes', 'nullable', 'integer'],
            'start_date' => [$activity->status === 'PUBLISHED' ? 'required' : 'nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'has_time' => ['sometimes', 'boolean'],
            'start_time' => ['nullable', 'required_if:has_time,1', 'date_format:H:i'],
            'end_time' => ['nullable', 'required_if:has_time,1', 'date_format:H:i'],
            'priority' => ['required', 'in:LOW,NORMAL,HIGH'],
            'change_reason' => ['nullable', 'string', 'max:2000'],
        ]);

        $categoryId = $activity->category_id;

        if (array_key_exists('category_id', $validated)) {
            $category = $this->findAvailableCategory($validated['category_id'], $direction);

            if ($category === null) {
                return back()
                    ->withErrors([
                        'category_id' => 'La catégorie sélectionnée est invalide ou indisponible.',
                    ])
                    ->withInput();
            }

            $categoryId = $category->id;
        }

        $hasTime = $request->boolean('has_time');
        $startAt = ! empty($validated['start_date'])
            ? Carbon::parse($validated['start_date'].' '.($hasTime ? $validated['start_time'] : '00:00'))
            : null;
        $endAt = ! empty($validated['end_date'])
            ? Carbon::parse($validated['end_date'].' '.($hasTime ? $validated['end_time'] : '00:00'))
            : null;

        if ($endAt !== null && $startAt === null) {
            return back()
                ->withErrors([
                    'end_date' => 'Une date de fin ne peut pas être renseignée sans date de début.',
                ])
                ->withInput();
        }

        if (
            $hasTime
            && ! empty($validated['start_time'])
            && ! empty($validated['end_time'])
            && $validated['end_time'] < $validated['start_time']
            && ($validated['end_date'] ?? null) === ($validated['start_date'] ?? null)
        ) {
            return back()
                ->withErrors([
                    'end_time' => 'L’heure de fin ne peut pas être antérieure à l’heure de début.',
                ])
                ->withInput();
        }

        if ($startAt !== null && $endAt !== null && $endAt->lt($startAt)) {
            return back()
                ->withErrors([
                    'end_date' => 'La fin de l’activité ne peut pas être antérieure à son début.',
                ])
                ->withInput();
        }

        $version = $activityVersionService->recordChange(
            $activity,
            $user,
            function (Activity $lockedActivity) use (
                $validated,
                $categoryId,
                $startAt,
                $endAt,
                $hasTime,
            ): void {
                $lockedActivity->update([
                    'category_id' => $categoryId,
                    'title' => $validated['title'],
                    'description' => $validated['description'] ?? null,
                    'location' => $validated['location'] ?? null,
                    'start_at' => $startAt,
                    'end_at' => $endAt,
                    'has_time' => $hasTime,
                    'priority' => $validated['priority'],
                ]);
            },
            $validated['change_reason'] ?? 'Modification de l’activité',
        );

        $message = $version === null
            ? 'Aucune modification détectée.'
            : 'Activité modifiée avec succès.';

        if ($user->isSg()) {
            return redirect()
                ->route('sg.directions.show', $direction)
                ->with('success', $message);
        }

        if ($user->isAdmin()) {
            return redirect()
                ->route('admin.dashboard')
                ->with('success', $message);
        }

        return redirect()
            ->route('director.activities.index')
            ->with('success', $message);
    }

    /**
     * Reporte une activité, conserve le détail du report et crée une version pour les changements de dates.
     */
    public function postpone(Request $request, ActivityVersionService $activityVersionService, string $activity_id, ?Direction $direction = null,
    ): RedirectResponse {
        ['user' => $user, 'direction' => $direction, 'activity' => $activity] =
            $this->resolveActivityContext($request, $activity_id, $direction);

        abort_if($activity->status === 'ARCHIVED', 403);

        $validated = $request->validate([
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'has_time' => ['sometimes', 'boolean'],
            'start_time' => ['nullable', 'required_if:has_time,1', 'date_format:H:i'],
            'end_time' => ['nullable', 'required_if:has_time,1', 'date_format:H:i'],
            'reason' => ['required', 'string', 'max:2000'],
        ]);

        $hasTime = $request->boolean('has_time');
        $startAt = Carbon::parse(
            $validated['start_date'].' '.($hasTime ? $validated['start_time'] : '00:00')
        );
        $endAt = Carbon::parse(
            $validated['end_date'].' '.($hasTime ? $validated['end_time'] : '00:00')
        );

        if ($endAt->lt($startAt)) {
            return back()
                ->withErrors([
                    'end_date' => 'La fin de l’activité ne peut pas être antérieure à son début.',
                ])
                ->withInput();
        }

        $version = $activityVersionService->recordChange(
            $activity,
            $user,
            function (Activity $lockedActivity) use ($user, $startAt, $endAt, $hasTime, $validated): void {
                $previousStartAt = $lockedActivity->start_at;
                $previousEndAt = $lockedActivity->end_at;

                if (
                    $previousStartAt?->equalTo($startAt)
                    && $previousEndAt?->equalTo($endAt)
                    && (bool) $lockedActivity->has_time === $hasTime
                ) {
                    return;
                }

                ActivityReschedule::create([
                    'activity_id' => $lockedActivity->id,
                    'changed_by' => $user->id,
                    'previous_start_at' => $previousStartAt,
                    'previous_end_at' => $previousEndAt,
                    'new_start_at' => $startAt,
                    'new_end_at' => $endAt,
                    'reason' => $validated['reason'],
                    'created_at' => now(),
                ]);

                $lockedActivity->update([
                    'start_at' => $startAt,
                    'end_at' => $endAt,
                    'has_time' => $hasTime,
                ]);
            },
            $validated['reason'],
        );

        $message = $version === null
            ? 'Les dates de l’activité n’ont pas changé.'
            : 'Activité reportée avec succès.';

        if ($user->isSg()) {
            return redirect()
                ->route('sg.directions.show', $direction)
                ->with('success', $message);
        }

        return redirect()
            ->route('director.activities.index')
            ->with('success', $message);
    }

    // Archiver une activité, enregistre l’utilisateur qui a archivé et la date d’archivage.
    public function archive(Request $request, ActivityVersionService $activityVersionService, string $activity_id, ?Direction $direction = null,
    ): Response {
        ['user' => $user, 'direction' => $direction, 'activity' => $activity] =
            $this->resolveActivityContext($request, $activity_id, $direction);

        abort_if($activity->status === 'ARCHIVED', 403);

        $confirmedShareRemoval = $request->boolean('confirm_share_removal');
        $archived = DB::transaction(function () use (
            $activity,
            $activityVersionService,
            $confirmedShareRemoval,
            $user,
        ): bool {
            $lockedActivity = Activity::query()
                ->lockForUpdate()
                ->findOrFail($activity->getKey());
            abort_if($lockedActivity->status === 'ARCHIVED', 403);

            $activeShareIds = $this->activeShareIds($lockedActivity);

            if ($activeShareIds->isNotEmpty() && ! $confirmedShareRemoval) {
                return false;
            }

            $this->detachFromActiveShares($lockedActivity, $activeShareIds);

            $activityVersionService->recordChange(
                $lockedActivity,
                $user,
                function (Activity $activityToArchive) use ($user): void {
                    $activityToArchive->update([
                        'status' => 'ARCHIVED',
                        'archived_at' => now(),
                        'archived_by' => $user->id,
                    ]);
                },
                'Archivage de l’activité',
            );

            return true;
        });

        if (! $archived) {
            return response()->view('activities.confirm-share-removal', [
                'activity' => $activity,
                'direction' => $direction,
                'operation' => 'archive',
                'user' => $user,
            ]);
        }

        return ($user->isSg()
            ? redirect()->route('sg.directions.show', $direction)
            : redirect()->route('director.activities.index'))
            ->with('success', 'Activité archivée avec succès.');
    }

    public function archiveSg(
        Request $request,
        ActivityVersionService $activityVersionService,
        Direction $direction,
        string $activity_id,
    ): Response {
        return $this->archive($request, $activityVersionService, $activity_id, $direction);
    }

    // Désarchiver une activité, enregistre l’utilisateur qui a désarchivé et la date de désarchivage.
    public function unarchive(
        Request $request,
        ActivityVersionService $activityVersionService,
        string $activity_id,
        ?Direction $direction = null,
    ): RedirectResponse {
        ['user' => $user, 'direction' => $direction, 'activity' => $activity] =
            $this->resolveActivityContext($request, $activity_id, $direction);

        abort_if($activity->status !== 'ARCHIVED', 403);
        $statusBeforeArchive = $this->findStatusBeforeArchive($activity);

        $activityVersionService->recordChange(
            $activity,
            $user,
            function (Activity $lockedActivity) use ($statusBeforeArchive): void {
                $lockedActivity->update([
                    'status' => $statusBeforeArchive,
                    'archived_at' => null,
                    'archived_by' => null,
                ]);
            },
            'Désarchivage de l’activité',
        );

        return redirect()
            ->route('director.activities.index')
            ->with('success', 'Activité désarchivée avec succès.');
    }

    // Supprimer une activité, enregistre l’utilisateur qui a supprimé et la date de suppression.
    public function delete(Request $request, string $activity_id, ?Direction $direction = null): Response
    {
        ['user' => $user, 'direction' => $direction, 'activity' => $activity] =
            $this->resolveActivityContext($request, $activity_id, $direction);
        $confirmedShareRemoval = $request->boolean('confirm_share_removal');

        $deleted = DB::transaction(function () use (
            $activity,
            $confirmedShareRemoval,
            $user,
        ): bool {
            $lockedActivity = Activity::query()
                ->lockForUpdate()
                ->findOrFail($activity->getKey());

            $activeShareIds = $this->activeShareIds($lockedActivity);
            if ($activeShareIds->isNotEmpty() && ! $confirmedShareRemoval) {
                return false;
            }

            $this->detachFromActiveShares($lockedActivity, $activeShareIds);
            $lockedActivity->update([
                'deleted_by' => $user->id,
            ]);
            $lockedActivity->delete();

            return true;
        });

        if (! $deleted) {
            return response()->view('activities.confirm-share-removal', [
                'activity' => $activity,
                'direction' => $direction,
                'operation' => 'delete',
                'user' => $user,
            ]);
        }

        return ($user->isSg()
            ? redirect()->route('sg.directions.show', $direction)
            : redirect()->route('director.activities.index'))
            ->with('success', 'Activité supprimée avec succès.');
    }

    public function deleteSg(Request $request, Direction $direction, string $activity_id): Response
    {
        return $this->delete($request, $activity_id, $direction);
    }

    public function publishSg(
        Request $request,
        ActivityVersionService $activityVersionService,
        Direction $direction,
        string $activityId,
    ): RedirectResponse {
        return $this->publish($request, $activityVersionService, $activityId, $direction);
    }

    // Publier une activité
    // Publier une activité et enregistrer le changement dans l'historique.
    public function publish(Request $request, ActivityVersionService $activityVersionService, string $activityId, ?Direction $direction = null
    ): RedirectResponse {
        [
            'user' => $user,
            'direction' => $direction,
            'activity' => $activity
        ] = $this->resolveActivityContext(
            $request,
            $activityId,
            $direction
        );

        // Seuls le Directeur et le SG peuvent publier.
        abort_unless($user->isDirector() || $user->isSg(), 403);

        // Une activité archivée ne peut pas être publiée.
        abort_if($activity->status === 'ARCHIVED', 403);

        // Empêcher une nouvelle publication d'une activité déjà publiée.
        abort_if($activity->status === 'PUBLISHED', 403);

        $title = trim((string) $activity->title);
        if ($title === '' || mb_strlen($title) > 200) {
            return back()->withErrors([
                'title' => 'Le titre doit contenir entre 1 et 200 caractères avant publication.',
            ]);
        }

        if (! in_array($activity->priority, ['LOW', 'NORMAL', 'HIGH'], true)) {
            return back()->withErrors([
                'priority' => 'La priorité de l’activité est invalide.',
            ]);
        }

        // Une date de début est obligatoire pour publier.
        if ($activity->start_at === null) {
            return back()
                ->withErrors([
                    'start_date' => 'Une activité doit avoir une date de début pour être publiée.',
                ])
                ->withInput();
        }

        if ($activity->end_at !== null && $activity->end_at->lt($activity->start_at)) {
            return back()->withErrors([
                'end_date' => 'La fin de l’activité ne peut pas être antérieure à son début.',
            ]);
        }

        if ($activity->has_time
            && $activity->end_at !== null
            && $activity->end_at->toDateString() === $activity->start_at->toDateString()
            && $activity->end_at->format('H:i') < $activity->start_at->format('H:i')) {
            return back()->withErrors([
                'end_time' => 'L’heure de fin ne peut pas être antérieure à l’heure de début.',
            ]);
        }

        // Enregistrer la publication dans l'historique des versions.
        $version = $activityVersionService->recordChange(
            $activity,
            $user,
            function (Activity $lockedActivity): void {
                $lockedActivity->update([
                    'status' => 'PUBLISHED',
                ]);
            },
            'Publication de l’activité'
        );

        return back()->with(
            'success',
            'L’activité a été publiée avec succès.'
        );
    }

    /**
     * Vérifie l’accès de l’utilisateur et retourne l’activité avec sa direction.
     **/
    private function resolveActivityContext(Request $request, string $activityId, ?Direction $direction): array
    {
        $user = $request->user();

        abort_unless($user instanceof User, 401);

        $activity = Activity::query()->findOrFail($activityId);

        if ($user->isSg()) {
            abort_if($direction === null, 404);
        } elseif ($user->isDirector()) {
            $direction = $user->direction;

            abort_if($direction === null, 403);
        } else {
            abort(403);
        }

        abort_unless($user->canAccessDirection($direction), 403);
        abort_unless((int) $activity->direction_id === (int) $direction->id, 403);

        if ($user->isSg()) {
            abort_unless(
                $user->canManageActivity($activity),
                403,
                'Le SG ne peut gérer que ses propres activités.',
            );
            $this->authorize('manage', $activity);
        }

        return [
            'user' => $user,
            'direction' => $direction,
            'activity' => $activity,
        ];
    }

    /**
     * Retrouve le statut précédent à partir de la version qui a enregistré l’archivage.
     */
    private function findStatusBeforeArchive(Activity $activity): string
    {
        $archiveVersion = $activity->versions()
            ->where('change_reason', 'Archivage de l’activité')
            ->orderByDesc('version_number')
            ->get()
            ->first(function ($version): bool {
                $statusChange = data_get($version->snapshot, 'changes.status');

                return is_array($statusChange)
                    && in_array($statusChange['from'] ?? null, ['DRAFT', 'PUBLISHED'], true)
                    && ($statusChange['to'] ?? null) === 'ARCHIVED';
            });

        $status = data_get($archiveVersion?->snapshot, 'changes.status.from');

        return in_array($status, ['DRAFT', 'PUBLISHED'], true) ? $status : 'DRAFT';
    }

    /**
     * @return Collection<int, int>
     */
    private function activeShareIds(Activity $activity): Collection
    {
        return $activity->shares()
            ->where('activity_shares.status', 'ACTIVE')
            ->where('activity_shares.end_at', '>', now())
            ->pluck('activity_shares.id');
    }

    /**
     * @param  Collection<int, int>  $shareIds
     */
    private function detachFromActiveShares(Activity $activity, Collection $shareIds): void
    {
        if ($shareIds->isEmpty()) {
            return;
        }

        DB::table('activity_share_activities')
            ->where('activity_id', $activity->getKey())
            ->whereIn('share_id', $shareIds)
            ->delete();
    }

    /**
     * Retourne une catégorie active autorisée, ou la catégorie système si aucune n’est choisie.
     */
    private function findAvailableCategory(mixed $categoryId, Direction $direction): ?ActivityCategory
    {
        if ($categoryId !== null) {
            return ActivityCategory::query()
                ->whereKey($categoryId)
                ->where('is_active', true)
                ->where(function ($query) use ($direction): void {
                    $query->whereNull('direction_id')
                        ->orWhere('direction_id', $direction->id);
                })
                ->first();
        }

        return ActivityCategory::query()
            ->whereNull('direction_id')
            ->where('is_system', true)
            ->where('is_active', true)
            ->first();
    }

    /**
     * Enregistre les responsables et relie une personne à son compte MEH lorsque son courriel correspond.
     */
    private function createResponsibles(Activity $activity, array $responsibles): void
    {
        foreach ($responsibles as $responsible) {
            $email = strtolower(trim((string) ($responsible['email'] ?? '')));
            $account = null;

            if ($responsible['type'] === 'PERSON' && $email !== '') {
                $account = User::query()
                    ->whereRaw('LOWER(email) = ?', [$email])
                    ->first();
            }

            $fullName = $account === null ? trim($responsible['name']) : trim($account->firstname.' '.$account->name);

            $activity->people()->create([
                'person_type' => $responsible['type'],
                'user_id' => $account?->id,
                'full_name' => $fullName,
                'email' => $email !== '' ? $email : null,
                'participation_role' => null,
            ]);
        }
    }

    /**
     * Enregistre les liens de l’activité comme pièces jointes de type LINK.
     */
    private function createLinks(Activity $activity, User $user, array $links): void
    {
        foreach ($links as $link) {
            $activity->attachments()->create([
                'uploaded_by' => $user->id,
                'type' => ActivityAttachment::TYPE_LINK,
                'title' => $link['title'],
                'url' => $link['url'],
            ]);
        }
    }

    /**
     * Stocke les fichiers sur le disque privé et enregistre leurs métadonnées.
     *
     * @param  array<int, UploadedFile>  $files
     * @param  array<int, string>  $storedPaths
     */
    private function storeFiles(Activity $activity, User $user, array $files, array &$storedPaths): void
    {
        foreach ($files as $file) {
            $path = $file->store('activities/'.$activity->id, 'local');

            if (! is_string($path) || $path === '') {
                throw new RuntimeException('Le stockage d’une pièce jointe a échoué.');
            }

            $storedPaths[] = $path;

            $activity->attachments()->create([
                'uploaded_by' => $user->id,
                'type' => ActivityAttachment::TYPE_FILE,
                'title' => $file->getClientOriginalName(),
                'original_filename' => $file->getClientOriginalName(),
                'storage_path' => $path,
                'mime_type' => $file->getMimeType(),
                'size_bytes' => (int) $file->getSize(),
            ]);
        }
    }

    /**
     * Supprime les fichiers déjà stockés si la transaction de création échoue.
     *
     * @param  array<int, string>  $storedPaths
     */
    private function removeStoredFilesAfterFailure(array $storedPaths): void
    {
        foreach ($storedPaths as $path) {
            try {
                $deleted = Storage::disk('local')->delete($path);
            } catch (Throwable $cleanupException) {
                Log::error('Impossible de supprimer une pièce jointe après l’échec de la création.', [
                    'path' => $path,
                    'exception' => $cleanupException,
                ]);

                continue;
            }

            if (! $deleted) {
                Log::error('Le stockage a refusé la suppression d’une pièce jointe après l’échec de la création.', [
                    'path' => $path,
                ]);
            }
        }
    }
}
