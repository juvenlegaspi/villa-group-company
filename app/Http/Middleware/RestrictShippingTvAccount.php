<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RestrictShippingTvAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->is_shipping_tv) {
            return $next($request);
        }

        if ($request->isMethodSafe() && ($request->is('/') || $request->routeIs('login', 'dashboard', 'companies'))) {
            return redirect()->route('shipping.tv.map');
        }

        $allowedRead = $request->isMethodSafe() && $request->routeIs(
            'shipping.tv.map', 'shipping.tv.feed', 'shipping.tv.weather', 'password.change'
        );
        $allowedWrite = $request->isMethod('POST') && $request->routeIs('logout', 'password.update');
        abort_unless($allowedRead || $allowedWrite, 403, 'This account is restricted to the Villa Shipping TV map.');

        return $next($request);
    }
}
