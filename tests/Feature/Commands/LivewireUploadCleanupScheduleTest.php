<?php

declare(strict_types=1);

namespace Tests\Feature\Commands;

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Schedule as ScheduleFacade;
use PHPUnit\Framework\Attributes\CoversNothing;
use Tests\TestCase;

/**
 * The daily `livewire:configure-s3-upload-cleanup` in routes/console.php,
 * which puts a lifecycle rule on the bucket holding Livewire uploads.
 */
#[CoversNothing]
final class LivewireUploadCleanupScheduleTest extends TestCase
{
    public function test_it_is_scheduled_daily_for_an_s3_disk_with_a_bucket(): void
    {
        config(['livewire.temporary_file_upload.disk' => 's3', 'filesystems.disks.s3.bucket' => 'uploads']);

        $this->assertSame(['0 0 * * *'], $this->scheduledCleanups());
    }

    public function test_it_is_not_scheduled_for_an_s3_disk_without_a_bucket(): void
    {
        config(['livewire.temporary_file_upload.disk' => 's3', 'filesystems.disks.s3.bucket' => null]);

        $this->assertSame([], $this->scheduledCleanups());
    }

    public function test_it_is_not_scheduled_for_a_local_disk(): void
    {
        config(['livewire.temporary_file_upload.disk' => 'local']);

        $this->assertSame([], $this->scheduledCleanups());
    }

    public function test_it_follows_the_default_disk_when_livewire_names_none(): void
    {
        config(['livewire.temporary_file_upload.disk' => null, 'filesystems.default' => 's3', 'filesystems.disks.s3.bucket' => 'uploads']);

        $this->assertSame(['0 0 * * *'], $this->scheduledCleanups());
    }

    /**
     * Define the schedule again with the current configuration
     * and return the times each cleanup in it is set to run.
     *
     * @return list<string>
     */
    private function scheduledCleanups(): array
    {
        $schedule = new Schedule();
        $this->app->instance(Schedule::class, $schedule);
        ScheduleFacade::clearResolvedInstance(Schedule::class);

        require base_path('routes/console.php');

        return collect($schedule->events())
            ->filter(fn (Event $event): bool => str_contains((string) $event->command, 'livewire:configure-s3-upload-cleanup'))
            ->map(fn (Event $event): string => $event->expression)
            ->values()
            ->all();
    }
}
