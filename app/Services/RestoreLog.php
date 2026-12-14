<?php

namespace App\Services;

use Illuminate\Support\Facades\File;

/**
 * Append-only history of restore attempts, kept in a file rather than the
 * database — because a restore replaces the database, which would erase the
 * audit rows describing the restore itself.
 */
class RestoreLog
{
    public const LIMIT = 10;

    public function path(): string
    {
        return storage_path('app'.DIRECTORY_SEPARATOR.'restore-log.json');
    }

    /**
     * Record one attempt. Newest first, capped so the file cannot grow forever.
     *
     * @param  array<string, mixed>  $entry
     */
    public function record(array $entry): void
    {
        $entries = $this->all();

        array_unshift($entries, $entry + ['at' => now()->toIso8601String()]);

        File::ensureDirectoryExists(dirname($this->path()));
        File::put(
            $this->path(),
            json_encode(array_slice($entries, 0, self::LIMIT), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
            true
        );
    }

    /** @return array<int, array<string, mixed>> */
    public function all(): array
    {
        if (! File::exists($this->path())) {
            return [];
        }

        $decoded = json_decode((string) File::get($this->path()), true);

        return is_array($decoded) ? $decoded : [];
    }

    /** The most recent failed attempt, if any. */
    public function latestFailure(): ?array
    {
        foreach ($this->all() as $entry) {
            if (empty($entry['ok'])) {
                return $entry;
            }
        }

        return null;
    }

    public function clear(): void
    {
        File::delete($this->path());
    }
}
