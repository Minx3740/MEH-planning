<?php

namespace App\Http\Controllers\Directeur;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Direction;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DirecteurController extends Controller
{
    public function index(): View
    {
        return view('dashboard.director.home', [
            'pageTitle' => 'Accueil de la direction',
        ]);
    }

    public function activities(Request $request): View
    {
        $user = $request->user();

        abort_if($user->direction_id === null, 403);

        $direction = Direction::query()->findOrFail($user->direction_id);

        $activityQuery = Activity::query()
            ->where('direction_id', $direction->id)
            ->whereNull('archived_at');

        $activityStats = [
            'total' => (clone $activityQuery)->count(),
            'drafts' => (clone $activityQuery)->where('status', 'DRAFT')->count(),
            'upcoming' => (clone $activityQuery)
                ->whereNotNull('start_at')
                ->whereDate('start_at', '>=', today())
                ->count(),
        ];

        $activities = (clone $activityQuery)
            ->with(['creator.role', 'category'])
            ->orderByDesc('created_at')
            ->paginate(12)
            ->withQueryString();

        return view('dashboard.director.activities.index', [
            'user' => $user,
            'pageTitle' => 'Activités de la direction',
            'activityStats' => $activityStats,
            'activities' => $activities,
            'direction' => $direction,
        ]);
    }

    public function archivedActivities(Request $request): View
    {
        $user = $request->user();

        abort_if($user->direction_id === null, 403);

        $direction = Direction::query()->findOrFail($user->direction_id);
        $activities = Activity::query()
            ->where('direction_id', $direction->id)
            ->whereNotNull('archived_at')
            ->with(['creator.role', 'category'])
            ->orderByDesc('archived_at')
            ->paginate(12)
            ->withQueryString();

        return view('dashboard.director.activities.archived', [
            'user' => $user,
            'pageTitle' => 'Activités archivées',
            'activities' => $activities,
            'direction' => $direction,
        ]);
    }
}
