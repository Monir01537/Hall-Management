<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Dining counter: the student shows a token code, staff enter it and serve the meal. */
class CounterController extends Controller
{
    public function show(): View
    {
        // Today's meals in every hall with booked / served counts — view v_meal_headcount
        $meals = DB::select('
            SELECT hall_name, meal_type, menu, booked, served
              FROM v_meal_headcount
             WHERE meal_date = CURDATE()
             ORDER BY hall_name, meal_type
        ');

        return view('admin.counter', compact('meals'));
    }

    public function serve(Request $request): RedirectResponse
    {
        $code = strtoupper(trim($request->validate(['token_code' => ['required', 'string', 'max:20']])['token_code']));

        // The token with its meal, hall and student
        $token = DB::selectOne('
            SELECT t.id, t.status, t.used_at,
                   m.meal_date, m.meal_type,
                   h.name  AS hall_name,
                   u.name  AS student_name,
                   st.student_no
              FROM meal_tokens t
              JOIN meals    m  ON m.id  = t.meal_id
              JOIN halls    h  ON h.id  = m.hall_id
              JOIN students st ON st.id = t.student_id
              JOIN users    u  ON u.id  = st.user_id
             WHERE t.token_code = ?
        ', [$code]);

        $fail = fn (string $message) => back()->withInput()->withErrors(['token_code' => $message]);

        if (! $token) {
            return $fail("No token with code {$code}.");
        }
        if ($token->meal_date !== today()->toDateString()) {
            return $fail("This token is for {$token->meal_type} on ".Carbon::parse($token->meal_date)->format('d M Y').', not today.');
        }

        // Conditional UPDATE: only a 'booked' token becomes 'used', so one token can never be served twice
        $served = DB::update("
            UPDATE meal_tokens
               SET status = 'used', used_at = NOW()
             WHERE id = ?
               AND status = 'booked'
        ", [$token->id]);

        if (! $served) {
            return $fail('Already served'.($token->used_at ? ' at '.Carbon::parse($token->used_at)->format('h:i A') : '').'.');
        }

        return back()->with('status', "Serve {$token->meal_type}: {$token->student_name} ({$token->student_no}), {$token->hall_name}.");
    }
}
