<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardConctroller extends Controller
{
    public function redirectionDashboard(Request $request): View
    {
        return view('admin.dashboard', [
            'users' => User::all(),
            'userTotal' => User::count(),
            'user_actif' => User::where('status', 'ACTIVE')->count(),
            'user_inactif' => User::where('status', 'INACTIVE')->count(),
            'user' => $request->user(),
        ]);
    }
}
