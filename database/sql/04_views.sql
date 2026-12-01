-- =====================================================================
-- 04_views.sql — read-only views used by dashboards and reports
-- ---------------------------------------------------------------------
-- Views hold the derived numbers (balance, dues, occupancy, headcount)
-- so they are computed from base tables on every read and never go stale.
-- CREATE OR REPLACE makes the file safe to run again.
-- =====================================================================


-- ---------------------------------------------------------------------
-- v_current_residents — who lives where right now.
-- One row per active allocation: student -> seat -> room -> hall.
-- ---------------------------------------------------------------------
CREATE OR REPLACE VIEW v_current_residents AS
SELECT st.id          AS student_id,
       st.student_no,
       u.name         AS student_name,
       d.code         AS department,
       h.id           AS hall_id,
       h.name         AS hall_name,
       r.room_no,
       r.floor,
       s.id           AS seat_id,
       s.label        AS seat_label,
       a.start_date
  FROM allocations a
  JOIN students    st ON st.id = a.student_id
  JOIN users       u  ON u.id  = st.user_id
  JOIN departments d  ON d.id  = st.department_id
  JOIN seats       s  ON s.id  = a.seat_id
  JOIN rooms       r  ON r.id  = s.room_id
  JOIN halls       h  ON h.id  = r.hall_id
 WHERE a.end_date IS NULL;                     -- active allocations only


-- ---------------------------------------------------------------------
-- v_student_ledger — every ledger entry with a RUNNING BALANCE.
-- Window function: SUM over all earlier entries of the same student,
-- in date order (id breaks ties between entries at the same time).
-- ---------------------------------------------------------------------
CREATE OR REPLACE VIEW v_student_ledger AS
SELECT l.id,
       l.student_id,
       l.entry_date,
       l.description,
       l.debit,
       l.credit,
       l.ref_type,
       l.ref_id,
       SUM(l.debit - l.credit) OVER (
           PARTITION BY l.student_id                      -- restart for each student
           ORDER BY l.entry_date, l.id                    -- oldest first
           ROWS BETWEEN UNBOUNDED PRECEDING AND CURRENT ROW
       ) AS balance
  FROM ledger_entries l;


-- ---------------------------------------------------------------------
-- v_student_dues — total billed, total paid and current due per student.
-- LEFT JOIN keeps students who have no ledger entries yet (due = 0).
-- ---------------------------------------------------------------------
CREATE OR REPLACE VIEW v_student_dues AS
SELECT st.id                               AS student_id,
       st.student_no,
       u.name                              AS student_name,
       d.code                              AS department,
       COALESCE(SUM(l.debit), 0)           AS total_billed,
       COALESCE(SUM(l.credit), 0)          AS total_paid,
       COALESCE(SUM(l.debit - l.credit), 0) AS due
  FROM students st
  JOIN users       u ON u.id = st.user_id
  JOIN departments d ON d.id = st.department_id
  LEFT JOIN ledger_entries l ON l.student_id = st.id
 GROUP BY st.id, st.student_no, u.name, d.code;


-- ---------------------------------------------------------------------
-- v_bill_status — is each bill paid, partly paid or unpaid?
-- Payments are not tied to a specific bill; they pay the OLDEST bills
-- first (FIFO). So a bill is paid when the student's total payments
-- cover every bill up to and including this one:
--   cumulative_billed <= total_paid               -> 'paid'
--   cumulative_billed - total < total_paid        -> 'partial'
--   otherwise                                     -> 'unpaid'
-- ---------------------------------------------------------------------
CREATE OR REPLACE VIEW v_bill_status AS
SELECT x.*,
       CASE
           WHEN x.cumulative_billed <= x.total_paid            THEN 'paid'
           WHEN x.cumulative_billed - x.total < x.total_paid   THEN 'partial'
           ELSE 'unpaid'
       END AS status
  FROM (
        SELECT b.id,
               b.student_id,
               b.bill_month,
               b.seat_rent,
               b.meal_charge,
               b.total,
               -- running total of this student's bills, oldest month first
               SUM(b.total) OVER (PARTITION BY b.student_id ORDER BY b.bill_month) AS cumulative_billed,
               COALESCE(p.total_paid, 0) AS total_paid
          FROM monthly_bills b
          LEFT JOIN (SELECT student_id, SUM(amount) AS total_paid   -- all payments per student
                       FROM payments
                      GROUP BY student_id) p
                 ON p.student_id = b.student_id
       ) AS x;


-- ---------------------------------------------------------------------
-- v_hall_occupancy — seat counts and occupancy % per hall.
-- SUM(condition) counts rows where the condition is true (true = 1).
-- NULLIF avoids division by zero for a hall with no seats yet.
-- ---------------------------------------------------------------------
CREATE OR REPLACE VIEW v_hall_occupancy AS
SELECT h.id                                           AS hall_id,
       h.name                                         AS hall_name,
       h.gender,
       COUNT(s.id)                                    AS total_seats,
       COALESCE(SUM(s.status = 'occupied'), 0)        AS occupied,
       COALESCE(SUM(s.status = 'vacant'), 0)          AS vacant,
       COALESCE(SUM(s.status = 'maintenance'), 0)     AS maintenance,
       ROUND(100 * COALESCE(SUM(s.status = 'occupied'), 0)
                 / NULLIF(COUNT(s.id), 0), 1)         AS occupancy_pct
  FROM halls h
  LEFT JOIN rooms r ON r.hall_id = h.id
  LEFT JOIN seats s ON s.room_id = r.id
 GROUP BY h.id, h.name, h.gender;


-- ---------------------------------------------------------------------
-- v_meal_headcount — how many tokens were booked and served per meal.
-- The kitchen cooks for `booked`; `not_collected` shows food waste.
-- ---------------------------------------------------------------------
CREATE OR REPLACE VIEW v_meal_headcount AS
SELECT m.id                                     AS meal_id,
       m.hall_id,
       h.name                                   AS hall_name,
       m.meal_date,
       m.meal_type,
       m.menu,
       m.price,
       COUNT(t.id)                              AS booked,
       COALESCE(SUM(t.status = 'used'), 0)      AS served,
       COUNT(t.id) - COALESCE(SUM(t.status = 'used'), 0) AS not_collected
  FROM meals m
  JOIN halls h ON h.id = m.hall_id
  LEFT JOIN meal_tokens t ON t.meal_id = m.id
 GROUP BY m.id, m.hall_id, h.name, m.meal_date, m.meal_type, m.menu, m.price;
