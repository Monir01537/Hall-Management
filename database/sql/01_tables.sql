-- =====================================================================
-- 01_tables.sql — Residential Hall Management: core tables
-- ---------------------------------------------------------------------
-- Every domain table lives here, normalized to 3NF.
-- `users` (login accounts) is created by Laravel's own migration and
-- gets a `role` column there; everything else is plain MySQL 8 DDL.
--
-- Conventions
--   * InnoDB everywhere (needed for FKs + transactions).
--   * Money is DECIMAL(10,2), never FLOAT (no rounding errors).
--   * created_at / updated_at have DB defaults so rows inserted by
--     triggers or procedures get timestamps too, not only Eloquent rows.
--   * Derived values (balance, dues, bill paid-or-not) are NOT stored;
--     views in 04_views.sql compute them, avoiding update anomalies.
-- =====================================================================


-- ---------------------------------------------------------------------
-- departments: academic departments a student belongs to.
-- Kept in its own table so the department name is stored once (3NF),
-- not repeated on every student row.
-- ---------------------------------------------------------------------
CREATE TABLE departments (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code        VARCHAR(10)  NOT NULL,              -- short code, e.g. 'CSE'
    name        VARCHAR(100) NOT NULL,              -- full name
    created_at  TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_departments_code UNIQUE (code)    -- no duplicate codes
) ENGINE=InnoDB;


-- ---------------------------------------------------------------------
-- students: academic profile of a user whose role = 'student'.
-- 1:1 with users — enforced by UNIQUE(user_id).
-- ---------------------------------------------------------------------
CREATE TABLE students (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id         BIGINT UNSIGNED NOT NULL,        -- login account
    department_id   BIGINT UNSIGNED NOT NULL,
    student_no      VARCHAR(20)  NOT NULL,           -- university ID, e.g. '2022-1-60-001'
    session         VARCHAR(9)   NOT NULL,           -- academic session, e.g. '2022-23'
    gender          ENUM('male','female') NOT NULL,  -- must match hall gender (checked by trigger)
    phone           VARCHAR(20)  NOT NULL,
    guardian_name   VARCHAR(100) NOT NULL,
    guardian_phone  VARCHAR(20)  NOT NULL,
    address         VARCHAR(255) NULL,
    created_at      TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_students_user       UNIQUE (user_id),     -- one profile per account (1:1)
    CONSTRAINT uq_students_student_no UNIQUE (student_no),  -- university ID is unique
    -- deleting a user account removes the profile with it
    CONSTRAINT fk_students_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    -- a department with students cannot be deleted (default RESTRICT)
    CONSTRAINT fk_students_department FOREIGN KEY (department_id) REFERENCES departments (id)
) ENGINE=InnoDB;


-- ---------------------------------------------------------------------
-- halls: residential halls. seat_rent is the monthly rent per seat.
-- ---------------------------------------------------------------------
CREATE TABLE halls (
    id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(100) NOT NULL,
    gender        ENUM('male','female') NOT NULL,     -- which students may live here
    seat_rent     DECIMAL(10,2) NOT NULL,             -- monthly rent per seat (BDT)
    provost_name  VARCHAR(100) NULL,
    created_at    TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_halls_name UNIQUE (name),
    CONSTRAINT ck_halls_rent CHECK (seat_rent > 0)    -- rent can never be zero or negative
) ENGINE=InnoDB;


-- ---------------------------------------------------------------------
-- rooms: rooms inside a hall. Room numbers repeat across halls
-- (every hall has a room 101), so uniqueness is per hall.
-- ---------------------------------------------------------------------
CREATE TABLE rooms (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    hall_id     BIGINT UNSIGNED  NOT NULL,
    room_no     VARCHAR(10)      NOT NULL,            -- e.g. '101'
    floor       TINYINT UNSIGNED NOT NULL,            -- 0 = ground floor
    capacity    TINYINT UNSIGNED NOT NULL,            -- max seats in the room
    created_at  TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_rooms_hall_room UNIQUE (hall_id, room_no),     -- composite key
    CONSTRAINT ck_rooms_capacity  CHECK (capacity BETWEEN 1 AND 8),
    CONSTRAINT fk_rooms_hall FOREIGN KEY (hall_id) REFERENCES halls (id)
) ENGINE=InnoDB;


-- ---------------------------------------------------------------------
-- seats: individual beds in a room (A, B, C ...).
-- status is kept in sync by triggers on `allocations`
-- (see trg_alloc_ai / trg_alloc_au in 03_triggers.sql).
-- ---------------------------------------------------------------------
CREATE TABLE seats (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    room_id     BIGINT UNSIGNED NOT NULL,
    label       VARCHAR(5) NOT NULL,                                  -- 'A', 'B', ...
    status      ENUM('vacant','occupied','maintenance') NOT NULL DEFAULT 'vacant',
    created_at  TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_seats_room_label UNIQUE (room_id, label),
    CONSTRAINT fk_seats_room FOREIGN KEY (room_id) REFERENCES rooms (id),
    INDEX ix_seats_status (status)                    -- fast "find vacant seats"
) ENGINE=InnoDB;


-- ---------------------------------------------------------------------
-- seat_applications: a student asks for a seat in a hall;
-- the hall office approves or rejects it.
-- A student may have only ONE pending application at a time — same
-- generated-column trick as `allocations` (see the comment there).
-- ---------------------------------------------------------------------
CREATE TABLE seat_applications (
    id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id   BIGINT UNSIGNED NOT NULL,
    hall_id      BIGINT UNSIGNED NOT NULL,
    reason       TEXT NULL,                                           -- why the student needs a seat
    status       ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    reviewed_by  BIGINT UNSIGNED NULL,                                -- admin user who decided
    remarks      VARCHAR(255) NULL,                                   -- admin's note
    reviewed_at  DATETIME NULL,
    -- non-NULL only while pending, so UNIQUE allows one pending row per student
    pending_student_id BIGINT UNSIGNED AS (IF(status = 'pending', student_id, NULL)) STORED,
    created_at   TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_app_pending_student UNIQUE (pending_student_id),
    -- RESTRICT (not CASCADE): MySQL forbids CASCADE on the base column of a
    -- stored generated column; an application is history worth keeping anyway
    CONSTRAINT fk_app_student  FOREIGN KEY (student_id)  REFERENCES students (id),
    CONSTRAINT fk_app_hall     FOREIGN KEY (hall_id)     REFERENCES halls (id),
    -- if the admin account is deleted, keep the application but forget who reviewed it
    CONSTRAINT fk_app_reviewer FOREIGN KEY (reviewed_by) REFERENCES users (id) ON DELETE SET NULL,
    INDEX ix_app_status (status, created_at)          -- admin queue: pending, oldest first
) ENGINE=InnoDB;


-- ---------------------------------------------------------------------
-- allocations: which student holds which seat, and for how long.
-- History is kept: moving out sets end_date instead of deleting the row.
--
-- Rule: a seat has at most ONE active (end_date IS NULL) allocation,
-- and a student has at most ONE active allocation.
-- MySQL has no partial/filtered unique index, so we use the
-- generated-column trick: the column holds seat_id only while the row
-- is active, otherwise NULL. UNIQUE ignores NULLs, so old rows never
-- clash but two active rows for the same seat are rejected.
-- ---------------------------------------------------------------------
CREATE TABLE allocations (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id  BIGINT UNSIGNED NOT NULL,
    seat_id     BIGINT UNSIGNED NOT NULL,
    start_date  DATE NOT NULL,
    end_date    DATE NULL,                                            -- NULL = still living there
    -- generated columns: non-NULL only for the active row
    active_seat_id    BIGINT UNSIGNED AS (IF(end_date IS NULL, seat_id, NULL))    STORED,
    active_student_id BIGINT UNSIGNED AS (IF(end_date IS NULL, student_id, NULL)) STORED,
    created_at  TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_alloc_active_seat    UNIQUE (active_seat_id),       -- one active student per seat
    CONSTRAINT uq_alloc_active_student UNIQUE (active_student_id),    -- one active seat per student
    CONSTRAINT ck_alloc_dates CHECK (end_date IS NULL OR end_date >= start_date),
    -- RESTRICT (default) on purpose: MySQL forbids CASCADE / SET NULL on
    -- base columns of stored generated columns, and history must survive anyway
    CONSTRAINT fk_alloc_student FOREIGN KEY (student_id) REFERENCES students (id),
    CONSTRAINT fk_alloc_seat    FOREIGN KEY (seat_id)    REFERENCES seats (id)
) ENGINE=InnoDB;


-- ---------------------------------------------------------------------
-- meals: the menu the hall serves, one row per hall + date + meal type.
-- cutoff_at = last moment a student may book or cancel a token.
-- ---------------------------------------------------------------------
CREATE TABLE meals (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    hall_id     BIGINT UNSIGNED NOT NULL,
    meal_date   DATE NOT NULL,
    meal_type   ENUM('breakfast','lunch','dinner') NOT NULL,
    menu        VARCHAR(255) NOT NULL,                                -- e.g. 'Rice, chicken curry, dal'
    price       DECIMAL(8,2) NOT NULL,                                -- price per token (BDT)
    cutoff_at   DATETIME NOT NULL,
    created_at  TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_meals_slot   UNIQUE (hall_id, meal_date, meal_type),  -- one lunch per hall per day
    CONSTRAINT ck_meals_price  CHECK (price > 0),
    CONSTRAINT fk_meals_hall FOREIGN KEY (hall_id) REFERENCES halls (id)
) ENGINE=InnoDB;


-- ---------------------------------------------------------------------
-- meal_tokens: a student's booking for one meal. Replaces paper coupons.
-- token_code is shown at the dining counter; the trigger trg_token_bi
-- generates it and enforces the booking rules (cutoff, hall, dues).
-- Cancelling a token (before cutoff) deletes the row.
-- ---------------------------------------------------------------------
CREATE TABLE meal_tokens (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id  BIGINT UNSIGNED NOT NULL,
    meal_id     BIGINT UNSIGNED NOT NULL,
    token_code  CHAR(12) NOT NULL DEFAULT '',                         -- e.g. '3F9A1C0B7E21'; '' is replaced by trg_token_bi
    status      ENUM('booked','used') NOT NULL DEFAULT 'booked',      -- 'used' = served at counter
    used_at     DATETIME NULL,
    created_at  TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_tokens_student_meal UNIQUE (student_id, meal_id),   -- one token per meal per student
    CONSTRAINT uq_tokens_code         UNIQUE (token_code),
    CONSTRAINT ck_tokens_used CHECK ((status = 'used') = (used_at IS NOT NULL)),  -- used <=> has time
    CONSTRAINT fk_tokens_student FOREIGN KEY (student_id) REFERENCES students (id),
    CONSTRAINT fk_tokens_meal    FOREIGN KEY (meal_id)    REFERENCES meals (id),
    INDEX ix_tokens_meal_status (meal_id, status)     -- kitchen headcount per meal
) ENGINE=InnoDB;


-- ---------------------------------------------------------------------
-- monthly_bills: one bill per student per month, created only by the
-- stored procedure sp_generate_monthly_bills (02_routines.sql).
-- total is a GENERATED column, so it can never disagree with its parts.
-- Whether a bill is paid is derived in v_bill_status, not stored.
-- ---------------------------------------------------------------------
CREATE TABLE monthly_bills (
    id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id   BIGINT UNSIGNED NOT NULL,
    bill_month   DATE NOT NULL,                                       -- always the 1st of the month
    seat_rent    DECIMAL(10,2) NOT NULL,                              -- prorated by days stayed
    meal_charge  DECIMAL(10,2) NOT NULL DEFAULT 0,                    -- sum of token prices
    total        DECIMAL(10,2) AS (seat_rent + meal_charge) STORED,
    created_at   TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_bills_student_month UNIQUE (student_id, bill_month),  -- never bill twice
    CONSTRAINT ck_bills_first_day CHECK (DAY(bill_month) = 1),
    CONSTRAINT ck_bills_amounts   CHECK (seat_rent >= 0 AND meal_charge >= 0),
    CONSTRAINT fk_bills_student FOREIGN KEY (student_id) REFERENCES students (id)
) ENGINE=InnoDB;


-- ---------------------------------------------------------------------
-- payments: money received from a student (recorded by the hall office).
-- trx_ref is the mobile-banking / bank reference; UNIQUE stops the
-- same transaction being recorded twice. NULL for cash (NULLs allowed).
-- ---------------------------------------------------------------------
CREATE TABLE payments (
    id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id   BIGINT UNSIGNED NOT NULL,
    amount       DECIMAL(10,2) NOT NULL,
    method       ENUM('cash','bkash','nagad','bank') NOT NULL,
    trx_ref      VARCHAR(50) NULL,
    paid_at      DATETIME NOT NULL,
    received_by  BIGINT UNSIGNED NULL,                                -- admin who recorded it
    created_at   TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_payments_trx    UNIQUE (trx_ref),
    CONSTRAINT ck_payments_amount CHECK (amount > 0),
    CONSTRAINT fk_payments_student  FOREIGN KEY (student_id)  REFERENCES students (id),
    CONSTRAINT fk_payments_receiver FOREIGN KEY (received_by) REFERENCES users (id) ON DELETE SET NULL,
    INDEX ix_payments_paid_at (paid_at)               -- monthly collection report
) ENGINE=InnoDB;


-- ---------------------------------------------------------------------
-- ledger_entries: double-entry style account of each student.
--   debit  = money the student owes (a bill)
--   credit = money the student paid  (a payment)
-- Written ONLY by triggers trg_bill_ai and trg_payment_ai, so the ledger
-- always matches bills and payments. Balance = SUM(debit - credit).
-- ref_type + ref_id point back to the bill or payment row.
-- ---------------------------------------------------------------------
CREATE TABLE ledger_entries (
    id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id   BIGINT UNSIGNED NOT NULL,
    entry_date   DATETIME NOT NULL,
    description  VARCHAR(255) NOT NULL,
    debit        DECIMAL(10,2) NOT NULL DEFAULT 0,
    credit       DECIMAL(10,2) NOT NULL DEFAULT 0,
    ref_type     ENUM('bill','payment') NOT NULL,
    ref_id       BIGINT UNSIGNED NOT NULL,
    created_at   TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    -- every entry is exactly one side: a debit or a credit, never both / neither
    CONSTRAINT ck_ledger_one_side CHECK ((debit > 0 AND credit = 0) OR (credit > 0 AND debit = 0)),
    CONSTRAINT uq_ledger_ref UNIQUE (ref_type, ref_id),                -- one entry per bill/payment
    CONSTRAINT fk_ledger_student FOREIGN KEY (student_id) REFERENCES students (id),
    INDEX ix_ledger_student_date (student_id, entry_date)            -- running-balance window scan
) ENGINE=InnoDB;


-- ---------------------------------------------------------------------
-- complaints: maintenance / service issues raised by students.
-- CHECK keeps status and resolved_at consistent with each other.
-- ---------------------------------------------------------------------
CREATE TABLE complaints (
    id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id   BIGINT UNSIGNED NOT NULL,
    category     ENUM('electricity','water','internet','furniture','cleanliness','other') NOT NULL,
    details      TEXT NOT NULL,
    priority     ENUM('low','medium','high') NOT NULL DEFAULT 'medium',
    status       ENUM('open','in_progress','resolved') NOT NULL DEFAULT 'open',
    admin_note   VARCHAR(255) NULL,
    resolved_at  DATETIME NULL,
    created_at   TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    -- resolved  <=> resolved_at is set
    CONSTRAINT ck_complaints_resolved CHECK ((status = 'resolved') = (resolved_at IS NOT NULL)),
    CONSTRAINT fk_complaints_student FOREIGN KEY (student_id) REFERENCES students (id) ON DELETE CASCADE,
    INDEX ix_complaints_status (status, created_at)   -- admin board: open first, oldest first
) ENGINE=InnoDB;


-- ---------------------------------------------------------------------
-- guest_entries: digital guest register. check_out NULL = guest still
-- inside. trg_guest_bi limits each student to 2 guests at a time.
-- ---------------------------------------------------------------------
CREATE TABLE guest_entries (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id  BIGINT UNSIGNED NOT NULL,                             -- host student
    guest_name  VARCHAR(100) NOT NULL,
    relation    VARCHAR(50)  NOT NULL,                                -- e.g. 'father', 'friend'
    phone       VARCHAR(20)  NOT NULL,
    nid         VARCHAR(20)  NULL,                                    -- national ID, optional
    check_in    DATETIME NOT NULL,
    check_out   DATETIME NULL,
    created_at  TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    -- >= not >: a guest may leave within the same second (e.g. a mistaken check-in)
    CONSTRAINT ck_guests_times CHECK (check_out IS NULL OR check_out >= check_in),
    CONSTRAINT fk_guests_student FOREIGN KEY (student_id) REFERENCES students (id) ON DELETE CASCADE,
    INDEX ix_guests_student_out (student_id, check_out)  -- "who is inside now" lookup
) ENGINE=InnoDB;
