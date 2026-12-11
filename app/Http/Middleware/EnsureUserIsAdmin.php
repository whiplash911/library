<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guard the administration area.
 *
 * Guests are sent to the admin login page. Logged-in users without the admin
 * role get a 404, so the admin panel stays invisible to regular members.
 */
class EnsureUserIsAdmin
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return redirect()->guest(route('admin.login'));
        }

        abort_unless($user->canLogIn() && $user->hasRole(UserRole::Admin), 404);

        return $next($request);
    }
}
