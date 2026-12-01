<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Viva demo of concurrency control: two admins allocate the same seat at the same moment.
 * Two separate MySQL sessions play "admin A" and "admin B". Row locking (SELECT ... FOR UPDATE)
 * makes B wait, and trigger trg_alloc_bi rejects B once A has committed. Data is restored at the end.
 */
class DemoRace extends Command
{
    protected $signature = 'demo:race';

    protected $description = 'Two admins allocate the same seat at once: only one succeeds (row lock + trigger)';

    public function handle(): int
    {
        config(['database.connections.admin_b' => config('database.connections.mysql')]);   // a second session
        $a = DB::connection('mysql');
        $b = DB::connection('admin_b');

        // A vacant seat in a male hall, and two male students who have no seat
        $seat = $a->selectOne("
            SELECT s.id, s.label, r.room_no, h.name AS hall
              FROM seats s
              JOIN rooms r ON r.id = s.room_id
              JOIN halls h ON h.id = r.hall_id
             WHERE s.status = 'vacant' AND h.gender = 'male'
             ORDER BY s.id
             LIMIT 1
        ");
        $students = $a->select("
            SELECT st.id, u.name
              FROM students st
              JOIN users u ON u.id = st.user_id
             WHERE st.gender = 'male'
               AND st.id NOT IN (SELECT student_id FROM allocations WHERE end_date IS NULL)
             ORDER BY st.id
             LIMIT 2
        ");
        if (! $seat || count($students) < 2) {
            $this->error('Need a vacant male seat and two male students without a seat. Run: php artisan migrate:fresh --seed');

            return self::FAILURE;
        }
        [$s1, $s2] = $students;

        $this->info("Seat: {$seat->hall}, room {$seat->room_no}, seat {$seat->label}");
        $this->line("Admin A gives it to {$s1->name}. At the same moment admin B gives it to {$s2->name}.");
        $this->newLine();

        // Lock the seat row until the transaction ends
        $lockSql = 'SELECT id, status FROM seats WHERE id = ? FOR UPDATE';
        $allocSql = 'INSERT INTO allocations (student_id, seat_id, start_date) VALUES (?, ?, CURDATE())';

        // 1. A locks the seat row
        $a->beginTransaction();
        $a->select($lockSql, [$seat->id]);
        $this->line('1. Admin A: SELECT ... FOR UPDATE  -> seat row locked.');

        // 2. B asks for the same lock; wait at most 2 s instead of the default 50 s
        $b->statement('SET SESSION innodb_lock_wait_timeout = 2');
        $b->beginTransaction();
        try {
            $b->select($lockSql, [$seat->id]);
            $this->error('   Admin B got the lock too - locking did not work!');
        } catch (QueryException $e) {
            $this->line("2. Admin B: waits for the same row... gives up after 2 s (MySQL error {$e->errorInfo[1]}: lock wait timeout).");
        }
        $b->rollBack();

        // 3. A saves the allocation and commits; trg_alloc_ai marks the seat occupied
        $a->insert($allocSql, [$s1->id, $seat->id]);
        $a->commit();
        $status = $a->selectOne('SELECT status FROM seats WHERE id = ?', [$seat->id])->status;
        $this->line("3. Admin A: allocation committed -> seat status is now '{$status}' (set by trg_alloc_ai).");

        // 4. B tries again: gets the lock, but trg_alloc_bi rejects the insert
        $b->beginTransaction();
        try {
            $b->select($lockSql, [$seat->id]);
            $b->insert($allocSql, [$s2->id, $seat->id]);
            $b->commit();
            $this->error('   Admin B also allocated the seat - the rules failed!');
        } catch (QueryException $e) {
            $b->rollBack();
            $this->line('4. Admin B: tries again -> rejected by trg_alloc_bi: "'.($e->errorInfo[2] ?? $e->getMessage()).'"');
        }

        // 5. Put the demo data back: remove the demo allocation and free the seat, together
        $a->transaction(function () use ($a, $seat, $s1) {
            $a->delete('DELETE FROM allocations WHERE student_id = ? AND seat_id = ? AND end_date IS NULL', [$s1->id, $seat->id]);
            $a->update("UPDATE seats SET status = 'vacant' WHERE id = ?", [$seat->id]);
        });

        $this->newLine();
        $this->info('Result: exactly one allocation was saved. (The demo allocation has been removed again.)');

        return self::SUCCESS;
    }
}
