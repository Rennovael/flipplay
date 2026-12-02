<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOwnCollection
{
    public function handle(Request $request, Closure $next): Response
    {
        $routeUser = $request->route('user');
        $authenticatedUser = $request->user();
        $routeUserId = $routeUser instanceof User ? $routeUser->getKey() : $routeUser;

        abort_unless(
            $authenticatedUser instanceof User
                && $routeUserId !== null
                && (string) $routeUserId === (string) $authenticatedUser->getKey(),
            403,
            'Koleksi ini hanya dapat diakses oleh pemiliknya.',
        );

        return $next($request);
    }
}
