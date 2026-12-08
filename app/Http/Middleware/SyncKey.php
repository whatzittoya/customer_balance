<?php

namespace App\Http\Middleware;

use App\Models\Client;
use App\Support\Store;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * The sync API: "Authorization: Bearer <clientId>.<secret>" from a store's
 * sync app. Only stores with sync switched on are accepted; the request then
 * runs against that store's POS database.
 */
class SyncKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = (string) $request->bearerToken();
        if (!preg_match('/^(\d+)\.([a-f0-9]{48})$/', $token, $m)) {
            return self::deny('Missing or malformed key.');
        }
        $client = Client::find((int) $m[1]);
        try {
            $secret = $client?->pos_sync ? (string) $client->sync_key : '';
        } catch (Throwable) {
            $secret = ''; // APP_KEY changed: the stored key can't be read
        }
        $fix = " Download this store's sync app (.zip) again from Point Member and copy its data\\preset.php over the old one.";
        if ($client === null) {
            return self::deny("This key is for store #{$m[1]}, which no longer exists in Point Member (it was deleted)." . $fix);
        }
        if ($secret === '' || !hash_equals($secret, $m[2])) {
            return self::deny("This key is not valid any more for {$client->name} (store #{$client->id}): it was replaced." . $fix);
        }

        try {
            Store::set($client);
            \Illuminate\Support\Facades\DB::connection('pos')->getPdo();
        } catch (Throwable $e) {
            report($e);

            return response()->json(['ok' => false, 'error' => "The store's database on the server can't be reached."], 503);
        }
        $request->attributes->set('client', $client);

        return $next($request);
    }

    private static function deny(string $why): Response
    {
        return response()->json(['ok' => false, 'error' => $why], 401);
    }
}
