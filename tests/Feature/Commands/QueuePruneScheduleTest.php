<?php

declare(strict_types=1);

namespace Tests\Feature\Commands;

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Schedule as ScheduleFacade;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The daily `queue:prune-failed` and `queue:prune-batches` jobs in
 * routes/console.php. They keep the queue's own tables for the
 * `platform.retention.failed_jobs` and `job_batches` days.
 */
#[CoversNothing]
final class QueuePruneScheduleTest extends TestCase
{
    public function test_failed_jobs_are_pruned_daily_after_thirty_days(): void
    {
        $this->assertSame(['0 0 * * * queue:prune-failed --hours=720'], $this->scheduled('queue:prune-failed'));
    }

    public function test_job_batches_are_pruned_daily_after_thirty_days_finished_or_not(): void
    {
        $this->assertSame(['0 0 * * * queue:prune-batches --hours=720 --unfinished=720 --cancelled=720'], $this->scheduled('queue:prune-batches'));
    }

    public function test_zero_days_prunes_everything_as_the_model_retention_periods_do(): void
    {
        config(['platform.retention.failed_jobs' => '0', 'platform.retention.job_batches' => 0]);

        $this->assertSame(['0 0 * * * queue:prune-failed --hours=0'], $this->scheduled('queue:prune-failed'));
        $this->assertSame(['0 0 * * * queue:prune-batches --hours=0 --unfinished=0 --cancelled=0'], $this->scheduled('queue:prune-batches'));
    }

    #[DataProvider('retentionsThatKeepEverything')]
    public function test_a_retention_that_is_not_a_whole_number_of_days_keeps_everything(mixed $retention): void
    {
        config(['platform.retention.failed_jobs' => $retention, 'platform.retention.job_batches' => $retention]);

        $this->assertSame([], $this->scheduled('queue:prune-failed'));
        $this->assertSame([], $this->scheduled('queue:prune-batches'));
    }

    /** @return array<string, array{mixed}> */
    public static function retentionsThatKeepEverything(): array
    {
        return [
            'null' => [null],
            'an empty value' => [''],
            'a word' => ['thirty'],
            'a unit' => ['30d'],
            'a fraction' => ['1.5'],
            'a negative number' => ['-1'],
            'a boolean' => [true],
        ];
    }

    /**
     * Define the schedule again with the current configuration and
     * return each run of the command as its time and arguments.
     *
     * @return list<string>
     */
    private function scheduled(string $command): array
    {
        $schedule = new Schedule();
        $this->app->instance(Schedule::class, $schedule);
        ScheduleFacade::clearResolvedInstance(Schedule::class);

        require base_path('routes/console.php');

        return collect($schedule->events())
            ->filter(fn (Event $event): bool => str_contains((string) $event->command, $command))
            ->map(fn (Event $event): string => $event->expression . ' ' . str((string) $event->command)->after("'artisan' "))
            ->values()
            ->all();
    }
}
