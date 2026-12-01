<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Insert fires trg_payment_ai, which writes the ledger credit (03_triggers.sql). */
class Payment extends Model
{
    protected $fillable = ['student_id', 'amount', 'method', 'trx_ref', 'paid_at', 'received_by'];

    protected function casts(): array
    {
        return ['paid_at' => 'datetime'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }
}
