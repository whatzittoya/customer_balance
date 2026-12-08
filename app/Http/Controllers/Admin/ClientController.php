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
        $client = Client::create($data);

        if ($client->pos_sync) {
            $client->rotateSyncKey();

            return redirect()->route('admin.clients.edit', $client->id)->with('ok', 'Client "' . $client->name . '" created'
                . ($newDb ? ' with a new database (' . $client->db_name . ')' : '')
                . '. Download the sync app below and install it on the store\'s POS computer.');
        }

        return redirect()->route('admin.employees', $client->id)->with('ok', $newDb
            ? 'Client "' . $client->name . '" created with a new database (' . $client->db_name . '). Add their staff here.'
            : 'Client "' . $client->name . '" created. Now give their staff access.');
    }

    public function edit(Client $store)
    {
        return view('admin.client_form', ['store' => $store, 'databases' => $this->databases()]);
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

        return redirect()->route('admin.clients')->with('ok', 'Client "' . $store->name . '" saved.');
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
            'active'  => $request->boolean('active'),
            'pos_sync' => $request->boolean('pos_sync'),
        ];
    }

    /** The Point Member Sync app for this store, pre-set with our address and its key. */
    public function syncAgent(Client $store)
    {
        if (!$store->pos_sync) {
            return redirect()->route('admin.clients.edit', $store->id)->with('err', 'Switch on "Data comes from the store\'s own POS" first.');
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

        return redirect()->route('admin.clients.edit', $store->id)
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
