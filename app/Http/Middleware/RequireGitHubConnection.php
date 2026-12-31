<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireGitHubConnection
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()->github_token) {
            return redirect()->route('kite.index')->with('error', 'Connect GitHub first.');
        }

        return $next($request);
    }
}
