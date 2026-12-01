<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Meal;
use App\Models\MealToken;
use App\Models\Student;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MealController extends Controller
{
    public function index(Request $request): View
    {
        $student = $this->student($request);

        // The hall the student lives in now (no row = no seat) — view v_current_residents
        $residence = DB::selectOne('SELECT hall_id, hall_name FROM v_current_residents WHERE student_id = ?', [$student->id]);

        $meals = [];
        if ($residence) {
            // Meals of the student's hall for today and the next 6 days, with this student's token (if any).
            // LEFT JOIN keeps meals the student has not booked; is_open = booking window still open.
            $meals = DB::select('
                SELECT m.id, m.meal_date, m.meal_type, m.menu, m.price, m.cutoff_at,
                       m.cutoff_at > NOW() AS is_open,
                       t.token_code,
                       t.status AS token_status
                  FROM meals m
                  LEFT JOIN meal_tokens t
                         ON t.meal_id = m.id
                        AND t.student_id = ?
                 WHERE m.hall_id = ?
                   AND m.meal_date BETWEEN CURDATE() AND CURDATE() + INTERVAL 6 DAY
                 ORDER BY m.meal_date, m.meal_type
            ', [$student->id, $residence->hall_id]);
        }

        // Current balance (stored function) — over Tk 3000 the trigger blocks booking
        $balance = (float) DB::selectOne('SELECT fn_student_balance(?) AS b', [$student->id])->b;

        return view('student.meals', compact('residence', 'meals', 'balance'));
    }

    /** Book a token. trg_token_bi checks the cutoff, the hall and the dues, and makes the code. */
    public function book(Request $request, Meal $meal): RedirectResponse
    {
        $student = $this->student($request);

        try {
            MealToken::create(['student_id' => $student->id, 'meal_id' => $meal->id]);
        } catch (QueryException $e) {
            return back()->withErrors(['general' => $this->dbMessage($e)]);
        }

        return back()->with('status', ucfirst($meal->meal_type).' on '.$meal->meal_date->format('D d M').' booked.');
    }

    /** Cancel a token: allowed only while it is unused and the booking window is open. */
    public function cancel(Request $request, Meal $meal): RedirectResponse
    {
        $student = $this->student($request);

        // One DELETE with every condition in the WHERE clause, so the cutoff check and the
        // delete cannot be separated by a race
        $deleted = DB::delete("
            DELETE t
              FROM meal_tokens t
              JOIN meals m ON m.id = t.meal_id
             WHERE t.meal_id    = ?
               AND t.student_id = ?
               AND t.status     = 'booked'
               AND m.cutoff_at  > NOW()
        ", [$meal->id, $student->id]);

        if (! $deleted) {
            return back()->withErrors(['general' => 'This token can no longer be cancelled: booking for the meal has closed.']);
        }

        return back()->with('status', ucfirst($meal->meal_type).' on '.$meal->meal_date->format('D d M').' cancelled.');
    }

    private function student(Request $request): Student
    {
        return $request->user()->student ?? abort(403, 'This account has no student profile.');
    }
}
