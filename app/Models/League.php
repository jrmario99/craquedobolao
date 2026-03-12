<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class League extends Model
{
    protected $fillable = [
        'api_id', 'name', 'country', 'logo_url', 'type', 'is_active', 'current_season',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function fixtures(): HasMany
    {
        return $this->hasMany(Fixture::class);
    }

    public function pools(): HasMany
    {
        return $this->hasMany(Pool::class);
    }
}
