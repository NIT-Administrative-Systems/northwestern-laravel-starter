<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Core\Listeners;

use App\Domains\Core\Listeners\WakeDatabaseBeforeScheduledTask;
use Illuminate\Console\Events\ScheduledTaskStarting;
use Illuminate\Console\Scheduling\CacheEventMutex;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Support\Facades\Event as EventFacade;
use Illuminate\Support\Sleep;
use PDOException;
use PHPUnit\Framework\Attributes\CoversClass;
use RuntimeException;
use Tests\TestCase;
use Throwable;

#[CoversClass(WakeDatabaseBeforeScheduledTask::class)]
final class WakeDatabaseBeforeScheduledTaskTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Sleep::fake();
    }

    public function test_it_listens_for_scheduled_tasks_starting(): void
    {
        EventFacade::fake();

        EventFacade::assertListening(ScheduledTaskStarting::class, WakeDatabaseBeforeScheduledTask::class);
    }

    public function test_it_connects_to_the_database_before_a_task(): void
    {
        $this->expectNotToPerformAssertions();

        new WakeDatabaseBeforeScheduledTask()->handle($this->starting('announcements:notify'));
    }

    public function test_it_keeps_trying_while_the_database_wakes_up(): void
    {
        $listener = $this->failingTimes(2, $this->pausedDatabase());

        $listener->handle($this->starting('announcements:notify'));

        $this->assertSame(3, $listener->attempts);
        Sleep::assertSequence([Sleep::for(5)->seconds(), Sleep::for(10)->seconds()]);
    }

    public function test_it_lets_the_task_run_when_the_database_never_wakes(): void
    {
        $listener = $this->failingTimes(10, $this->pausedDatabase());

        $listener->handle($this->starting('announcements:notify'));

        $this->assertSame(5, $listener->attempts);
    }

    public function test_it_leaves_a_database_that_is_down_to_the_task(): void
    {
        $listener = $this->failingTimes(10, new RuntimeException('SQLSTATE[08006] connection refused'));

        $listener->handle($this->starting('announcements:notify'));

        $this->assertSame(1, $listener->attempts);
        Sleep::assertNeverSlept();
    }

    public function test_it_leaves_the_database_alone_in_production(): void
    {
        $this->app['env'] = 'production';
        $listener = $this->failingTimes(0);

        $listener->handle($this->starting('announcements:notify'));

        $this->assertSame(0, $listener->attempts);
    }

    public function test_it_lets_the_database_sleep_through_the_heartbeat(): void
    {
        $listener = $this->failingTimes(0);

        $listener->handle($this->starting('health:schedule-check-heartbeat'));

        $this->assertSame(0, $listener->attempts);
    }

    private function starting(string $command): ScheduledTaskStarting
    {
        return new ScheduledTaskStarting(new Event(resolve(CacheEventMutex::class), "'/usr/bin/php' 'artisan' {$command}"));
    }

    private function pausedDatabase(): PDOException
    {
        return new PDOException('SQLSTATE[08006] [7] connection to server at "database.example.test", port 5432 failed: timeout expired');
    }

    private function failingTimes(int $failures, ?Throwable $exception = null): FlakyDatabaseWaker
    {
        return new FlakyDatabaseWaker($failures, $exception);
    }
}

/**
 * A listener whose connection fails the given number of times, then works.
 */
final class FlakyDatabaseWaker extends WakeDatabaseBeforeScheduledTask
{
    public int $attempts = 0;

    public function __construct(private readonly int $failures, private readonly ?Throwable $exception)
    {
    }

    protected function connect(): void
    {
        if (++$this->attempts <= $this->failures && $this->exception instanceof Throwable) {
            throw $this->exception;
        }
    }
}
