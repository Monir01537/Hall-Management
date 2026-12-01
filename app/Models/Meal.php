<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Meal extends Model
{
    protected $fillable = ['hall_id', 'meal_date', 'meal_type', 'menu', 'price', 'cutoff_at'];

    protected function casts(): array
    {
        return ['meal_date' => 'date', 'cutoff_at' => 'datetime'];
    }

    public function hall(): BelongsTo
    {
        return $this->belongsTo(Hall::class);
    }

    public function tokens(): HasMany
    {
        return $this->hasMany(MealToken::class);
    }
}
