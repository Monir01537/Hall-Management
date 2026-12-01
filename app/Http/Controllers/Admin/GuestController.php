<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GuestEntry;
use App\Models\Student;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Digital guest register at the hall gate. */
class GuestController extends Controller
{
    private const LIST_SQL = '
        SELECT g.id, g.guest_name, g.relation, g.phone, g.nid, g.check_in, g.check_out,
               u.name AS host_name, st.student_no,
               r.hall_name, r.room_no
          FROM guest_entries g
          JOIN students st ON st.id = g.student_id
          JOIN users    u  ON u.id  = st.user_id
          LEFT JOIN v_current_residents r ON r.student_id = g.student_id
    ';

    public function index(): View
    {
        // Guests inside right now (not checked out yet), longest-staying first
        $inside = DB::select(self::LIST_SQL.' WHERE g.check_out IS NULL ORDER BY g.check_in');

        // The 30 most recent visits that have ended
        $recent = DB::select(self::LIST_SQL.' WHERE g.check_out IS NOT NULL ORDER BY g.check_out DESC LIMIT 30');

        // Residents, for the host picker — view v_current_residents
        $residents = DB::select('SELECT student_no, student_name, hall_name, room_no FROM v_current_residents ORDER BY student_name');

        return view('admin.guests.index', compact('inside', 'recent', 'residents'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            // the host must live in a hall right now
            'student_no' => ['required', 'string', 'exists:v_current_residents,student_no'],
            'guest_name' => ['required', 'string', 'max:100'],
            'relation' => ['required', 'string', 'max:50'],
            'phone' => ['required', 'string', 'max:20'],
            'nid' => ['nullable', 'string', 'max:20'],
        ], ['student_no.exists' => 'The host must be a current resident.']);

        try {
            // trg_guest_bi rejects a third guest for the same host
            GuestEntry::create([
                'student_id' => Student::where('student_no', $data['student_no'])->value('id'),
                'check_in' => now(),
            ] + $data);
        } catch (QueryException $e) {
            return back()->withInput()->withErrors(['general' => $this->dbMessage($e)]);
        }

        return back()->with('status', "{$data['guest_name']} checked in.");
    }

    public function checkout(GuestEntry $guest): RedirectResponse
    {
        // Conditional UPDATE: a guest can be checked out only once
        $done = GuestEntry::whereKey($guest->id)->whereNull('check_out')->update(['check_out' => now()]);

        return $done
            ? back()->with('status', "{$guest->guest_name} checked out.")
            : back()->withErrors(['general' => "{$guest->guest_name} has already checked out."]);
    }
}
