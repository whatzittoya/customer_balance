<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A PIN the super admin reset for a store whose staff come from its own POS.
 * pos_pin_sha is the POS PIN it replaced: see App\Pos\PosSync::keepResetPins().
 */
class EmployeePinOverride extends Model
{
    public $incrementing = false;

    protected $primaryKey = null;

    const UPDATED_AT = null;

    protected $fillable = ['client_id', 'employee_id', 'pos_pin_sha'];

    public static function sha(?string $pin): string
    {
        return hash('sha256', trim((string) $pin));
    }

    /**
     * Record a reset. A second reset keeps the first one's POS PIN, which is
     * still the one the POS sends.
     */
    public static function remember(int $clientId, int $employeeId, ?string $posPin): void
    {
        if (static::where('client_id', $clientId)->where('employee_id', $employeeId)->exists()) {
            return;
        }
        static::create(['client_id' => $clientId, 'employee_id' => $employeeId, 'pos_pin_sha' => self::sha($posPin)]);
    }
}
