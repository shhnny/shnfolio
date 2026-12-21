<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePortfolioOwner
{
    public function handle(Request $request, Closure $next): Response
    {
        $ownerEmail = config('portfolio.owner.email');

        if (
            ! is_string($ownerEmail)
            || $ownerEmail === ''
            || $request->user()?->email !== $ownerEmail
        ) {
            abort(403, 'You are not authorized to manage this portfolio.');
        }

        return $next($request);
    }
}
