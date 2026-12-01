<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** `status` is written by triggers on allocations; the app only toggles vacant <-> maintenance. */
class Seat extends Model
{
    protected $fillable = ['label'];

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /** The current resident's allocation (end_date IS NULL), if any. */
    public function activeAllocation(): HasOne
    {
        return $this->hasOne(Allocation::class)->whereNull('end_date');
    }
}
