<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Team extends Model
{
    protected $fillable = [
        'api_id', 'name', 'logo_url', 'country',
    ];

    public function fans(): HasMany
    {
        return $this->hasMany(User::class, 'favorite_team_id');
    }
}
