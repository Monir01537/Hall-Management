<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $student = $request->user()->student ?? abort(403, 'This account has no student profile.');

        // Current seat, or NULL if the student has no active allocation — view v_current_residents
        $seat = DB::selectOne('
            SELECT hall_name, room_no, floor, seat_label, start_date
              FROM v_current_residents
             WHERE student_id = ?
        ', [$student->id]);

        // Latest seat application (shown while the student has no seat)
        $application = DB::selectOne('
            SELECT a.status, a.remarks, a.created_at, h.name AS hall_name
              FROM seat_applications a
              JOIN halls h ON h.id = a.hall_id
             WHERE a.student_id = ?
             ORDER BY a.created_at DESC, a.id DESC
             LIMIT 1
        ', [$student->id]);

        // Current balance from the stored function fn_student_balance (02_routines.sql):
        // positive = due, negative = advance
        $balance = (float) DB::selectOne('SELECT fn_student_balance(?) AS balance', [$student->id])->balance;

        // Today's meal tokens; meal_type ENUM sorts breakfast, lunch, dinner
        $tokens = DB::select('
            SELECT m.meal_type, m.menu, t.token_code, t.status
              FROM meal_tokens t
              JOIN meals m ON m.id = t.meal_id
             WHERE t.student_id = ?
               AND m.meal_date = CURDATE()
             ORDER BY m.meal_type
        ', [$student->id]);

        // Complaints that are not resolved yet
        $openComplaints = DB::selectOne("
            SELECT COUNT(*) AS n
              FROM complaints
             WHERE student_id = ?
               AND status <> 'resolved'
        ", [$student->id])->n;

        return view('student.dashboard', compact('student', 'seat', 'application', 'balance', 'tokens', 'openComplaints'));
    }
}
