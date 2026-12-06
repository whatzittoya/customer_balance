<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Login grant: which POS employee (tbl_employees.id in the store's own DB) may
 * sign in at the store's URL, and as admin or cashier.
 */
class ClientUser extends Model
{
    public const ROLES = ['admin', 'cashier'];

    const UPDATED_AT = null;

    protected $fillable = ['client_id', 'employee_id', 'role'];

    public static function roleFor(int $clientId, int $employeeId): ?string
    {
        return static::where('client_id', $clientId)->where('employee_id', $employeeId)->value('role');
    }

    /** @return array<int,string> employee_id => role */
    public static function rolesForClient(int $clientId): array
    {
        return static::where('client_id', $clientId)->pluck('role', 'employee_id')
            ->mapWithKeys(fn ($role, $id) => [(int) $id => (string) $role])->all();
    }

    /** Grant, change or (with null) revoke an employee's access. */
    public static function setRole(int $clientId, int $employeeId, ?string $role): void
    {
        if ($role === null || !in_array($role, self::ROLES, true)) {
            static::where('client_id', $clientId)->where('employee_id', $employeeId)->delete();

            return;
        }
        static::updateOrCreate(
            ['client_id' => $clientId, 'employee_id' => $employeeId],
            ['role' => $role]
        );
    }
}
