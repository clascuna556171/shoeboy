<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\Item;
use App\Models\Order;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;

/**
 * Local, file-based backup & restore for the SQLite database.
 *
 * Backups are plain copies of the database file stored in storage/app/backups.
 * A snapshot of the current database is always taken before any restore/import
 * so a bad restore can itself be rolled back.
 */
class BackupService
{
    public const MAX_BACKUPS = 30;

    /** Absolute path to the backups directory (created on demand). */
    public function directory(): string
    {
        $dir = storage_path('app/backups');

        if (! File::exists($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        return $dir;
    }

    /** Absolute path to the active database file (SQLite only). */
    public function databasePath(): string
    {
        $connection = config('database.default');

        return (string) (config("database.connections.{$connection}.database") ?: database_path('database.sqlite'));
    }

    /** Active database driver (sqlite, pgsql, mysql, ...). */
    public function driver(): string
    {
        return (string) config('database.default');
    }

    /** Whether backups are a straight copy of a local database file. */
    public function isFileBased(): bool
    {
        return $this->driver() === 'sqlite';
    }

    /** Stored backup file extensions for the active driver. */
    protected function extensions(): array
    {
        return $this->isFileBased() ? ['*.sqlite'] : ['*.sql', '*.dump'];
    }

    /** Connection string / URL used to hand off to a dump utility. */
    protected function connectionUrl(): ?string
    {
        $conn = config('database.connections.'.$this->driver(), []);

        if (! empty($conn['url'])) {
            return $conn['url'];
        }

        $host = $conn['host'] ?? '127.0.0.1';
        $port = $conn['port'] ?? ($this->driver() === 'pgsql' ? 5432 : 3306);
        $database = $conn['database'] ?? '';
        $user = $conn['username'] ?? '';
        $pass = $conn['password'] ?? '';
        $scheme = $this->driver() === 'pgsql' ? 'postgresql' : 'mysql';

        if ($database === '' || $host === '') {
            return null;
        }

        // Omit the password segment entirely when there is no password: the
        // "user:@host" form makes some libpq builds fail with an empty error.
        $credentials = urlencode((string) $user);
        if ((string) $pass !== '') {
            $credentials .= ':'.urlencode((string) $pass);
        }

        return sprintf('%s://%s@%s:%s/%s', $scheme, $credentials, $host, $port, $database);
    }

    /** Whether a required CLI utility is callable. */
    protected function binaryAvailable(string $binary): bool
    {
        try {
            return Process::timeout(5)->env($this->toolEnvironment())->run([$binary, '--version'])->successful();
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Environment for the database client tools.
     *
     * Windows web SAPIs expose a reduced $_SERVER, and Symfony's process layer
     * intersects the inherited environment with it. That can drop SystemRoot,
     * which makes libpq fail with an empty "error:" message. Supplying the
     * essentials explicitly keeps the tools working from any SAPI; on Linux the
     * missing keys simply are not added.
     *
     * @param  array<string, string>  $extra
     * @return array<string, string>
     */
    protected function toolEnvironment(array $extra = []): array
    {
        $base = [];

        foreach (['SystemRoot', 'windir', 'PATH', 'TEMP', 'TMP'] as $name) {
            $value = getenv($name);

            if (is_string($value) && $value !== '') {
                $base[$name] = $value;
            }
        }

        return array_merge($base, $extra);
    }

    /** Whether any business records exist yet (used to nudge an import). */
    public function isEmpty(): bool
    {
        return Order::query()->count() === 0
            && Item::query()->count() === 0
            && Batch::query()->count() === 0;
    }

    /** Create a snapshot of the current database. Returns the path or null. */
    public function create(?string $prefix = null): ?string
    {
        return $this->isFileBased()
            ? $this->createFromFile($prefix)
            : $this->createFromDump($prefix);
    }

    /** SQLite: a straight copy of the database file. */
    protected function createFromFile(?string $prefix): ?string
    {
        $database = $this->databasePath();

        if (! File::exists($database)) {
            return null;
        }

        $stamp = now()->format('Ymd_His');
        $name = 'shoeboy_backup_'.$stamp.($prefix ? "_{$prefix}" : '').'.sqlite';
        $target = $this->directory().DIRECTORY_SEPARATOR.$name;

        File::copy($database, $target);

        AuditService::log('system_backup_created', null, [
            'file' => $name,
            'size_bytes' => filesize($target),
        ]);

        $this->prune();

        return $target;
    }

    /**
     * PostgreSQL/MySQL: shell out to pg_dump/mysqldump. Returns null when the
     * utility is not installed in the runtime (e.g. a slim container) so the UI
     * can report gracefully rather than pretending a backup happened.
     */
    protected function createFromDump(?string $prefix): ?string
    {
        $binary = $this->driver() === 'pgsql'
            ? (string) config('backup.pg_dump', 'pg_dump')
            : (string) config('backup.mysqldump', 'mysqldump');

        $url = $this->connectionUrl();

        if (! $url) {
            return null;
        }

        if (! $this->binaryAvailable($binary)) {
            Log::warning('Database backup skipped: dump utility not available.', [
                'binary' => $binary,
                'driver' => $this->driver(),
            ]);

            return null;
        }

        $stamp = now()->format('Ymd_His');
        $name = 'shoeboy_backup_'.$stamp.($prefix ? "_{$prefix}" : '').'.sql';
        $target = $this->directory().DIRECTORY_SEPARATOR.$name;

        try {
            // --clean/--if-exists makes the dump self-contained: replaying it
            // drops what it is about to recreate, so a restore works against a
            // database that already has our tables in it.
            $command = $this->driver() === 'pgsql'
                ? [$binary, '--dbname='.$url, '--file='.$target, '--no-owner', '--no-privileges', '--clean', '--if-exists']
                : [$binary, '--result-file='.$target, $url];

            $result = Process::timeout(180)->env($this->toolEnvironment())->run($command);

            if (! $result->successful() || ! File::exists($target) || filesize($target) === 0) {
                Log::error('Database dump failed.', [
                    'binary' => $binary,
                    'exit_code' => $result->exitCode(),
                    'error' => trim($result->errorOutput()),
                    'server_version' => $this->serverVersion(),
                ]);

                File::delete($target);

                return null;
            }
        } catch (\Throwable $e) {
            Log::error('Database dump threw an exception.', [
                'binary' => $binary,
                'exception' => $e->getMessage(),
            ]);

            File::delete($target);

            return null;
        }

        AuditService::log('system_backup_created', null, [
            'file' => $name,
            'size_bytes' => filesize($target),
        ]);

        $this->prune();

        return $target;
    }

    /** Best-effort server version string, used only for failure diagnostics. */
    protected function serverVersion(): ?string
    {
        try {
            return (string) DB::selectOne('select version() as v')->v;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * All backups, newest first.
     *
     * @return array<int, array{name: string, path: string, size: int, modified: int}>
     */
    public function all(): array
    {
        $files = [];
        foreach ($this->extensions() as $pattern) {
            $files = array_merge($files, File::glob($this->directory().DIRECTORY_SEPARATOR.$pattern) ?: []);
        }

        usort($files, fn ($a, $b) => filemtime($b) <=> filemtime($a));

        return array_map(fn ($path) => [
            'name' => basename($path),
            'path' => $path,
            'size' => filesize($path),
            'modified' => filemtime($path),
        ], $files);
    }

    /** Resolve a stored backup by filename (traversal-safe). */
    public function find(string $name): ?string
    {
        $name = basename($name);
        $path = $this->directory().DIRECTORY_SEPARATOR.$name;

        return File::exists($path) ? $path : null;
    }

    /** Where "deleted" backups rest until pruned, so a delete can be undone. */
    public function trashDirectory(): string
    {
        $dir = $this->directory().DIRECTORY_SEPARATOR.'.trash';

        if (! File::exists($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        return $dir;
    }

    /** Soft-delete a backup by moving it to the trash (recoverable via restoreTrashed). */
    public function delete(string $name): bool
    {
        $path = $this->find($name);

        if (! $path) {
            return false;
        }

        return File::move($path, $this->trashDirectory().DIRECTORY_SEPARATOR.basename($name)) !== false;
    }

    /** Bring a trashed backup back into the visible list. */
    public function restoreTrashed(string $name): bool
    {
        $name = basename($name);
        $trashed = $this->trashDirectory().DIRECTORY_SEPARATOR.$name;

        if (! File::exists($trashed)) {
            return false;
        }

        return File::move($trashed, $this->directory().DIRECTORY_SEPARATOR.$name) !== false;
    }

    /**
     * Replace the active database with a backup, snapshotting the current one first.
     *
     * SQLite swaps the database file. PostgreSQL replays the SQL dump inside a
     * single transaction, so a failed restore changes nothing.
     */
    public function restore(string $sourcePath, string $auditName): RestoreResult
    {
        return $this->isFileBased()
            ? $this->restoreFile($sourcePath, $auditName)
            : $this->restoreDump($sourcePath, $auditName);
    }

    /**
     * Everything a restore needs, checked before it touches anything.
     * Returns null when the restore can start, or a sentence for the user.
     */
    public function restorePreflight(string $sourcePath): ?string
    {
        if (! File::exists($sourcePath)) {
            return 'That backup file is no longer on this server. Create a new snapshot or download one.';
        }

        if (app(RestoreGuard::class)->isRunning()) {
            return 'Another restore is already running. Wait for it to finish.';
        }

        if ($this->isFileBased()) {
            return $this->isValidSqlite($sourcePath) ? null : 'That file is not a valid SQLite database.';
        }

        if ($this->driver() !== 'pgsql') {
            return 'In-app restore is not available for this database driver.';
        }

        if (! $this->binaryAvailable((string) config('backup.psql', 'psql'))) {
            return 'The psql client is not installed in this runtime, so a dump cannot be replayed.';
        }

        return $this->looksLikePostgresDump($sourcePath) ? null : 'That file is not a PostgreSQL dump.';
    }

    /**
     * SQLite: validate the file, disconnect so the handle is free, replace it
     * atomically, and roll back to the pre-restore snapshot if that fails.
     */
    protected function restoreFile(string $sourcePath, string $auditName): RestoreResult
    {
        $startedAt = microtime(true);

        if (! $this->isValidSqlite($sourcePath)) {
            return $this->recordFailure($auditName, 'That file is not a valid SQLite database.', $startedAt);
        }

        $database = $this->databasePath();
        $connection = config('database.default');

        // Release the live connection so the file handle is free to swap.
        DB::purge($connection);

        // Safety net: capture the state we are about to overwrite.
        $snapshot = $this->create('pre-restore');

        $temp = $database.'.restore-'.uniqid('', true);

        try {
            File::copy($sourcePath, $temp);

            // Atomic replace (same directory); fall back to a direct copy.
            if (! @rename($temp, $database)) {
                File::copy($temp, $database);
                File::delete($temp);
            }
        } catch (\Throwable $e) {
            File::delete($temp);

            if ($snapshot && File::exists($snapshot)) {
                File::copy($snapshot, $database);
            }

            DB::reconnect($connection);

            Log::error('SQLite restore failed.', ['file' => $auditName, 'error' => $e->getMessage()]);

            return $this->recordFailure(
                $auditName,
                'The database file could not be replaced. The previous data was put back.',
                $startedAt
            );
        }

        DB::reconnect($connection);

        AuditService::log('system_backup_restored', null, ['file' => $auditName]);

        return $this->recordSuccess($auditName, $startedAt);
    }

    /**
     * PostgreSQL: replay a plain SQL dump with psql.
     *
     * Runs inside a single transaction with ON_ERROR_STOP, so either the whole
     * dump applies or the database is left exactly as it was. The app is put
     * into maintenance mode for the duration, because the schema disappears and
     * reappears while requests are still arriving.
     */
    protected function restoreDump(string $sourcePath, string $auditName): RestoreResult
    {
        $startedAt = microtime(true);

        $blocked = $this->restorePreflight($sourcePath);

        if ($blocked !== null) {
            return $this->recordFailure($auditName, $blocked, $startedAt);
        }

        $url = $this->connectionUrl();

        if (! $url) {
            return $this->recordFailure($auditName, 'The database connection is not configured.', $startedAt);
        }

        $lock = Cache::store('file')->lock('shoeboy:database-restore', 900);

        if (! $lock->get()) {
            return $this->recordFailure($auditName, 'Another restore is already running.', $startedAt);
        }

        $connection = (string) config('database.default');
        $guard = app(RestoreGuard::class);

        // The replay outlives the default PHP time limit and may outlive the
        // browser that started it; the database work must still finish.
        @set_time_limit(0);
        ignore_user_abort(true);

        try {
            // Safety net: keep a dump of what we are about to replace.
            $this->create('pre-restore');

            $guard->markStart();
            $this->enterMaintenance();

            $result = Process::timeout(900)
                ->env($this->toolEnvironment($this->psqlEnvironment($url)))
                ->run([
                    (string) config('backup.psql', 'psql'),
                    '--dbname='.$this->urlWithoutPassword($url),
                    '--file='.$sourcePath,
                    '--single-transaction',
                    '--set', 'ON_ERROR_STOP=1',
                    '--quiet',
                ]);

            if (! $result->successful()) {
                Log::error('Database restore failed.', [
                    'file' => $auditName,
                    'exit_code' => $result->exitCode(),
                    'error' => trim($result->errorOutput()),
                ]);

                // --single-transaction rolled everything back already.
                return $this->recordFailure(
                    $auditName,
                    'The restore failed and the database was left unchanged. The reason was written to the log.',
                    $startedAt
                );
            }

            // The dump carries its own migrations table; catch up to the code.
            $this->afterRestore($connection);

            AuditService::log('system_backup_restored', null, ['file' => $auditName]);

            return $this->recordSuccess($auditName, $startedAt);
        } catch (\Throwable $e) {
            Log::error('Database restore threw an exception.', [
                'file' => $auditName,
                'exception' => $e->getMessage(),
            ]);

            return $this->recordFailure(
                $auditName,
                'The restore could not be completed: '.$e->getMessage(),
                $startedAt
            );
        } finally {
            // Leave maintenance before clearing the marker: if the process dies
            // in between, a stale marker is what gets recovered on the next boot.
            $this->leaveMaintenance();
            $guard->markEnd();
            $lock->release();
        }
    }

    /** Bring a freshly restored database back in step with the running code. */
    protected function afterRestore(string $connection): void
    {
        Artisan::call('migrate', ['--force' => true]);
        Artisan::call('cache:clear');
        $this->flushSessions();

        DB::purge($connection);
    }

    /** Row counts for the tables worth reporting after a restore. */
    protected function tableCounts(): array
    {
        $counts = [];

        foreach (['users', 'items', 'orders', 'batches'] as $table) {
            try {
                $counts[$table] = DB::table($table)->count();
            } catch (\Throwable) {
                // An older dump may not have this table; report what exists.
            }
        }

        return $counts;
    }

    /** "28 items, 7 orders, 2 users" — for the message the owner reads. */
    protected function describeCounts(array $counts): string
    {
        $parts = [];

        foreach (['items', 'orders', 'users'] as $table) {
            if (isset($counts[$table])) {
                $parts[] = $counts[$table].' '.$table;
            }
        }

        return $parts === [] ? 'no data' : implode(', ', $parts);
    }

    protected function elapsedMs(float $startedAt): int
    {
        return (int) round((microtime(true) - $startedAt) * 1000);
    }

    protected function recordSuccess(string $file, float $startedAt): RestoreResult
    {
        $counts = $this->tableCounts();
        $duration = $this->elapsedMs($startedAt);

        $message = sprintf(
            'Database restored from %s in %.1fs (%s). Everyone has been signed out.',
            $file,
            $duration / 1000,
            $this->describeCounts($counts)
        );

        $this->restoreLog()->record([
            'file' => $file,
            'driver' => $this->driver(),
            'ok' => true,
            'message' => $message,
            'duration_ms' => $duration,
            'counts' => $counts,
        ]);

        return RestoreResult::success($message, ['counts' => $counts, 'duration_ms' => $duration]);
    }

    protected function recordFailure(string $file, string $message, float $startedAt): RestoreResult
    {
        $this->restoreLog()->record([
            'file' => $file,
            'driver' => $this->driver(),
            'ok' => false,
            'message' => $message,
            'duration_ms' => $this->elapsedMs($startedAt),
        ]);

        return RestoreResult::failure($message);
    }

    protected function restoreLog(): RestoreLog
    {
        return app(RestoreLog::class);
    }

    /** Whether a file is a PostgreSQL plain-text dump we are willing to replay. */
    public function looksLikePostgresDump(string $path): bool
    {
        if (! File::exists($path) || filesize($path) < 256) {
            return false;
        }

        $handle = @fopen($path, 'rb');
        if (! $handle) {
            return false;
        }

        $head = (string) fread($handle, 8192);
        fclose($handle);

        return str_contains($head, 'PostgreSQL database dump')
            || str_contains($head, 'CREATE TABLE')
            || str_contains($head, 'statement_timeout');
    }

    /** Environment for psql: the password travels here, never on the command line. */
    protected function psqlEnvironment(string $url): array
    {
        $parts = parse_url($url);
        $password = $parts['pass'] ?? null;

        return $password === null ? [] : ['PGPASSWORD' => urldecode($password)];
    }

    /** The connection URL with the password removed (it is in PGPASSWORD instead). */
    protected function urlWithoutPassword(string $url): string
    {
        $parts = parse_url($url);

        if (! $parts || empty($parts['host'])) {
            return $url;
        }

        $scheme = $parts['scheme'] ?? 'postgresql';
        $user = isset($parts['user']) ? urlencode($parts['user']).'@' : '';
        $port = isset($parts['port']) ? ':'.$parts['port'] : '';
        $path = $parts['path'] ?? '';
        $query = isset($parts['query']) ? '?'.$parts['query'] : '';

        return $scheme.'://'.$user.$parts['host'].$port.$path.$query;
    }

    /** Take the app offline while the schema is being replaced. */
    protected function enterMaintenance(): void
    {
        try {
            Artisan::call('down', ['--retry' => 30]);
        } catch (\Throwable $e) {
            Log::warning('Could not enable maintenance mode before restore.', ['error' => $e->getMessage()]);
        }
    }

    /** Always bring the app back up, whatever happened. */
    protected function leaveMaintenance(): void
    {
        try {
            Artisan::call('up');
        } catch (\Throwable $e) {
            Log::error('Could not leave maintenance mode after restore.', ['error' => $e->getMessage()]);
        }
    }

    /** Sessions live in the database, so a restore replaces them: sign everyone out. */
    protected function flushSessions(): void
    {
        if (config('session.driver') !== 'database') {
            return;
        }

        try {
            DB::table(config('session.table', 'sessions'))->truncate();
        } catch (\Throwable $e) {
            Log::warning('Could not clear sessions after restore.', ['error' => $e->getMessage()]);
        }
    }

    /** Whether a file is a structurally valid SQLite database. */
    public function isValidSqlite(string $path): bool
    {
        if (! File::exists($path) || filesize($path) < 512) {
            return false;
        }

        $handle = @fopen($path, 'rb');
        if (! $handle) {
            return false;
        }
        $header = (string) fread($handle, 16);
        fclose($handle);

        if (strncmp($header, 'SQLite format 3', 15) !== 0) {
            return false;
        }

        try {
            $pdo = new \PDO('sqlite:'.$path);
            $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
            $result = $pdo->query('PRAGMA integrity_check')->fetchColumn();
            $pdo = null;

            return $result === 'ok';
        } catch (\Throwable $e) {
            return false;
        }
    }

    /** Validate and restore an uploaded backup file. */
    public function import(UploadedFile $file): RestoreResult
    {
        return $this->restore($file->getRealPath(), $file->getClientOriginalName());
    }

    /** Keep only the most recent backups (and trashed backups). */
    public function prune(int $keep = self::MAX_BACKUPS): void
    {
        $this->pruneDir($this->directory(), $keep);
        $this->pruneDir($this->trashDirectory(), $keep);
    }

    protected function pruneDir(string $dir, int $keep): void
    {
        $files = [];
        foreach ($this->extensions() as $pattern) {
            $files = array_merge($files, File::glob($dir.DIRECTORY_SEPARATOR.$pattern) ?: []);
        }

        if (count($files) <= $keep) {
            return;
        }

        usort($files, fn ($a, $b) => filemtime($b) <=> filemtime($a));

        foreach (array_slice($files, $keep) as $old) {
            File::delete($old);
        }
    }
}
