<?php

namespace Tests\Feature;

use App\Http\Middleware\TrackUserSession;
use App\Models\AccountRequest;
use App\Models\ActivityCategory;
use App\Models\AuditLog;
use App\Models\Direction;
use App\Models\Group;
use App\Models\Role;
use App\Models\User;
use App\Services\AccountRequestService;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

final class AdminAuditLogTest extends TestCase
{
    public function test_admin_account_changes_are_classified_and_exclude_passwords_and_phone_numbers(): void
    {
        $admin = $this->makeUser(Role::ADMIN, 'audit-admin@example.test', [
            'firstname' => 'Aline',
            'name' => 'Administratrice',
        ]);
        $this->makeRole(Role::SG);
        $this->makeRole(Role::DIRECTEUR);
        $direction = $this->makeDirection();

        $this->withoutMiddleware(TrackUserSession::class)
            ->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Martin',
                'firstname' => 'Samira',
                'email' => 'audit-target@example.test',
                'phone' => 'PERSONAL-PHONE-555',
                'password' => 'Private-Password-2026!',
                'password_confirmation' => 'Private-Password-2026!',
                'role_id' => Role::query()->where('code', Role::SG)->value('id'),
                'direction_id' => '',
            ])
            ->assertRedirect(route('admin.users.index'));

        $target = User::query()->where('email', 'audit-target@example.test')->firstOrFail();
        $createdEntry = AuditLog::query()
            ->where('entity_type', 'User')
            ->where('entity_id', $target->id)
            ->where('action', 'user.created')
            ->firstOrFail();

        $this->assertSame(AuditLog::CLASSIFICATION_ACCOUNTS, $createdEntry->classification);
        $this->assertSame($admin->id, $createdEntry->actor_id);
        $this->assertStringNotContainsString('Private-Password-2026!', $createdEntry->description);
        $this->assertStringNotContainsString('PERSONAL-PHONE-555', $createdEntry->description);
        $this->assertStringNotContainsString('phone', $createdEntry->description);

        $this->put(route('admin.users.update', $target), [
            'name' => 'Martin',
            'firstname' => 'Samira',
            'email' => 'audit-target@example.test',
            'phone' => 'UPDATED-PHONE-777',
            'role_id' => Role::query()->where('code', Role::DIRECTEUR)->value('id'),
            'direction_id' => $direction->id,
        ])->assertRedirect(route('admin.users.show', $target));

        $updatedEntry = AuditLog::query()
            ->where('entity_id', $target->id)
            ->where('action', 'user.updated')
            ->firstOrFail();
        $roleEntry = AuditLog::query()
            ->where('entity_id', $target->id)
            ->where('action', 'user.role_changed')
            ->firstOrFail();
        $roleChange = json_decode($roleEntry->description, true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame(AuditLog::CLASSIFICATION_ACCOUNTS, $updatedEntry->classification);
        $this->assertStringNotContainsString('UPDATED-PHONE-777', $updatedEntry->description);
        $this->assertSame(AuditLog::CLASSIFICATION_ROLES_ACCESS, $roleEntry->classification);
        $this->assertSame('SG', $roleChange['before']['role_code']);
        $this->assertSame('DIRECTEUR', $roleChange['after']['role_code']);

        $this->patch(route('admin.users.deactivate', $target))
            ->assertRedirect(route('admin.users.show', $target));

        $deactivatedEntry = AuditLog::query()
            ->where('entity_id', $target->id)
            ->where('action', 'user.deactivated')
            ->firstOrFail();
        $deactivation = json_decode($deactivatedEntry->description, true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame(AuditLog::CLASSIFICATION_ACCOUNTS, $deactivatedEntry->classification);
        $this->assertSame('ACTIVE', $deactivation['before']['status']);
        $this->assertSame('INACTIVE', $deactivation['after']['status']);
    }

    public function test_account_created_from_an_approved_request_is_recorded_without_credentials(): void
    {
        $admin = $this->makeUser(Role::ADMIN, 'audit-approved-admin@example.test');
        $sgRole = $this->makeRole(Role::SG);
        $accountRequest = AccountRequest::query()->create([
            'requested_role_id' => $sgRole->id,
            'name' => 'Demandeur',
            'firstname' => 'Sana',
            'email' => 'approved-audit@example.test',
            'password' => 'Request-Private-2026!',
            'phone' => 'REQUEST-PHONE-999',
            'status' => 'PENDING',
        ]);

        app(AccountRequestService::class)->approve($accountRequest, $admin);

        $createdUser = User::query()->where('email', 'approved-audit@example.test')->firstOrFail();
        $entry = AuditLog::query()
            ->where('entity_type', 'User')
            ->where('entity_id', $createdUser->id)
            ->where('action', 'user.created_from_account_request')
            ->firstOrFail();

        $this->assertSame(AuditLog::CLASSIFICATION_ACCOUNTS, $entry->classification);
        $this->assertSame($admin->id, $entry->actor_id);
        $this->assertStringNotContainsString('Request-Private-2026!', $entry->description);
        $this->assertStringNotContainsString('REQUEST-PHONE-999', $entry->description);
    }

    public function test_successful_direction_and_category_changes_record_before_and_after_values(): void
    {
        $admin = $this->makeUser(Role::ADMIN, 'audit-structure-admin@example.test');
        $group = Group::query()->create(['name' => 'Groupe journal']);

        $this->withoutMiddleware(TrackUserSession::class)
            ->actingAs($admin)
            ->post(route('admin.directions.store'), [
                'group_id' => $group->id,
                'name' => 'Direction initiale',
                'code' => 'AUDIT-INITIAL',
                'description' => 'Description initiale',
            ])
            ->assertRedirect(route('admin.directions.index'));

        $direction = Direction::query()->where('code', 'AUDIT-INITIAL')->firstOrFail();

        $this->put(route('admin.directions.update', $direction), [
            'group_id' => $group->id,
            'name' => 'Direction modifiée',
            'code' => 'AUDIT-UPDATED',
            'description' => 'Description modifiée',
        ])->assertRedirect(route('admin.directions.index'));

        $direction->refresh();
        $this->post(route('admin.categories.store'), [
            'direction_id' => $direction->id,
            'name' => 'Catégorie initiale',
            'description' => 'Description catégorie initiale',
            'color' => '#123456',
            'is_active' => '1',
        ])->assertRedirect(route('admin.categories.index'));

        $category = ActivityCategory::query()->where('name', 'Catégorie initiale')->firstOrFail();
        $directionCreate = AuditLog::query()
            ->where('entity_type', 'Direction')
            ->where('entity_id', $direction->id)
            ->where('action', 'direction.created')
            ->firstOrFail();
        $categoryCreate = AuditLog::query()
            ->where('entity_type', 'ActivityCategory')
            ->where('entity_id', $category->id)
            ->where('action', 'category.created')
            ->firstOrFail();
        $this->put(route('admin.categories.update', $category), [
            'direction_id' => '',
            'name' => 'Catégorie modifiée',
            'description' => 'Description catégorie modifiée',
            'color' => '#654321',
            'is_active' => '0',
        ])->assertRedirect(route('admin.categories.index'));

        $directionUpdate = AuditLog::query()
            ->where('entity_type', 'Direction')
            ->where('entity_id', $direction->id)
            ->where('action', 'direction.updated')
            ->firstOrFail();
        $directionDetails = json_decode($directionUpdate->description, true, 512, JSON_THROW_ON_ERROR);
        $categoryUpdate = AuditLog::query()
            ->where('entity_type', 'ActivityCategory')
            ->where('entity_id', $category->id)
            ->where('action', 'category.updated')
            ->firstOrFail();
        $categoryDetails = json_decode($categoryUpdate->description, true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame(AuditLog::CLASSIFICATION_DIRECTIONS, $directionUpdate->classification);
        $this->assertSame(AuditLog::CLASSIFICATION_DIRECTIONS, $directionCreate->classification);
        $this->assertNull(json_decode($directionCreate->description, true, 512, JSON_THROW_ON_ERROR)['before']);
        $this->assertSame('Direction initiale', $directionDetails['before']['name']);
        $this->assertSame('AUDIT-UPDATED', $directionDetails['after']['code']);
        $this->assertSame(AuditLog::CLASSIFICATION_CATEGORIES, $categoryUpdate->classification);
        $this->assertSame(AuditLog::CLASSIFICATION_CATEGORIES, $categoryCreate->classification);
        $this->assertNull(json_decode($categoryCreate->description, true, 512, JSON_THROW_ON_ERROR)['before']);
        $this->assertSame('Catégorie initiale', $categoryDetails['before']['name']);
        $this->assertSame('#654321', $categoryDetails['after']['color']);
        $this->assertFalse($categoryDetails['after']['is_active']);

        $classifiedCount = AuditLog::query()->whereNotNull('classification')->count();
        $this->from(route('admin.categories.create'))
            ->post(route('admin.categories.store'), [
                'direction_id' => '',
                'name' => 'Catégorie modifiée',
                'description' => 'Doublon refusé',
                'color' => '#654321',
                'is_active' => '1',
            ])
            ->assertSessionHasErrors('name');

        $this->assertSame($classifiedCount, AuditLog::query()->whereNotNull('classification')->count());
    }

    public function test_admin_journal_filters_by_classification_period_and_administrator_and_is_read_only(): void
    {
        $admin = $this->makeUser(Role::ADMIN, 'audit-filter-admin@example.test', [
            'firstname' => 'Nadia',
            'name' => 'Filtre',
        ]);
        $otherAdmin = $this->makeUser(Role::ADMIN, 'audit-other-admin@example.test');
        $sg = $this->makeUser(Role::SG, 'audit-filter-sg@example.test');

        $matchingEntry = $this->makeAuditEntry($admin, 'Direction retenue', now()->subDay());
        $this->makeAuditEntry($admin, 'Direction ancienne', now()->subDays(5));
        $this->makeAuditEntry($otherAdmin, 'Direction autre', now()->subDay());
        $originalDescription = $matchingEntry->description;

        $response = $this->withoutMiddleware(TrackUserSession::class)
            ->actingAs($admin)
            ->get(route('admin.audit-logs.index', [
                'classification' => AuditLog::CLASSIFICATION_DIRECTIONS,
                'date_from' => now()->subDays(2)->toDateString(),
                'date_to' => now()->toDateString(),
                'actor_id' => $admin->id,
            ]));

        $response->assertOk()
            ->assertSeeText('Nadia Filtre')
            ->assertSee(route('admin.audit-logs.index'), false)
            ->assertSeeText('Direction retenue')
            ->assertSeeText('Avant')
            ->assertSeeText('Après')
            ->assertSeeText('Rôles et accès')
            ->assertDontSeeText('Direction ancienne')
            ->assertDontSeeText('Direction autre')
            ->assertDontSeeText('Supprimer')
            ->assertDontSeeText('Modifier');

        $this->actingAs($sg)
            ->get(route('admin.audit-logs.index'))
            ->assertForbidden();

        $this->assertFalse(Route::has('admin.audit-logs.update'));
        $this->assertFalse(Route::has('admin.audit-logs.destroy'));

        try {
            $matchingEntry->update(['description' => '{"changed":true}']);
            $this->fail('Une entrée du journal ne devrait pas être modifiable.');
        } catch (\LogicException) {
        }

        try {
            $matchingEntry->delete();
            $this->fail('Une entrée du journal ne devrait pas être supprimable.');
        } catch (\LogicException) {
        }

        $this->assertDatabaseHas('audit_logs', [
            'id' => $matchingEntry->id,
            'description' => $originalDescription,
        ]);

        $this->app['auth']->forgetGuards();
        $this->get(route('admin.audit-logs.index'))->assertRedirect(route('login'));
    }

    private function makeAuditEntry(User $actor, string $targetName, mixed $createdAt): AuditLog
    {
        return AuditLog::query()->create([
            'actor_id' => $actor->id,
            'classification' => AuditLog::CLASSIFICATION_DIRECTIONS,
            'action' => 'direction.created',
            'entity_type' => 'Direction',
            'entity_id' => 999,
            'description' => json_encode([
                'before' => null,
                'after' => ['name' => $targetName],
            ], JSON_THROW_ON_ERROR),
            'created_at' => $createdAt,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function makeUser(string $roleCode, string $email, array $attributes = []): User
    {
        $role = $this->makeRole($roleCode);

        return User::query()->create(array_merge([
            'role_id' => $role->id,
            'name' => 'Test',
            'firstname' => $roleCode,
            'email' => $email,
            'password' => 'Test-Password-2026!',
            'status' => 'ACTIVE',
        ], $attributes));
    }

    private function makeRole(string $roleCode): Role
    {
        return Role::query()->firstOrCreate(
            ['code' => $roleCode],
            ['name' => $roleCode],
        );
    }

    private function makeDirection(): Direction
    {
        $group = Group::query()->create(['name' => 'Groupe utilisateur journal']);

        return Direction::query()->create([
            'group_id' => $group->id,
            'name' => 'Direction utilisateur journal',
            'code' => 'USER-AUDIT',
        ]);
    }
}
