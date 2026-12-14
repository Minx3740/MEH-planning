<?php

namespace Tests\Feature;

use App\Http\Middleware\TrackUserSession;
use App\Livewire\ActivityModal;
use App\Models\Activity;
use App\Models\ActivityAttachment;
use App\Models\ActivityCategory;
use App\Models\ActivityPerson;
use App\Models\Direction;
use App\Models\Group;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

final class ActivityModalTest extends TestCase
{
    public function test_director_can_load_and_close_their_published_activity_details(): void
    {
        $direction = $this->makeDirection('Modal director direction');
        $director = $this->makeUser('DIRECTEUR', $direction, 'modal-director');
        $category = ActivityCategory::query()->create([
            'direction_id' => $direction->id,
            'name' => 'Calendrier',
            'color' => '#2563EB',
            'is_active' => true,
        ]);
        $firstActivity = $this->makeActivity($director, $direction, 'Activité détaillée', [
            'category_id' => $category->id,
            'description' => 'Description consultable',
            'location' => 'Salle du conseil',
            'start_at' => '2026-12-08 09:30:00',
            'end_at' => '2026-12-08 10:30:00',
            'has_time' => true,
            'priority' => 'HIGH',
        ]);
        ActivityPerson::query()->create([
            'activity_id' => $firstActivity->id,
            'person_type' => 'PERSON',
            'full_name' => 'Responsable confidentiel',
            'email' => 'responsable@example.test',
            'participation_role' => 'Coordination',
        ]);
        ActivityPerson::query()->create([
            'activity_id' => $firstActivity->id,
            'person_type' => 'DEPARTMENT',
            'full_name' => 'Service des opérations',
            'participation_role' => 'Appui',
        ]);
        ActivityAttachment::query()->create([
            'activity_id' => $firstActivity->id,
            'uploaded_by' => $director->id,
            'type' => ActivityAttachment::TYPE_FILE,
            'title' => 'Document interne',
            'original_filename' => 'document.pdf',
            'storage_path' => 'activities/'.$firstActivity->id.'/private-document.pdf',
        ]);
        $secondActivity = $this->makeActivity($director, $direction, 'Activité suivante', [
            'description' => 'Nouvelle description',
        ]);

        $component = Livewire::actingAs($director)
            ->test(ActivityModal::class)
            ->dispatch('activity-modal:open', activityId: $firstActivity->id)
            ->assertSet('isOpen', true)
            ->assertSet('activityId', $firstActivity->id)
            ->assertSeeText('Activité détaillée')
            ->assertSeeText('Description consultable')
            ->assertSeeText('Calendrier')
            ->assertSeeText('Salle du conseil')
            ->assertSeeText('Responsable confidentiel')
            ->assertSeeText('Personne')
            ->assertSeeText('Service des opérations')
            ->assertSeeText('Service')
            ->assertSeeText('Coordination')
            ->assertSeeText('Élevée')
            ->assertSeeText('09:30')
            ->assertSee(route('director.activities.updateFormulaire', [
                'activity_id' => $firstActivity->id,
            ]), false)
            ->assertDontSeeText('responsable@example.test')
            ->assertDontSeeText('activities/'.$firstActivity->id.'/private-document.pdf')
            ->dispatch('activity-modal:open', activityId: $secondActivity->id)
            ->assertSet('activityId', $secondActivity->id)
            ->assertSeeText('Activité suivante')
            ->assertSeeText('Nouvelle description')
            ->assertDontSeeText('Activité détaillée')
            ->assertDontSeeText('Description consultable');

        $component->call('close')
            ->assertSet('isOpen', false)
            ->assertSet('activityId', null)
            ->assertDontSeeText('Activité suivante');
    }

    public function test_modal_hides_clock_times_for_all_day_activities(): void
    {
        $direction = $this->makeDirection('Modal all day direction');
        $director = $this->makeUser('DIRECTEUR', $direction, 'modal-all-day-director');
        $activity = $this->makeActivity($director, $direction, 'Activité sans horaire', [
            'start_at' => '2026-12-08 09:30:00',
            'end_at' => '2026-12-09 16:45:00',
            'has_time' => false,
        ]);

        Livewire::actingAs($director)
            ->test(ActivityModal::class)
            ->dispatch('activity-modal:open', activityId: $activity->id)
            ->assertSeeText('08/12/2026')
            ->assertDontSeeText('09:30')
            ->assertDontSeeText('16:45');
    }

    public function test_director_cannot_open_another_direction_draft_or_archived_or_deleted_activity(): void
    {
        $direction = $this->makeDirection('Modal owner direction');
        $otherDirection = $this->makeDirection('Modal other direction');
        $director = $this->makeUser('DIRECTEUR', $direction, 'modal-owner');
        $otherDirector = $this->makeUser('DIRECTEUR', $otherDirection, 'modal-other');

        $published = $this->makeActivity($director, $direction, 'Published own activity');
        $restrictedActivities = [
            $this->makeActivity($otherDirector, $otherDirection, 'Other direction activity'),
            $this->makeActivity($director, $direction, 'Draft activity', ['status' => 'DRAFT']),
            $this->makeActivity($director, $direction, 'Archived status activity', [
                'status' => 'ARCHIVED',
                'archived_at' => now(),
            ]),
            $this->makeActivity($director, $direction, 'Archived timestamp activity', [
                'archived_at' => now(),
            ]),
        ];
        $deletedActivity = $this->makeActivity($director, $direction, 'Deleted activity');
        $deletedActivity->delete();
        $restrictedActivities[] = $deletedActivity;

        foreach ($restrictedActivities as $activity) {
            Livewire::actingAs($director)
                ->test(ActivityModal::class)
                ->dispatch('activity-modal:open', activityId: $activity->id)
                ->assertSet('isOpen', true)
                ->assertSet('activityId', null)
                ->assertSeeText('Cette activité n’est pas disponible.')
                ->assertDontSeeText($activity->title);
        }

        Livewire::actingAs($director)
            ->test(ActivityModal::class)
            ->dispatch('activity-modal:open', activityId: 999999)
            ->assertSet('isOpen', true)
            ->assertSet('activityId', null)
            ->assertSeeText('Cette activité n’est pas disponible.');

        $admin = $this->makeUser('ADMIN', $direction, 'modal-admin');
        $this->assertTrue(Gate::forUser($admin)->allows('view', $published));
        $this->assertFalse(Gate::forUser($admin)->allows('viewAny', Activity::class));

        Livewire::actingAs($admin)
            ->test(ActivityModal::class)
            ->dispatch('activity-modal:open', activityId: $published->id)
            ->assertSet('isOpen', true)
            ->assertSet('activityId', null)
            ->assertSeeText('Cette activité n’est pas disponible.')
            ->assertDontSeeText($published->title);
    }

    public function test_component_is_included_on_both_director_calendar_pages(): void
    {
        $direction = $this->makeDirection('Modal calendar direction');
        $director = $this->makeUser('DIRECTEUR', $direction, 'modal-calendar-director');

        $this->withoutMiddleware(TrackUserSession::class)
            ->actingAs($director)
            ->get(route('director.dashboard'))
            ->assertOk()
            ->assertSee('activity-modal__backdrop', false);

        $this->get(route('director.activities.index'))
            ->assertOk()
            ->assertSee('activity-modal__backdrop', false);
    }

    private function makeDirection(string $name): Direction
    {
        $group = Group::query()->create(['name' => $name.' group']);

        return Direction::query()->create([
            'group_id' => $group->id,
            'name' => $name,
        ]);
    }

    private function makeUser(string $roleCode, Direction $direction, string $identifier): User
    {
        $role = Role::query()->firstOrCreate(
            ['code' => $roleCode],
            ['name' => $roleCode],
        );

        return User::query()->create([
            'role_id' => $role->id,
            'direction_id' => $direction->id,
            'name' => 'Test',
            'firstname' => $roleCode,
            'email' => $identifier.'@example.test',
            'password' => bcrypt('password123'),
            'status' => 'ACTIVE',
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function makeActivity(User $creator, Direction $direction, string $title, array $attributes = []): Activity
    {
        return Activity::query()->create(array_merge([
            'direction_id' => $direction->id,
            'created_by' => $creator->id,
            'title' => $title,
            'status' => 'PUBLISHED',
            'priority' => 'NORMAL',
            'has_time' => false,
        ], $attributes));
    }
}
