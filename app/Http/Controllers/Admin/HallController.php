<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Hall;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class HallController extends Controller
{
    public function index(): View
    {
        // Every hall with its seat counts: halls joined to the view v_hall_occupancy (04_views.sql),
        // plus a correlated subquery counting the hall's rooms
        $halls = DB::select('
            SELECT h.id, h.name, h.gender, h.seat_rent, h.provost_name,
                   o.total_seats, o.occupied, o.vacant, o.maintenance, o.occupancy_pct,
                   (SELECT COUNT(*) FROM rooms r WHERE r.hall_id = h.id) AS rooms
              FROM halls h
              JOIN v_hall_occupancy o ON o.hall_id = h.id
             ORDER BY h.name
        ');

        return view('admin.halls.index', compact('halls'));
    }

    public function create(): View
    {
        return view('admin.halls.form', ['hall' => new Hall]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->rules() + [
            'gender' => ['required', Rule::in(['male', 'female'])],
        ]);

        $hall = Hall::create($data);

        return redirect()->route('admin.halls.show', $hall)->with('status', "{$hall->name} created. Now add its rooms.");
    }

    public function show(Hall $hall): View
    {
        // Rooms in floor order, each with its seats and the current resident.
        // Eager loading runs a fixed handful of queries instead of one query per seat.
        $rooms = $hall->rooms()
            ->with(['seats' => fn ($q) => $q->orderBy('label'), 'seats.activeAllocation.student.user'])
            ->orderBy('floor')
            ->orderByRaw('CAST(room_no AS UNSIGNED), room_no')   // numeric order: 2 before 10
            ->get();

        // This hall's seat counts from the view v_hall_occupancy
        $occupancy = DB::selectOne('SELECT * FROM v_hall_occupancy WHERE hall_id = ?', [$hall->id]);

        return view('admin.halls.show', compact('hall', 'rooms', 'occupancy'));
    }

    public function edit(Hall $hall): View
    {
        return view('admin.halls.form', compact('hall'));
    }

    public function update(Request $request, Hall $hall): RedirectResponse
    {
        // gender is fixed after creation: changing it would break the gender rule for current residents
        $hall->update($request->validate($this->rules($hall)));

        return redirect()->route('admin.halls.show', $hall)->with('status', 'Hall details saved.');
    }

    private function rules(?Hall $hall = null): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('halls', 'name')->ignore($hall)],
            'seat_rent' => ['required', 'numeric', 'min:1', 'max:99999999'],
            'provost_name' => ['nullable', 'string', 'max:100'],
        ];
    }
}
