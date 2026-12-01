<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Six aggregate reports. Each is one commented SQL query; the page shows the
 * result and, on request, the exact SQL that produced it.
 */
class ReportController extends Controller
{
    /** Columns shown as money (Tk) or as a percentage in every report. */
    public const MONEY = ['billed', 'collected', 'total_billed', 'total_paid', 'due'];

    private const REPORTS = [
        'collection' => [
            'title' => 'Billed vs collected — last 6 months',
            'about' => 'Bills issued per month and money received in that calendar month.',
            'sql' => <<<'SQL'
                -- Report 1: billed vs collected per month, last 6 months.
                -- A RECURSIVE CTE generates the list of months, so a month with
                -- no bills or payments still appears as a row of zeros.
                WITH RECURSIVE months (month_start) AS (
                    SELECT CAST(DATE_FORMAT(CURDATE() - INTERVAL 5 MONTH, '%Y-%m-01') AS DATE)  -- first month
                    UNION ALL
                    SELECT month_start + INTERVAL 1 MONTH                                       -- next month
                      FROM months
                     WHERE month_start < CAST(DATE_FORMAT(CURDATE(), '%Y-%m-01') AS DATE)       -- stop at this month
                ),
                billed AS (                                       -- bills per billed month
                    SELECT bill_month, COUNT(*) AS bills, SUM(total) AS billed
                      FROM monthly_bills
                     GROUP BY bill_month
                ),
                collected AS (                                    -- payments per calendar month received
                    SELECT CAST(DATE_FORMAT(paid_at, '%Y-%m-01') AS DATE) AS month_start, SUM(amount) AS collected
                      FROM payments
                     GROUP BY CAST(DATE_FORMAT(paid_at, '%Y-%m-01') AS DATE)
                )
                SELECT DATE_FORMAT(m.month_start, '%b %Y')                             AS month,
                       COALESCE(b.bills, 0)                                            AS bills,
                       COALESCE(b.billed, 0)                                           AS billed,
                       COALESCE(c.collected, 0)                                        AS collected,
                       ROUND(100 * COALESCE(c.collected, 0) / NULLIF(b.billed, 0), 1)  AS collected_pct
                  FROM months m
                  LEFT JOIN billed    b ON b.bill_month  = m.month_start
                  LEFT JOIN collected c ON c.month_start = m.month_start
                 ORDER BY m.month_start
                SQL,
        ],
        'defaulters' => [
            'title' => 'Top 10 defaulters',
            'about' => 'Students who owe the most, ranked.',
            'sql' => <<<'SQL'
                -- Report 2: top 10 defaulters.
                -- RANK() is a window function: equal dues get the same rank.
                -- LEFT JOIN keeps students who have already moved out.
                SELECT RANK() OVER (ORDER BY d.due DESC)        AS rank_no,
                       d.student_no,
                       d.student_name,
                       d.department,
                       COALESCE(r.hall_name, '(moved out)')     AS hall,
                       d.total_billed,
                       d.total_paid,
                       d.due
                  FROM v_student_dues d
                  LEFT JOIN v_current_residents r ON r.student_id = d.student_id
                 WHERE d.due > 0
                 ORDER BY d.due DESC
                 LIMIT 10
                SQL,
        ],
        'occupancy' => [
            'title' => 'Occupancy by hall and floor',
            'about' => 'Seat use per floor, with subtotals per hall and a grand total.',
            'sql' => <<<'SQL'
                -- Report 3: occupancy by hall and floor.
                -- WITH ROLLUP adds a subtotal row per hall and one grand-total row;
                -- GROUPING() returns 1 on those extra rows so we can label them.
                SELECT IF(GROUPING(h.name), 'All halls', h.name)                             AS hall,
                       IF(GROUPING(r.floor), 'All floors', CONCAT('Floor ', r.floor))        AS floor,
                       COUNT(*)                                                              AS seats,
                       SUM(s.status = 'occupied')                                            AS occupied,
                       SUM(s.status = 'vacant')                                              AS vacant,
                       SUM(s.status = 'maintenance')                                         AS maintenance,
                       ROUND(100 * SUM(s.status = 'occupied') / COUNT(*), 1)                 AS occupancy_pct
                  FROM seats s
                  JOIN rooms r ON r.id = s.room_id
                  JOIN halls h ON h.id = r.hall_id
                 GROUP BY h.name, r.floor WITH ROLLUP
                SQL,
        ],
        'meals' => [
            'title' => 'Meal tokens — last 30 days',
            'about' => 'Tokens booked vs meals actually collected. Not collected = cooked but wasted.',
            'sql' => <<<'SQL'
                -- Report 4: meal tokens per day for the last 30 days (yesterday backwards).
                -- Built on the view v_meal_headcount; waste_pct = share of booked meals never collected.
                SELECT DATE_FORMAT(meal_date, '%a %d %b')                          AS day,
                       SUM(booked)                                                 AS booked,
                       SUM(served)                                                 AS served,
                       SUM(not_collected)                                          AS not_collected,
                       ROUND(100 * SUM(not_collected) / NULLIF(SUM(booked), 0), 1) AS waste_pct
                  FROM v_meal_headcount
                 WHERE meal_date BETWEEN CURDATE() - INTERVAL 30 DAY AND CURDATE() - INTERVAL 1 DAY
                 GROUP BY meal_date
                 ORDER BY meal_date DESC
                SQL,
        ],
        'complaints' => [
            'title' => 'Complaints by category',
            'about' => 'How many complaints of each kind, and how fast they get fixed.',
            'sql' => <<<'SQL'
                -- Report 5: complaints per category.
                -- AVG() skips NULLs, so unresolved complaints (resolved_at IS NULL)
                -- do not distort the average resolution time.
                SELECT category,
                       COUNT(*)                                                    AS total,
                       SUM(status = 'open')                                        AS open,
                       SUM(status = 'in_progress')                                 AS in_progress,
                       SUM(status = 'resolved')                                    AS resolved,
                       ROUND(AVG(TIMESTAMPDIFF(HOUR, created_at, resolved_at)), 1) AS avg_hours_to_fix
                  FROM complaints
                 GROUP BY category
                 ORDER BY total DESC
                SQL,
        ],
        'departments' => [
            'title' => 'Residents by department',
            'about' => 'Who lives in the halls, by department, with each department’s share.',
            'sql' => <<<'SQL'
                -- Report 6: current residents per department.
                -- LEFT JOINs keep departments with no residents (count 0).
                -- SUM(COUNT(...)) OVER () is a window over the grouped rows: the total
                -- of all departments, used to compute each department's share.
                SELECT d.code                                                                       AS dept,
                       d.name                                                                       AS department,
                       COUNT(r.student_id)                                                          AS residents,
                       ROUND(100 * COUNT(r.student_id) / NULLIF(SUM(COUNT(r.student_id)) OVER (), 0), 1) AS share_pct
                  FROM departments d
                  LEFT JOIN students st ON st.department_id = d.id
                  LEFT JOIN v_current_residents r ON r.student_id = st.id
                 GROUP BY d.id, d.code, d.name
                 ORDER BY residents DESC, d.code
                SQL,
        ],
    ];

    public function __invoke(): View
    {
        $reports = collect(self::REPORTS)->map(fn (array $r) => $r + ['rows' => DB::select($r['sql'])]);

        return view('admin.reports', compact('reports'));
    }
}
