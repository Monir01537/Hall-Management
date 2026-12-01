<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** CHECK ck_complaints_resolved: status = 'resolved' exactly when resolved_at is set. */
class Complaint extends Model
{
    public const CATEGORIES = ['electricity', 'water', 'internet', 'furniture', 'cleanliness', 'other'];

    protected $fillable = ['category', 'details', 'priority', 'status', 'admin_note', 'resolved_at'];

    protected function casts(): array
    {
        return ['resolved_at' => 'datetime'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
