-- =====================================================================
-- 03_triggers.sql — business rules enforced inside the database
-- ---------------------------------------------------------------------
-- Rules live here (not only in PHP) so they hold no matter who writes
-- to the database: the web app, a seeder, or someone in HeidiSQL.
-- A rule violation uses SIGNAL SQLSTATE '45000' (user-defined error);
-- Laravel receives it as a QueryException and shows MESSAGE_TEXT.
--
-- Naming: trg_<table>_<b|a><i|u|d>  (Before/After + Insert/Update/Delete)
--
-- Session variable @seeding: the demo seeder sets it to 1 so it can load
-- historical meal tokens whose booking cutoff has already passed.
-- The web app never sets it.
-- =====================================================================


-- ---------------------------------------------------------------------
-- trg_alloc_bi — BEFORE INSERT on allocations
-- Rejects an allocation when:
--   1. the seat is not vacant (occupied or under maintenance), or
--   2. the student's gender does not match the hall's gender.
-- Ended (historical) rows, which have an end_date, skip rule 1.
-- Two simultaneous allocations of the same seat are also stopped by the
-- UNIQUE(active_seat_id) index on the table.
-- ---------------------------------------------------------------------
DROP TRIGGER IF EXISTS trg_alloc_bi;

DELIMITER //
CREATE TRIGGER trg_alloc_bi
BEFORE INSERT ON allocations
FOR EACH ROW
BEGIN
    DECLARE v_seat_status    VARCHAR(20);
    DECLARE v_hall_gender    VARCHAR(10);
    DECLARE v_student_gender VARCHAR(10);

    -- seat -> room -> hall: current seat status and hall gender
    SELECT s.status, h.gender
      INTO v_seat_status, v_hall_gender
      FROM seats s
      JOIN rooms r ON r.id = s.room_id
      JOIN halls h ON h.id = r.hall_id
     WHERE s.id = NEW.seat_id;

    SELECT gender INTO v_student_gender
      FROM students
     WHERE id = NEW.student_id;

    -- rule 1: only a vacant seat can get a new active allocation
    IF NEW.end_date IS NULL AND v_seat_status <> 'vacant' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'This seat is not vacant.';
    END IF;

    -- rule 2: male halls take male students, female halls female students
    IF v_student_gender <> v_hall_gender THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Student gender does not match the hall.';
    END IF;
END//
DELIMITER ;


-- ---------------------------------------------------------------------
-- trg_alloc_ai — AFTER INSERT on allocations
-- A new active allocation marks the seat as occupied, so seats.status
-- always matches the allocations table.
-- ---------------------------------------------------------------------
DROP TRIGGER IF EXISTS trg_alloc_ai;

DELIMITER //
CREATE TRIGGER trg_alloc_ai
AFTER INSERT ON allocations
FOR EACH ROW
BEGIN
    IF NEW.end_date IS NULL THEN
        UPDATE seats SET status = 'occupied' WHERE id = NEW.seat_id;
    END IF;
END//
DELIMITER ;


-- ---------------------------------------------------------------------
-- trg_alloc_au — AFTER UPDATE on allocations
-- When a student moves out (end_date goes from NULL to a date), the
-- seat becomes vacant again.
-- ---------------------------------------------------------------------
DROP TRIGGER IF EXISTS trg_alloc_au;

DELIMITER //
CREATE TRIGGER trg_alloc_au
AFTER UPDATE ON allocations
FOR EACH ROW
BEGIN
    IF OLD.end_date IS NULL AND NEW.end_date IS NOT NULL THEN
        UPDATE seats SET status = 'vacant' WHERE id = OLD.seat_id;
    END IF;
END//
DELIMITER ;


-- ---------------------------------------------------------------------
-- trg_bill_ai — AFTER INSERT on monthly_bills
-- Every bill becomes a DEBIT in the student's ledger.
-- entry_date = end of the billed month (or now, if that is earlier),
-- so the running balance is in real time order.
-- ---------------------------------------------------------------------
DROP TRIGGER IF EXISTS trg_bill_ai;

DELIMITER //
CREATE TRIGGER trg_bill_ai
AFTER INSERT ON monthly_bills
FOR EACH ROW
BEGIN
    INSERT INTO ledger_entries (student_id, entry_date, description, debit, ref_type, ref_id)
    VALUES (
        NEW.student_id,
        LEAST(NOW(), TIMESTAMP(LAST_DAY(NEW.bill_month), '23:59:59')),
        CONCAT('Hall bill for ', DATE_FORMAT(NEW.bill_month, '%M %Y')),
        NEW.seat_rent + NEW.meal_charge,   -- same as the generated column `total`
        'bill',
        NEW.id
    );
END//
DELIMITER ;


-- ---------------------------------------------------------------------
-- trg_payment_ai — AFTER INSERT on payments
-- Every payment becomes a CREDIT in the student's ledger.
-- Runs in the same transaction as the payment insert: if either fails,
-- neither is saved.
-- ---------------------------------------------------------------------
DROP TRIGGER IF EXISTS trg_payment_ai;

DELIMITER //
CREATE TRIGGER trg_payment_ai
AFTER INSERT ON payments
FOR EACH ROW
BEGIN
    INSERT INTO ledger_entries (student_id, entry_date, description, credit, ref_type, ref_id)
    VALUES (
        NEW.student_id,
        NEW.paid_at,
        -- e.g. 'Payment (bkash 8N7A6X5Q)' or 'Payment (cash)'
        CONCAT('Payment (', NEW.method, IFNULL(CONCAT(' ', NEW.trx_ref), ''), ')'),
        NEW.amount,
        'payment',
        NEW.id
    );
END//
DELIMITER ;


-- ---------------------------------------------------------------------
-- trg_token_bi — BEFORE INSERT on meal_tokens  (the "dues trigger")
-- Generates the token code and blocks a booking when:
--   1. the meal's booking cutoff has passed,
--   2. the student has no active seat in that meal's hall, or
--   3. the student owes more than Tk 3000.
-- Rules are skipped only while @seeding = 1 (historical demo data).
-- ---------------------------------------------------------------------
DROP TRIGGER IF EXISTS trg_token_bi;

DELIMITER //
CREATE TRIGGER trg_token_bi
BEFORE INSERT ON meal_tokens
FOR EACH ROW
BEGIN
    DECLARE v_cutoff  DATETIME;
    DECLARE v_hall_id BIGINT UNSIGNED;

    -- 12 random hex characters, e.g. '3F9A1C0B7E21' (UNIQUE index catches a clash)
    IF NEW.token_code = '' THEN
        SET NEW.token_code = HEX(RANDOM_BYTES(6));
    END IF;

    IF IFNULL(@seeding, 0) = 0 THEN

        SELECT cutoff_at, hall_id
          INTO v_cutoff, v_hall_id
          FROM meals
         WHERE id = NEW.meal_id;

        -- rule 1: booking window closed
        IF NOW() > v_cutoff THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Booking closed: the cutoff time for this meal has passed.';
        END IF;

        -- rule 2: must currently live in the hall that serves the meal
        IF NOT EXISTS (SELECT 1
                         FROM allocations a
                         JOIN seats s ON s.id = a.seat_id
                         JOIN rooms r ON r.id = s.room_id
                        WHERE a.student_id = NEW.student_id
                          AND a.end_date IS NULL
                          AND r.hall_id = v_hall_id) THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'You can only book meals in the hall where you have a seat.';
        END IF;

        -- rule 3: too much unpaid due
        IF fn_student_balance(NEW.student_id) > 3000 THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Meal booking blocked: your dues exceed Tk 3000. Please pay first.';
        END IF;

    END IF;
END//
DELIMITER ;


-- ---------------------------------------------------------------------
-- trg_guest_bi — BEFORE INSERT on guest_entries
-- A student may have at most 2 guests inside at the same time
-- (guests with check_out IS NULL).
-- ---------------------------------------------------------------------
DROP TRIGGER IF EXISTS trg_guest_bi;

DELIMITER //
CREATE TRIGGER trg_guest_bi
BEFORE INSERT ON guest_entries
FOR EACH ROW
BEGIN
    IF NEW.check_out IS NULL
       AND (SELECT COUNT(*)
              FROM guest_entries
             WHERE student_id = NEW.student_id
               AND check_out IS NULL) >= 2 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'A student may host at most 2 guests at a time.';
    END IF;
END//
DELIMITER ;
