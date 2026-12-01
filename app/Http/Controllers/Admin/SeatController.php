<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Seat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SeatController extends Controller
{
    /** Toggle a seat between vacant and maintenance. */
    public function update(Request $request, Seat $seat): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(['vacant', 'maintenance'])]]);

        // Conditional UPDATE ... WHERE status <> 'occupied': one atomic statement, so it can
        // never overwrite a seat that an allocation trigger has just marked occupied
        $changed = Seat::whereKey($seat->id)->where('status', '<>', 'occupied')->update(['status' => $data['status']]);

        if (! $changed) {
            return back()->withErrors(['general' => 'An occupied seat cannot be changed. Move the student out first.']);
        }

        return back()->with('status', "Room {$seat->room->room_no}, seat {$seat->label} is now {$data['status']}.");
    }
}
