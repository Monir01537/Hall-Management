<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        // Seats per hall: total / occupied / vacant / maintenance / % — view v_hall_occupancy (04_views.sql)
        $halls = DB::select('
            SELECT hall_name, gender, total_seats, occupied, vacant, maintenance, occupancy_pct
              FROM v_hall_occupancy
             ORDER BY hall_name
        ');

        // Outstanding dues: only students who owe (due > 0), so one student's advance
        // payment does not hide another student's due — view v_student_dues
        $dues = DB::selectOne('
            SELECT COALESCE(SUM(due), 0) AS total,
                   COUNT(*)              AS students
              FROM v_student_dues
             WHERE due > 0
        ');

        // Work waiting for the hall office: pending seat applications and unresolved complaints
        $queue = DB::selectOne("
            SELECT (SELECT COUNT(*) FROM seat_applications WHERE status = 'pending')  AS pending_applications,
                   (SELECT COUNT(*) FROM complaints        WHERE status <> 'resolved') AS open_complaints
        ");

        // Today's kitchen headcount per hall and meal — view v_meal_headcount.
        // meal_type is an ENUM, so ORDER BY sorts breakfast, lunch, dinner (definition order).
        $meals = DB::select('
            SELECT hall_name, meal_type, booked, served
              FROM v_meal_headcount
             WHERE meal_date = CURDATE()
             ORDER BY hall_name, meal_type
        ');

        return view('admin.dashboard', compact('halls', 'dues', 'queue', 'meals'));
    }
}
