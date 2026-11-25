<?php

namespace App\Http\Middleware;

use App\Models\Institute;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        $context = app(TenantContext::class);
        // Reset singleton state between requests in Octane/long-lived workers.
        $context->set(null, false);
        $host = strtolower($request->getHost());
        $label = explode('.', $host)[0] ?? '';
        $reserved = ['www', 'localhost', '127', 'app'];
        $institute = null;

        if ($label && !in_array($label, $reserved, true)) {
            $institute = Institute::whereRaw('LOWER(code) = ?', [$label])->first();
        }
        if (!$institute && $request->filled('institute')) {
            $institute = Institute::whereRaw('LOWER(code) = ?', [strtolower($request->query('institute'))])->first();
        }

        $user = $request->user();
        if (!$institute && $user && !$user->isSuperAdmin()) {
            $institute = $user->institute ?? $user->branch?->institute;
        }
        if ($institute && $user && !$user->isSuperAdmin()
            && (int) ($user->institute_id ?? $user->branch?->institute_id) !== (int) $institute->id) {
            abort(403, 'This account does not belong to this institute.');
        }

        if ($user && !$user->isSuperAdmin() && !$institute) {
            abort(403, 'Your account is not attached to an institute.');
        }

        $context->set($institute, $user?->isSuperAdmin() ?? false);
        $request->attributes->set('tenant', $institute);
        return app(SubstituteBindings::class)->handle($request, $next);
    }
}
