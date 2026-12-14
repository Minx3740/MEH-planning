<?php

namespace Tests\Feature;

use App\Http\Middleware\TrackUserSession;
use App\Models\Activity;
use App\Models\ActivityCategory;
use App\Models\ActivityVersion;
use App\Models\Direction;
use App\Models\Group;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

final class ActivityCreationVersionTest extends TestCase
{
    public function test_creating_activity_also_creates_its_baseline_version(): void
    {
        $group = Group::query()->create([
            'name' => 'Activity version group',
        ]);
        $direction = Direction::query()->create([
            'group_id' => $group->id,
            'name' => 'Activity version direction',
        ]);
        $role = Role::query()->create([
            'code' => Role::DIRECTEUR,
            'name' => 'Director',
        ]);
        $user = User::query()->create([
            'role_id' => $role->id,
            'direction_id' => $direction->id,
            'name' => 'Test',
            'firstname' => 'Director',
            'email' => 'activity-version-director@example.test',
            'password' => bcrypt('password123'),
            'status' => 'ACTIVE',
        ]);
        $category = ActivityCategory::query()->create([
            'name' => 'Planning',
            'color' => '#64748B',
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get(route('director.activities.create'))
            ->assertOk()
            ->assertSee(route('director.activities.store'), false)
            ->assertSee('name="title"', false)
            ->assertDontSee('name="_method"', false);

        $response = $this->actingAs($user)->post(route('director.activities.store'), [
            'title' => 'Planning workshop',
            'description' => 'Initial activity description',
            'location' => 'Room A',
            'category_id' => $category->id,
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-01',
            'has_time' => false,
            'priority' => 'HIGH',
        ]);

        $response->assertRedirect(route('director.activities.index'));

        $activity = Activity::query()->sole();
        $version = ActivityVersion::query()->sole();

        $this->assertSame(1, $version->version_number);
        $this->assertSame($activity->id, $version->activity_id);
        $this->assertSame($user->id, $version->changed_by);
        $this->assertSame('Création de l’activité', $version->change_reason);
        $this->assertSame([
            'schema_version' => 1,
            'kind' => 'baseline',
            'state' => [
                'direction_id' => $direction->id,
                'category_id' => $category->id,
                'title' => 'Planning workshop',
                'description' => 'Initial activity description',
                'location' => 'Room A',
                'start_at' => '2026-12-01 00:00:00',
                'end_at' => '2026-12-01 00:00:00',
                'has_time' => false,
                'priority' => 'HIGH',
                'status' => 'DRAFT',
            ],
        ], $version->snapshot);
    }

    public function test_sg_can_open_the_edit_form_for_the_selected_activity(): void
    {
        $group = Group::query()->create([
            'name' => 'SG activity edit group',
        ]);
        $direction = Direction::query()->create([
            'group_id' => $group->id,
            'name' => 'SG activity edit direction',
        ]);
        $role = Role::query()->create([
            'code' => Role::SG,
            'name' => 'Secrétariat général',
        ]);
        $user = User::query()->create([
            'role_id' => $role->id,
            'name' => 'Test',
            'firstname' => 'SG',
            'email' => 'activity-edit-sg@example.test',
            'password' => bcrypt('password123'),
            'status' => 'ACTIVE',
        ]);
        $category = ActivityCategory::query()->create([
            'name' => 'SG edit category',
            'color' => '#64748B',
            'is_active' => true,
        ]);
        $activity = Activity::query()->create([
            'direction_id' => $direction->id,
            'created_by' => $user->id,
            'title' => 'Activity to edit',
            'description' => 'Existing description',
            'location' => 'Existing location',
            'category_id' => $category->id,
            'start_at' => '2026-12-01 09:30:00',
            'end_at' => '2026-12-01 10:30:00',
            'has_time' => true,
            'priority' => 'HIGH',
        ]);
        $editUrl = route('sg.activities.updateFormulaire', [
            'direction' => $direction,
            'activity_id' => $activity->id,
        ]);

        $this->actingAs($user)
            ->get(route('sg.directions.show', $direction))
            ->assertOk()
            ->assertSee($editUrl, false);

        $this->get($editUrl)
            ->assertOk()
            ->assertViewIs('activities.create')
            ->assertSee('Modifier une activité')
            ->assertSee('value="Activity to edit"', false)
            ->assertSee('Existing description', false)
            ->assertSee('value="Existing location"', false)
            ->assertSee('value="2026-12-01"', false)
            ->assertSee('value="09:30"', false)
            ->assertSee('value="HIGH"', false)
            ->assertSee('Enregistrer les modifications')
            ->assertSee(route('sg.activities.update', [
                'direction' => $direction,
                'activity_id' => $activity->id,
            ]), false);

        $this->withSession(['_old_input' => ['title' => 'Submitted edit title']])
            ->get($editUrl)
            ->assertSee('value="Submitted edit title"', false)
            ->assertDontSee('value="Activity to edit"', false);
    }

    public function test_update_preserves_activity_status_and_allows_incomplete_drafts(): void
    {
        ['user' => $user, 'direction' => $direction] = $this->createDirectorFixture();
        $draft = $this->createActivity($direction, $user, 'DRAFT');
        $published = $this->createActivity($direction, $user, 'PUBLISHED', '2026-12-01 09:00:00', '2026-12-01 10:00:00', true);

        $this->actingAs($user)
            ->put(route('director.activities.update', ['activity_id' => $draft->id]), [
                'title' => 'Updated draft',
                'priority' => 'NORMAL',
                'has_time' => '0',
                'status' => 'PUBLISHED',
            ])
            ->assertRedirect(route('director.activities.index'));

        $this->assertSame('DRAFT', $draft->fresh()->status);
        $this->assertNull($draft->fresh()->start_at);
        $draftVersion = ActivityVersion::query()
            ->where('activity_id', $draft->id)
            ->orderByDesc('version_number')
            ->firstOrFail();
        $this->assertArrayHasKey('title', $draftVersion->snapshot['changes']);
        $this->assertArrayNotHasKey('status', $draftVersion->snapshot['changes']);

        $this->put(route('director.activities.update', ['activity_id' => $published->id]), [
            'title' => 'Updated published activity',
            'priority' => 'HIGH',
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-01',
            'has_time' => '1',
            'start_time' => '09:00',
            'end_time' => '10:00',
            'status' => 'DRAFT',
        ])
            ->assertRedirect(route('director.activities.index'));

        $this->assertSame('PUBLISHED', $published->fresh()->status);
        $publishedVersion = ActivityVersion::query()
            ->where('activity_id', $published->id)
            ->orderByDesc('version_number')
            ->firstOrFail();
        $this->assertArrayHasKey('title', $publishedVersion->snapshot['changes']);
        $this->assertArrayNotHasKey('status', $publishedVersion->snapshot['changes']);
    }

    public function test_published_activity_update_requires_start_date_and_coherent_times(): void
    {
        ['user' => $user, 'direction' => $direction] = $this->createDirectorFixture();
        $activity = $this->createActivity($direction, $user, 'PUBLISHED', '2026-12-01 09:00:00', '2026-12-01 10:00:00', true);
        $url = route('director.activities.update', ['activity_id' => $activity->id]);
        $payload = [
            'title' => 'Published activity edit',
            'priority' => 'NORMAL',
            'end_date' => '2026-12-01',
            'has_time' => '1',
            'start_time' => '09:00',
            'end_time' => '10:00',
        ];

        $this->actingAs($user)
            ->put($url, [...$payload, 'start_date' => ''])
            ->assertSessionHasErrors('start_date');

        $this->put($url, [...$payload, 'start_date' => '2026-12-01', 'end_time' => '08:59'])
            ->assertSessionHasErrors('end_time');

        $this->assertSame('PUBLISHED', $activity->fresh()->status);
        $this->assertSame('Activity to edit', $activity->fresh()->title);
        $this->assertSame(0, ActivityVersion::query()->where('activity_id', $activity->id)->count());
    }

    public function test_director_can_view_restore_and_delete_archived_activities(): void
    {
        ['user' => $user, 'direction' => $direction] = $this->createDirectorFixture();
        $archivedActivity = $this->createActivity($direction, $user, 'ARCHIVED');
        $archivedActivity->update([
            'status' => 'ARCHIVED',
            'archived_at' => now(),
            'archived_by' => $user->id,
        ]);
        $activeActivity = $this->createActivity($direction, $user, 'DRAFT');
        $activeActivity->update(['title' => 'Activity that remains active']);
        $archivedActivity->update(['title' => 'Archived activity']);
        $page = $this->actingAs($user)->get(route('director.archives.index'));

        $page->assertOk()
            ->assertViewIs('dashboard.director.activities.archived')
            ->assertSee('Archives')
            ->assertSee('Archived activity')
            ->assertDontSee('Activity that remains active')
            ->assertSee(route('director.activities.unarchive', ['activity_id' => $archivedActivity->id]), false)
            ->assertSee(route('director.activities.delete', ['activity_id' => $archivedActivity->id]), false);

        $this->patch(route('director.activities.unarchive', ['activity_id' => $archivedActivity->id]))
            ->assertRedirect(route('director.activities.index'));

        $this->assertSame('DRAFT', $archivedActivity->fresh()->status);
        $this->assertNull($archivedActivity->fresh()->archived_at);

        $this->delete(route('director.activities.delete', ['activity_id' => $activeActivity->id]))
            ->assertRedirect(route('director.activities.index'));

        $this->assertSoftDeleted($activeActivity);
    }

    public function test_unarchiving_published_activity_restores_published_status(): void
    {
        ['user' => $user, 'direction' => $direction] = $this->createDirectorFixture();
        $activity = $this->createActivity(
            $direction,
            $user,
            'PUBLISHED',
            '2026-12-01 09:00:00',
            '2026-12-01 10:00:00',
            true,
        );

        $this->actingAs($user)
            ->patch(route('director.activities.archive', ['activity_id' => $activity->id]))
            ->assertRedirect(route('director.activities.index'));
        $this->assertSame('ARCHIVED', $activity->fresh()->status);

        $this->patch(route('director.activities.unarchive', ['activity_id' => $activity->id]))
            ->assertRedirect(route('director.activities.index'));

        $this->assertSame('PUBLISHED', $activity->fresh()->status);
        $this->assertNull($activity->fresh()->archived_at);
        $this->assertNull($activity->fresh()->archived_by);
    }

    public function test_sg_management_is_limited_to_own_activities_for_direct_urls(): void
    {
        $group = Group::query()->create([
            'name' => 'SG direct access group',
        ]);
        $direction = Direction::query()->create([
            'group_id' => $group->id,
            'name' => 'SG direct access direction',
        ]);
        $sgRole = Role::query()->firstOrCreate([
            'code' => Role::SG,
            'name' => 'Secrétariat général',
        ]);
        $directorRole = Role::query()->firstOrCreate([
            'code' => Role::DIRECTEUR,
            'name' => 'Directeur',
        ]);
        $sg = User::query()->create([
            'role_id' => $sgRole->id,
            'name' => 'Owner',
            'firstname' => 'SG',
            'email' => 'sg.owner.direct@example.test',
            'password' => bcrypt('password123'),
            'status' => 'ACTIVE',
        ]);
        $director = User::query()->create([
            'role_id' => $directorRole->id,
            'direction_id' => $direction->id,
            'name' => 'Director',
            'firstname' => 'Foreign',
            'email' => 'director.foreign.direct@example.test',
            'password' => bcrypt('password123'),
            'status' => 'ACTIVE',
        ]);
        $otherSg = User::query()->create([
            'role_id' => $sgRole->id,
            'name' => 'Other',
            'firstname' => 'SG',
            'email' => 'sg.other.direct@example.test',
            'password' => bcrypt('password123'),
            'status' => 'ACTIVE',
        ]);

        $ownDraft = $this->createActivity($direction, $sg, 'DRAFT', '2026-12-01 09:00:00', '2026-12-01 10:00:00', true);
        $ownPublished = $this->createActivity($direction, $sg, 'PUBLISHED', '2026-12-02 09:00:00', '2026-12-02 10:00:00', true);
        $foreignDraft = $this->createActivity($direction, $director, 'DRAFT');
        $foreignPublished = $this->createActivity($direction, $director, 'PUBLISHED', '2026-12-03 09:00:00');
        $otherSgDraft = $this->createActivity($direction, $otherSg, 'DRAFT');
        $this->assertTrue($sg->canManageActivity($ownDraft));
        $this->assertTrue($sg->canManageActivity($ownPublished));
        $this->assertTrue(Gate::forUser($sg)->allows('manage', $ownDraft));
        $this->assertSame($direction->id, $ownDraft->direction_id);

        $ownFormResponse = $this->actingAs($sg, 'web')
            ->withoutMiddleware(TrackUserSession::class)
            ->get(route('sg.activities.updateFormulaire', [
                'direction' => $direction->id,
                'activity_id' => $ownDraft->id,
            ]));
        $this->assertSame(
            200,
            $ownFormResponse->getStatusCode(),
            $ownFormResponse->exception?->getMessage() ?? $ownFormResponse->getContent(),
        );

        $this->put(route('sg.activities.update', [
            'direction' => $direction,
            'activity_id' => $ownPublished->id,
        ]), [
            'title' => 'Own published updated',
            'priority' => 'NORMAL',
            'start_date' => '2026-12-02',
            'has_time' => '1',
            'start_time' => '09:00',
            'end_time' => '10:00',
        ])->assertRedirect(route('sg.directions.show', $direction));

        $this->post(route('sg.activities.publish', [
            'direction' => $direction,
            'activity_id' => $ownDraft->id,
        ]))->assertRedirect();

        $this->patch(route('sg.activities.archive', [
            'direction' => $direction,
            'activity_id' => $ownPublished->id,
        ]))->assertRedirect(route('sg.directions.show', $direction));

        foreach ([$foreignDraft, $foreignPublished, $otherSgDraft] as $foreignActivity) {
            $this->get(route('sg.activities.updateFormulaire', [
                'direction' => $direction,
                'activity_id' => $foreignActivity->id,
            ]))->assertForbidden();

            $foreignUpdateUrl = route('sg.activities.update', [
                'direction' => $direction,
                'activity_id' => $foreignActivity->id,
            ]);
            $foreignUpdateResponse = $this->put($foreignUpdateUrl, [
                'title' => 'Forbidden update',
                'priority' => 'NORMAL',
                'has_time' => '0',
            ]);
            $foreignUpdateResponse->assertForbidden();

            $this->post(route('sg.activities.publish', [
                'direction' => $direction,
                'activity_id' => $foreignActivity->id,
            ]))->assertForbidden();

            $this->patch(route('sg.activities.archive', [
                'direction' => $direction,
                'activity_id' => $foreignActivity->id,
            ]))->assertForbidden();

            $this->delete(route('sg.activities.delete', [
                'direction' => $direction,
                'activity_id' => $foreignActivity->id,
            ]))->assertForbidden();
        }

        $ownDelete = $this->createActivity($direction, $sg, 'DRAFT');
        $this->delete(route('sg.activities.delete', [
            'direction' => $direction,
            'activity_id' => $ownDelete->id,
        ]))->assertRedirect(route('sg.directions.show', $direction));
        $this->assertSoftDeleted($ownDelete);
    }

    public function test_admin_cannot_use_director_activity_update_route(): void
    {
        ['user' => $director, 'direction' => $direction] = $this->createDirectorFixture();
        $activity = $this->createActivity($direction, $director, 'DRAFT');

        $adminRole = Role::query()->create([
            'code' => Role::ADMIN,
            'name' => 'Administrator',
        ]);
        $admin = User::query()->create([
            'role_id' => $adminRole->id,
            'name' => 'Test',
            'firstname' => 'Admin',
            'email' => 'activity-admin@example.test',
            'password' => bcrypt('password123'),
            'status' => 'ACTIVE',
        ]);

        $this->actingAs($admin)
            ->put(route('director.activities.update', ['activity_id' => $activity->id]), [
                'title' => 'Forbidden update',
                'priority' => 'NORMAL',
                'has_time' => '0',
            ])
            ->assertForbidden();

        $this->assertSame('Activity to edit', $activity->fresh()->title);
    }

    /**
     * @return array{user: User, direction: Direction}
     */
    private function createDirectorFixture(): array
    {
        $group = Group::query()->create([
            'name' => 'Activity update group',
        ]);
        $direction = Direction::query()->create([
            'group_id' => $group->id,
            'name' => 'Activity update direction',
        ]);
        $role = Role::query()->create([
            'code' => Role::DIRECTEUR,
            'name' => 'Director',
        ]);
        $user = User::query()->create([
            'role_id' => $role->id,
            'direction_id' => $direction->id,
            'name' => 'Test',
            'firstname' => 'Director',
            'email' => 'activity-update-director@example.test',
            'password' => bcrypt('password123'),
            'status' => 'ACTIVE',
        ]);

        return ['user' => $user, 'direction' => $direction];
    }

    private function createActivity(
        Direction $direction,
        User $user,
        string $status,
        ?string $startAt = null,
        ?string $endAt = null,
        bool $hasTime = false,
    ): Activity {
        return Activity::query()->create([
            'direction_id' => $direction->id,
            'created_by' => $user->id,
            'title' => 'Activity to edit',
            'description' => 'Existing description',
            'location' => 'Existing location',
            'start_at' => $startAt,
            'end_at' => $endAt,
            'has_time' => $hasTime,
            'priority' => 'NORMAL',
            'status' => $status,
        ]);
    }
}
