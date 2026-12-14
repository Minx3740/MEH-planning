<?php

namespace App\Http\Controllers;

use App\Mail\ShareEmailVerificationMail;
use App\Models\ActivityAttachment;
use App\Models\ActivityShare;
use App\Models\ShareVisitor;
use App\Services\ShareAccessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicActivityShareController extends Controller
{
    public function show(Request $request, string $shareToken, ShareAccessService $access): View
    {
        $share = $access->findActiveShare($shareToken);
        $visitor = $access->visitorForRequest($request, $share);

        if ($visitor === null) {
            return view('public.shares.identify', [
                'share' => $share,
                'shareToken' => $shareToken,
            ]);
        }

        $activitiesByMonth = $access->publishedActivities($share)
            ->groupBy(static fn ($activity): string => $activity->start_at?->format('Y-m') ?? 'sans-date');

        return view('public.shares.show', [
            'share' => $share,
            'visitor' => $visitor,
            'shareToken' => $shareToken,
            'activitiesByMonth' => $activitiesByMonth,
        ]);
    }

    public function requestVerification(
        Request $request,
        string $shareToken,
        ShareAccessService $access,
    ): RedirectResponse {
        $share = $access->findActiveShare($shareToken);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:191'],
        ]);
        $email = mb_strtolower(trim($validated['email']));
        $verificationToken = Str::random(64);

        $visitor = DB::transaction(function () use ($share, $validated, $email, $verificationToken): ?ShareVisitor {
            $visitor = ShareVisitor::query()
                ->where('share_id', $share->getKey())
                ->where('email', $email)
                ->lockForUpdate()
                ->first();

            if ($visitor?->revoked_at !== null) {
                return null;
            }

            if ($visitor === null) {
                $visitor = new ShareVisitor([
                    'name' => trim($validated['name']),
                    'email' => $email,
                ]);
                $visitor->share_id = $share->getKey();
            } else {
                $visitor->pending_name = trim($validated['name']);
            }

            $visitor->verification_token_hash = hash('sha256', $verificationToken);
            $visitor->verification_expires_at = now()->addHour();
            $visitor->save();

            return $visitor;
        });

        if ($visitor instanceof ShareVisitor) {
            Mail::to($email)->send(new ShareEmailVerificationMail(
                (string) $share->title,
                route('public-shares.verify', [
                    'shareToken' => $shareToken,
                    'verificationToken' => $verificationToken,
                ]),
            ));
        }

        return redirect()
            ->route('public-shares.show', ['shareToken' => $shareToken])
            ->with('status', 'Si cette adresse peut être vérifiée pour ce partage, un lien de confirmation vient de lui être envoyé.');
    }

    public function verify(
        string $shareToken,
        string $verificationToken,
        ShareAccessService $access,
    ): View {
        $share = $access->findActiveShare($shareToken);
        $visitor = $this->findPendingVisitor($share, $verificationToken);

        return view('public.shares.confirm-email', [
            'share' => $share,
            'visitor' => $visitor,
            'shareToken' => $shareToken,
            'verificationToken' => $verificationToken,
        ]);
    }

    public function confirm(
        Request $request,
        string $shareToken,
        string $verificationToken,
        ShareAccessService $access,
    ): RedirectResponse {
        $share = $access->findActiveShare($shareToken);
        $verificationHash = hash('sha256', $verificationToken);
        $visitorAccessToken = Str::random(64);

        $visitor = DB::transaction(function () use (
            $share,
            $verificationHash,
            $visitorAccessToken,
        ): ShareVisitor {
            $visitor = ShareVisitor::query()
                ->where('share_id', $share->getKey())
                ->where('verification_token_hash', $verificationHash)
                ->where('verification_expires_at', '>', now())
                ->whereNull('revoked_at')
                ->lockForUpdate()
                ->firstOrFail();

            $visitor->update([
                'name' => $visitor->pending_name ?? $visitor->name,
                'pending_name' => null,
                'verification_token_hash' => null,
                'verification_expires_at' => null,
                'email_verified_at' => now(),
            ]);

            $visitor->accesses()->create([
                'token_hash' => hash('sha256', $visitorAccessToken),
                'expires_at' => now()->addDays(30),
            ]);

            return $visitor;
        });

        return redirect()
            ->route('public-shares.show', ['shareToken' => $shareToken])
            ->withCookie(cookie(
                $access->cookieName($share),
                $visitorAccessToken,
                60 * 24 * 30,
                '/',
                null,
                $request->isSecure(),
                true,
                false,
                'lax',
            ));
    }

    public function downloadAttachment(
        Request $request,
        string $shareToken,
        int $attachment,
        ShareAccessService $access,
    ): StreamedResponse {
        $share = $access->findActiveShare($shareToken);
        $access->requireVisitor($request, $share);

        $activityAttachment = ActivityAttachment::query()
            ->whereKey($attachment)
            ->where('type', ActivityAttachment::TYPE_FILE)
            ->whereHas('activity', static function ($query) use ($share): void {
                $query->where('status', 'PUBLISHED')
                    ->whereNull('archived_at')
                    ->whereHas('shares', static fn ($shares) => $shares->whereKey($share->getKey()));
            })
            ->firstOrFail();

        $disk = Storage::disk('local');
        abort_unless(
            is_string($activityAttachment->storage_path)
                && $activityAttachment->storage_path !== ''
                && $disk->exists($activityAttachment->storage_path),
            404,
        );

        return $disk->download(
            $activityAttachment->storage_path,
            $activityAttachment->original_filename ?? $activityAttachment->title,
        );
    }

    private function findPendingVisitor(ActivityShare $share, string $verificationToken): ShareVisitor
    {
        return ShareVisitor::query()
            ->where('share_id', $share->getKey())
            ->where('verification_token_hash', hash('sha256', $verificationToken))
            ->where('verification_expires_at', '>', now())
            ->whereNull('revoked_at')
            ->firstOrFail();
    }
}
