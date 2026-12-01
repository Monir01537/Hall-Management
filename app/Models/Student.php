<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

class Student extends Model
{
    protected $fillable = [
        'department_id', 'student_no', 'session', 'gender',
        'phone', 'guardian_name', 'guardian_phone', 'address',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(SeatApplication::class);
    }

    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class);
    }

    /** The seat the student holds now (end_date IS NULL), if any. */
    public function activeAllocation(): HasOne
    {
        return $this->hasOne(Allocation::class)->whereNull('end_date');
    }

    /**
     * Money summary shown to the student and to the hall office:
     * balance, bills with paid status, ledger with running balance.
     */
    public function account(): array
    {
        return [
            // positive = due, negative = advance — stored function fn_student_balance (02_routines.sql)
            'balance' => (float) DB::selectOne('SELECT fn_student_balance(?) AS b', [$this->id])->b,

            // every bill with paid / partial / unpaid, newest month first — view v_bill_status
            'bills' => DB::select('
                SELECT id, bill_month, seat_rent, meal_charge, total, status
                  FROM v_bill_status
                 WHERE student_id = ?
                 ORDER BY bill_month DESC
            ', [$this->id]),

            // every debit and credit with the running balance after it — view v_student_ledger
            'ledger' => DB::select('
                SELECT entry_date, description, debit, credit, balance, ref_type, ref_id
                  FROM v_student_ledger
                 WHERE student_id = ?
                 ORDER BY entry_date, id
            ', [$this->id]),
        ];
    }
}
