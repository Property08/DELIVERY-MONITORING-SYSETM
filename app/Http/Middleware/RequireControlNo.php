<?php

namespace App\Http\Middleware;

use App\Models\Delivery;
use Closure;
use Illuminate\Http\Request;

class RequireControlNo
{
    /**
     * Walang create, edit, o print ng IAR kapag walang Control No.
     */
    public function handle(Request $request, Closure $next)
    {
        $delivery = $request->route('delivery');

        if (!$delivery instanceof Delivery) {
            $delivery = Delivery::findOrFail($delivery);
        }

        abort_unless($delivery->hasControlNo(), 403, 'Wala pang Control No. ang delivery na ito.');

        // Isang IAR lang bawat Control No.
        if ($request->routeIs('deliveries.iars.create', 'deliveries.iars.store')) {
            abort_if($delivery->iars()->exists(), 403, 'May IAR na ang delivery na ito.');
        }

        return $next($request);
    }
}