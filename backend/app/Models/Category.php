<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $fillable = ['group', 'key', 'name', 'description', 'sort', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class);
    }
}
