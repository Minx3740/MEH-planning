<?php

namespace App\Http\Controllers\Directeur;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\ActivityShare;
use App\Models\ShareVisitor;
use App\Models\ShareVisitorAccess;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ActivityShareController extends Controller
{
    public function index(Request $request): View
    {
        $user = $this->director($request);
        $shares = ActivityShare::query()
            ->where('created_by', $user->getKey())
            ->where('direction_id', $user->direction_id)
            ->with(['activities' => static fn ($query) => $query->orderBy('start_at')])
            ->withCount([
                'visitors as verified_visitors_count' => static fn ($query) => $query
                    ->whereNotNull('email_verified_at'),
            ])
            ->orderByDesc('created_at')
            ->paginate(12)
            ->withQueryString();

        return view('dashboard.director.shares.index', [
            'shares' => $shares,
            'pageTitle' => 'Partages',
        ]);
    }

    public function create(Request $request): View
    {
        $user = $this->director($request);

        return $this->shareFormView($user, null, 'Créer un partage');
    }

    public function createFromActivity(Request $request, int $activity): View
    {
        $user = $this->director($request);
        $activity = Activity::query()
            ->whereKey($activity)
            ->where('direction_id', $user->direction_id)
            ->where('status', 'PUBLISHED')
            ->whereNull('archived_at')
            ->with(['category', 'creator'])
            ->firstOrFail();

        return view('dashboard.director.shares.add-activity', [
            'activity' => $activity,
            'shares' => $this->activeShares($user),
            'pageTitle' => 'Ajouter à un partage',
        ]);
    }

    public function storeFromActivity(Request $request, int $activity): RedirectResponse
    {
        $user = $this->director($request);
        $validated = $request->validate([
            'target' => ['required', 'in:existing,new'],
            'share_id' => ['nullable', 'required_if:target,existing', 'integer'],
            'title' => ['nullable', 'required_if:target,new', 'string', 'max:200'],
            'duration_hours' => ['nullable', 'required_if:target,new', 'integer', 'in:24,168,720'],
        ]);

        [$activityShare, $alreadyIncluded] = DB::transaction(function () use ($user, $activity, $validated): array {
            $this->lockAndValidateActivities([$activity], $user);
            $activityModel = Activity::query()->findOrFail($activity);

            if ($validated['target'] === 'existing') {
                $activityShare = ActivityShare::query()
                    ->whereKey((int) $validated['share_id'])
                    ->where('created_by', $user->getKey())
                    ->where('direction_id', $user->direction_id)
                    ->where('status', 'ACTIVE')
                    ->where('end_at', '>', now())
                    ->lockForUpdate()
                    ->firstOrFail();
            } else {
                $token = Str::random(64);
                $activityShare = ActivityShare::query()->create([
                    'created_by' => $user->getKey(),
                    'direction_id' => $user->direction_id,
                    'title' => $validated['title'],
                    'scope_type' => 'ACTIVITY_LIST',
                    'public_token_hash' => hash('sha256', $token),
                    'public_token_encrypted' => Crypt::encryptString($token),
                    'start_at' => now(),
                    'duration_hours' => (int) $validated['duration_hours'],
                    'status' => 'ACTIVE',
                ]);
                $activityShare->forceFill([
                    'end_at' => $activityShare->created_at
                        ->copy()
                        ->addHours((int) $validated['duration_hours']),
                ])->save();
            }

            $alreadyIncluded = $activityShare->activities()
                ->whereKey($activityModel->getKey())
                ->exists();
            $activityShare->activities()->syncWithoutDetaching([$activityModel->getKey()]);

            return [$activityShare, $alreadyIncluded];
        });

        return redirect()
            ->route('director.shares.edit', $activityShare)
            ->with(
                'success',
                $alreadyIncluded
                    ? 'Cette activité était déjà présente dans le partage.'
                    : 'L’activité a été ajoutée au partage.',
            );
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $this->director($request);
        $validated = $this->validatedShare($request);
        $token = Str::random(64);

        $share = DB::transaction(function () use ($user, $validated, $token): ActivityShare {
            $activityIds = $validated['activities'] ?? [];
            $this->lockAndValidateActivities($activityIds, $user);

            $share = ActivityShare::query()->create([
                'created_by' => $user->getKey(),
                'direction_id' => $user->direction_id,
                'title' => $validated['title'],
                'scope_type' => 'ACTIVITY_LIST',
                'public_token_hash' => hash('sha256', $token),
                'public_token_encrypted' => Crypt::encryptString($token),
                'start_at' => now(),
                'duration_hours' => (int) $validated['duration_hours'],
                'status' => 'ACTIVE',
            ]);
            $share->forceFill([
                'end_at' => $share->created_at->copy()->addHours((int) $validated['duration_hours']),
            ])->save();
            $share->activities()->sync($activityIds);

            return $share;
        });

        return redirect()
            ->route('director.shares.edit', $share)
            ->with('success', 'Le partage a été créé. Vous pouvez maintenant copier son lien actif.');
    }

    public function edit(Request $request, int $share): View
    {
        $user = $this->director($request);
        $activityShare = $this->ownedShare($user, $share);

        return $this->shareFormView($user, $activityShare, 'Gérer le partage');
    }

    public function update(Request $request, int $share): RedirectResponse
    {
        $user = $this->director($request);
        $activityShare = $this->ownedShare($user, $share);
        $validated = $this->validatedShare($request);

        DB::transaction(function () use ($activityShare, $user, $validated): void {
            $activityIds = $validated['activities'] ?? [];
            $this->lockAndValidateActivities($activityIds, $user);

            $activityShare->update([
                'title' => $validated['title'],
                'duration_hours' => (int) $validated['duration_hours'],
                'end_at' => $activityShare->created_at
                    ->copy()
                    ->addHours((int) $validated['duration_hours']),
            ]);
            $activityShare->activities()->sync($activityIds);
        });

        return redirect()
            ->route('director.shares.edit', $activityShare)
            ->with('success', 'Le partage a été mis à jour.');
    }

    public function regenerateLink(Request $request, int $share): RedirectResponse
    {
        $user = $this->director($request);
        $activityShare = $this->ownedShare($user, $share);
        abort_unless(
            $activityShare->status === 'ACTIVE'
                && $activityShare->end_at !== null
                && $activityShare->end_at->isFuture(),
            403,
        );

        $token = Str::random(64);
        $activityShare->update([
            'public_token_hash' => hash('sha256', $token),
            'public_token_encrypted' => Crypt::encryptString($token),
        ]);

        return redirect()
            ->route('director.shares.edit', $activityShare)
            ->with('success', 'Le lien a été renouvelé. L’ancien lien est invalide; utilisez « Copier le lien actif » pour le récupérer.');
    }

    public function activeLink(Request $request, int $share): JsonResponse|Response
    {
        $user = $this->director($request);
        $activityShare = $this->ownedShare($user, $share);
        abort_unless(
            $activityShare->status === 'ACTIVE'
                && $activityShare->end_at !== null
                && $activityShare->end_at->isFuture()
                && is_string($activityShare->public_token_encrypted)
                && $activityShare->public_token_encrypted !== '',
            404,
        );

        $token = Crypt::decryptString($activityShare->public_token_encrypted);
        $url = route('public-shares.show', ['shareToken' => $token]);

        if ($request->expectsJson()) {
            return response()
                ->json(['url' => $url])
                ->header('Cache-Control', 'private, no-store');
        }

        return response($this->shareFormView(
            $user,
            $activityShare,
            'Gérer le partage',
            $url,
        ))->header('Cache-Control', 'private, no-store');
    }

    public function setStatus(Request $request, int $share): RedirectResponse
    {
        $user = $this->director($request);
        $activityShare = $this->ownedShare($user, $share);
        $validated = $request->validate([
            'status' => ['required', 'in:DISABLED'],
        ]);

        $activityShare->update(['status' => $validated['status']]);

        return redirect()
            ->route('director.shares.edit', $activityShare)
            ->with('success', 'Le statut du partage a été mis à jour.');
    }

    public function destroy(Request $request, int $share): RedirectResponse
    {
        $user = $this->director($request);
        $activityShare = $this->ownedShare($user, $share);
        $activityShare->update(['status' => 'DISABLED']);
        $activityShare->delete();

        return redirect()
            ->route('director.shares.index')
            ->with('success', 'Le partage a été supprimé.');
    }

    public function revokeVisitor(Request $request, int $share, int $visitor): RedirectResponse
    {
        $user = $this->director($request);
        $activityShare = $this->ownedShare($user, $share);
        $shareVisitor = ShareVisitor::query()
            ->whereKey($visitor)
            ->where('share_id', $activityShare->getKey())
            ->whereNotNull('email_verified_at')
            ->firstOrFail();

        DB::transaction(function () use ($shareVisitor): void {
            $shareVisitor->update(['revoked_at' => now()]);
            ShareVisitorAccess::query()
                ->where('share_visitor_id', $shareVisitor->getKey())
                ->whereNull('revoked_at')
                ->update(['revoked_at' => now()]);
        });

        return redirect()
            ->route('director.shares.edit', $activityShare)
            ->with('success', 'L’accès de ce visiteur a été révoqué.');
    }

    private function director(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->isDirector(), 403);
        abort_if($user->direction_id === null, 403);

        return $user;
    }

    private function ownedShare(User $user, int $share): ActivityShare
    {
        return ActivityShare::query()
            ->whereKey($share)
            ->where('created_by', $user->getKey())
            ->where('direction_id', $user->direction_id)
            ->firstOrFail();
    }

    /**
     * @return array{title: string, duration_hours: string, activities?: array<int, string>}
     */
    private function validatedShare(Request $request): array
    {
        if ($request->missing('duration_hours')) {
            $request->merge(['duration_hours' => 24]);
        }

        return $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'duration_hours' => ['required', 'integer', 'in:24,168,720'],
            'activities' => ['nullable', 'array'],
            'activities.*' => ['required', 'integer', 'distinct'],
        ]);
    }

    /**
     * @param  array<int, int|string>  $activityIds
     */
    private function lockAndValidateActivities(array $activityIds, User $user): void
    {
        if ($activityIds === []) {
            return;
        }

        $activities = Activity::query()
            ->whereIn('id', $activityIds)
            ->where('direction_id', $user->direction_id)
            ->where('status', 'PUBLISHED')
            ->whereNull('archived_at')
            ->lockForUpdate()
            ->get();

        if ($activities->count() !== count(array_unique($activityIds))) {
            throw ValidationException::withMessages([
                'activities' => 'Seules les activités publiées de votre direction peuvent être partagées.',
            ]);
        }
    }

    private function availableActivities(User $user): Collection
    {
        return Activity::query()
            ->where('direction_id', $user->direction_id)
            ->where('status', 'PUBLISHED')
            ->whereNull('archived_at')
            ->with(['creator', 'category'])
            ->orderBy('start_at')
            ->orderBy('title')
            ->get();
    }

    private function activeShares(User $user): Collection
    {
        return ActivityShare::query()
            ->where('created_by', $user->getKey())
            ->where('direction_id', $user->direction_id)
            ->where('status', 'ACTIVE')
            ->where('end_at', '>', now())
            ->orderBy('title')
            ->get();
    }

    private function shareFormView(
        User $user,
        ?ActivityShare $share,
        string $pageTitle,
        ?string $shareUrl = null,
    ): View {
        if ($share !== null) {
            $share->load([
                'activities' => static fn ($query) => $query->orderBy('start_at'),
                'visitors' => static fn ($query) => $query
                    ->whereNotNull('email_verified_at')
                    ->orderBy('name'),
            ]);
        }

        return view('dashboard.director.shares.form', [
            'share' => $share,
            'shareUrl' => $shareUrl,
            'activities' => $this->availableActivities($user),
            'pageTitle' => $pageTitle,
        ]);
    }
}
