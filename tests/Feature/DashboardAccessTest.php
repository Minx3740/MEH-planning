<?php

namespace Tests\Feature;

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Middleware\TrackUserSession;
use App\Models\Activity;
use App\Models\ActivityCategory;
use App\Models\Direction;
use App\Models\Group;
use App\Models\Role;
use App\Models\User;
use App\Models\UserSession;
use App\Services\UserSessionService;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class DashboardAccessTest extends TestCase
{
    public function test_admin_can_access_the_admin_dashboard_and_see_available_navigation(): void
    {
        $admin = $this->makeUser('ADMIN');

        $response = $this->withoutMiddleware(TrackUserSession::class)
            ->actingAs($admin)
            ->get(route('admin.dashboard'));

        $response->assertOk()
            ->assertSeeText('Tableau de bord')
            ->assertSeeText('Gestion des utilisateurs')
            ->assertSeeText('Demandes de comptes')
            ->assertSeeText('Groupes')
            ->assertSeeText('Directions')
            ->assertSeeText("Journaux d'activité")
            ->assertSee('action="'.route('logout').'"', false)
            ->assertSee('name="_token"', false)
            ->assertSeeText('Statistiques globales des utilisateurs')
            ->assertSeeText('Utilisateurs désactivés');

        $this->assertSame(
            1,
            substr_count($response->getContent(), 'class="dashboard-statistics__card"'),
        );
    }

    #[DataProvider('nonAdminRoles')]
    public function test_sg_and_directeur_cannot_access_the_admin_dashboard(string $roleCode): void
    {
        $user = $this->makeUser($roleCode);

        $this->withoutMiddleware(TrackUserSession::class)
            ->actingAs($user)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function nonAdminRoles(): array
    {
        return [
            'SG' => ['SG'],
            'DIRECTEUR' => ['DIRECTEUR'],
        ];
    }

    #[DataProvider('roleHomes')]
    public function test_login_redirects_each_role_to_its_own_home(
        string $roleCode,
        string $dashboardRoute,
        string $expectedHeading,
    ): void {
        $direction = $roleCode === 'DIRECTEUR'
            ? $this->makeDirection('Direction '.$roleCode)
            : null;
        $user = $this->makeUser($roleCode, $direction);

        $this->withoutMiddleware(TrackUserSession::class)
            ->post(route('login.store'), [
                'email' => $user->email,
                'password' => 'Login-Test-Password-2026!',
            ])
            ->assertRedirect(route('dashboard'));

        $this->get(route('dashboard'))
            ->assertRedirect(route($dashboardRoute));

        $this->get(route($dashboardRoute))
            ->assertOk()
            ->assertSeeText($expectedHeading);
    }

    public function test_director_planning_only_lists_published_activities_from_their_direction(): void
    {
        $direction = $this->makeDirection('Direction Alpha');
        $otherDirection = $this->makeDirection('Direction Beta');
        $director = $this->makeUser(
            'DIRECTEUR',
            $direction,
            'director.alpha@example.test',
            'Alex',
            'Martin',
        );
        $otherDirector = $this->makeUser(
            'DIRECTEUR',
            $otherDirection,
            'director.beta@example.test',
            'Camille',
            'Durand',
        );
        $category = ActivityCategory::query()->create([
            'direction_id' => $direction->id,
            'name' => 'Catégorie bleu',
            'color' => '#2B6CB0',
            'is_active' => true,
        ]);

        $publishedActivity = Activity::query()->create([
            'direction_id' => $direction->id,
            'created_by' => $director->id,
            'category_id' => $category->id,
            'title' => 'Activité de la direction Alpha',
            'status' => 'PUBLISHED',
            'start_at' => '2026-12-01 00:00:00',
            'end_at' => '2026-12-01 00:00:00',
            'has_time' => false,
        ]);
        $multiDayActivity = Activity::query()->create([
            'direction_id' => $direction->id,
            'created_by' => $director->id,
            'title' => 'Activité de plusieurs jours',
            'status' => 'PUBLISHED',
            'start_at' => '2026-12-02 00:00:00',
            'end_at' => '2026-12-04 00:00:00',
            'has_time' => false,
        ]);
        $activityWithoutEnd = Activity::query()->create([
            'direction_id' => $direction->id,
            'created_by' => $director->id,
            'title' => 'Activité sans fin',
            'status' => 'PUBLISHED',
            'start_at' => '2026-12-05 09:00:00',
            'has_time' => true,
        ]);
        Activity::query()->create([
            'direction_id' => $direction->id,
            'created_by' => $director->id,
            'title' => 'Brouillon de la direction Alpha',
            'status' => 'DRAFT',
        ]);
        Activity::query()->create([
            'direction_id' => $otherDirection->id,
            'created_by' => $otherDirector->id,
            'title' => 'Activité de la direction Beta',
            'status' => 'PUBLISHED',
        ]);
        Activity::query()->create([
            'direction_id' => $direction->id,
            'created_by' => $director->id,
            'title' => 'Activité archivée',
            'status' => 'ARCHIVED',
            'archived_at' => now(),
        ]);

        $dashboardPage = $this->withoutMiddleware(TrackUserSession::class)
            ->actingAs($director)
            ->get(route('director.dashboard'))
            ->assertOk()
            ->assertSeeText('Accueil de la direction')
            ->assertSeeText('Voir les activités')
            ->assertSee('href="'.route('director.activities.index').'"', false)
            ->assertSee('data-calendar-events', false);

        $expectedCalendarEvents = [
            [
                'id' => $publishedActivity->id,
                'title' => 'Activité de la direction Alpha',
                'start' => '2026-12-01',
                'end' => '2026-12-02',
                'allDay' => true,
            ],
            [
                'id' => $multiDayActivity->id,
                'title' => 'Activité de plusieurs jours',
                'start' => '2026-12-02',
                'end' => '2026-12-05',
                'allDay' => true,
            ],
            [
                'id' => $activityWithoutEnd->id,
                'title' => 'Activité sans fin',
                'start' => '2026-12-05T09:00:00+00:00',
                'end' => null,
                'allDay' => false,
            ],
        ];
        $dashboardCalendarEvents = $this->calendarEventsFrom($dashboardPage->getContent());
        usort($dashboardCalendarEvents, static fn (array $first, array $second): int => $first['id'] <=> $second['id']);
        $this->assertSame($expectedCalendarEvents, $dashboardCalendarEvents);

        $planningPage = $this->get(route('director.activities.index'));

        $planningPage
            ->assertOk()
            ->assertSeeText('Activité de la direction Alpha')
            ->assertSeeText('Catégorie bleu')
            ->assertSee('background-color:#2B6CB0', false)
            ->assertDontSeeText('Brouillon de la direction Alpha')
            ->assertDontSeeText('Activité de la direction Beta')
            ->assertDontSeeText('Activité archivée')
            ->assertSeeText('Espace directeur')
            ->assertSeeText('Brouillons')
            ->assertSee('dashboard-activity-card__quick-actions', false)
            ->assertSee('dashboard-activity-card__more-menu', false)
            ->assertSee('aria-label="Autres actions pour Activité de la direction Alpha"', false)
            ->assertSee('id="report-start-date-'.$publishedActivity->id.'"', false)
            ->assertSee('id="report-end-date-'.$publishedActivity->id.'"', false)
            ->assertSee('id="report-start-time-'.$publishedActivity->id.'"', false)
            ->assertSee('id="report-end-time-'.$publishedActivity->id.'"', false)
            ->assertSeeText('Horaire actuel')
            ->assertSeeText('Nouvel horaire')
            ->assertSeeText('aucune modification n’est enregistrée')
            ->assertSeeText('Reporter')
            ->assertSeeText('Modifier')
            ->assertSeeText('Archiver')
            ->assertSee('disabled', false)
            ->assertSee('data-calendar-events', false);

        $planningCalendarEvents = $this->calendarEventsFrom($planningPage->getContent());
        usort($planningCalendarEvents, static fn (array $first, array $second): int => $first['id'] <=> $second['id']);
        $this->assertSame($expectedCalendarEvents, $planningCalendarEvents);

        $this->assertSame(
            1,
            substr_count($planningPage->getContent(), 'class="dashboard-statistics__card"'),
        );
    }

    public function test_director_drafts_page_only_lists_unarchived_drafts_from_their_direction(): void
    {
        $direction = $this->makeDirection('Direction Brouillons');
        $otherDirection = $this->makeDirection('Direction Autre');
        $director = $this->makeUser('DIRECTEUR', $direction, 'drafts.director@example.test');
        $otherDirector = $this->makeUser('DIRECTEUR', $otherDirection, 'drafts.other@example.test');

        Activity::query()->create([
            'direction_id' => $direction->id,
            'created_by' => $director->id,
            'title' => 'Brouillon à afficher',
            'status' => 'DRAFT',
        ]);
        Activity::query()->create([
            'direction_id' => $direction->id,
            'created_by' => $director->id,
            'title' => 'Activité publiée',
            'status' => 'PUBLISHED',
        ]);
        Activity::query()->create([
            'direction_id' => $direction->id,
            'created_by' => $director->id,
            'title' => 'Brouillon archivé',
            'status' => 'DRAFT',
            'archived_at' => now(),
        ]);
        Activity::query()->create([
            'direction_id' => $otherDirection->id,
            'created_by' => $otherDirector->id,
            'title' => 'Brouillon autre direction',
            'status' => 'DRAFT',
        ]);

        $this->withoutMiddleware(TrackUserSession::class)
            ->actingAs($director)
            ->get(route('director.drafts.index'))
            ->assertOk()
            ->assertViewIs('dashboard.director.activities.drafts')
            ->assertSeeText('Brouillon à afficher')
            ->assertDontSeeText('Activité publiée')
            ->assertDontSeeText('Brouillon archivé')
            ->assertDontSeeText('Brouillon autre direction')
            ->assertSee('href="'.route('director.drafts.index').'"', false);
    }

    public function test_sg_dashboard_shows_active_directors_and_direction_activity(): void
    {
        $direction = $this->makeDirection('Direction Administration');
        $activeDirector = $this->makeUser(
            'DIRECTEUR',
            $direction,
            'director.active@example.test',
            'Awa',
            'Traoré',
        );
        $inactiveDirector = $this->makeUser(
            'DIRECTEUR',
            $direction,
            'director.inactive@example.test',
            'Nina',
            'Diallo',
        );
        $inactiveDirector->update(['status' => 'INACTIVE']);
        $this->makeUser(
            'ADMIN',
            $direction,
            'admin.direction@example.test',
            'Moussa',
            'Koné',
        );
        $sg = $this->makeUser('SG');

        Activity::query()->create([
            'direction_id' => $direction->id,
            'created_by' => $activeDirector->id,
            'title' => 'Réunion de coordination',
            'status' => 'PUBLISHED',
        ]);

        $this->withoutMiddleware(TrackUserSession::class)
            ->actingAs($sg)
            ->get(route('sg.dashboard'))
            ->assertOk()
            ->assertSeeText('Accueil du Secrétariat général')
            ->assertSeeText('Voir les directions')
            ->assertSee('href="'.route('sg.directions.index').'"', false)
            ->assertDontSeeText('Direction Administration');

        $directionsPage = $this->get(route('sg.directions.index'));

        $directionsPage
            ->assertOk()
            ->assertSeeText('Direction Administration')
            ->assertSeeText('Awa Traoré')
            ->assertDontSeeText('Nina Diallo')
            ->assertDontSeeText('Moussa Koné')
            ->assertSeeText('1 activité(s)')
            ->assertSeeText('Directeurs actifs');

        $this->assertSame(
            1,
            substr_count($directionsPage->getContent(), 'class="dashboard-statistics__card"'),
        );

        $this->get(route('sg.directions.show', $direction))
            ->assertOk()
            ->assertSeeText('Réunion de coordination')
            ->assertSeeText('Awa Traoré')
            ->assertSeeText('Ajouter une activité')
            ->assertSee('data-lucide="lock"', false)
            ->assertDontSeeText('Publier')
            ->assertDontSeeText('Reporter')
            ->assertDontSeeText('Modifier')
            ->assertDontSeeText('Archiver');
    }

    public function test_sg_direction_activity_visibility_filters_drafts_archives_and_deletes(): void
    {
        $directionA = $this->makeDirection('Direction SG A');
        $directionB = $this->makeDirection('Direction SG B');
        $director = $this->makeUser('DIRECTEUR', $directionA, 'sg.visibility.director@example.test');
        $otherSg = $this->makeUser('SG', null, 'sg.visibility.other@example.test');
        $sg = $this->makeUser('SG', null, 'sg.visibility.owner@example.test');

        $foreignPublishedA = Activity::query()->create([
            'direction_id' => $directionA->id,
            'created_by' => $director->id,
            'title' => 'Publiée direction A',
            'status' => 'PUBLISHED',
        ]);
        Activity::query()->create([
            'direction_id' => $directionB->id,
            'created_by' => $director->id,
            'title' => 'Publiée direction B',
            'status' => 'PUBLISHED',
        ]);
        Activity::query()->create([
            'direction_id' => $directionA->id,
            'created_by' => $director->id,
            'title' => 'Brouillon directeur',
            'status' => 'DRAFT',
        ]);
        Activity::query()->create([
            'direction_id' => $directionA->id,
            'created_by' => $otherSg->id,
            'title' => 'Brouillon autre SG',
            'status' => 'DRAFT',
        ]);
        $ownDraft = Activity::query()->create([
            'direction_id' => $directionA->id,
            'created_by' => $sg->id,
            'title' => 'Brouillon propre SG',
            'status' => 'DRAFT',
        ]);
        Activity::query()->create([
            'direction_id' => $directionA->id,
            'created_by' => $sg->id,
            'title' => 'Activité archivée SG',
            'status' => 'PUBLISHED',
            'archived_at' => now(),
        ]);
        $deleted = Activity::query()->create([
            'direction_id' => $directionA->id,
            'created_by' => $sg->id,
            'title' => 'Activité supprimée SG',
            'status' => 'PUBLISHED',
        ]);
        $deleted->delete();

        $this->withoutMiddleware(TrackUserSession::class)
            ->actingAs($sg)
            ->get(route('sg.directions.show', $directionA))
            ->assertOk()
            ->assertSeeText('Publiée direction A')
            ->assertSeeText('Brouillon propre SG')
            ->assertDontSeeText('Brouillon directeur')
            ->assertDontSeeText('Brouillon autre SG')
            ->assertDontSeeText('Activité archivée SG')
            ->assertDontSeeText('Activité supprimée SG')
            ->assertSee('data-lucide="lock"', false)
            ->assertDontSee(
                route('sg.activities.updateFormulaire', [
                    'direction' => $directionA,
                    'activity_id' => $foreignPublishedA->id,
                ]),
                false,
            )
            ->assertSee(
                route('sg.activities.updateFormulaire', [
                    'direction' => $directionA,
                    'activity_id' => $ownDraft->id,
                ]),
                false,
            );

        $this->get(route('sg.directions.show', $directionB))
            ->assertOk()
            ->assertSeeText('Publiée direction B');
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: string}>
     */
    public static function roleHomes(): array
    {
        return [
            'ADMIN' => ['ADMIN', 'admin.dashboard', 'Tableau de bord'],
            'SG' => ['SG', 'sg.dashboard', 'Accueil du Secrétariat général'],
            'DIRECTEUR' => ['DIRECTEUR', 'director.dashboard', 'Accueil de la direction'],
        ];
    }

    public function test_guest_is_redirected_to_login_from_the_admin_dashboard(): void
    {
        $this->withoutMiddleware(TrackUserSession::class)
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_public_pages_use_the_public_layout(): void
    {
        $this->get(route('public.home'))
            ->assertOk()
            ->assertSeeText('Gestion des plannings MEH')
            ->assertSee(route('login'), false)
            ->assertSee(route('account-requests.create'), false);

        $this->get(route('login'))
            ->assertOk()
            ->assertSeeText('Connexion')
            ->assertSee('action="'.route('login.store').'"', false)
            ->assertSee('name="_token"', false);

        $this->get(route('account-requests.create'))
            ->assertOk()
            ->assertSeeText('Demande de création de compte')
            ->assertSee('action="'.route('account-requests.store').'"', false);
    }

    public function test_logout_revokes_only_the_current_session(): void
    {
        $user = $this->makeUser('ADMIN');
        $session = $this->app['session'];
        $session->start();
        $sessionId = $session->getId();

        $this->be($user);
        $currentSession = UserSession::query()->create([
            'user_id' => $user->id,
            'session_key_hash' => hash('sha256', $sessionId),
            'ip_address' => '127.0.0.1',
            'device_type' => 'DESKTOP',
            'operating_system' => 'Windows',
            'status' => 'ACTIVE',
            'connected_at' => now(),
            'last_activity_at' => now(),
        ]);

        $otherSession = UserSession::query()->create([
            'user_id' => $user->id,
            'session_key_hash' => hash('sha256', 'another-session-that-must-remain-active'),
            'ip_address' => '127.0.0.2',
            'device_type' => 'DESKTOP',
            'operating_system' => 'Windows',
            'status' => 'ACTIVE',
            'connected_at' => now(),
            'last_activity_at' => now(),
        ]);

        $request = Request::create('/deconnexion', 'POST');
        $request->setLaravelSession($session->driver());
        $request->session()->put('_token', 'logout-token');
        $controller = new AuthenticatedSessionController(app(UserSessionService::class));
        $response = $controller->destroy($request);

        $this->assertSame(route('login'), $response->getTargetUrl());
        $this->assertGuest();
        $this->assertDatabaseHas('user_sessions', [
            'id' => $currentSession->id,
            'status' => 'REVOKED',
        ]);
        $this->assertDatabaseHas('user_sessions', [
            'id' => $otherSession->id,
            'status' => 'ACTIVE',
        ]);
    }

    private function makeUser(
        string $roleCode,
        ?Direction $direction = null,
        ?string $email = null,
        ?string $firstname = null,
        ?string $name = null,
    ): User {
        $role = Role::query()->firstOrCreate([
            'code' => $roleCode,
            'name' => $roleCode,
            'description' => 'Dashboard access test role',
        ]);

        return User::query()->create([
            'role_id' => $role->id,
            'direction_id' => $direction?->id,
            'name' => $name ?? 'MEH',
            'firstname' => $firstname ?? 'Test '.$roleCode,
            'email' => $email ?? strtolower($roleCode).'.dashboard@example.test',
            'password' => 'Login-Test-Password-2026!',
            'status' => 'ACTIVE',
        ]);
    }

    /**
     * @return array<int, array{id: int, title: string, start: ?string, end: ?string, allDay: bool}>
     */
    private function calendarEventsFrom(string $html): array
    {
        $matched = preg_match(
            '/<script type="application\/json" data-calendar-events>(.*?)<\/script>/s',
            $html,
            $matches,
        );

        $this->assertSame(1, $matched);

        $events = json_decode($matches[1], true, flags: JSON_THROW_ON_ERROR);
        $this->assertIsArray($events);

        return $events;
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
