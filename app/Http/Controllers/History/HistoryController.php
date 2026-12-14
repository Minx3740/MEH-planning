<?php

namespace App\Http\Controllers\History;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Direction;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HistoryController extends Controller
{
    public function index(Request $request): View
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

        return view('dashboard.director.activities.historique', [
            'user' => $user,
            'pageTitle' => 'Historique de la direction',
            'activityStats' => $activityStats,
            'activities' => $activities,
            'direction' => $direction,

        ]);
    }
}
