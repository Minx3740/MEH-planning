<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\ActivityShare;
use App\Models\ShareVisitor;
use App\Models\ShareVisitorAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class ShareAccessService
{
    public function findActiveShare(string $token): ActivityShare
    {
        $share = ActivityShare::query()
            ->where('public_token_hash', hash('sha256', $token))
            ->firstOrFail();

        abort_unless(
            $share->status === 'ACTIVE'
                && $share->end_at !== null
                && $share->end_at->isFuture(),
            404,
        );

        return $share;
    }

    public function visitorForRequest(Request $request, ActivityShare $share): ?ShareVisitor
    {
        $token = $request->cookie($this->cookieName($share));

        if (! is_string($token) || $token === '') {
            return null;
        }

        $access = ShareVisitorAccess::query()
            ->with('visitor')
            ->where('token_hash', hash('sha256', $token))
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->first();

        $visitor = $access?->visitor;

        if (
            $visitor === null
            || (int) $visitor->share_id !== (int) $share->getKey()
            || $visitor->email_verified_at === null
            || $visitor->revoked_at !== null
        ) {
            return null;
        }

        return $visitor;
    }

    public function requireVisitor(Request $request, ActivityShare $share): ShareVisitor
    {
        $visitor = $this->visitorForRequest($request, $share);

        abort_unless($visitor instanceof ShareVisitor, 403);

        return $visitor;
    }

    public function cookieName(ActivityShare $share): string
    {
        return 'meh_share_access_'.$share->getKey();
    }

    /**
     * @return Collection<int, Activity>
     */
    public function publishedActivities(ActivityShare $share): Collection
    {
        return $share->activities()
            ->where('activities.status', 'PUBLISHED')
            ->whereNull('activities.archived_at')
            ->with('attachments')
            ->orderBy('activities.start_at')
            ->orderBy('activities.id')
            ->get();
    }
}
