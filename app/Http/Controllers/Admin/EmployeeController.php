<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\ClientUser;
use App\Models\EmployeePinOverride;
use App\Pos\PosEmployees;
use App\Support\Store;
use Illuminate\Http\Request;

/**
 * Super admin: a store's staff (its own POS tbl_employees) and their app access.
 * For a store whose POS syncs from its own PC, staff are managed in the POS:
 * here only their access and a PIN reset can change.
 */
class EmployeeController extends Controller
{
    private const SYNCED = 'This store\'s staff come from its own POS. Add or edit them there; here you can set access and reset a PIN.';

    private function employees(Client $store): PosEmployees
    {
        Store::connect((string) $store->db_name);

        return new PosEmployees();
    }

    public function index(Client $store)
    {
        return view('admin.employees', [
            'store'     => $store,
            'employees' => $this->employees($store)->all(),
            'roles'     => ClientUser::rolesForClient($store->id),
        ]);
    }

    public function create(Client $store)
    {
        if ($store->pos_sync) {
            return redirect()->route('admin.employees', $store->id)->with('err', self::SYNCED);
        }

        return view('admin.employee_form', [
            'store' => $store, 'employee' => null,
            'data'  => ['active' => true, 'access' => 'cashier'],
        ]);
    }

    public function store(Request $request, Client $store)
    {
        if ($store->pos_sync) {
            return redirect()->route('admin.employees', $store->id)->with('err', self::SYNCED);
        }
        $employees = $this->employees($store);
        [$d, $errors] = $this->read($request, $employees, null, null);
        if ($errors !== []) {
            return back()->withErrors($errors)->withInput();
        }
        $id = $employees->create($this->row($d));
        ClientUser::setRole($store->id, $id, $d['access'] ?: null);

        return redirect()->route('admin.employees', $store->id)->with('ok', $d['name'] . ' added.');
    }

    public function edit(Client $store, int $employee)
    {
        $emp = $this->employees($store)->find($employee) ?? abort(404);

        return view('admin.employee_form', [
            'store' => $store, 'employee' => $emp,
            'data'  => [
                'name' => $emp['name'], 'code' => $emp['code'], 'jobTitle' => $emp['jobTitle'],
                'phone' => $emp['phone1'], 'email' => $emp['email'],
                'active' => (int) $emp['active'] === 1, 'resigned' => (int) $emp['resigned'] === 1,
                'access' => ClientUser::roleFor($store->id, (int) $emp['id']) ?? '',
            ],
        ]);
    }

    public function update(Request $request, Client $store, int $employee)
    {
        $employees = $this->employees($store);
        $emp = $employees->find($employee) ?? abort(404);
        if ($store->pos_sync) {
            // Details come from the POS; only access is ours.
            $access = (string) $request->input('access', '');
            ClientUser::setRole($store->id, (int) $emp['id'], in_array($access, ClientUser::ROLES, true) ? $access : null);

            return redirect()->route('admin.employees', $store->id)->with('ok', $emp['name'] . ' saved.');
        }
        [$d, $errors] = $this->read($request, $employees, (int) $emp['id'], $emp);
        if ($errors !== []) {
            return back()->withErrors($errors)->withInput();
        }
        $employees->update((int) $emp['id'], $this->row($d));
        ClientUser::setRole($store->id, (int) $emp['id'], $d['access'] ?: null);

        return redirect()->route('admin.employees', $store->id)->with('ok', $d['name'] . ' saved.');
    }

    /** Quick access change straight from the staff list. */
    public function access(Request $request, Client $store, int $employee)
    {
        $emp = $this->employees($store)->find($employee) ?? abort(404);
        $role = (string) $request->input('access');
        $role = in_array($role, ClientUser::ROLES, true) ? $role : null;
        if ($role !== null && trim((string) $emp['pin']) === '') {
            return back()->with('err', $emp['name'] . ' has no PIN yet — edit them and set one first.');
        }
        ClientUser::setRole($store->id, (int) $emp['id'], $role);

        return back()->with('ok', $emp['name'] . ': ' . ($role === null ? 'access removed.' : 'access set to ' . $role . '.'));
    }

    /**
     * Synced stores: set a new PIN here. It survives the sync until the PIN is
     * changed in the POS (see App\Pos\PosSync).
     */
    public function resetPin(Request $request, Client $store, int $employee)
    {
        $employees = $this->employees($store);
        $emp = $employees->find($employee) ?? abort(404);
        $pin = trim((string) $request->input('pin'));
        if (!preg_match('/^[0-9A-Za-z]{3,20}$/', $pin)) {
            return back()->withErrors(['pin' => '3–20 letters or digits.']);
        }
        if ($store->pos_sync) {
            EmployeePinOverride::remember($store->id, (int) $emp['id'], $emp['pin']);
        }
        $employees->setPin((int) $emp['id'], $pin);

        return redirect()->route('admin.employees', $store->id)->with('ok', $emp['name'] . ': PIN changed.'
            . ($store->pos_sync ? ' It stays until the PIN is changed in the POS.' : ''));
    }

    /**
     * PIN is required for a new account that gets access; blank on edit keeps the current one.
     *
     * @return array{0:array<string,mixed>,1:array<string,string>}
     */
    private function read(Request $request, PosEmployees $employees, ?int $exceptId, ?array $existing): array
    {
        $s = fn (string $k) => trim((string) $request->input($k, ''));
        $access = (string) $request->input('access', '');
        $d = [
            'name' => $s('name'), 'code' => $s('code'), 'jobTitle' => $s('jobTitle'), 'pin' => $s('pin'),
            'phone' => $s('phone'), 'email' => $s('email'),
            'active' => $request->boolean('active'), 'resigned' => $request->boolean('resigned'),
            'access' => in_array($access, ClientUser::ROLES, true) ? $access : '',
        ];
        $errors = [];
        if ($d['name'] === '') {
            $errors['name'] = 'Required.';
        } elseif ($employees->loginNameTaken($d['name'], $exceptId)) {
            $errors['name'] = 'Another employee already uses this as a name or code.';
        }
        if ($d['code'] !== '' && $employees->loginNameTaken($d['code'], $exceptId)) {
            $errors['code'] = 'Another employee already uses this as a name or code.';
        }
        if ($d['pin'] !== '' && !preg_match('/^[0-9A-Za-z]{3,20}$/', $d['pin'])) {
            $errors['pin'] = '3–20 letters or digits.';
        }
        $hadPin = $existing !== null && trim((string) $existing['pin']) !== '';
        if ($d['access'] !== '' && $d['pin'] === '' && !$hadPin) {
            $errors['pin'] = 'A PIN is needed to sign in.';
        }

        return [$d, $errors];
    }

    /** @return array<string,mixed> */
    private function row(array $d): array
    {
        $n = static fn ($v) => $v !== '' ? $v : null;

        return [
            'name' => $d['name'], 'code' => $n($d['code']), 'jobTitle' => $n($d['jobTitle']), 'pin' => $n($d['pin']),
            'phone' => $n($d['phone']), 'email' => $n($d['email']), 'active' => $d['active'], 'resigned' => $d['resigned'],
        ];
    }
}
