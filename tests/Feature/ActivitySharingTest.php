<?php

namespace Tests\Feature;

use App\Http\Middleware\TrackUserSession;
use App\Mail\ShareEmailVerificationMail;
use App\Models\Activity;
use App\Models\ActivityAttachment;
use App\Models\ActivityShare;
use App\Models\Direction;
use App\Models\Group;
use App\Models\Role;
use App\Models\ShareVisitor;
use App\Models\ShareVisitorAccess;
use App\Models\User;
use App\Services\ShareAccessService;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

final class ActivitySharingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(TrackUserSession::class);
        Mail::fake();
        Storage::fake('local');
    }

    public function test_director_can_share_published_activities_from_their_direction_only(): void
    {
        $direction = $this->makeDirection('Share owner');
        $otherDirection = $this->makeDirection('Share other');
        $director = $this->makeUser(Role::DIRECTEUR, $direction, 'share-owner');
        $sg = $this->makeUser(Role::SG, null, 'share-sg');
        $otherDirector = $this->makeUser(Role::DIRECTEUR, $otherDirection, 'share-other');

        $sgActivity = $this->makeActivity($direction, $sg, 'SG published activity', 'PUBLISHED');
        $directorActivity = $this->makeActivity($direction, $director, 'Director published activity', 'PUBLISHED');
        $draft = $this->makeActivity($direction, $sg, 'SG draft activity', 'DRAFT');
        $outside = $this->makeActivity($otherDirection, $otherDirector, 'Other direction activity', 'PUBLISHED');

        $this->actingAs($director)
            ->get(route('director.shares.create'))
            ->assertOk()
            ->assertSee('24 heures')
            ->assertSee('SG published activity')
            ->assertSee('Rechercher par titre')
            ->assertSee('Sélectionner les résultats');

        $response = $this->actingAs($director)->post(route('director.shares.store'), [
            'title' => 'Direction priorities',
            'duration_hours' => 168,
            'activities' => [$sgActivity->id, $directorActivity->id],
        ]);

        $response->assertRedirect();
        $share = ActivityShare::query()->where('title', 'Direction priorities')->sole();
        $this->assertSame($director->id, $share->created_by);
        $this->assertSame($direction->id, $share->direction_id);
        $this->assertSame(168, $share->duration_hours);
        $this->assertTrue($share->end_at->equalTo($share->created_at->copy()->addDays(7)));
        $this->assertEqualsCanonicalizing(
            [$sgActivity->id, $directorActivity->id],
            $share->activities()->pluck('activities.id')->all(),
        );

        $this->assertNull($response->getSession()->get('share_url'));
        $publicToken = Crypt::decryptString($share->public_token_encrypted);
        $shareUrl = route('public-shares.show', ['shareToken' => $publicToken]);

        $this->get(route('director.shares.edit', $share))
            ->assertOk()
            ->assertSee('Copier le lien actif')
            ->assertDontSee($shareUrl);

        $activeLinkResponse = $this->postJson(route('director.shares.active-link', $share))
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private');
        $this->assertSame($shareUrl, $activeLinkResponse->json('url'));
        $this->assertSame(hash('sha256', $publicToken), $share->public_token_hash);
        $this->assertNotSame($publicToken, $share->public_token_hash);
        $this->assertSame($publicToken, Crypt::decryptString($share->public_token_encrypted));
        $this->assertArrayNotHasKey('public_token_encrypted', $share->toArray());

        $this->actingAs($otherDirector)
            ->postJson(route('director.shares.active-link', $share))
            ->assertNotFound();
        $this->actingAs($sg)
            ->postJson(route('director.shares.active-link', $share))
            ->assertForbidden();
        $this->actingAs($director);

        $this->get(route('director.shares.index'))
            ->assertOk()
            ->assertSee('Direction priorities');
        $this->post(route('director.shares.active-link', $share))
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee($shareUrl)
            ->assertSee('Partager le lien')
            ->assertSee('Copier le lien');

        $this->get(route('director.shares.edit', $share))
            ->assertOk()
            ->assertSee('Générer un nouveau lien à partager')
            ->assertSee('Le nouveau lien pourra ensuite être récupéré')
            ->assertSee('Visiteurs identifiés');

        $this->actingAs($this->makeUser(Role::SG, null, 'share-non-owner'))
            ->get(route('director.shares.edit', $share))
            ->assertForbidden();

        $this->actingAs($director)->put(route('director.shares.update', $share), [
            'title' => 'Invalid selection',
            'duration_hours' => 24,
            'activities' => [$draft->id],
        ])->assertSessionHasErrors('activities');

        $this->put(route('director.shares.update', $share), [
            'title' => 'Invalid direction',
            'duration_hours' => 24,
            'activities' => [$outside->id],
        ])->assertSessionHasErrors('activities');

        $createdAt = $share->created_at;
        $this->put(route('director.shares.update', $share), [
            'title' => 'Updated direction priorities',
            'duration_hours' => 720,
            'activities' => [$sgActivity->id],
        ])->assertRedirect();
        $share->refresh();
        $this->assertSame('Updated direction priorities', $share->title);
        $this->assertTrue($share->end_at->equalTo($createdAt->copy()->addDays(30)));
        $this->assertEquals([$sgActivity->id], $share->activities()->pluck('activities.id')->all());

        $rotatedLinkResponse = $this->post(route('director.shares.link', $share))->assertRedirect();
        $this->assertNull($rotatedLinkResponse->getSession()->get('share_url'));
        $share->refresh();
        $rotatedUrl = $this->postJson(route('director.shares.active-link', $share))
            ->assertOk()
            ->json('url');
        $rotatedToken = basename((string) parse_url($rotatedUrl, PHP_URL_PATH));
        $this->assertNotSame($publicToken, $rotatedToken);
        $this->assertSame($rotatedToken, Crypt::decryptString($share->public_token_encrypted));
        $this->get(route('public-shares.show', ['shareToken' => $publicToken]))->assertNotFound();
        $this->get(route('public-shares.show', ['shareToken' => $rotatedToken]))->assertOk();

        $defaultShareResponse = $this->post(route('director.shares.store'), [
            'title' => 'Default duration',
            'activities' => [],
        ])->assertRedirect();
        $defaultShare = ActivityShare::query()->where('title', 'Default duration')->sole();
        $this->assertSame(24, $defaultShare->duration_hours);
        $this->assertTrue($defaultShare->end_at->equalTo($defaultShare->created_at->copy()->addDay()));

        $defaultShareToken = basename((string) parse_url(
            $this->postJson(route('director.shares.active-link', $defaultShare))
                ->assertOk()
                ->json('url'),
            PHP_URL_PATH,
        ));
        $this->delete(route('director.shares.destroy', $defaultShare))->assertRedirect();
        $this->assertSoftDeleted($defaultShare);
        $this->get(route('public-shares.show', ['shareToken' => $defaultShareToken]))->assertNotFound();

        $this->post(route('director.shares.status', $share), [
            '_method' => 'PATCH',
            'status' => 'DISABLED',
        ])->assertRedirect();
        $this->assertSame('DISABLED', $share->fresh()->status);
        $this->postJson(route('director.shares.active-link', $share))->assertNotFound();
        $this->get(route('public-shares.show', ['shareToken' => $publicToken]))->assertNotFound();
    }

    public function test_director_can_add_published_activities_from_their_list_to_existing_or_new_shares(): void
    {
        $direction = $this->makeDirection('Add from activity list');
        $otherDirection = $this->makeDirection('Add from other direction');
        $director = $this->makeUser(Role::DIRECTEUR, $direction, 'add-from-list-director');
        $sg = $this->makeUser(Role::SG, null, 'add-from-list-sg');
        $otherDirector = $this->makeUser(Role::DIRECTEUR, $otherDirection, 'add-from-list-other');
        $activity = $this->makeActivity($direction, $sg, 'Published SG activity', 'PUBLISHED');
        $draft = $this->makeActivity($direction, $sg, 'Unpublished SG activity', 'DRAFT');
        $outside = $this->makeActivity($otherDirection, $otherDirector, 'Other direction activity', 'PUBLISHED');
        $existingShare = $this->makeShare($director, $direction, []);

        $this->actingAs($director)
            ->get(route('director.activities.index'))
            ->assertOk()
            ->assertSee('Ajouter à un partage')
            ->assertSee(route('director.shares.activity.create', ['activity' => $activity->id]));

        $this->get(route('director.shares.activity.create', ['activity' => $activity->id]))
            ->assertOk()
            ->assertSee('Published SG activity')
            ->assertSee($existingShare->title)
            ->assertSee('Créer un nouveau partage');

        $addUrl = route('director.shares.activity.store', ['activity' => $activity->id]);
        $this->post($addUrl, [
            'target' => 'existing',
            'share_id' => $existingShare->id,
        ])->assertRedirect(route('director.shares.edit', $existingShare));

        $this->assertDatabaseHas('activity_share_activities', [
            'share_id' => $existingShare->id,
            'activity_id' => $activity->id,
        ]);
        $this->assertSame(1, $existingShare->activities()->count());

        $this->post($addUrl, [
            'target' => 'existing',
            'share_id' => $existingShare->id,
        ])->assertSessionHas('success', 'Cette activité était déjà présente dans le partage.');
        $this->assertSame(1, $existingShare->activities()->count());

        $this->post($addUrl, [
            'target' => 'new',
            'title' => 'New share from activity',
            'duration_hours' => 168,
        ])->assertRedirect();
        $newShare = ActivityShare::query()->where('title', 'New share from activity')->sole();
        $this->assertSame(168, $newShare->duration_hours);
        $this->assertTrue($newShare->activities()->whereKey($activity->id)->exists());

        $this->get(route('director.shares.edit', $existingShare))
            ->assertOk()
            ->assertSee('Ajouter des activités')
            ->assertSee('Rechercher par titre')
            ->assertSee('Mois')
            ->assertSee('Du')
            ->assertSee('Au')
            ->assertSee('Sélection à enregistrer')
            ->assertSee('Créée par');

        foreach ([$draft, $outside] as $ineligibleActivity) {
            $this->post(route('director.shares.activity.store', ['activity' => $ineligibleActivity->id]), [
                'target' => 'existing',
                'share_id' => $existingShare->id,
            ])->assertSessionHasErrors('activities');

            $this->assertDatabaseMissing('activity_share_activities', [
                'share_id' => $existingShare->id,
                'activity_id' => $ineligibleActivity->id,
            ]);
        }

        $disabledShare = $this->makeShare($director, $direction, []);
        $disabledShare->update(['status' => 'DISABLED']);
        $this->post($addUrl, [
            'target' => 'existing',
            'share_id' => $disabledShare->id,
        ])->assertNotFound();

        $expiredShare = $this->makeShare($director, $direction, []);
        $expiredShare->update(['end_at' => now()->subMinute()]);
        $this->post($addUrl, [
            'target' => 'existing',
            'share_id' => $expiredShare->id,
        ])->assertNotFound();

        $this->get(route('director.shares.activity.create', ['activity' => $draft->id]))
            ->assertNotFound();
    }

    public function test_email_confirmation_requires_an_explicit_post_and_grants_read_only_access(): void
    {
        $direction = $this->makeDirection('Visitor confirmation');
        $director = $this->makeUser(Role::DIRECTEUR, $direction, 'visitor-owner');
        $activity = $this->makeActivity($direction, $director, 'Shared activity', 'PUBLISHED');
        $share = $this->makeShare($director, $direction, [$activity]);
        $shareToken = $this->newShareToken($share);

        $this->get(route('public-shares.show', ['shareToken' => $shareToken]))
            ->assertOk()
            ->assertSee('visitor-name')
            ->assertSee('visitor-email')
            ->assertSee('Le nom est une information déclarée par vous');

        $this->post(route('public-shares.request-verification', ['shareToken' => $shareToken]), [
            'name' => 'Visitor Name',
            'email' => 'visitor@example.test',
        ])->assertRedirect();

        $visitor = ShareVisitor::query()->where('email', 'visitor@example.test')->sole();
        $this->assertNull($visitor->email_verified_at);
        $this->assertEqualsWithDelta(
            now()->addHour()->getTimestamp(),
            $visitor->verification_expires_at->getTimestamp(),
            1,
        );

        $verificationUrl = null;
        Mail::assertSent(ShareEmailVerificationMail::class, function (ShareEmailVerificationMail $mail) use (&$verificationUrl): bool {
            $verificationUrl = $mail->verificationUrl;

            return $mail->shareTitle === 'Visitor share';
        });
        $this->assertIsString($verificationUrl);
        $verificationPath = (string) parse_url($verificationUrl, PHP_URL_PATH);

        $this->get($verificationPath)
            ->assertOk()
            ->assertSee('Confirmer mon adresse e-mail');
        $this->assertNull($visitor->fresh()->email_verified_at);
        $this->assertNotNull($visitor->fresh()->verification_token_hash);

        $this->post($verificationPath)
            ->assertRedirect(route('public-shares.show', ['shareToken' => $shareToken]))
            ->assertCookie(app(ShareAccessService::class)->cookieName($share));

        $visitor->refresh();
        $this->assertNotNull($visitor->email_verified_at);
        $this->assertNull($visitor->verification_token_hash);
        $accessRecord = $visitor->accesses()->sole();
        $this->assertEqualsWithDelta(
            now()->addDays(30)->getTimestamp(),
            $accessRecord->expires_at->getTimestamp(),
            1,
        );

        $this->post($verificationPath)->assertNotFound();

        $knownAccessToken = Str::random(64);
        ShareVisitorAccess::query()->create([
            'share_visitor_id' => $visitor->id,
            'token_hash' => hash('sha256', $knownAccessToken),
            'expires_at' => now()->addDays(30),
        ]);
        $activity->update(['title' => 'Updated shared activity']);

        $this->withCookie(app(ShareAccessService::class)->cookieName($share), $knownAccessToken)
            ->get(route('public-shares.show', ['shareToken' => $shareToken]))
            ->assertOk()
            ->assertSee('Updated shared activity')
            ->assertSee('visitor@example.test')
            ->assertDontSee('Modifier');
    }

    public function test_email_confirmation_link_is_rejected_after_expiry(): void
    {
        $direction = $this->makeDirection('Expired verification');
        $director = $this->makeUser(Role::DIRECTEUR, $direction, 'expired-verification-owner');
        $share = $this->makeShare($director, $direction, []);
        $shareToken = $this->newShareToken($share);
        $verificationToken = Str::random(64);

        ShareVisitor::query()->create([
            'share_id' => $share->id,
            'name' => 'Expired Visitor',
            'email' => 'expired-verification@example.test',
            'verification_token_hash' => hash('sha256', $verificationToken),
            'verification_expires_at' => now()->subSecond(),
        ]);

        $verificationUrl = route('public-shares.verify', [
            'shareToken' => $shareToken,
            'verificationToken' => $verificationToken,
        ]);

        $this->get($verificationUrl)->assertNotFound();
        $this->post($verificationUrl)->assertNotFound();
    }

    public function test_legacy_share_without_public_fields_is_hidden_and_inaccessible(): void
    {
        $direction = $this->makeDirection('Legacy share');
        $director = $this->makeUser(Role::DIRECTEUR, $direction, 'legacy-owner');
        $legacyShare = ActivityShare::query()->create([
            'created_by' => $director->id,
            'scope_type' => 'ACTIVITY_LIST',
            'start_at' => now()->subDay(),
            'end_at' => now()->addDay(),
            'status' => 'ACTIVE',
        ]);
        $unrelatedToken = Str::random(64);

        $this->actingAs($director)
            ->get(route('director.shares.index'))
            ->assertOk()
            ->assertViewHas('shares', fn ($shares): bool => $shares->getCollection()->doesntContain('id', $legacyShare->id));
        $this->get(route('director.shares.edit', $legacyShare))->assertNotFound();
        $this->get(route('public-shares.show', ['shareToken' => $unrelatedToken]))->assertNotFound();

        $this->assertDatabaseHas('activity_shares', [
            'id' => $legacyShare->id,
            'direction_id' => null,
            'public_token_hash' => null,
            'public_token_encrypted' => null,
            'title' => null,
        ]);
    }

    public function test_visitor_access_is_blocked_without_confirmation_and_private_files_are_checked(): void
    {
        $direction = $this->makeDirection('Visitor files');
        $director = $this->makeUser(Role::DIRECTEUR, $direction, 'file-owner');
        $activity = $this->makeActivity($direction, $director, 'File activity', 'PUBLISHED');
        $share = $this->makeShare($director, $direction, [$activity]);
        $shareToken = $this->newShareToken($share);
        $filePath = 'activities/'.$activity->id.'/private.pdf';
        Storage::disk('local')->put($filePath, 'private document');
        $attachment = ActivityAttachment::query()->create([
            'activity_id' => $activity->id,
            'uploaded_by' => $director->id,
            'type' => ActivityAttachment::TYPE_FILE,
            'title' => 'Private document',
            'original_filename' => 'private.pdf',
            'storage_path' => $filePath,
        ]);
        $downloadUrl = route('public-shares.attachments.download', [
            'shareToken' => $shareToken,
            'attachment' => $attachment->id,
        ]);

        $this->get($downloadUrl)->assertForbidden();

        $visitor = ShareVisitor::query()->create([
            'share_id' => $share->id,
            'name' => 'Verified Visitor',
            'email' => 'verified@example.test',
            'email_verified_at' => now(),
        ]);
        $accessToken = Str::random(64);
        ShareVisitorAccess::query()->create([
            'share_visitor_id' => $visitor->id,
            'token_hash' => hash('sha256', $accessToken),
            'expires_at' => now()->addDays(30),
        ]);

        $cookieName = app(ShareAccessService::class)->cookieName($share);
        $this->withCookie($cookieName, $accessToken)
            ->get($downloadUrl)
            ->assertOk()
            ->assertHeader('content-disposition', 'attachment; filename=private.pdf');

        $this->actingAs($director)
            ->delete(route('director.shares.visitors.revoke', [$share, $visitor]))
            ->assertRedirect();
        $this->assertNotNull($visitor->fresh()->revoked_at);
        $this->assertNotNull($visitor->accesses()->sole()->revoked_at);

        $this->withCookie($cookieName, $accessToken)
            ->get($downloadUrl)
            ->assertForbidden();
    }

    public function test_archiving_an_included_activity_requires_confirmation_and_detaches_it(): void
    {
        $direction = $this->makeDirection('Archive shared');
        $director = $this->makeUser(Role::DIRECTEUR, $direction, 'archive-owner');
        $activity = $this->makeActivity($direction, $director, 'Activity to archive', 'PUBLISHED');
        $share = $this->makeShare($director, $direction, [$activity]);
        $archiveUrl = route('director.activities.archive', ['activity_id' => $activity->id]);

        $this->actingAs($director)
            ->patch($archiveUrl)
            ->assertOk()
            ->assertSee('retirée de ces partages');
        $this->assertSame('PUBLISHED', $activity->fresh()->status);
        $this->assertDatabaseHas('activity_share_activities', [
            'share_id' => $share->id,
            'activity_id' => $activity->id,
        ]);

        $this->patch($archiveUrl, ['confirm_share_removal' => '1'])
            ->assertRedirect(route('director.activities.index'));
        $this->assertSame('ARCHIVED', $activity->fresh()->status);
        $this->assertDatabaseMissing('activity_share_activities', [
            'share_id' => $share->id,
            'activity_id' => $activity->id,
        ]);

        $this->patch(route('director.activities.unarchive', ['activity_id' => $activity->id]))
            ->assertRedirect(route('director.activities.index'));
        $this->assertSame('PUBLISHED', $activity->fresh()->status);
        $this->assertDatabaseMissing('activity_share_activities', [
            'share_id' => $share->id,
            'activity_id' => $activity->id,
        ]);
    }

    public function test_logically_deleting_an_included_activity_requires_confirmation_and_detaches_it(): void
    {
        $direction = $this->makeDirection('Delete shared');
        $director = $this->makeUser(Role::DIRECTEUR, $direction, 'delete-owner');
        $activity = $this->makeActivity($direction, $director, 'Activity to delete', 'PUBLISHED');
        $share = $this->makeShare($director, $direction, [$activity]);
        $deleteUrl = route('director.activities.delete', ['activity_id' => $activity->id]);

        $this->actingAs($director)
            ->delete($deleteUrl)
            ->assertOk()
            ->assertSee('Confirmer la suppression')
            ->assertSee('suppression logique');

        $this->assertNull($activity->fresh()->deleted_at);
        $this->assertSame('PUBLISHED', $activity->fresh()->status);
        $this->assertDatabaseHas('activity_share_activities', [
            'share_id' => $share->id,
            'activity_id' => $activity->id,
        ]);

        $this->delete($deleteUrl, ['confirm_share_removal' => '1'])
            ->assertRedirect(route('director.activities.index'));

        $this->assertSoftDeleted($activity);
        $this->assertDatabaseHas('activities', [
            'id' => $activity->id,
            'status' => 'PUBLISHED',
            'deleted_by' => $director->id,
        ]);
        $this->assertDatabaseMissing('activity_share_activities', [
            'share_id' => $share->id,
            'activity_id' => $activity->id,
        ]);
    }

    public function test_sg_confirms_archive_and_logical_deletion_of_own_shared_activities(): void
    {
        $direction = $this->makeDirection('SG shared lifecycle');
        $director = $this->makeUser(Role::DIRECTEUR, $direction, 'sg-shared-owner');
        $sg = $this->makeUser(Role::SG, null, 'sg-shared-creator');
        $activityToArchive = $this->makeActivity($direction, $sg, 'SG shared archive', 'PUBLISHED');
        $activityToDelete = $this->makeActivity($direction, $sg, 'SG shared delete', 'PUBLISHED');
        $share = $this->makeShare($director, $direction, [$activityToArchive, $activityToDelete]);

        $archiveUrl = route('sg.activities.archive', [
            'direction' => $direction,
            'activity_id' => $activityToArchive->id,
        ]);
        $this->actingAs($sg)
            ->patch($archiveUrl)
            ->assertOk()
            ->assertSee('Confirmer l’archivage');
        $this->patch($archiveUrl, ['confirm_share_removal' => '1'])
            ->assertRedirect(route('sg.directions.show', $direction));
        $this->assertSame('ARCHIVED', $activityToArchive->fresh()->status);
        $this->assertDatabaseMissing('activity_share_activities', [
            'share_id' => $share->id,
            'activity_id' => $activityToArchive->id,
        ]);

        $deleteUrl = route('sg.activities.delete', [
            'direction' => $direction,
            'activity_id' => $activityToDelete->id,
        ]);
        $this->delete($deleteUrl)
            ->assertOk()
            ->assertSee('Confirmer la suppression');
        $this->delete($deleteUrl, ['confirm_share_removal' => '1'])
            ->assertRedirect(route('sg.directions.show', $direction));
        $this->assertSoftDeleted($activityToDelete);
        $this->assertDatabaseMissing('activity_share_activities', [
            'share_id' => $share->id,
            'activity_id' => $activityToDelete->id,
        ]);
    }

    public function test_expired_share_and_expired_visitor_access_are_denied(): void
    {
        $direction = $this->makeDirection('Expired share');
        $director = $this->makeUser(Role::DIRECTEUR, $direction, 'expired-owner');
        $activity = $this->makeActivity($direction, $director, 'Expired shared activity', 'PUBLISHED');
        $share = $this->makeShare($director, $direction, [$activity]);
        $shareToken = $this->newShareToken($share);

        $visitor = ShareVisitor::query()->create([
            'share_id' => $share->id,
            'name' => 'Expired Visitor',
            'email' => 'expired@example.test',
            'email_verified_at' => now(),
        ]);
        $accessToken = Str::random(64);
        ShareVisitorAccess::query()->create([
            'share_visitor_id' => $visitor->id,
            'token_hash' => hash('sha256', $accessToken),
            'expires_at' => now()->subSecond(),
        ]);
        $cookieName = app(ShareAccessService::class)->cookieName($share);

        $this->withCookie($cookieName, $accessToken)
            ->get(route('public-shares.show', ['shareToken' => $shareToken]))
            ->assertOk()
            ->assertSee('saisissez votre nom');

        $share->update(['end_at' => now()->subSecond()]);
        $this->withCookie($cookieName, $accessToken)
            ->get(route('public-shares.show', ['shareToken' => $shareToken]))
            ->assertNotFound();
    }

    private function makeDirection(string $name): Direction
    {
        $group = Group::query()->create(['name' => $name.' group']);

        return Direction::query()->create([
            'group_id' => $group->id,
            'name' => $name.' direction',
        ]);
    }

    private function makeUser(string $roleCode, ?Direction $direction, string $label): User
    {
        $role = Role::query()->firstOrCreate(
            ['code' => $roleCode],
            ['name' => $roleCode],
        );

        return User::query()->create([
            'role_id' => $role->id,
            'direction_id' => $direction?->id,
            'name' => 'Test',
            'firstname' => $label,
            'email' => $label.'-'.Str::random(8).'@example.test',
            'password' => bcrypt('password123'),
            'status' => 'ACTIVE',
        ]);
    }

    private function makeActivity(Direction $direction, User $creator, string $title, string $status): Activity
    {
        return Activity::query()->create([
            'direction_id' => $direction->id,
            'created_by' => $creator->id,
            'title' => $title,
            'start_at' => '2026-12-01 09:00:00',
            'end_at' => '2026-12-01 10:00:00',
            'has_time' => true,
            'status' => $status,
        ]);
    }

    /**
     * @param  array<int, Activity>  $activities
     */
    private function makeShare(User $director, Direction $direction, array $activities): ActivityShare
    {
        $share = ActivityShare::query()->create([
            'created_by' => $director->id,
            'direction_id' => $direction->id,
            'title' => 'Visitor share',
            'scope_type' => 'ACTIVITY_LIST',
            'duration_hours' => 24,
            'start_at' => now(),
            'end_at' => now()->addDay(),
            'status' => 'ACTIVE',
        ]);
        $share->activities()->sync(collect($activities)->pluck('id')->all());

        return $share;
    }

    private function newShareToken(ActivityShare $share): string
    {
        $token = Str::random(64);
        $share->update([
            'public_token_hash' => hash('sha256', $token),
            'public_token_encrypted' => Crypt::encryptString($token),
        ]);

        return $token;
    }
}
