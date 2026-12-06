<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Voucher extends Model
{
    protected $fillable = [
        'client_id', 'title', 'description', 'terms', 'image_path',
        'valid_from', 'valid_until', 'audience', 'active', 'created_by_employee_id',
    ];

    protected $casts = [
        'active'      => 'boolean',
        'valid_from'  => 'date',
        'valid_until' => 'date',
    ];

    public function targets(): HasMany
    {
        return $this->hasMany(VoucherTarget::class);
    }

    public function redemptions(): HasMany
    {
        return $this->hasMany(VoucherRedemption::class);
    }

    /** Vouchers a customer can see: aimed at everyone, or at their code. */
    public function scopeForCustomer(Builder $q, int $clientId, string $code): Builder
    {
        return $q->where('client_id', $clientId)
            ->where('active', true)
            ->where(fn (Builder $w) => $w->where('audience', 'all')
                ->orWhereHas('targets', fn (Builder $t) => $t->where('customer_code', $code)));
    }

    public function imageUrl(): ?string
    {
        return $this->image_path && is_file(public_path($this->image_path)) ? asset($this->image_path) : null;
    }

    public function isForCode(string $code): bool
    {
        return $this->audience === 'all' || $this->targets()->where('customer_code', $code)->exists();
    }

    public function notStartedYet(): bool
    {
        return $this->valid_from !== null && $this->valid_from->isAfter(today());
    }

    public function isExpired(): bool
    {
        return $this->valid_until !== null && $this->valid_until->isBefore(today());
    }

    /** "available" | "used" | "expired" | "upcoming" | "inactive" for one customer. */
    public function statusFor(string $code): string
    {
        if ($this->redemptions()->where('customer_code', $code)->exists()) {
            return 'used';
        }
        if (!$this->active) {
            return 'inactive';
        }
        if ($this->isExpired()) {
            return 'expired';
        }

        return $this->notStartedYet() ? 'upcoming' : 'available';
    }
}
