<?php

namespace Tests\Feature;

use App\Http\Middleware\TrackUserSession;
use App\Models\ActivityCategory;
use App\Models\Direction;
use App\Models\Group;
use App\Models\Role;
use App\Models\User;
use Tests\TestCase;

final class AdminActivityCategoryManagementTest extends TestCase
{
    public function test_admin_can_view_all_categories_with_color_direction_and_status(): void
    {
        $admin = $this->makeUser(Role::ADMIN);
        $direction = $this->makeDirection();
        ActivityCategory::query()->create([
            'name' => 'Catégorie globale',
            'description' => 'Description globale',
            'color' => '#1A2B3C',
            'is_active' => true,
        ]);
        ActivityCategory::query()->create([
            'direction_id' => $direction->id,
            'name' => 'Catégorie direction',
            'description' => 'Description direction',
            'color' => '#A1B2C3',
            'is_active' => false,
        ]);

        $this->withoutMiddleware(TrackUserSession::class)
            ->actingAs($admin)
            ->get(route('admin.categories.index'))
            ->assertOk()
            ->assertSeeText('Catégorie globale')
            ->assertSeeText('Description globale')
            ->assertSeeText('Globale (ministère)')
            ->assertSeeText('Catégorie direction')
            ->assertSeeText('Description direction')
            ->assertSeeText($direction->name)
            ->assertSeeText('Inactive')
            ->assertSee('background-color:#1A2B3C', false)
            ->assertSee(route('admin.categories.edit', ActivityCategory::query()->where('name', 'Catégorie direction')->firstOrFail()), false);
    }

    public function test_admin_can_create_and_update_a_category(): void
    {
        $admin = $this->makeUser(Role::ADMIN);
        $direction = $this->makeDirection();

        $this->withoutMiddleware(TrackUserSession::class)
            ->actingAs($admin)
            ->get(route('admin.categories.create'))
            ->assertOk()
            ->assertSee('type="color"', false)
            ->assertSeeText('Globale (ministère)');

        $this->post(route('admin.categories.store'), [
            'direction_id' => $direction->id,
            'name' => 'Nouvelle catégorie',
            'description' => 'Description initiale',
            'color' => '#123ABC',
            'is_active' => '1',
        ])->assertRedirect(route('admin.categories.index'));

        $category = ActivityCategory::query()->where('name', 'Nouvelle catégorie')->firstOrFail();
        $this->assertSame($direction->id, $category->direction_id);
        $this->assertSame('#123ABC', $category->color);
        $this->assertTrue($category->is_active);

        $this->get(route('admin.categories.edit', $category))
            ->assertOk()
            ->assertSee('value="Nouvelle catégorie"', false)
            ->assertSee('value="#123ABC"', false)
            ->assertSee('value="'.$direction->id.'" selected', false);

        $this->put(route('admin.categories.update', $category), [
            'direction_id' => '',
            'name' => 'Catégorie modifiée',
            'description' => 'Description mise à jour',
            'color' => '#654321',
            'is_active' => '0',
        ])->assertRedirect(route('admin.categories.index'));

        $this->assertDatabaseHas('activity_categories', [
            'id' => $category->id,
            'direction_id' => null,
            'name' => 'Catégorie modifiée',
            'description' => 'Description mise à jour',
            'color' => '#654321',
            'is_active' => false,
        ]);
    }

    public function test_category_form_preserves_valid_submitted_values_after_validation_error(): void
    {
        $admin = $this->makeUser(Role::ADMIN);
        $category = ActivityCategory::query()->create([
            'name' => 'Catégorie existante',
            'color' => '#64748B',
            'is_active' => true,
        ]);

        $this->withoutMiddleware(TrackUserSession::class)
            ->actingAs($admin)
            ->from(route('admin.categories.edit', $category))
            ->put(route('admin.categories.update', $category), [
                'direction_id' => '',
                'name' => '',
                'description' => 'Saisie conservée',
                'color' => '#ABCDEF',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.categories.edit', $category))
            ->assertSessionHasErrors('name');

        $this->get(route('admin.categories.edit', $category))
            ->assertOk()
            ->assertSee('value="#ABCDEF"', false)
            ->assertSeeText('Saisie conservée');
    }

    public function test_admin_can_preserve_an_existing_alpha_color_when_updating_other_fields(): void
    {
        $admin = $this->makeUser(Role::ADMIN);
        $category = ActivityCategory::query()->create([
            'name' => 'Catégorie avec transparence',
            'color' => '#97A5B9CE',
            'is_active' => true,
        ]);

        $this->withoutMiddleware(TrackUserSession::class)
            ->actingAs($admin)
            ->get(route('admin.categories.edit', $category))
            ->assertOk()
            ->assertSee('name="color" value="#97A5B9CE"', false);

        $this->put(route('admin.categories.update', $category), [
            'direction_id' => '',
            'name' => 'Catégorie mise à jour',
            'description' => null,
            'color' => '#97A5B9CE',
            'is_active' => '1',
        ])->assertRedirect(route('admin.categories.index'));

        $this->assertDatabaseHas('activity_categories', [
            'id' => $category->id,
            'color' => '#97A5B9CE',
        ]);
    }

    public function test_non_admin_cannot_access_category_management_routes(): void
    {
        $user = $this->makeUser(Role::SG);
        $category = ActivityCategory::query()->create([
            'name' => 'Catégorie protégée',
            'color' => '#64748B',
            'is_active' => true,
        ]);

        $this->withoutMiddleware(TrackUserSession::class)
            ->actingAs($user)
            ->get(route('admin.categories.index'))
            ->assertForbidden();

        $this->get(route('admin.categories.create'))->assertForbidden();
        $this->get(route('admin.categories.edit', $category))->assertForbidden();
        $this->post(route('admin.categories.store'), [
            'name' => 'Tentative',
            'color' => '#123456',
            'is_active' => '1',
        ])->assertForbidden();
        $this->put(route('admin.categories.update', $category), [
            'name' => 'Tentative',
            'color' => '#123456',
            'is_active' => '1',
        ])->assertForbidden();
    }

    private function makeUser(string $roleCode): User
    {
        $role = Role::query()->create([
            'code' => $roleCode,
            'name' => $roleCode,
        ]);

        return User::query()->create([
            'role_id' => $role->id,
            'name' => 'Test',
            'firstname' => $roleCode,
            'email' => strtolower($roleCode).'.category@example.test',
            'password' => 'Test-Password-2026!',
            'status' => 'ACTIVE',
        ]);
    }

    private function makeDirection(): Direction
    {
        $group = Group::query()->create(['name' => 'Groupe catégorie']);

        return Direction::query()->create([
            'group_id' => $group->id,
            'name' => 'Direction catégorie',
            'code' => 'DIR-CAT',
        ]);
    }
}
