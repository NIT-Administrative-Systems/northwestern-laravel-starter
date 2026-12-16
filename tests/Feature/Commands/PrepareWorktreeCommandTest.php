<?php

declare(strict_types=1);

namespace Tests\Feature\Commands;

use App\Console\Commands\PrepareWorktreeCommand;
use Dotenv\Dotenv;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(PrepareWorktreeCommand::class)]
final class PrepareWorktreeCommandTest extends TestCase
{
    private string $repository;

    private string $main;

    private string $database;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = sys_get_temp_dir() . '/prepare-worktree-' . bin2hex(random_bytes(4));
        $this->main = $this->repository . '/app';
        $this->database = 'prepare_worktree_' . bin2hex(random_bytes(3));

        File::ensureDirectoryExists($this->main);
    }

    protected function tearDown(): void
    {
        $server = $this->server();

        foreach ($server->select("select datname from pg_database where datname like '{$this->database}%'") as $row) {
            $server->statement(sprintf('drop database "%s"', $row->datname));
        }

        DB::purge('cleanup');
        File::deleteDirectory($this->repository);

        parent::tearDown();
    }

    public function test_it_does_nothing_in_the_main_checkout(): void
    {
        $this->fakeGit(worktree: $this->main);

        $this->artisan(PrepareWorktreeCommand::class)
            ->expectsOutputToContain('not a linked git worktree')
            ->assertSuccessful();

        $this->assertFileDoesNotExist($this->main . '/.env');
        Process::assertNotRan(fn (PendingProcess $process): bool => str_starts_with($this->command($process), 'herd'));
    }

    public function test_it_does_nothing_outside_a_git_repository(): void
    {
        $this->app->setBasePath($this->main);
        Process::preventStrayProcesses();
        Process::fake(["'git' *" => Process::result(errorOutput: 'fatal: not a git repository', exitCode: 128)]);

        $this->artisan(PrepareWorktreeCommand::class)
            ->expectsOutputToContain('not a linked git worktree')
            ->assertSuccessful();
    }

    public function test_it_gives_a_worktree_its_own_databases_and_herd_site(): void
    {
        $this->mainEnvironment(['APP_URL' => 'https://app.test']);
        File::put($this->worktree('feature-x') . '/herd.yml', "name: app\nphp: \"8.5\"\n");
        $this->fakeGit($this->worktree('feature-x'));

        $this->artisan(PrepareWorktreeCommand::class)
            ->expectsOutputToContain('Prepared this worktree.')
            ->assertSuccessful();

        $environment = $this->environment('feature-x');
        $this->assertSame($this->database . '_feature_x', $environment['DB_DATABASE']);
        $this->assertSame($this->database . '_test_feature_x', $environment['DB_PHPUNIT_DATABASE']);
        $this->assertSame('https://app-feature-x.test', $environment['APP_URL']);
        $this->assertSame(['local-only'], [$environment['DIRECTORY_SEARCH_API_KEY']]);

        $this->assertDatabaseExists($this->database . '_feature_x');
        $this->assertDatabaseExists($this->database . '_test_feature_x');
        Process::assertRan(fn (PendingProcess $process): bool => $this->command($process) === 'herd link --secure app-feature-x');
        Process::assertRan(fn (PendingProcess $process): bool => $this->command($process) === 'herd isolate --site=app-feature-x 8.5');
    }

    public function test_running_it_again_changes_nothing(): void
    {
        $this->mainEnvironment();
        $this->fakeGit($this->worktree('feature-x'));

        $this->artisan(PrepareWorktreeCommand::class)->assertSuccessful();
        $first = (string) file_get_contents($this->worktree('feature-x') . '/.env');

        $this->artisan(PrepareWorktreeCommand::class)->assertSuccessful();

        $this->assertSame($first, file_get_contents($this->worktree('feature-x') . '/.env'));
    }

    public function test_it_keeps_a_worktrees_own_env_and_adds_app_url(): void
    {
        $this->mainEnvironment();
        File::put($this->worktree('feature-x') . '/.env', "APP_NAME=Feature\nDB_DATABASE=shared\n" . $this->connectionSettings());
        $this->fakeGit($this->worktree('feature-x'));

        $this->artisan(PrepareWorktreeCommand::class)->assertSuccessful();

        $environment = $this->environment('feature-x');
        $this->assertSame('Feature', $environment['APP_NAME']);
        $this->assertSame($this->database . '_feature_x', $environment['DB_DATABASE']);
        $this->assertSame('https://app-feature-x.test', $environment['APP_URL']);
    }

    public function test_it_starts_from_env_example_when_the_main_checkout_has_no_env(): void
    {
        File::put($this->worktree('feature-x') . '/.env.example', "APP_NAME=Example\nDB_DATABASE={$this->database}\n" . $this->connectionSettings());
        $this->fakeGit($this->worktree('feature-x'), herd: false);

        $this->artisan(PrepareWorktreeCommand::class)->assertSuccessful();

        $environment = $this->environment('feature-x');
        $this->assertSame('Example', $environment['APP_NAME']);
        $this->assertSame($this->database . '_feature_x', $environment['DB_DATABASE']);
        $this->assertArrayNotHasKey('DB_PHPUNIT_DATABASE', $environment);
    }

    public function test_without_herd_it_says_how_to_serve_the_worktree(): void
    {
        $this->mainEnvironment(['APP_URL' => 'https://app.test']);
        $this->fakeGit($this->worktree('feature-x'), herd: false);

        $this->artisan(PrepareWorktreeCommand::class)
            ->expectsOutputToContain('php artisan serve')
            ->assertSuccessful();

        $this->assertSame('https://app.test', $this->environment('feature-x')['APP_URL']);
        Process::assertNotRan(fn (PendingProcess $process): bool => str_starts_with($this->command($process), 'herd link'));
    }

    public function test_long_names_are_cut_short_and_stay_distinct(): void
    {
        $this->mainEnvironment();
        $this->fakeGit($this->worktree('starter-patch-release-dependency-updates-19cc3b'), tld: 'adoes.northwestern.edu');
        $this->artisan(PrepareWorktreeCommand::class)->assertSuccessful();
        $first = $this->environment('starter-patch-release-dependency-updates-19cc3b');

        $this->fakeGit($this->worktree('starter-patch-release-dependency-updates-ab12cd'), tld: 'adoes.northwestern.edu');
        $this->artisan(PrepareWorktreeCommand::class)->assertSuccessful();
        $second = $this->environment('starter-patch-release-dependency-updates-ab12cd');

        $this->assertNotSame($first['DB_PHPUNIT_DATABASE'], $second['DB_PHPUNIT_DATABASE']);
        $this->assertLessThanOrEqual(55, strlen($first['DB_PHPUNIT_DATABASE']));
        $this->assertNotSame($first['APP_URL'], $second['APP_URL']);
        $this->assertSame(64, strlen((string) parse_url($first['APP_URL'], PHP_URL_HOST)));
    }

    /**
     * Fakes git's answer for the checkout at $worktree, and Herd's commands.
     */
    private function fakeGit(string $worktree, bool $herd = true, string $tld = 'test'): void
    {
        $this->app->setBasePath($worktree);

        $gitDirectory = $worktree === $this->main ? $this->main . '/.git' : $this->main . '/.git/worktrees/' . basename($worktree);

        // Symfony quotes each argument of an array command.
        Process::preventStrayProcesses();
        Process::fake([
            "'git' 'rev-parse' *" => Process::result("{$gitDirectory}\n{$this->main}/.git\n"),
            "'herd' '--version'" => $herd ? Process::result('Laravel Herd 2.1.0') : Process::result(exitCode: 127),
            "'herd' 'tld'" => Process::result($tld . PHP_EOL),
            "'herd' *" => Process::result(),
        ]);
    }

    private function worktree(string $name): string
    {
        $path = $this->main . '/.worktrees/' . $name;

        File::ensureDirectoryExists($path);

        return $path;
    }

    /**
     * @param  array<string, string>  $values
     */
    private function mainEnvironment(array $values = []): void
    {
        $lines = array_map(
            fn (string $key, string $value): string => "{$key}={$value}",
            array_keys($values),
            $values,
        );

        File::put($this->main . '/.env', implode(PHP_EOL, [
            'APP_NAME=App',
            ...$lines,
            "DB_DATABASE={$this->database}",
            "DB_PHPUNIT_DATABASE={$this->database}_test",
            'DIRECTORY_SEARCH_API_KEY=local-only',
            $this->connectionSettings(),
        ]));
    }

    /**
     * The test database's server, so the databases it makes can be dropped.
     */
    private function connectionSettings(): string
    {
        $connection = config('database.connections.phpunit');

        return implode(PHP_EOL, [
            'DB_HOST=' . $connection['host'],
            'DB_PORT=' . $connection['port'],
            'DB_USERNAME=' . $connection['username'],
            'DB_PASSWORD=' . $connection['password'],
        ]) . PHP_EOL;
    }

    /**
     * @return array<string, string|null>
     */
    private function environment(string $worktree): array
    {
        return Dotenv::parse((string) file_get_contents($this->worktree($worktree) . '/.env'));
    }

    private function assertDatabaseExists(string $name): void
    {
        $this->assertNotNull($this->server()->selectOne('select 1 from pg_database where datname = ?', [$name]), "Database {$name} does not exist.");
    }

    private function server(): \Illuminate\Database\Connection
    {
        config(['database.connections.cleanup' => [...config('database.connections.phpunit'), 'database' => 'postgres']]);

        return DB::connection('cleanup');
    }

    private function command(PendingProcess $process): string
    {
        return is_array($process->command) ? implode(' ', $process->command) : $process->command;
    }
}
