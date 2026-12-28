<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\RedirectAfterLogin;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        $users = User::select('id', 'name', 'nip', 'email', 'role')
            ->orderBy('name')
            ->get();

        return view('auth.login', compact('users'));
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request, RedirectAfterLogin $redirectAfterLogin): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        return $redirectAfterLogin($request, $request->user());
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
