<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Student;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SeatApplicationController extends Controller
{
    public function create(Request $request): View
    {
        $student = $this->student($request);
        $student->load(['activeAllocation.seat.room.hall', 'applications' => fn ($q) => $q->with('hall')->latest()]);

        // Halls this student may live in (same gender), with free seats from the view v_hall_occupancy
        $halls = DB::select('
            SELECT h.id, h.name, h.seat_rent, o.vacant
              FROM halls h
              JOIN v_hall_occupancy o ON o.hall_id = h.id
             WHERE h.gender = ?
             ORDER BY h.name
        ', [$student->gender]);

        return view('student.application', compact('student', 'halls'));
    }

    public function store(Request $request): RedirectResponse
    {
        $student = $this->student($request);

        $data = $request->validate([
            // the hall must exist AND be for the student's gender
            'hall_id' => ['required', 'integer', Rule::exists('halls', 'id')->where('gender', $student->gender)],
            'reason' => ['required', 'string', 'max:1000'],
        ], ['hall_id.exists' => 'Choose one of the halls listed.']);

        if ($student->activeAllocation()->exists()) {
            return back()->withErrors(['general' => 'You already have a seat.']);
        }

        try {
            // UNIQUE(pending_student_id) rejects a second pending application, even on a double submit
            $student->applications()->create($data);
        } catch (QueryException $e) {
            return back()->withInput()->withErrors(['general' => $this->dbMessage($e)]);
        }

        return back()->with('status', 'Application sent. The hall office will review it.');
    }

    private function student(Request $request): Student
    {
        return $request->user()->student ?? abort(403, 'This account has no student profile.');
    }
}
