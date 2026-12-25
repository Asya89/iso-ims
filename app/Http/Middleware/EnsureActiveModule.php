<?php

namespace App\Http\Middleware;

use App\Models\Standard;
use App\Support\CurrentOrganization;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveModule
{
    public function __construct(private CurrentOrganization $currentOrganization) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $organization = $this->currentOrganization->get($request->user());
        $standard = $request->route('standard');

        if (! $standard instanceof Standard) {
            abort(404);
        }

        if (! $organization || ! $organization->hasActiveStandard($standard)) {
            abort(403);
        }

        return $next($request);
    }
}
