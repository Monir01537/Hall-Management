<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function index(Request $request): View
    {
        $data = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'filter' => ['nullable', 'in:all,residents,dues']]);
        $q = trim($data['q'] ?? '');
        $filter = $data['filter'] ?? 'all';

        // Students with their due (view v_student_dues) and current seat (view v_current_residents).
        // Query builder so Laravel can paginate; the SQL it runs is:
        //   SELECT d.*, r.hall_name, r.room_no, r.seat_label
        //     FROM v_student_dues d LEFT JOIN v_current_residents r ON r.student_id = d.student_id
        //    WHERE (name LIKE ? OR student_no LIKE ?) [AND r.hall_name IS NOT NULL | AND d.due > 0]
        //    ORDER BY d.student_name LIMIT 25 OFFSET ?
        $students = DB::table('v_student_dues as d')
            ->leftJoin('v_current_residents as r', 'r.student_id', '=', 'd.student_id')
            ->select('d.*', 'r.hall_name', 'r.room_no', 'r.seat_label')
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w
                ->where('d.student_name', 'like', "%{$q}%")
                ->orWhere('d.student_no', 'like', "%{$q}%")))
            ->when($filter === 'residents', fn ($query) => $query->whereNotNull('r.hall_name'))
            ->when($filter === 'dues', fn ($query) => $query->where('d.due', '>', 0))
            ->orderBy('d.student_name')
            ->paginate(25)
            ->withQueryString();

        return view('admin.students.index', compact('students', 'q', 'filter'));
    }

    public function show(Student $student): View
    {
        $student->load(['user', 'department']);

        // Every seat the student has held, newest first (history is never deleted)
        $allocations = DB::select('
            SELECT a.id, a.start_date, a.end_date, h.name AS hall_name, r.room_no, s.label AS seat_label
              FROM allocations a
              JOIN seats s ON s.id = a.seat_id
              JOIN rooms r ON r.id = s.room_id
              JOIN halls h ON h.id = r.hall_id
             WHERE a.student_id = ?
             ORDER BY a.start_date DESC, a.id DESC
        ', [$student->id]);

        return view('admin.students.show', ['student' => $student, 'allocations' => $allocations] + $student->account());
    }
}
