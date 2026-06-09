<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();
        if (!$user) {
            return redirect()->route('login')->with('error', 'Please login first.');
        }
        if ($user->role !== $role) {
            return redirect()->route($user->role === 'admin' ? 'admin.dashboard' : 'client.dashboard')
                ->with('error', 'Access denied.');
        }
        return $next($request);
    }
}
