<?php

namespace App\Http\Middleware;

use App\Support\StaffAuth;
use App\Support\Store;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Store staff pages. `staff` = any granted role, `staff:admin` = store admins
 * only (appearance, tiers, vouchers, announcements).
 */
class RequireStaff
{
    public function handle(Request $request, Closure $next, ?string $role = null): Response
    {
        $client = Store::get();
        $user = StaffAuth::user($client->id);
        if ($user === null) {
            session()->put('url.intended', $request->fullUrl());

            return redirect()->route('staff.login');
        }
        if ($role !== null && $user['role'] !== $role) {
            return redirect()->route('staff.customers')
                ->with('err', 'Only a store admin can open that page.');
        }
        $request->attributes->set('staff', $user);
        View::share('staff', $user);

        return $next($request);
    }
}
