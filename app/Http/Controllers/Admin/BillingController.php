<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Hall;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BillingController extends Controller
{
    /** Bills of one month with their paid status. */
    public function index(Request $request): View
    {
        $request->validate(['month' => ['nullable', 'date_format:Y-m']]);
        $month = Carbon::createFromFormat('Y-m-d', ($request->input('month') ?? now()->subMonthNoOverflow()->format('Y-m')).'-01')->startOfDay();

        // The month's bills with paid / partial / unpaid (view v_bill_status) and the student's current hall
        $bills = DB::select('
            SELECT b.id, b.student_id, b.seat_rent, b.meal_charge, b.total, b.status,
                   st.student_no,
                   u.name      AS student_name,
                   r.hall_name
              FROM v_bill_status b
              JOIN students st ON st.id = b.student_id
              JOIN users    u  ON u.id  = st.user_id
              LEFT JOIN v_current_residents r ON r.student_id = b.student_id
             WHERE b.bill_month = ?
             ORDER BY u.name
        ', [$month->toDateString()]);

        $halls = Hall::orderBy('name')->get(['id', 'name']);

        return view('admin.billing.index', compact('bills', 'month', 'halls'));
    }

    /** Run the stored procedure sp_generate_monthly_bills for a finished month. */
    public function generate(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'month' => ['required', 'date_format:Y-m'],
            'hall_id' => ['nullable', 'integer', 'exists:halls,id'],
        ]);

        try {
            // The procedure runs its own transaction (02_routines.sql), so it is NOT wrapped in
            // DB::transaction(). The OUT parameter lands in the session variable @created.
            DB::statement('CALL sp_generate_monthly_bills(?, ?, @created)', [$data['hall_id'] ?? null, $data['month'].'-01']);
            $created = (int) DB::selectOne('SELECT @created AS n')->n;
        } catch (QueryException $e) {
            return back()->withInput()->withErrors(['general' => $this->dbMessage($e)]);
        }

        $label = Carbon::createFromFormat('Y-m', $data['month'])->format('F Y');

        return redirect()->route('admin.billing.index', ['month' => $data['month']])
            ->with('status', $created ? "{$created} bills created for {$label}." : "No new bills: everyone was already billed for {$label}.");
    }
}
