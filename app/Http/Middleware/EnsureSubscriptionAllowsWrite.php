<?php

namespace App\Http\Middleware;

use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSubscriptionAllowsWrite
{
    public function handle(Request $request, Closure $next): Response
    {
        $institute = app(TenantContext::class)->institute();
        if (!$institute || $request->user()?->isSuperAdmin() || $request->isMethodSafe()) {
            return $next($request);
        }
        if (in_array($request->route()?->getName(), ['logout', 'billing.subscribe', 'billing.cancel'], true)) {
            return $next($request);
        }
        $subscription = $institute->subscription()->with('plan')->first();
        if (!$subscription || !$subscription->isEntitled()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Subscription expired. The institute is in read-only mode.'], 402);
            }
            return redirect()->route('billing.index')->with('warning', 'Your trial or subscription has ended. The institute is in read-only mode until billing is updated.');
        }
        return $next($request);
    }
}
