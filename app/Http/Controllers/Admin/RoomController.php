<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Hall;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RoomController extends Controller
{
    public function store(Request $request, Hall $hall): RedirectResponse
    {
        $data = $request->validate([
            'room_no' => ['required', 'string', 'max:10', Rule::unique('rooms')->where('hall_id', $hall->id)],
            'floor' => ['required', 'integer', 'min:0', 'max:30'],
            'capacity' => ['required', 'integer', 'min:1', 'max:8'],
        ]);

        // the room and its seats A, B, C ... are saved together or not at all
        DB::transaction(function () use ($hall, $data) {
            $room = $hall->rooms()->create($data);
            $room->seats()->createMany(
                array_map(fn (int $i) => ['label' => chr(ord('A') + $i)], range(0, $data['capacity'] - 1))
            );
        });

        return back()->with('status', "Room {$data['room_no']} added with {$data['capacity']} seats.");
    }
}
