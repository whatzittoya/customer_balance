<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Support\Images;
use App\Support\PosDatabase;
use App\Support\SyncAgentZip;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

/** Super admin: stores ("clients"), their POS database and logo. */
class ClientController extends Controller
{
    private const SYSTEM_DATABASES = ['information_schema', 'mysql', 'performance_schema', 'sys'];

    public function index()
    {
        return view('admin.clients', [
            'clients' => Client::withCount('users')->orderBy('name')->get(),
            'missing' => array_values(array_filter(
                ['gd' => 'GD (QR images)', 'zip' => 'zip (bulk QR download)'],
                static fn ($label, $ext) => !extension_loaded($ext),
                ARRAY_FILTER_USE_BOTH
            )),
        ]);
    }

    public function create()
    {
        return view('admin.client_form', [
            'store' => null, 'databases' => $this->databases(), 'newDbPrefix' => PosDatabase::nameFor(''),
        ]);
    }

    public function store(Request $request)
    {
        $newDb = $request->input('db_mode') === 'new';
        $data = $this->validated($request, null, $newDb);

        if ($newDb) {
            $data['db_name'] = PosDatabase::nameFor($data['slug']);
            if (Client::where('db_name', $data['db_name'])->exists() || PosDatabase::exists($data['db_name'])) {
                return back()->withInput()->withErrors(['db_name' => "Database {$data['db_name']} already exists. Pick it from the list instead."]);
            }
            try {
                PosDatabase::create($data['db_name']);
            } catch (Throwable $e) {
                report($e);

                return back()->withInput()->withErrors(['db_name' => $e->getMessage()]);
            }
        }

        $data['logo_path'] = $this->logo($request, $data['slug'], null);
        // Every store's data comes from its own POS through the sync app.
        $data['pos_sync'] = true;
        $data['active'] = true;
        $client = Client::create($data);
        $client->rotateSyncKey();

        return redirect()->route('admin.clients.sync', $client->id)->with('ok', 'Client "' . $client->name . '" created'
            . ($newDb ? ' with a new database (' . $client->db_name . ')' : '')
            . '. Download the sync app below and install it on the store\'s POS computer.');
    }

    public function edit(Client $store)
    {
        return view('admin.client_form', [
            'store' => $store, 'databases' => $this->databases(), 'sharedDb' => $this->dbShared($store),
        ]);
    }

    /** The Sync tab: last sync, the sync app download and its key. */
    public function sync(Client $store)
    {
        if (!$store->pos_sync) {
            return redirect()->route('admin.clients.edit', $store->id);
        }

        return view('admin.client_sync', ['store' => $store]);
    }

    public function setActive(Request $request, Client $store)
    {
        $store->active = $request->boolean('active');
        $store->save();

        return redirect()->route('admin.clients.edit', $store->id)->with('ok', $store->active
            ? $store->name . ' is active again.'
            : $store->name . ' is inactive: staff sign-in, the customer app and QR links are off. Nothing was deleted.');
    }

    /** Delete a client and everything Point Member keeps for it; its POS database only when asked. */
    public function destroy(Request $request, Client $store)
    {
        if (strtolower(trim((string) $request->input('confirm_slug'))) !== $store->slug) {
            return redirect()->route('admin.clients.edit', $store->id)
                ->withErrors(['confirm_slug' => 'Type the slug exactly as shown to confirm.']);
        }
        $dropDb = $request->boolean('drop_db') && !$this->dbShared($store);
        $id = $store->id;
        $name = $store->name;
        $db = (string) $store->db_name;

        $files = [[$store->logo_path, 'logos']];
        foreach (DB::table('client_banners')->where('client_id', $id)->pluck('image_path') as $p) {
            $files[] = [$p, 'banners'];
        }
        foreach (DB::table('vouchers')->where('client_id', $id)->pluck('image_path') as $p) {
            $files[] = [$p, 'vouchers'];
        }
        foreach (DB::table('client_themes')->where('client_id', $id)->pluck('icon_path') as $p) {
            $files[] = [$p, 'appicons'];
        }

        // Explicit, not only by foreign key: on databases first set up by the
        // old app some of these tables have no cascading key.
        DB::transaction(function () use ($store, $id) {
            $vouchers = DB::table('vouchers')->where('client_id', $id)->pluck('id');
            if ($vouchers->isNotEmpty()) {
                DB::table('voucher_redemptions')->whereIn('voucher_id', $vouchers)->delete();
                DB::table('voucher_targets')->whereIn('voucher_id', $vouchers)->delete();
            }
            foreach ([
                'vouchers', 'client_banners', 'client_tiers', 'client_themes', 'client_announcements',
                'customer_reads', 'customer_otps', 'customer_sessions', 'employee_pin_overrides', 'client_users',
            ] as $table) {
                DB::table($table)->where('client_id', $id)->delete();
            }
            $store->delete();
        });

        foreach ($files as [$path, $dir]) {
            Images::delete($path, $dir);
        }

        $msg = 'Client "' . $name . '" deleted.';
        if ($dropDb) {
            try {
                PosDatabase::drop($db);
                $msg .= ' Database ' . $db . ' deleted too.';
            } catch (Throwable $e) {
                report($e);

                return redirect()->route('admin.clients')->with('err', $msg . ' But database ' . $db . ' could not be deleted: ' . $e->getMessage());
            }
        } elseif ($db !== '') {
            $msg .= ' Database ' . $db . ' was kept.';
        }

        return redirect()->route('admin.clients')->with('ok', $msg);
    }

    private function dbShared(Client $store): bool
    {
        return Client::where('db_name', $store->db_name)->where('id', '!=', $store->id)->exists();
    }

    public function update(Request $request, Client $store)
    {
        $data = $this->validated($request, $store);
        $old = $store->logo_path;
        $data['logo_path'] = $request->boolean('remove_logo') ? null : $old;
        $data['logo_path'] = $this->logo($request, $data['slug'], $data['logo_path']);
        $store->update($data);
        if ($store->pos_sync && (string) $store->getRawOriginal('sync_key') === '') {
            $store->rotateSyncKey();
        }
        if ($old !== $store->logo_path) {
            Images::delete($old, 'logos');
        }

        return redirect()->route('admin.clients.edit', $store->id)->with('ok', 'Client "' . $store->name . '" saved.');
    }

    /** @return array<string,mixed> */
    private function validated(Request $request, ?Client $existing, bool $newDb = false): array
    {
        $request->merge(['slug' => strtolower(trim((string) $request->input('slug')))]);
        $data = $request->validate([
            'name'    => ['required', 'string', 'max:120'],
            'slug'    => [
                'required', 'regex:/^[a-z0-9](?:[a-z0-9-]{0,62}[a-z0-9])?$/',
                'not_in:' . implode(',', Client::RESERVED_SLUGS),
                'unique:clients,slug' . ($existing ? ',' . $existing->id : ''),
            ],
            'db_name' => $newDb ? ['nullable'] : ['required', 'string', function ($attr, $value, $fail) {
                if (($why = $this->checkDatabase((string) $value)) !== null) {
                    $fail($why);
                }
            }],
            'logo'    => ['nullable', 'image', 'mimes:png,jpg,jpeg,gif,webp', 'max:1024'],
        ], [
            'slug.regex'  => 'Lowercase letters, digits and dashes (not at the start or end).',
            'slug.not_in' => 'That slug is reserved by the app.',
            'slug.unique' => 'Another client already uses this slug.',
            'db_name.required' => 'Pick the POS database, or choose "Create a new database".',
            'logo.max'    => 'Logo must be 1 MB or smaller.',
        ]);

        return [
            'name'    => trim($data['name']),
            'slug'    => $data['slug'],
            'db_name' => $newDb ? null : $data['db_name'],
        ];
    }

    /** The Point Member Sync app for this store, pre-set with our address and its key. */
    public function syncAgent(Client $store)
    {
        if (!$store->pos_sync) {
            return redirect()->route('admin.clients.edit', $store->id)->with('err', 'This store\'s data is kept on this server, so it has no sync app.');
        }
        try {
            $path = SyncAgentZip::build($store);
        } catch (Throwable $e) {
            report($e);

            return back()->with('err', $e->getMessage());
        }

        return response()->download($path, SyncAgentZip::filename($store), ['Content-Type' => 'application/zip'])
            ->deleteFileAfterSend();
    }

    public function rotateSyncKey(Client $store)
    {
        $store->rotateSyncKey();

        return redirect()->route('admin.clients.sync', $store->id)
            ->with('ok', 'New sync key made. The sync app installed at the store stops until you send them the new zip.');
    }

    private function logo(Request $request, string $slug, ?string $current): ?string
    {
        if (!$request->hasFile('logo')) {
            return $current;
        }
        // Logos are kept as uploaded (small), only checked to be an image.
        $file = $request->file('logo');
        $ext = strtolower($file->guessExtension() ?: 'png');
        $dir = public_path('uploads/logos');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $name = $slug . '-' . bin2hex(random_bytes(4)) . '.' . ($ext === 'jpeg' ? 'jpg' : $ext);
        $file->move($dir, $name);

        return 'uploads/logos/' . $name;
    }

    /** @return array<int,string> databases a store could be paired with */
    private function databases(): array
    {
        $skip = array_merge(self::SYSTEM_DATABASES, [(string) config('database.connections.mysql.database')]);

        return array_values(array_filter(
            array_map(static fn ($r) => (string) array_values((array) $r)[0], DB::select('SHOW DATABASES')),
            static fn ($db) => !in_array($db, $skip, true)
        ));
    }

    /** Why this database can't be paired, or null when it can. */
    private function checkDatabase(string $name): ?string
    {
        if (!in_array($name, $this->databases(), true)) {
            return 'Database not found on this server.';
        }
        try {
            $found = array_map(
                static fn ($r) => strtolower((string) ($r->table_name ?? $r->TABLE_NAME)),
                DB::select(
                    'SELECT table_name FROM information_schema.tables WHERE table_schema = ? AND table_name IN (?, ?, ?)',
                    array_merge([$name], Client::REQUIRED_TABLES)
                )
            );
        } catch (Throwable $e) {
            return 'Could not inspect the database: ' . $e->getMessage();
        }
        $missing = array_diff(Client::REQUIRED_TABLES, $found);

        return $missing === [] ? null : 'Missing table(s): ' . implode(', ', $missing) . '.';
    }
}
