<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ComplaintController extends Controller
{
    public function index(Request $request): View
    {
        $complaints = $this->student($request)->complaints()->latest()->get();

        return view('student.complaints', compact('complaints'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'category' => ['required', Rule::in(Complaint::CATEGORIES)],
            'details' => ['required', 'string', 'max:2000'],
        ]);

        $this->student($request)->complaints()->create($data);

        return back()->with('status', 'Complaint sent to the hall office.');
    }

    private function student(Request $request): Student
    {
        return $request->user()->student ?? abort(403, 'This account has no student profile.');
    }
}
