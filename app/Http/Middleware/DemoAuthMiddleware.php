<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class DemoAuthMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->session()->has('demo_user')) {
            $user = new User();

            $user->forceFill(
                $request->session()->get('demo_user')
            );

            $request->setUserResolver(
                fn ($guard = null) => $user
            );
        } else {
            $request->setUserResolver(
                fn ($guard = null) => Auth::guard($guard ?? 'web')->user()
            );
        }

        if (!$request->user()) {
            return redirect()->route('login');
        }

        return $next($request);
    }
}