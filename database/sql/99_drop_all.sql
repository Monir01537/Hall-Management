-- =====================================================================
-- 99_drop_all.sql — removes everything 01–04 created (migration rollback)
-- ---------------------------------------------------------------------
-- Order matters: views and routines first, then tables from the most
-- dependent (children) to the least (parents), so no foreign key blocks
-- a drop. Triggers are dropped automatically with their tables.
-- =====================================================================

-- views
DROP VIEW IF EXISTS v_meal_headcount;
DROP VIEW IF EXISTS v_hall_occupancy;
DROP VIEW IF EXISTS v_bill_status;
DROP VIEW IF EXISTS v_student_dues;
DROP VIEW IF EXISTS v_student_ledger;
DROP VIEW IF EXISTS v_current_residents;

-- routines
DROP PROCEDURE IF EXISTS sp_generate_monthly_bills;
DROP FUNCTION  IF EXISTS fn_student_balance;

-- child tables (reference students / meals / seats / users)
DROP TABLE IF EXISTS guest_entries;
DROP TABLE IF EXISTS complaints;
DROP TABLE IF EXISTS ledger_entries;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS monthly_bills;
DROP TABLE IF EXISTS meal_tokens;
DROP TABLE IF EXISTS meals;
DROP TABLE IF EXISTS allocations;
DROP TABLE IF EXISTS seat_applications;

-- parent tables
DROP TABLE IF EXISTS seats;
DROP TABLE IF EXISTS rooms;
DROP TABLE IF EXISTS halls;
DROP TABLE IF EXISTS students;
DROP TABLE IF EXISTS departments;
