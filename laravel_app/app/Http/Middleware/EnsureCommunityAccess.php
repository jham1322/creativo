<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureCommunityAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        if ((bool) $request->session()->get('admin_authenticated', false)) {
            return $next($request);
        }

        if (! Auth::check()) {
            return redirect()
                ->guest(route('login'))
                ->withErrors(['login' => 'Please log in to join the student community.']);
        }

        /** @var User $user */
        $user = Auth::user();

        if ($user->purchased_at === null) {
            return redirect()
                ->route('lms.dashboard')
                ->withErrors(['community' => 'The community opens after your course payment is confirmed.']);
        }

        return $next($request);
    }
}
