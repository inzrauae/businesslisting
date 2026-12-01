<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class District extends Model
{
    protected $fillable = ['name', 'province', 'map_x', 'map_y', 'towns'];

    protected $casts = ['towns' => 'array', 'map_x' => 'float', 'map_y' => 'float'];

    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class);
    }
}
