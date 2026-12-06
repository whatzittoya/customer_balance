<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VoucherRedemption extends Model
{
    public $timestamps = false;

    protected $fillable = ['voucher_id', 'customer_code', 'redeemed_at', 'employee_id', 'employee_name'];

    protected $casts = ['redeemed_at' => 'datetime'];
}
