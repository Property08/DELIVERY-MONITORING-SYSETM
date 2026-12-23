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

        abort_unless($delivery->hasControlNo(), 403, 'No control number available.');

        // Isang IAR lang bawat Control No.
        if ($request->routeIs('deliveries.iars.create', 'deliveries.iars.store')) {
            abort_if($delivery->iars()->exists(), 403, 'An IAR already exists for this delivery.');
        }

        return $next($request);
    }
}