<?php

namespace Tests\Feature;

use App\Http\Middleware\TrackUserSession;
use App\Models\Direction;
use App\Models\Group;
use App\Models\Role;
use App\Models\User;
use App\Models\UserSession;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class UserProfileTest extends TestCase
{
    #[DataProvider('supportedRoles')]
    public function test_each_supported_role_can_open_their_profile(string $roleCode): void
    {
        $user = $this->makeUser($roleCode);

        $this->withoutMiddleware(TrackUserSession::class)
            ->actingAs($user)
            ->get(route('profile.show'))
            ->assertOk()
            ->assertViewIs('profile.show')
            ->assertSeeText($user->email)
            ->assertSeeText('Mon profil')
            ->assertDontSeeText('Mot de passe actuel')
            ->assertDontSeeText('Appareils et sessions')
            ->assertSee('aria-current="page"', false);
    }

    public static function supportedRoles(): array
    {
        return [
            'admin' => [Role::ADMIN],
            'sg' => [Role::SG],
            'director' => [Role::DIRECTEUR],
        ];
    }

    public function test_profile_update_changes_only_the_authenticated_users_name_and_firstname(): void
    {
        $user = $this->makeUser(Role::SG);
        $otherUser = $this->makeUser(Role::DIRECTEUR, 'other-profile@example.test');
        $originalRoleId = $user->role_id;

        $this->withoutMiddleware(TrackUserSession::class)
            ->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => 'Nouveau nom',
                'firstname' => 'Nouveau prénom',
                'user_id' => $otherUser->id,
                'email' => 'changed@example.test',
                'role_id' => $otherUser->role_id,
                'status' => 'INACTIVE',
                'direction_id' => $otherUser->direction_id,
            ])
            ->assertRedirect(route('profile.show'))
            ->assertSessionHas('status', 'Vos informations personnelles ont été mises à jour.');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Nouveau nom',
            'firstname' => 'Nouveau prénom',
            'email' => $user->email,
            'role_id' => $originalRoleId,
            'status' => 'ACTIVE',
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $otherUser->id,
            'name' => $otherUser->name,
            'firstname' => $otherUser->firstname,
        ]);
    }

    public function test_password_change_checks_the_current_password_and_confirmation(): void
    {
        $user = $this->makeUser(Role::ADMIN);
        $originalPassword = $user->password;
        $this->withoutMiddleware(TrackUserSession::class)->actingAs($user);

        $this->patch(route('profile.password.update'), [
            'current_password' => 'incorrect-current-password',
            'password' => 'New-password-123',
            'password_confirmation' => 'New-password-123',
        ])->assertSessionHasErrors('current_password');

        $this->assertSame($originalPassword, $user->fresh()->password);

        $this->patch(route('profile.password.update'), [
            'current_password' => 'Current-pass123',
            'password' => 'New-password-123',
            'password_confirmation' => 'different-password',
        ])->assertSessionHasErrors('password');

        $this->patch(route('profile.password.update'), [
            'current_password' => 'Current-pass123',
            'password' => 'New-password-123',
            'password_confirmation' => 'New-password-123',
        ])
            ->assertRedirect(route('profile.security'))
            ->assertSessionHas('status', 'Votre mot de passe a été modifié.');

        $this->assertTrue(Hash::check('New-password-123', $user->fresh()->password));
        $this->assertNotSame('New-password-123', $user->fresh()->password);
    }

    public function test_profile_shows_owned_sessions_and_disables_future_session_reporting(): void
    {
        $user = $this->makeUser(Role::SG);
        $this->app['session']->start();
        $sessionId = $this->app['session']->getId();
        $currentSession = $this->makeSession($user, hash('sha256', $sessionId));
        $otherSession = $this->makeSession($user, hash('sha256', 'another-profile-session'));
        $otherSession->update(['last_activity_at' => now()->subMinute()]);
        $foreignSession = $this->makeSession(
            $this->makeUser(Role::ADMIN, 'foreign-profile-session@example.test'),
            hash('sha256', 'foreign-profile-session'),
        );
        $foreignSession->update(['ip_address' => '192.0.2.44']);

        $response = $this->withoutMiddleware(TrackUserSession::class)
            ->actingAs($user)
            ->get(route('profile.sessions'));

        $response->assertOk()
            ->assertViewIs('profile.sessions')
            ->assertSeeText((string) $currentSession->id)
            ->assertSeeText((string) $otherSession->id)
            ->assertSeeText('Session actuelle')
            ->assertSeeText('Signaler')
            ->assertSeeText('Mot de passe')
            ->assertDontSee('name="current_password"', false)
            ->assertSee('aria-current="page"', false)
            ->assertDontSeeText('192.0.2.44')
            ->assertSee('disabled', false);
    }

    public function test_password_page_does_not_render_the_sessions_table(): void
    {
        $user = $this->makeUser(Role::SG);

        $this->withoutMiddleware(TrackUserSession::class)
            ->actingAs($user)
            ->get(route('profile.security'))
            ->assertOk()
            ->assertViewIs('profile.security')
            ->assertSee('aria-controls="current_password"', false)
            ->assertSee('aria-controls="password"', false)
            ->assertSee('aria-controls="password_confirmation"', false)
            ->assertSeeText('Sessions')
            ->assertDontSee('<table', false)
            ->assertDontSeeText('Signaler');
    }

    public function test_topbar_identity_opens_an_account_menu_with_profile_destinations(): void
    {
        $user = $this->makeUser(Role::DIRECTEUR);

        $this->withoutMiddleware(TrackUserSession::class)
            ->actingAs($user)
            ->get(route('profile.show'))
            ->assertOk()
            ->assertSee('data-user-menu-toggle', false)
            ->assertSee('aria-expanded="false"', false)
            ->assertSee('id="app-user-menu"', false)
            ->assertSee('href="'.route('profile.show').'"', false)
            ->assertSee('href="'.route('profile.security').'"', false)
            ->assertSee('action="'.route('logout').'"', false)
            ->assertDontSee('app-button app-button--secondary', false);
    }

    public function test_logout_navigation_uses_the_existing_logout_route(): void
    {
        $user = $this->makeUser(Role::DIRECTEUR);

        $this->withoutMiddleware(TrackUserSession::class)
            ->actingAs($user)
            ->get(route('profile.security'))
            ->assertOk()
            ->assertSee('action="'.route('logout').'"', false)
            ->assertSeeText('Déconnexion');

        $this->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_profile_requires_authentication(): void
    {
        $this->get(route('profile.show'))
            ->assertRedirect(route('login'));

        $this->get(route('profile.sessions'))
            ->assertRedirect(route('login'));
    }

    private function makeUser(string $roleCode, string $email = ''): User
    {
        $role = Role::query()->firstOrCreate(
            ['code' => $roleCode],
            ['name' => $roleCode],
        );
        $group = Group::query()->create([
            'name' => 'Groupe '.$roleCode.' '.uniqid(),
        ]);
        $direction = Direction::query()->create([
            'group_id' => $group->id,
            'name' => 'Direction '.$roleCode.' '.uniqid(),
        ]);

        return User::query()->create([
            'role_id' => $role->id,
            'direction_id' => $roleCode === Role::DIRECTEUR ? $direction->id : null,
            'name' => 'Utilisateur',
            'firstname' => 'Test',
            'email' => $email !== '' ? $email : strtolower($roleCode).'-'.uniqid().'@example.test',
            'password' => Hash::make('Current-pass123'),
            'status' => 'ACTIVE',
        ]);
    }

    private function makeSession(User $user, string $sessionHash): UserSession
    {
        return UserSession::query()->create([
            'user_id' => $user->id,
            'session_key_hash' => $sessionHash,
            'ip_address' => '127.0.0.1',
            'device_type' => 'DESKTOP',
            'operating_system' => 'Windows',
            'browser' => 'Google Chrome',
            'status' => 'ACTIVE',
            'connected_at' => now(),
            'last_activity_at' => now(),
        ]);
    }
}
