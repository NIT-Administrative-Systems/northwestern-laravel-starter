<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Dotenv\Dotenv;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;

/**
 * Gives a linked git worktree its own .env, databases and Herd site, so
 * an agent or a second session can run the application alongside the
 * main checkout without sharing, or wiping, that checkout's data.
 *
 * `composer setup` runs it before `db:rebuild`, and
 * in the main checkout, it does nothing at all.
 */
class PrepareWorktreeCommand extends Command
{
    /**
     * PostgreSQL's 63-byte limit, less the _test_N suffix parallel tests add.
     */
    private const int MAX_DATABASE_NAME_LENGTH = 55;

    /**
     * The longest name a TLS certificate's common name can hold.
     */
    private const int MAX_HOST_NAME_LENGTH = 64;

    protected $signature = 'worktree:prepare';

    protected $description = 'Give a git worktree its own .env, databases and Herd site';

    public function handle(): int
    {
        $mainCheckout = $this->mainCheckout();

        if ($mainCheckout === null) {
            $this->components->info('This checkout is not a linked git worktree, so there is nothing to prepare.');

            return self::SUCCESS;
        }

        $environment = base_path('.env');
        $source = is_file($mainCheckout . '/.env') ? $mainCheckout . '/.env' : base_path('.env.example');

        if (! is_file($environment)) {
            copy($source, $environment);
        }

        $worktree = basename(base_path());

        // Each name comes from the main checkout's value,
        // so running it a second time changes nothing.
        foreach (['DB_DATABASE', 'DB_PHPUNIT_DATABASE'] as $key) {
            $database = $this->read($source, $key);

            if ($database !== null && $database !== '') {
                $this->write($environment, $key, $name = $this->databaseName($database, $worktree));
                $this->createDatabase($environment, $name);
            }
        }

        $url = $this->linkHerdSite($mainCheckout);

        if ($url !== null) {
            $this->write($environment, 'APP_URL', $url);
        }

        $this->components->info('Prepared this worktree.');

        foreach (['DB_DATABASE', 'DB_PHPUNIT_DATABASE', 'APP_URL'] as $key) {
            $this->components->twoColumnDetail($key, (string) $this->read($environment, $key));
        }

        return self::SUCCESS;
    }

    /**
     * The main checkout's database name with the worktree's after it. A name
     * too long for PostgreSQL ends in a hash of the worktree's name, so
     * two worktrees whose names start alike still get separate ones.
     */
    private function databaseName(string $database, string $worktree): string
    {
        $name = $database . '_' . Str::slug($worktree, '_');

        if (strlen($name) <= self::MAX_DATABASE_NAME_LENGTH) {
            return $name;
        }

        return substr($name, 0, self::MAX_DATABASE_NAME_LENGTH - 7) . '_' . substr(hash('xxh3', $worktree), 0, 6);
    }

    /**
     * Creates the database on the server .env names, if it doesn't exist.
     * Laravel's migrate can create one too, but the permission tables
     * are missing from a database made that way, so it's made here.
     */
    private function createDatabase(string $environment, string $name): void
    {
        $settings = Dotenv::parse((string) file_get_contents($environment));

        config(['database.connections.worktree' => [
            'driver' => 'pgsql',
            'host' => $settings['DB_HOST'] ?? '127.0.0.1',
            'port' => $settings['DB_PORT'] ?? '5432',
            'database' => 'postgres',
            'username' => $settings['DB_USERNAME'] ?? 'root',
            'password' => $settings['DB_PASSWORD'] ?? '',
        ]]);

        $server = DB::connection('worktree');

        if ($server->selectOne('select 1 from pg_database where datname = ?', [$name]) === null) {
            $server->statement(sprintf('create database "%s"', $name));
        }

        DB::purge('worktree');
    }

    /**
     * The main checkout's path, when this checkout is a linked worktree:
     * there, git's own directory is inside the main checkout's .git.
     */
    private function mainCheckout(): ?string
    {
        $result = Process::path(base_path())->run(['git', 'rev-parse', '--path-format=absolute', '--git-dir', '--git-common-dir']);

        if (! $result->successful()) {
            return null;
        }

        [$gitDirectory, $commonDirectory] = array_pad(preg_split('/\R/', trim($result->output())) ?: [], 2, '');

        if ($gitDirectory === $commonDirectory || basename($commonDirectory) !== '.git') {
            return null;
        }

        return dirname($commonDirectory);
    }

    /**
     * Links the worktree as its own Herd site, served over HTTPS on the PHP
     * version herd.yml names, and returns its URL. Without Herd it says
     * how to serve the worktree instead, and leaves APP_URL as it is.
     */
    private function linkHerdSite(string $mainCheckout): ?string
    {
        if (! Process::run(['herd', '--version'])->successful()) {
            $this->components->warn('Herd isn\'t installed. Serve this worktree with `php artisan serve --port=<a free port>` and set APP_URL to the address it prints.');

            return null;
        }

        $tld = trim(Process::run(['herd', 'tld'])->throw()->output());
        $site = $this->siteName(basename($mainCheckout) . '-' . basename(base_path()), $tld);

        Process::path(base_path())->run(['herd', 'link', '--secure', $site])->throw();

        $herdConfiguration = is_file(base_path('herd.yml')) ? (string) file_get_contents(base_path('herd.yml')) : '';

        if (preg_match('/^php:\s*["\']?([\d.]+)/m', $herdConfiguration, $matches) === 1) {
            Process::path(base_path())->run(['herd', 'isolate', '--site=' . $site, $matches[1]])->throw();
        }

        return sprintf('https://%s.%s', $site, $tld);
    }

    /**
     * A certificate's name holds at most 64 characters. Herd links a longer
     * one but can't make its certificate, and nginx then stops for every
     * site, so a long name is cut short and ends in a hash of itself.
     */
    private function siteName(string $name, string $tld): string
    {
        $site = Str::slug($name);
        $length = self::MAX_HOST_NAME_LENGTH - strlen($tld) - 1;

        if (strlen($site) <= $length) {
            return $site;
        }

        return rtrim(substr($site, 0, $length - 7), '-') . '-' . substr(hash('xxh3', $site), 0, 6);
    }

    private function read(string $environment, string $key): ?string
    {
        return Dotenv::parse((string) file_get_contents($environment))[$key] ?? null;
    }

    private function write(string $environment, string $key, string $value): void
    {
        $contents = (string) file_get_contents($environment);
        $line = $key . '=' . $value;

        $contents = preg_match("/^{$key}=.*$/m", $contents) === 1
            ? (string) preg_replace_callback("/^{$key}=.*$/m", fn (): string => $line, $contents)
            : rtrim($contents) . PHP_EOL . $line . PHP_EOL;

        file_put_contents($environment, $contents);
    }
}
