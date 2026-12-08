<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Pos\PosSync;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Throwable;

/** What the Point Member Sync app on a store's own PC talks to. */
class SyncController extends Controller
{
    /** "Test connection": who we are and which columns we take. */
    public function ping(Request $request): JsonResponse
    {
        $client = $this->client($request);

        return response()->json([
            'ok'          => true,
            'store'       => $client->name,
            'slug'        => $client->slug,
            'server_time' => now()->toIso8601String(),
            'max_rows'    => PosSync::MAX_ROWS,
            'columns'     => (new PosSync($client))->acceptedColumns(),
        ]);
    }

    public function push(Request $request): JsonResponse
    {
        $client = $this->client($request);
        $table = (string) $request->input('table');
        $rows = $request->input('rows');
        if (!is_array($rows)) {
            return response()->json(['ok' => false, 'error' => 'rows must be a list.'], 422);
        }
        try {
            $written = (new PosSync($client))->push($table, array_values($rows));
        } catch (InvalidArgumentException $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            report($e);

            return response()->json(['ok' => false, 'error' => 'The server could not save these rows: ' . $e->getMessage()], 500);
        }
        $client->forceFill(['last_sync_at' => now(), 'last_sync_status' => 'running'])->save();

        return response()->json(['ok' => true, 'received' => count($rows), 'written' => $written]);
    }

    /** End of a run: shown to the super admin on the client page. */
    public function report(Request $request): JsonResponse
    {
        $client = $this->client($request);
        $status = $request->input('status') === 'ok' ? 'ok' : 'error';
        $client->forceFill([
            'last_sync_at'      => now(),
            'last_sync_status'  => $status,
            'last_sync_message' => mb_substr(trim((string) $request->input('message')), 0, 1000) ?: null,
        ])->save();

        return response()->json(['ok' => true]);
    }

    private function client(Request $request): Client
    {
        return $request->attributes->get('client');
    }
}
