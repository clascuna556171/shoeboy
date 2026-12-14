<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

/**
 * Tracks an in-progress restore and cleans up after one that never finished.
 *
 * The marker lives beside the database rather than in it, because the restore
 * replaces the database. If the process is killed mid-restore, the marker and
 * Laravel's maintenance file would otherwise leave the app offline forever.
 */
class RestoreGuard
{
    /** Seconds after which an unfinished restore is treated as abandoned. */
    public const STALE_AFTER = 900;

    public function markerPath(): string
    {
        return storage_path('framework'.DIRECTORY_SEPARATOR.'restore.inprogress');
    }

    public function maintenancePath(): string
    {
        return storage_path('framework'.DIRECTORY_SEPARATOR.'down');
    }

    public function markStart(): void
    {
        File::ensureDirectoryExists(dirname($this->markerPath()));
        File::put($this->markerPath(), (string) now()->getTimestamp());
    }

    public function markEnd(): void
    {
        File::delete($this->markerPath());
    }

    /** A fresh marker means a restore is running right now. */
    public function isRunning(): bool
    {
        if (! File::exists($this->markerPath())) {
            return false;
        }

        return ! $this->isStale();
    }

    public function isStale(): bool
    {
        $modified = File::exists($this->markerPath()) ? File::lastModified($this->markerPath()) : false;

        return $modified !== false && (time() - $modified) > self::STALE_AFTER;
    }

    /**
     * Clear the leftovers of an abandoned restore: the marker and the
     * maintenance file that would otherwise keep returning 503.
     */
    public function recoverStale(): bool
    {
        if (! File::exists($this->markerPath()) || ! $this->isStale()) {
            return false;
        }

        File::delete($this->maintenancePath());
        File::delete($this->markerPath());

        Log::warning('Cleared an abandoned restore marker and left maintenance mode.');

        return true;
    }
}
