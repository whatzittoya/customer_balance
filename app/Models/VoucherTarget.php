<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VoucherTarget extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = null;

    protected $fillable = ['voucher_id', 'customer_code'];
}
