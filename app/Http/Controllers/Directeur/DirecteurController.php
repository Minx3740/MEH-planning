<?php

namespace App\Http\Controllers\Directeur;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Direction;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DirecteurController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        abort_if($user->direction_id === null, 403);

        $direction = Direction::query()->findOrFail($user->direction_id);

        $calendarEvents = Activity::query()
            ->where('direction_id', $direction->id)
            ->where('status', 'PUBLISHED')
            ->get(['id', 'title', 'start_at', 'end_at', 'has_time'])
            ->map(fn (Activity $activity): array => $this->toCalendarEvent($activity))
            ->values();

        return view('dashboard.director.home', [
            'pageTitle' => 'Accueil de la direction',
            'calendarEvents' => $calendarEvents,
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

        $publishedActivitiesQuery = (clone $activityQuery)
            ->where('status', 'PUBLISHED');

        $activities = (clone $publishedActivitiesQuery)
            ->with(['creator.role', 'category'])
            ->orderByDesc('created_at')
            ->paginate(12)
            ->withQueryString();

        $calendarEvents = (clone $publishedActivitiesQuery)
            ->get(['id', 'title', 'start_at', 'end_at', 'has_time'])
            ->map(fn (Activity $activity): array => $this->toCalendarEvent($activity))
            ->values();

        return view('dashboard.director.activities.index', [
            'user' => $user,
            'pageTitle' => 'Activités de la direction',
            'activityStats' => $activityStats,
            'activities' => $activities,
            'calendarEvents' => $calendarEvents,
            'direction' => $direction,
        ]);
    }

    /**
     * @return array{id: int, title: string, start: ?string, end: ?string, allDay: bool}
     */
    private function toCalendarEvent(Activity $activity): array
    {
        $allDay = ! $activity->has_time;

        return [
            'id' => $activity->id,
            'title' => $activity->title,
            'start' => $allDay
                ? $activity->start_at?->toDateString()
                : $activity->start_at?->toIso8601String(),
            'end' => $activity->end_at === null
                ? null
                : ($allDay
                    ? $activity->end_at->copy()->addDay()->toDateString()
                    : $activity->end_at->toIso8601String()),
            'allDay' => $allDay,
        ];
    }

    public function draftActivities(Request $request): View
    {
        $user = $request->user();

        abort_if($user->direction_id === null, 403);

        $direction = Direction::query()->findOrFail($user->direction_id);
        $activities = Activity::query()
            ->where('direction_id', $direction->id)
            ->where('status', 'DRAFT')
            ->whereNull('archived_at')
            ->with(['creator.role', 'category'])
            ->orderByDesc('created_at')
            ->paginate(12)
            ->withQueryString();

        return view('dashboard.director.activities.drafts', [
            'user' => $user,
            'pageTitle' => 'Activités en brouillon',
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
