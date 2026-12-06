<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

/** A super admin (parent DB `sa_admins`). Passwords are PHP password_hash() bcrypt. */
class SuperAdmin extends Authenticatable
{
    protected $table = 'sa_admins';

    const UPDATED_AT = null;

    protected $fillable = ['username', 'password_hash'];

    protected $hidden = ['password_hash'];

    /** Column Laravel reads (and rehashes into) for the password. */
    protected $authPasswordName = 'password_hash';

    /** sa_admins has no remember_token column. */
    public function getRememberTokenName()
    {
        return '';
    }
}
