<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Insert fires trg_token_bi: generates token_code and enforces cutoff / hall / dues (03_triggers.sql). */
class MealToken extends Model
{
    protected $fillable = ['student_id', 'meal_id'];

    protected function casts(): array
    {
        return ['used_at' => 'datetime'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function meal(): BelongsTo
    {
        return $this->belongsTo(Meal::class);
    }
}
