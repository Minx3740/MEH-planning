<?php
namespace App\Http\Controllers;

use App\Models\User;
use App\Services\UserSessionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        $user = $this->authenticatedUser($request);
        $user->loadMissing(['role', 'direction']);

        return view('profile.show', [
            'user' => $user,
        ]);
    }

    public function security(): View
    {
        return view('profile.security');
    }

    public function sessions(Request $request, UserSessionService $userSessionService): View
    {
        $user = $this->authenticatedUser($request);
        $sessions = $userSessionService->sessionsForUser($user);
        $currentSession = $userSessionService->findForUser($user, $request->session()->getId());

        return view('profile.sessions', [
            'sessions' => $sessions,
            'currentSession' => $currentSession,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'firstname' => ['required', 'string', 'max:100'],
        ]);

        $user = $this->authenticatedUser($request);
        $user->fill([
            'name' => trim($validated['name']),
            'firstname' => trim($validated['firstname']),
        ])->save();

        return redirect()
            ->route('profile.show')
            ->with('status', 'Vos informations personnelles ont été mises à jour.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.current_password' => 'Le mot de passe actuel est incorrect.',
            'password.min' => 'Le nouveau mot de passe doit contenir au moins 8 caractères.',
            'password.confirmed' => 'La confirmation du nouveau mot de passe ne correspond pas.',
        ]);

        $user = $this->authenticatedUser($request);
        $user->password = Hash::make($validated['password']);
        $user->save();

        return redirect()
            ->route('profile.security')
            ->with('status', 'Votre mot de passe a été modifié.');
    }

    private function authenticatedUser(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
