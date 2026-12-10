<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequirePortraitUpload
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $paymentIsComplete = (bool) $request->session()->get('payment_complete', false);

        // An upload that has already been paid for must never be paid for again.
        if ($paymentIsComplete && $request->routeIs('checkout', 'checkout.payment', 'checkout.complete')) {
            return redirect()->route('checkout.success');
        }

        return $next($request);
    }
}
