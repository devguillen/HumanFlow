<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCompanyAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user || !$user->company_id) {
            return response()->json(['message' => 'Empresa não associada ao usuário.'], 403);
        }

        if (!$user->company->is_active) {
            return response()->json(['message' => 'Empresa inativa.'], 403);
        }

        return $next($request);
    }
}
