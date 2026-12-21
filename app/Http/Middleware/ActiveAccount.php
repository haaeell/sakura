<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ActiveAccount
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user()->refresh();
        $user->unsetRelation('roles');
        if (! $user->active || $request->session()->get('version.'.$user->id, 0) !== $user->session_version) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            abort(403, 'Sesi telah berakhir. Silakan masuk kembali.');
        }
        if ($user->must_change_password && ! $request->is('password', 'logout')) {
            if ($request->expectsJson() || ! $request->isMethod('GET')) {
                abort(403);
            }

            return redirect('/password');
        }

        return $next($request);
    }
}
