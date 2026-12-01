<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Hall extends Model
{
    protected $fillable = ['name', 'gender', 'seat_rent', 'provost_name'];

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }
}
