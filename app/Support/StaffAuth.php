<?php

namespace App\Support;

use App\Models\ClientUser;
use App\Pos\PosEmployees;

/**
 * Store staff sign-in: the store's own POS tbl_employees (name/code + PIN), but
 * only with a grant in the parent DB (client_users), which also carries the
 * role. Sessions are kept per store, so signing in at one store's URL never
 * opens another's.
 */
class StaffAuth
{
    private static function key(int $clientId): string
    {
        return 'staff.' . $clientId;
    }

    /** Null on success, otherwise the reason to show. */
    public static function attempt(int $clientId, string $username, string $pin): ?string
    {
        $emp = (new PosEmployees())->authenticate(trim($username), trim($pin));
        if ($emp === null) {
            return 'Wrong name/code or PIN.';
        }
        $role = ClientUser::roleFor($clientId, (int) $emp['id']);
        if ($role === null) {
            return 'This account has no access to Point Member. Ask your administrator.';
        }
        session()->regenerate();
        session()->put(self::key($clientId), [
            'id'   => (int) $emp['id'],
            'name' => (string) ($emp['name'] ?: $emp['code'] ?: 'Staff'),
            'role' => $role,
        ]);

        return null;
    }

    public static function logout(int $clientId): void
    {
        session()->forget(self::key($clientId));
    }

    /** @return array{id:int,name:string,role:string}|null */
    public static function user(int $clientId): ?array
    {
        $u = session(self::key($clientId));
        if (!is_array($u)) {
            return null;
        }
        // Access is checked on every request, so removing or changing a grant
        // in the super admin takes effect at once, not at the next sign-in.
        $role = \App\Models\ClientUser::roleFor($clientId, (int) $u['id']);
        if ($role === null) {
            self::logout($clientId);

            return null;
        }
        if ($role !== ($u['role'] ?? null)) {
            $u['role'] = $role;
            session()->put(self::key($clientId), $u);
        }

        return $u;
    }

    public static function isAdmin(int $clientId): bool
    {
        return (self::user($clientId)['role'] ?? null) === 'admin';
    }
}
