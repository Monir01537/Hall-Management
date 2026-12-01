<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The student's own bills, payments and running-balance ledger. */
class AccountController extends Controller
{
    public function __invoke(Request $request): View
    {
        $student = $request->user()->student ?? abort(403, 'This account has no student profile.');

        return view('student.account', $student->account());
    }
}
