<?php

use App\Http\Controllers\AccountRequestController;
use App\Http\Controllers\Activity\ActivityController;
use App\Http\Controllers\Admin\AccountRequestController as AdminAccountRequestController;
use App\Http\Controllers\Admin\AdminAuditLogController;
use App\Http\Controllers\Admin\CategorieController;
use App\Http\Controllers\Admin\DashboardConctroller as DashboardController;
use App\Http\Controllers\Admin\DirectionController as AdminDirectionController;
use App\Http\Controllers\Admin\GroupController as AdminGroupController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Directeur\ActivityShareController;
use App\Http\Controllers\Directeur\DirecteurController as DirectorController;
use App\Http\Controllers\ExerciceConnexionController;
use App\Http\Controllers\History\HistoryController as DirectorHistories;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicActivityShareController;
use App\Http\Controllers\SecretariatGeneral\SecretariatGeneralController as SGController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

Route::get('/accueil', static fn (): View => view('welcome'))
    ->name('public.home');

Route::middleware('guest')->group(function () {
    Route::get('/connexion', [AuthenticatedSessionController::class, 'create'])
        ->name('login');

    Route::post('/connexion', [AuthenticatedSessionController::class, 'store'])
        ->name('login.store');

    Route::get('/demande-compte', [AccountRequestController::class, 'create'])
        ->name('account-requests.create');

    Route::post('/demande-compte', [AccountRequestController::class, 'store'])
        ->name('account-requests.store');
});

Route::get('/partages/{shareToken}', [PublicActivityShareController::class, 'show'])
    ->where('shareToken', '[A-Za-z0-9]{64}')
    ->name('public-shares.show');
Route::post('/partages/{shareToken}/verification', [PublicActivityShareController::class, 'requestVerification'])
    ->middleware('throttle:5,1')
    ->where('shareToken', '[A-Za-z0-9]{64}')
    ->name('public-shares.request-verification');
Route::get('/partages/{shareToken}/confirmation/{verificationToken}', [PublicActivityShareController::class, 'verify'])
    ->where([
        'shareToken' => '[A-Za-z0-9]{64}',
        'verificationToken' => '[A-Za-z0-9]{64}',
    ])
    ->name('public-shares.verify');
Route::post('/partages/{shareToken}/confirmation/{verificationToken}', [PublicActivityShareController::class, 'confirm'])
    ->middleware('throttle:10,1')
    ->where([
        'shareToken' => '[A-Za-z0-9]{64}',
        'verificationToken' => '[A-Za-z0-9]{64}',
    ])
    ->name('public-shares.confirm');
Route::get('/partages/{shareToken}/pieces-jointes/{attachment}', [PublicActivityShareController::class, 'downloadAttachment'])
    ->where([
        'shareToken' => '[A-Za-z0-9]{64}',
        'attachment' => '[0-9]+',
    ])
    ->name('public-shares.attachments.download');

Route::middleware('auth')->group(function () {
    Route::get('/profil', [ProfileController::class, 'show'])->name('profile.show');
    Route::get('/profil/securite', [ProfileController::class, 'security'])->name('profile.security');
    Route::get('/profil/securite/sessions', [ProfileController::class, 'sessions'])->name('profile.sessions');
    Route::patch('/profil/informations', [ProfileController::class, 'update'])->name('profile.update');
    Route::patch('/profil/mot-de-passe', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

    Route::get('/sessions', [AuthenticatedSessionController::class, 'index'])
        ->name('sessions.index');

    Route::post('/sessions/{userSession}/revoke', [AuthenticatedSessionController::class, 'revoke'])
        ->name('sessions.revoke');

    Route::delete('/sessions/{userSession}', [AuthenticatedSessionController::class, 'revoke'])
        ->name('sessions.destroy');

    Route::post('/deconnexion', [AuthenticatedSessionController::class, 'destroy'])
        ->name('logout');

    Route::get('/', function (Request $request): RedirectResponse {
        $user = $request->user();

        return match (true) {
            Gate::forUser($user)->allows('admin') => redirect()->route('admin.dashboard'),
            Gate::forUser($user)->allows('sg') => redirect()->route('sg.dashboard'),
            Gate::forUser($user)->allows('director') => redirect()->route('director.dashboard'),
            default => abort(403),
        };
    })->name('dashboard');

    Route::get('/directeur', [DirectorController::class, 'index'])->middleware('can:director')->name('director.dashboard');

    Route::get('/sg', [SGController::class, 'index'])->middleware('can:sg')->name('sg.dashboard');

    // Routes du secrétaire générales
    Route::get('/sg/directions', [SGController::class, 'directionsIndex'])
        ->middleware('can:sg')
        ->name('sg.directions.index');

    Route::get('/sg/directions/{directionSelected}', [SGController::class, 'show'])
        ->middleware('can:sg')
        ->name('sg.directions.show');

    Route::get('/sg/directions/{direction}/activities/create', [ActivityController::class, 'create'])
        ->middleware('can:sg')
        ->name('sg.activities.create');

    Route::post('/sg/directions/{direction}/activities', [ActivityController::class, 'store'])
        ->middleware('can:sg')
        ->name('sg.activities.store');

    Route::get('/sg/directions/{direction}/activities/{activity_id}/edit', [ActivityController::class, 'updateSgFormulaire'])
        ->middleware('can:sg')
        ->name('sg.activities.updateFormulaire');

    Route::put('/sg/directions/{direction}/activities/{activity_id}', [ActivityController::class, 'updateSg'])
        ->middleware('can:sg')
        ->name('sg.activities.update');

    Route::post('/sg/directions/{direction}/activities/{activity_id}/publish', [ActivityController::class, 'publishSg'])
        ->middleware('can:sg')
        ->name('sg.activities.publish');

    Route::patch('/sg/directions/{direction}/activities/{activity_id}/archive', [ActivityController::class, 'archiveSg'])
        ->middleware('can:sg')
        ->name('sg.activities.archive');

    Route::delete('/sg/directions/{direction}/activities/{activity_id}', [ActivityController::class, 'deleteSg'])
        ->middleware('can:sg')
        ->name('sg.activities.delete');

    // Routes pour le directeur
    Route::get('/director/activities', [DirectorController::class, 'activities'])
        ->middleware('can:director')
        ->name('director.activities.index');

    Route::get('/director/activities/archived', [DirectorController::class, 'archivedActivities'])
        ->middleware('can:director')
        ->name('director.archives.index');

    Route::prefix('director/shares')
        ->middleware('can:director')
        ->name('director.shares.')
        ->group(function (): void {
            Route::get('/', [ActivityShareController::class, 'index'])->name('index');
            Route::get('/create', [ActivityShareController::class, 'create'])->name('create');
            Route::post('/', [ActivityShareController::class, 'store'])->name('store');
            Route::get('/activities/{activity}/add', [ActivityShareController::class, 'createFromActivity'])
                ->whereNumber('activity')
                ->name('activity.create');
            Route::post('/activities/{activity}/add', [ActivityShareController::class, 'storeFromActivity'])
                ->whereNumber('activity')
                ->name('activity.store');
            Route::get('/{share}/edit', [ActivityShareController::class, 'edit'])->whereNumber('share')->name('edit');
            Route::put('/{share}', [ActivityShareController::class, 'update'])->whereNumber('share')->name('update');
            Route::post('/{share}/active-link', [ActivityShareController::class, 'activeLink'])->whereNumber('share')->name('active-link');
            Route::post('/{share}/link', [ActivityShareController::class, 'regenerateLink'])->whereNumber('share')->name('link');
            Route::patch('/{share}/status', [ActivityShareController::class, 'setStatus'])->whereNumber('share')->name('status');
            Route::delete('/{share}', [ActivityShareController::class, 'destroy'])->whereNumber('share')->name('destroy');
            Route::delete('/{share}/visitors/{visitor}', [ActivityShareController::class, 'revokeVisitor'])
                ->whereNumber('share')
                ->whereNumber('visitor')
                ->name('visitors.revoke');
        });

    Route::get('/director/activities/drafts', [DirectorController::class, 'draftActivities'])
        ->middleware('can:director')
        ->name('director.drafts.index');

    Route::get('/director/activities/create', [ActivityController::class, 'create'])
        ->middleware('can:director')
        ->name('director.activities.create');

    Route::post('/director/activities', [ActivityController::class, 'store'])
        ->middleware('can:director')
        ->name('director.activities.store');

    Route::get('/director/activities/{activity_id}/update', [ActivityController::class, 'updateFormulaire'])
        ->middleware('can:director')
        ->name('director.activities.updateFormulaire');

    Route::put('/director/activities/{activity_id}', [ActivityController::class, 'update'])
        ->middleware('can:director')
        ->name('director.activities.update');

    Route::post('/director/activities/{activity_id}/publish', [ActivityController::class, 'publish'])
        ->middleware('can:director')
        ->name('director.activities.publish');

    Route::patch('/director/activities/{activity_id}/archive', [ActivityController::class, 'archive'])
        ->middleware('can:director')
        ->name('director.activities.archive');

    Route::patch('/director/activities/{activity_id}/unarchive', [ActivityController::class, 'unarchive'])
        ->middleware('can:director')
        ->name('director.activities.unarchive');

    Route::delete('/director/activities/{activity_id}', [ActivityController::class, 'delete'])
        ->middleware('can:director')
        ->name('director.activities.delete');
    Route::get('/director/activites', [DirectorHistories::class, 'index'])
        ->middleware('can:director')
        ->name('director.histories.index');

});

Route::middleware(['auth', 'can:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'redirectionDashboard'])->name('dashboard');
    Route::get('/audit-logs', [AdminAuditLogController::class, 'index'])->name('audit-logs.index');

    Route::get('/groups', [AdminGroupController::class, 'index'])->name('groups.index');
    Route::get('/groups/create', [AdminGroupController::class, 'create'])->name('groups.create');
    Route::post('/groups', [AdminGroupController::class, 'store'])->name('groups.store');
    Route::get('/groups/{group}/edit', [AdminGroupController::class, 'edit'])->name('groups.edit');
    Route::put('/groups/{group}', [AdminGroupController::class, 'update'])->name('groups.update');

    Route::get('/directions', [AdminDirectionController::class, 'index'])->name('directions.index');
    Route::get('/directions/create', [AdminDirectionController::class, 'create'])->name('directions.create');
    Route::post('/directions', [AdminDirectionController::class, 'store'])->name('directions.store');
    Route::get('/directions/{direction}/edit', [AdminDirectionController::class, 'edit'])->name('directions.edit');
    Route::put('/directions/{direction}', [AdminDirectionController::class, 'update'])->name('directions.update');

    Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
    Route::get('/users/create', [AdminUserController::class, 'create'])->name('users.create');
    Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
    Route::get('/users/{user}', [AdminUserController::class, 'show'])->name('users.show');
    Route::get('/users/{user}/sessions', [AdminUserController::class, 'sessions'])->name('users.sessions.index');
    Route::get('/users/{user}/edit', [AdminUserController::class, 'edit'])->name('users.edit');
    Route::put('/users/{user}', [AdminUserController::class, 'update'])->name('users.update');
    Route::patch('/users/{user}/activate', [AdminUserController::class, 'activate'])->name('users.activate');
    Route::patch('/users/{user}/deactivate', [AdminUserController::class, 'deactivate'])->name('users.deactivate');
    Route::patch('/users/{user}/revoke-sessions', [AdminUserController::class, 'revokeSessions'])->name('users.revoke-sessions');
    Route::patch('/users/{user}/sessions/{session}/revoke', [AdminUserController::class, 'revokeSession'])->name('users.revoke-session');

    Route::get('/account-requests', [AdminAccountRequestController::class, 'index'])->name('account-requests.index');
    Route::get('/account-requests/{accountRequest}', [AdminAccountRequestController::class, 'show'])->name('account-requests.show');
    Route::post('/account-requests/{accountRequest}/approve', [AdminAccountRequestController::class, 'approve'])->name('account-requests.approve');
    Route::post('/account-requests/{accountRequest}/reject', [AdminAccountRequestController::class, 'reject'])->name('account-requests.reject');

    Route::get('/categories', [CategorieController::class, 'index'])->name('categories.index');
    Route::get('/categories/create', [CategorieController::class, 'create'])->name('categories.create');
    Route::post('/categories', [CategorieController::class, 'store'])->name('categories.store');
    Route::get('/categories/{category}/edit', [CategorieController::class, 'edit'])->name('categories.edit');
    Route::put('/categories/{category}', [CategorieController::class, 'update'])->name('categories.update');
});

// Exercice de route
Route::get('/exercice/connexion', [ExerciceConnexionController::class, 'formulaire'])->name('exercice.connexion');
Route::post('/exercice/connexion', [ExerciceConnexionController::class, 'connecter'])->name('exercice.connecter');
Route::get('/exercice/accueil', [ExerciceConnexionController::class, 'accueil'])->name('exercice.accueil');
Route::post('/exercice/deconnexion', [ExerciceConnexionController::class, 'deconnecter'])->name('exercice.deconnecter');
Route::post('/exercice/rechercher', [ExerciceConnexionController::class, 'rechercher'])->name('exercice.rechercher');
