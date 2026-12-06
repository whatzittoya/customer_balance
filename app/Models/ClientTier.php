<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClientTier extends Model
{
    protected $fillable = ['client_id', 'name', 'min_spend', 'color', 'benefits'];

    protected $casts = ['min_spend' => 'float'];

    /** @return array<int,string> */
    public function benefitList(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $this->benefits) ?: [])));
    }
}
