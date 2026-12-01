<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\GuestEntry;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Read-only list of the student's guests; the hall gate registers them. */
class GuestController extends Controller
{
    public function __invoke(Request $request): View
    {
        $student = $request->user()->student ?? abort(403, 'This account has no student profile.');
        $guests = GuestEntry::where('student_id', $student->id)->latest('check_in')->limit(50)->get();

        return view('student.guests', compact('guests'));
    }
}
