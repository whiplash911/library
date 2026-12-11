<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminLoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Staff login for the administration area. Members log in through Fortify at /login.
 */
class AuthenticatedSessionController extends Controller
{
    /**
     * Show the admin login page, or go straight to the admin area if already signed in as an admin.
     */
    public function create(Request $request): Response|RedirectResponse
    {
        $user = $request->user();

        if ($user instanceof User && $user->hasRole(UserRole::Admin)) {
            return redirect()->route('admin.home');
        }

        return Inertia::render('admin/auth/login');
    }

    /**
     * Log an admin in. Members, pending accounts and wrong passwords all get the same error.
     *
     * @throws ValidationException
     */
    public function store(AdminLoginRequest $request): RedirectResponse
    {
        $admin = User::query()
            ->active()
            ->where('email', $request->string('email')->value())
            ->first();

        if ($admin === null
            || ! Hash::check($request->string('password')->value(), (string) $admin->password)
            || ! $admin->hasRole(UserRole::Admin)) {
            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        Auth::guard('web')->login($admin);
        $request->session()->regenerate();

        return redirect()->intended(route('admin.home'));
    }

    /**
     * Log the admin out and return to the admin login page.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
