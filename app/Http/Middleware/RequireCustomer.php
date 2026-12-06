<?php

namespace App\Http\Middleware;

use App\Support\CustomerAuth;
use App\Support\Store;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/** Customer app pages: a signed-in member of this store, or the sign-in page. */
class RequireCustomer
{
    public function handle(Request $request, Closure $next): Response
    {
        $client = Store::get();
        $customer = CustomerAuth::current($client, $request);
        if ($customer === null) {
            return redirect()->route('app.login');
        }
        $request->attributes->set('customer', $customer);
        View::share('customer', $customer);

        return $next($request);
    }
}
