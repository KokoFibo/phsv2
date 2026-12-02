<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Usage: ->middleware('role:admin') | 'role:super' | 'role:developer' (minimum level). */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string $level = 'admin'): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect('/login');
        }

        // A deactivated account loses access immediately, even mid-session.
        if ($user->role === Role::Inactive) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect('/login')->with('toast', ['severity' => 'warn', 'detail' => __('Your account is not active.')]);
        }

        abort_unless($user->role->value >= Role::level($level), 403);

        return $next($request);
    }
}
