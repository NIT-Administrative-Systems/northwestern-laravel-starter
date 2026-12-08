<?php

declare(strict_types=1);

namespace App\Domains\Core\Listeners;

use Illuminate\Console\Events\ScheduledTaskStarting;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Northwestern\SysDev\Chassis\Database\DatabasePausedDetector;
use Spatie\Health\Commands\ScheduleCheckHeartbeatCommand;
use Throwable;

/**
 * Wakes a paused database before the scheduler starts a task, below production.
 *
 * Databases there scale to zero, and a task that connects while one is still
 * waking times out and doesn't run. Its own error isn't reported there, so
 * Sentry only learns that the scheduled command failed, and never why.
 *
 * Each task runs in its own process, so the scheduler wakes the database first.
 */
class WakeDatabaseBeforeScheduledTask
{
    /**
     * Wait this long between attempts. Aurora takes about 15 seconds to resume.
     *
     * @var list<int>
     */
    private const array BACKOFF_MILLISECONDS = [5_000, 10_000, 15_000, 30_000];

    public function handle(ScheduledTaskStarting $event): void
    {
        if (App::isProduction() || $this->isHeartbeat($event)) {
            return;
        }

        // A database that is down rather than waking is left to the task,
        // which fails and reports it, so the rest of the schedule runs.
        rescue(fn () => retry(
            self::BACKOFF_MILLISECONDS,
            $this->connect(...),
            when: fn (Throwable $e): bool => resolve(DatabasePausedDetector::class)->causedByPausedDatabase($e),
        ), report: false);
    }

    /**
     * Open the default connection, kept open for the scheduler's next tasks.
     */
    protected function connect(): void
    {
        DB::connection()->getPdo();
    }

    /**
     * The heartbeat runs every minute and only writes to the cache,
     * so waking the database for it would keep it from pausing.
     */
    private function isHeartbeat(ScheduledTaskStarting $event): bool
    {
        return str_ends_with((string) $event->task->command, ' ' . new ScheduleCheckHeartbeatCommand()->getName());
    }
}
