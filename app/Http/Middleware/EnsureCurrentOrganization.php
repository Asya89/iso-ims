<?php

namespace App\Http\Middleware;

use App\Support\CurrentOrganization;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCurrentOrganization
{
    public function __construct(private CurrentOrganization $currentOrganization) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->currentOrganization->get($request->user())) {
            return redirect()->route('organizations.index');
        }

        return $next($request);
    }
}
