<?php

namespace Tests\Feature;

use App\Http\Middleware\TrackUserSession;
use App\Livewire\Admin\UserTable;
use App\Models\Direction;
use App\Models\Group;
use App\Models\Role;
use App\Models\User;
use Livewire\Livewire;
use Tests\TestCase;

final class AdminUserTableTest extends TestCase
{
    public function test_admin_can_search_by_firstname_lastname_and_email(): void
    {
        $admin = $this->makeUser(Role::ADMIN, 'users-search-admin@example.test');
        $user = $this->makeUser(Role::SG, 'jean.durand@example.test', 'ACTIVE', [
            'firstname' => 'Jean',
            'name' => 'Durand',
        ]);
        $this->makeUser(Role::DIRECTEUR, 'other.person@example.test', 'ACTIVE', [
            'firstname' => 'Aline',
            'name' => 'Martin',
        ]);

        $table = Livewire::actingAs($admin)->test(UserTable::class)
            ->assertSeeText('Jean')
            ->assertSeeText('Durand');

        $table->set('search', 'jean')
            ->assertSeeText('jean.durand@example.test')
            ->assertDontSeeText('other.person@example.test');

        $table->set('search', 'DURAND')
            ->assertSeeText('Jean')
            ->assertDontSeeText('Aline');

        $table->set('search', 'example.test')
            ->assertSeeText('jean.durand@example.test')
            ->assertSeeText('other.person@example.test');
    }

    public function test_admin_can_combine_role_direction_and_status_filters(): void
    {
        $admin = $this->makeUser(Role::ADMIN, 'users-filter-admin@example.test');
        $directorRole = $this->makeRole(Role::DIRECTEUR);
        $sgRole = $this->makeRole(Role::SG);
        $direction = $this->makeDirection('Direction des énergies');
        $otherDirection = $this->makeDirection('Direction des mines');

        $matchingUser = $this->makeUser(Role::DIRECTEUR, 'matching.user@example.test', 'ACTIVE', [
            'firstname' => 'Jean',
            'name' => 'Dupont',
            'direction_id' => $direction->id,
        ]);
        $this->makeUser(Role::DIRECTEUR, 'inactive.user@example.test', 'INACTIVE', [
            'firstname' => 'Jean',
            'name' => 'Inactive',
            'direction_id' => $direction->id,
        ]);
        $this->makeUser(Role::DIRECTEUR, 'other.direction@example.test', 'ACTIVE', [
            'firstname' => 'Jean',
            'name' => 'Other',
            'direction_id' => $otherDirection->id,
        ]);
        $this->makeUser(Role::SG, 'other.role@example.test', 'ACTIVE', [
            'firstname' => 'Jean',
            'name' => 'SG',
            'direction_id' => $direction->id,
        ]);
        $this->makeUser(Role::SG, 'no.direction@example.test', 'ACTIVE', [
            'firstname' => 'Jean',
            'name' => 'Sans direction',
        ]);

        Livewire::actingAs($admin)
            ->test(UserTable::class)
            ->assertSeeText('Sans direction')
            ->set('search', 'Jean')
            ->set('roleId', (string) $directorRole->id)
            ->set('directionId', (string) $direction->id)
            ->set('status', 'ACTIVE')
            ->assertSeeText($matchingUser->email)
            ->assertSeeText('Direction des énergies')
            ->assertDontSeeText('inactive.user@example.test')
            ->assertDontSeeText('other.direction@example.test')
            ->assertDontSeeText('other.role@example.test')
            ->assertDontSeeText('no.direction@example.test')
            ->assertSee('wire:model.live.debounce.400ms="search"', false)
            ->assertSee('value="'.$sgRole->id.'"', false);
    }

    public function test_filtering_and_search_reset_pagination_and_empty_results_are_explained(): void
    {
        $admin = $this->makeUser(Role::ADMIN, 'users-pagination-admin@example.test');
        $this->makeUser(Role::SG, 'unique-result@example.test', 'ACTIVE', [
            'firstname' => 'Unique',
            'name' => 'Result',
        ]);

        for ($index = 0; $index < 16; $index++) {
            $this->makeUser(
                Role::DIRECTEUR,
                'pagination-'.$index.'@example.test',
                'ACTIVE',
                ['firstname' => 'Page', 'name' => 'User '.$index],
            );
        }

        $table = Livewire::actingAs($admin)->test(UserTable::class)
            ->assertSee('gotoPage(2', false)
            ->call('setPage', 2)
            ->assertSet('paginators.page', 2)
            ->assertSeeText('pagination-15@example.test')
            ->set('search', 'Unique Result')
            ->assertSet('paginators.page', 1)
            ->assertSeeText('unique-result@example.test')
            ->assertDontSeeText('pagination-0@example.test');

        $table->set('search', 'aucun-compte-correspondant')
            ->assertSeeText('Aucun utilisateur ne correspond aux critères sélectionnés.');
    }

    public function test_only_admins_can_open_the_page_or_query_the_livewire_component(): void
    {
        $admin = $this->makeUser(Role::ADMIN, 'users-access-admin@example.test');
        $director = $this->makeUser(Role::DIRECTEUR, 'users-access-director@example.test');
        $sg = $this->makeUser(Role::SG, 'users-access-sg@example.test');

        $this->withoutMiddleware(TrackUserSession::class)
            ->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSeeLivewire(UserTable::class);

        foreach ([$director, $sg] as $unauthorizedUser) {
            $this->actingAs($unauthorizedUser)
                ->get(route('admin.users.index'))
                ->assertForbidden();

            Livewire::actingAs($unauthorizedUser)
                ->test(UserTable::class)
                ->assertStatus(403);
        }
    }

    public function test_users_without_a_direction_remain_visible_when_no_direction_filter_is_selected(): void
    {
        $admin = $this->makeUser(Role::ADMIN, 'users-no-direction-admin@example.test');
        $userWithoutDirection = $this->makeUser(Role::SG, 'users-no-direction@example.test');

        Livewire::actingAs($admin)
            ->test(UserTable::class)
            ->assertSeeText($userWithoutDirection->email)
            ->set('directionId', '999999')
            ->assertDontSeeText($userWithoutDirection->email)
            ->set('directionId', '')
            ->assertSeeText($userWithoutDirection->email);
    }

    public function test_existing_get_filters_are_loaded_when_opening_the_users_page(): void
    {
        $admin = $this->makeUser(Role::ADMIN, 'users-get-admin@example.test');
        $role = $this->makeRole(Role::SG);
        $matchingUser = $this->makeUser(Role::SG, 'legacy-filter@example.test', 'ACTIVE', [
            'firstname' => 'Legacy',
            'name' => 'Filter',
        ]);
        $this->makeUser(Role::DIRECTEUR, 'legacy-other@example.test', 'ACTIVE');

        $this->withoutMiddleware(TrackUserSession::class)
            ->actingAs($admin)
            ->get(route('admin.users.index', [
                'search' => 'Legacy',
                'role_id' => $role->id,
                'status' => 'ACTIVE',
            ]))
            ->assertOk()
            ->assertSeeText($matchingUser->email)
            ->assertDontSeeText('legacy-other@example.test');
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeUser(
        string $roleCode,
        string $email,
        string $status = 'ACTIVE',
        array $overrides = [],
    ): User {
        $role = $this->makeRole($roleCode);

        return User::query()->create(array_merge([
            'role_id' => $role->id,
            'name' => 'Compte',
            'firstname' => 'Test',
            'email' => $email,
            'password' => 'User-Secret-2026!',
            'status' => $status,
        ], $overrides));
    }

    private function makeRole(string $code): Role
    {
        return Role::query()->firstOrCreate(
            ['code' => $code],
            ['name' => $code],
        );
    }

    private function makeDirection(string $name): Direction
    {
        $group = Group::query()->create(['name' => 'Groupe de '.$name]);

        return Direction::query()->create([
            'group_id' => $group->id,
            'name' => $name,
        ]);
    }
}
