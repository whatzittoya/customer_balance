<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** An "Info" notification. customer_code null = for every customer of the store. */
class ClientAnnouncement extends Model
{
    protected $fillable = ['client_id', 'customer_code', 'title', 'body', 'created_by_employee_id'];
}
