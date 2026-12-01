<?php

namespace App\Http\Controllers;

use Illuminate\Database\QueryException;

abstract class Controller
{
    /** Duplicate-key errors from our UNIQUE rules, in words a user understands. */
    private const UNIQUE_MESSAGES = [
        'uq_alloc_active_seat' => 'This seat was just taken by someone else.',
        'uq_alloc_active_student' => 'This student already has a seat.',
        'uq_app_pending_student' => 'There is already a pending application for this student.',
        'uq_rooms_hall_room' => 'This hall already has a room with that number.',
        'uq_meals_slot' => 'That meal is already published for this day.',
        'uq_tokens_student_meal' => 'You already have a token for this meal.',
        'uq_payments_trx' => 'A payment with this transaction reference is already recorded.',
    ];

    /** Foreign-key RESTRICT errors (MySQL 1451): a row other rows still point to. */
    private const FK_MESSAGES = [
        'fk_tokens_meal' => 'Students have already booked this meal, so it cannot be deleted.',
    ];

    /**
     * Turns a database rule violation into a message for the user.
     * Unexpected database errors are re-thrown, never hidden.
     */
    protected function dbMessage(QueryException $e): string
    {
        // SIGNAL SQLSTATE '45000' from a trigger: show the trigger's MESSAGE_TEXT
        if (($e->errorInfo[0] ?? null) === '45000') {
            return $e->errorInfo[2];
        }

        // MySQL 1062 = duplicate key on a UNIQUE constraint; 1451 = delete blocked by a foreign key
        $map = match ($e->errorInfo[1] ?? null) {
            1062 => self::UNIQUE_MESSAGES,
            1451 => self::FK_MESSAGES,
            default => [],
        };
        foreach ($map as $constraint => $message) {
            if (str_contains($e->getMessage(), $constraint)) {
                return $message;
            }
        }

        throw $e;
    }
}
