<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClientBanner extends Model
{
    protected $fillable = ['client_id', 'image_path', 'link_url', 'sort', 'active'];

    protected $casts = ['active' => 'boolean'];

    public function imageUrl(): ?string
    {
        return $this->image_path && is_file(public_path($this->image_path)) ? asset($this->image_path) : null;
    }
}
