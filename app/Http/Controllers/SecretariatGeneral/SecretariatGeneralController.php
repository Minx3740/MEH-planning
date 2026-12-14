<?php

namespace App\Http\Controllers\SecretariatGeneral;

use App\Http\Controllers\Controller;
use App\Models\Direction;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SecretariatGeneralController extends Controller
{
    public function index(): View
    {
        return view('dashboard.sg.home', [
            'pageTitle' => 'Accueil du Secrétariat général',
        ]);
    }

    public function directionsIndex(Request $request): View
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $directions = $this->getDashboardDirections($user);

        return view('dashboard.sg.directions.index', [
            'directions' => $directions,
            'statistics' => [
                'directions' => $directions->count(),
                'directors' => $directions->sum(
                    static fn (Direction $direction): int => $direction->users->count(),
                ),
                'activities' => $directions->sum(
                    static fn (Direction $direction): int => (int) $direction->active_activities_count,
                ),
            ],
            'user' => $request->user(),
            'pageTitle' => 'Directions',
        ]);
    }

    public function show(Request $request, Direction $directionSelected): View
    {
        $directionSelected->loadMissing('group');
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $activities = $directionSelected->activities()
            ->whereNull('archived_at')
            ->where('status', '!=', 'ARCHIVED')
            ->where(function (Builder $query) use ($user): void {
                $query->where('status', 'PUBLISHED')
                    ->orWhere(function (Builder $draftQuery) use ($user): void {
                        $draftQuery
                            ->where('status', 'DRAFT')
                            ->where('created_by', $user->getKey());
                    });
            })
            ->with(['creator.role', 'category'])
            ->orderByDesc('created_at')
            ->paginate(12)
            ->withQueryString();
        $directeur = $directionSelected->users()
            ->where('status', 'ACTIVE')
            ->whereHas('role', static function (Builder $query): void {
                $query->where('code', Role::DIRECTEUR);
            })
            ->orderBy('firstname')
            ->orderBy('name')
            ->first();

        return view('dashboard.sg.directions.show', [
            'activities' => $activities,
            'directeur' => $directeur,
            'directionSelected' => $directionSelected,
            'user' => $request->user(),
            'pageTitle' => $directionSelected->name,
        ]);
    }

    /**
     * @return Collection<int, Direction>
     */
    private function getDashboardDirections(User $user): Collection
    {
        return Direction::query()
            ->with('group')
            ->with([
                'users' => static function (HasMany $query): void {
                    $query->where('status', 'ACTIVE')
                        ->whereHas('role', static function (Builder $roleQuery): void {
                            $roleQuery->where('code', Role::DIRECTEUR);
                        })
                        ->orderBy('firstname')
                        ->orderBy('name');
                },
            ])
            ->withCount([
                'activities as active_activities_count' => function (Builder $query) use ($user): void {
                    $query
                        ->whereNull('archived_at')
                        ->where('status', '!=', 'ARCHIVED')
                        ->where(function (Builder $visibleQuery) use ($user): void {
                            $visibleQuery
                                ->where('status', 'PUBLISHED')
                                ->orWhere(function (Builder $draftQuery) use ($user): void {
                                    $draftQuery
                                        ->where('status', 'DRAFT')
                                        ->where('created_by', $user->getKey());
                                });
                        });
                },
            ])
            ->orderBy('group_id')
            ->orderBy('name')
            ->get();
    }
}
