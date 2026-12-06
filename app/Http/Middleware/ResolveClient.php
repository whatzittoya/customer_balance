<?php

namespace App\Http\Middleware;

use App\Models\Client;
use App\Support\Store;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Turns the {slug} URL segment into its store: the clients row plus a `pos`
 * connection to that store's own database. Unknown, inactive or unreachable
 * stores all get the same 404, so slugs can't be probed.
 */
class ResolveClient
{
    public function handle(Request $request, Closure $next): Response
    {
        $slug = (string) $request->route('slug');
        $client = $slug === '' ? null : Client::where('slug', $slug)->first();
        if ($client === null || !$client->active) {
            abort(404);
        }

        try {
            Store::set($client);
            \Illuminate\Support\Facades\DB::connection('pos')->getPdo();
        } catch (Throwable $e) {
            report($e);
            abort(404);
        }

        // Controllers don't take the slug as an argument; route() fills it in.
        $request->route()->forgetParameter('slug');
        URL::defaults(['slug' => $client->slug]);
        View::share('client', $client);

        return $next($request);
    }
}
