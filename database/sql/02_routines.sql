-- =====================================================================
-- 02_routines.sql — stored function + stored procedure
-- ---------------------------------------------------------------------
-- Loaded before 03_triggers.sql because trg_token_bi calls
-- fn_student_balance().
-- DELIMITER lines let this file run unchanged in HeidiSQL / mysql CLI;
-- the Laravel migration understands them too.
-- DROP ... IF EXISTS makes the file safe to run again.
-- =====================================================================


-- ---------------------------------------------------------------------
-- fn_student_balance(student_id)
-- Returns what the student currently owes:
--   positive = due, zero = clear, negative = advance paid.
-- It is computed from the ledger every time (never stored), so it can
-- never go out of date.
-- READS SQL DATA tells MySQL the function only reads tables; this is
-- required when binary logging is on.
-- ---------------------------------------------------------------------
DROP FUNCTION IF EXISTS fn_student_balance;

DELIMITER //
CREATE FUNCTION fn_student_balance(p_student_id BIGINT UNSIGNED)
RETURNS DECIMAL(10,2)
READS SQL DATA
BEGIN
    DECLARE v_balance DECIMAL(10,2);

    -- debit = billed, credit = paid; the difference is the balance
    SELECT COALESCE(SUM(debit - credit), 0)
      INTO v_balance
      FROM ledger_entries
     WHERE student_id = p_student_id;

    RETURN v_balance;
END//
DELIMITER ;


-- ---------------------------------------------------------------------
-- sp_generate_monthly_bills(hall_id, month, OUT created)
-- Creates one bill per resident for a finished month, in ONE transaction.
--
--   p_hall_id  hall to bill; NULL = every hall
--   p_month    any date inside the month to bill (normalized to the 1st)
--   p_created  OUT: number of bills created
--
-- seat_rent   = hall rent x (days the student held a seat that month
--               / days in month)   -> prorated for mid-month move-in/out
-- meal_charge = sum of token prices for that month's meals
--
-- Each inserted bill fires trg_bill_ai, which writes the ledger debit,
-- so bills and ledger commit or roll back together.
-- Running it twice is safe: NOT EXISTS skips students already billed.
--
-- shortcut: a student who moves to another hall mid-month is billed only
-- for the hall billed first; bill with p_hall_id = NULL to cover both.
--
-- Note for callers: START TRANSACTION commits any transaction that is
-- already open, so do not CALL this inside DB::transaction().
-- ---------------------------------------------------------------------
DROP PROCEDURE IF EXISTS sp_generate_monthly_bills;

DELIMITER //
CREATE PROCEDURE sp_generate_monthly_bills(
    IN  p_hall_id BIGINT UNSIGNED,
    IN  p_month   DATE,
    OUT p_created INT
)
BEGIN
    DECLARE v_start DATE;   -- first day of the month
    DECLARE v_end   DATE;   -- last day of the month
    DECLARE v_days  INT;    -- number of days in the month

    -- any SQL error: undo everything done so far, then re-raise the error
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    SET v_start = DATE_FORMAT(p_month, '%Y-%m-01');
    SET v_end   = LAST_DAY(v_start);
    SET v_days  = DAY(v_end);

    -- only finished months: billing mid-month would miss later meals
    IF v_end >= CURDATE() THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Only a month that has already ended can be billed.';
    END IF;

    START TRANSACTION;

    INSERT INTO monthly_bills (student_id, bill_month, seat_rent, meal_charge)
    SELECT st.student_id,
           v_start,
           st.rent,
           -- correlated subquery: this student's tokens for meals in the month
           COALESCE((SELECT SUM(m.price)
                       FROM meal_tokens t
                       JOIN meals m ON m.id = t.meal_id
                      WHERE t.student_id = st.student_id
                        AND m.meal_date BETWEEN v_start AND v_end), 0)
      FROM (
            -- derived table: prorated rent per student, summed over every
            -- allocation that overlaps the month (a student may change seat)
            SELECT a.student_id,
                   ROUND(SUM(h.seat_rent
                             * (DATEDIFF(LEAST(COALESCE(a.end_date, v_end), v_end),
                                         GREATEST(a.start_date, v_start)) + 1)
                             / v_days), 2) AS rent
              FROM allocations a
              JOIN seats s ON s.id = a.seat_id
              JOIN rooms r ON r.id = s.room_id
              JOIN halls h ON h.id = r.hall_id
             WHERE (p_hall_id IS NULL OR h.id = p_hall_id)
               AND a.start_date <= v_end                          -- moved in before month end
               AND (a.end_date IS NULL OR a.end_date >= v_start)  -- and not gone before month start
             GROUP BY a.student_id
           ) AS st
     -- idempotent: skip anyone who already has a bill for this month
     WHERE NOT EXISTS (SELECT 1
                         FROM monthly_bills b
                        WHERE b.student_id = st.student_id
                          AND b.bill_month = v_start);

    SET p_created = ROW_COUNT();   -- rows inserted by the statement above

    COMMIT;
END//
DELIMITER ;
