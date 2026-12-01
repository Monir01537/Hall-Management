<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Insert fires trg_guest_bi: at most 2 guests inside per student (03_triggers.sql). */
class GuestEntry extends Model
{
    protected $fillable = ['student_id', 'guest_name', 'relation', 'phone', 'nid', 'check_in', 'check_out'];

    protected function casts(): array
    {
        return ['check_in' => 'datetime', 'check_out' => 'datetime'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
