<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Allocation;
use App\Models\Seat;
use App\Models\SeatApplication;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ApplicationController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->validate(['status' => ['nullable', Rule::in(['pending', 'approved', 'rejected', 'all'])]])['status'] ?? 'pending';

        $applications = SeatApplication::with(['student.user', 'student.department', 'hall'])
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->orderBy('created_at')                  // oldest first: first come, first served
            ->paginate(20)
            ->withQueryString();

        // Number of applications per status, for the filter tabs
        $counts = collect(DB::select('SELECT status, COUNT(*) AS n FROM seat_applications GROUP BY status'))
            ->pluck('n', 'status');

        return view('admin.applications.index', compact('applications', 'status', 'counts'));
    }

    public function show(SeatApplication $application): View
    {
        $application->load(['student.user', 'student.department', 'student.activeAllocation.seat.room.hall', 'hall', 'reviewer']);

        // Vacant seats in the hall applied for, in floor / room / seat order
        $vacantSeats = DB::select("
            SELECT s.id, s.label, r.room_no, r.floor
              FROM seats s
              JOIN rooms r ON r.id = s.room_id
             WHERE r.hall_id = ?
               AND s.status = 'vacant'
             ORDER BY r.floor, CAST(r.room_no AS UNSIGNED), r.room_no, s.label
        ", [$application->hall_id]);

        // The student's current balance from the stored function fn_student_balance
        $balance = (float) DB::selectOne('SELECT fn_student_balance(?) AS b', [$application->student_id])->b;

        return view('admin.applications.show', compact('application', 'vacantSeats', 'balance'));
    }

    /**
     * Approve = allocate a seat. One transaction:
     *   1. lock the application row  (two admins cannot decide it at the same time)
     *   2. lock the seat row         (SELECT ... FOR UPDATE: a second admin picking the same
     *                                 seat waits here, then trg_alloc_bi finds it occupied)
     *   3. insert the allocation     (triggers check vacancy + gender, then mark the seat occupied)
     *   4. mark the application approved
     * Any failure rolls back all four steps.
     */
    public function approve(Request $request, SeatApplication $application): RedirectResponse
    {
        $data = $request->validate([
            'seat_id' => ['required', 'integer'],
            'start_date' => ['required', 'date'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $seat = DB::transaction(function () use ($request, $application, $data) {
                $app = SeatApplication::whereKey($application->id)->lockForUpdate()->firstOrFail();
                if ($app->status !== 'pending') {
                    throw ValidationException::withMessages(['general' => "This application was already {$app->status}."]);
                }

                $seat = Seat::whereKey($data['seat_id'])->lockForUpdate()->first();
                if (! $seat || (int) $seat->room->hall_id !== (int) $app->hall_id) {
                    throw ValidationException::withMessages(['seat_id' => 'Pick a seat in the hall the student applied for.']);
                }

                Allocation::create([
                    'student_id' => $app->student_id,
                    'seat_id' => $seat->id,
                    'start_date' => $data['start_date'],
                ]);

                $app->update([
                    'status' => 'approved',
                    'reviewed_by' => $request->user()->id,
                    'reviewed_at' => now(),
                    'remarks' => $data['remarks'] ?? null,
                ]);

                return $seat;
            });
        } catch (QueryException $e) {
            return back()->withInput()->withErrors(['general' => $this->dbMessage($e)]);
        }

        return redirect()->route('admin.applications.index')
            ->with('status', "{$application->student->user->name} allocated room {$seat->room->room_no}, seat {$seat->label}.");
    }

    public function reject(Request $request, SeatApplication $application): RedirectResponse
    {
        $data = $request->validate(['remarks' => ['required', 'string', 'max:255']]);

        // Conditional UPDATE ... WHERE status = 'pending': an application that another admin
        // has just decided is left alone
        $changed = SeatApplication::whereKey($application->id)->where('status', 'pending')->update([
            'status' => 'rejected',
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'remarks' => $data['remarks'],
        ]);

        if (! $changed) {
            return back()->withErrors(['general' => 'This application was already decided.']);
        }

        return redirect()->route('admin.applications.index')->with('status', 'Application rejected.');
    }
}
