<?php

namespace Tests\Feature;

use App\Services\BackupService;
use App\Services\RestoreGuard;
use App\Services\RestoreLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

class BackupRestoreTest extends TestCase
{
    use RefreshDatabase;

    private array $created = [];

    protected function tearDown(): void
    {
        foreach ($this->created as $path) {
            File::delete($path);
        }

        app(RestoreLog::class)->clear();
        File::delete(app(RestoreGuard::class)->markerPath());
        File::delete(app(RestoreGuard::class)->maintenancePath());

        parent::tearDown();
    }

    public function test_detects_a_postgres_dump_and_rejects_other_files(): void
    {
        $service = app(BackupService::class);

        $dump = $this->makeFile($this->dumpContents(), 'sql');
        $this->assertTrue($service->looksLikePostgresDump($dump));

        $junk = $this->makeFile('hello, this is a text file', 'sql');
        $this->assertFalse($service->looksLikePostgresDump($junk));

        $sqlite = $this->makeFile(str_repeat('x', 600), 'sqlite');
        $this->assertFalse($service->looksLikePostgresDump($sqlite));

        $this->assertFalse($service->looksLikePostgresDump($service->directory().DIRECTORY_SEPARATOR.'missing.sql'));
    }

    public function test_replaying_a_dump_uses_a_single_transaction_and_keeps_the_password_off_the_command_line(): void
    {
        $dump = $this->makeFile($this->dumpContents(), 'sql');

        Process::fake(fn () => Process::result(''));

        $this->assertTrue($this->postgresService()->restore($dump, basename($dump))->ok);

        Process::assertRan(function ($process) {
            $command = implode(' ', (array) $process->command);

            return str_contains($command, 'psql')
                && str_contains($command, '--single-transaction')
                && str_contains($command, 'ON_ERROR_STOP')
                && ! str_contains($command, 's3cret')
                && (($process->environment['PGPASSWORD'] ?? null) === 's3cret');
        });
    }

    public function test_dumps_are_created_with_clean_so_they_can_be_replayed(): void
    {
        Process::fake(fn () => Process::result(''));

        $service = $this->postgresService();
        $service->create();

        Process::assertRan(function ($process) {
            $command = implode(' ', (array) $process->command);

            return str_contains($command, 'pg_dump')
                && str_contains($command, '--clean')
                && str_contains($command, '--if-exists');
        });
    }

    public function test_a_failed_replay_leaves_the_database_alone_and_reports_failure(): void
    {
        $dump = $this->makeFile($this->dumpContents(), 'sql');

        Process::fake(function ($process) {
            $command = implode(' ', (array) $process->command);

            return str_contains($command, 'psql')
                ? Process::result('', 'ERROR: relation "users" already exists', 1)
                : Process::result('');
        });

        $this->assertFalse($this->postgresService()->restore($dump, basename($dump))->ok);
    }

    public function test_a_file_that_is_not_a_dump_is_refused_before_psql_runs(): void
    {
        $junk = $this->makeFile('definitely not a dump', 'sql');

        Process::fake();

        $this->assertFalse($this->postgresService()->restore($junk, basename($junk))->ok);

        Process::assertNotRan(fn ($process) => str_contains(implode(' ', (array) $process->command), 'psql'));
    }

    public function test_preflight_explains_what_is_wrong_before_a_restore_starts(): void
    {
        Process::fake();

        $service = app(BackupService::class);

        $missing = $service->directory().DIRECTORY_SEPARATOR.'shoeboy_backup_20200101_000000.sql';
        $this->assertStringContainsString('no longer on this server', (string) $service->restorePreflight($missing));

        $junk = $this->makeFile('not a database at all', 'sqlite');
        $this->assertStringContainsString('not a valid SQLite', (string) $service->restorePreflight($junk));

        $this->assertNull($service->restorePreflight($this->makeSqliteFile()));
    }

    public function test_a_successful_restore_reports_counts_and_is_logged(): void
    {
        $dump = $this->makeFile($this->dumpContents(), 'sql');

        Process::fake(fn () => Process::result(''));

        $result = $this->postgresService()->restore($dump, basename($dump));

        $this->assertTrue($result->ok);
        $this->assertStringContainsString('Database restored from', $result->message);
        $this->assertArrayHasKey('users', $result->details['counts']);

        $log = app(RestoreLog::class)->all();

        $this->assertNotEmpty($log);
        $this->assertTrue($log[0]['ok']);
        $this->assertSame(basename($dump), $log[0]['file']);
    }

    public function test_restore_log_keeps_the_newest_entries_and_finds_failures(): void
    {
        $log = app(RestoreLog::class);
        $log->clear();

        for ($i = 0; $i < 12; $i++) {
            $log->record(['file' => "f{$i}.sql", 'ok' => $i !== 3, 'message' => 'x']);
        }

        $entries = $log->all();

        $this->assertCount(RestoreLog::LIMIT, $entries);
        $this->assertSame('f11.sql', $entries[0]['file']);
        $this->assertSame('f3.sql', $log->latestFailure()['file'] ?? null);
        $this->assertArrayHasKey('at', $entries[0]);
    }

    public function test_restore_guard_recovers_only_abandoned_restores(): void
    {
        $guard = app(RestoreGuard::class);

        $guard->markStart();
        $this->assertTrue($guard->isRunning());
        $this->assertFalse($guard->recoverStale());

        // Pretend the restore died twenty minutes ago.
        touch($guard->markerPath(), time() - 1200);
        File::put($guard->maintenancePath(), '');

        $this->assertTrue($guard->isStale());
        $this->assertTrue($guard->recoverStale());
        $this->assertFalse(File::exists($guard->markerPath()));
        $this->assertFalse(File::exists($guard->maintenancePath()));
        $this->assertFalse($guard->isRunning());
    }

    /** A BackupService that believes it is talking to PostgreSQL. */
    private function postgresService(): BackupService
    {
        return new class extends BackupService
        {
            public function driver(): string
            {
                return 'pgsql';
            }

            protected function connectionUrl(): ?string
            {
                return 'postgresql://shoeboy_user:s3cret@db.example.com:5432/shoeboy';
            }

            protected function binaryAvailable(string $binary): bool
            {
                return true;
            }

            protected function enterMaintenance(): void {}

            protected function leaveMaintenance(): void {}

            protected function flushSessions(): void {}

            protected function afterRestore(string $connection): void {}
        };
    }

    /** A dump body large enough to pass the size gate. */
    private function dumpContents(): string
    {
        return implode("\n", [
            '--',
            '-- PostgreSQL database dump',
            '--',
            'SET statement_timeout = 0;',
            'SET lock_timeout = 0;',
            'SET client_encoding = \'UTF8\';',
            'SET standard_conforming_strings = on;',
            'SET check_function_bodies = false;',
            'SET row_security = off;',
            'CREATE TABLE public.users (',
            '    id bigint NOT NULL,',
            '    name character varying(255) NOT NULL,',
            '    email character varying(255) NOT NULL',
            ');',
            'ALTER TABLE public.users OWNER TO shoeboy_user;',
            'COPY public.users (id, name, email) FROM stdin;',
            '1	Owner	admin@theshoeboy.com',
            '\.',
        ]);
    }

    private function makeFile(string $contents, string $extension): string
    {
        $dir = app(BackupService::class)->directory();
        $path = $dir.DIRECTORY_SEPARATOR.'shoeboy_backup_20261214_230000.'.$extension;

        File::put($path, $contents);
        $this->created[] = $path;

        return $path;
    }

    private function makeSqliteFile(): string
    {
        $path = app(BackupService::class)->directory().DIRECTORY_SEPARATOR.'shoeboy_backup_20261214_000000.sqlite';
        $this->created[] = $path;

        $pdo = new \PDO('sqlite:'.$path);
        $pdo->exec('CREATE TABLE sample (id INTEGER PRIMARY KEY, label TEXT)');
        $pdo = null;

        return $path;
    }
}
