<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Allocation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AllocationController extends Controller
{
    /** Move a student out: set end_date. Trigger trg_alloc_au then marks the seat vacant. */
    public function end(Request $request, Allocation $allocation): RedirectResponse
    {
        if ($allocation->end_date) {
            return back()->withErrors(['general' => 'This student has already moved out.']);
        }

        $data = $request->validate([
            'end_date' => ['required', 'date', 'after_or_equal:'.$allocation->start_date->toDateString(), 'before_or_equal:today'],
        ]);

        $allocation->update($data);

        return back()->with('status', "{$allocation->student->user->name} moved out. The seat is vacant again.");
    }
}
