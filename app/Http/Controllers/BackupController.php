<?php

namespace App\Http\Controllers;

use App\Services\BackupService;
use App\Services\RestoreLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BackupController extends Controller
{
    public function __construct(
        protected BackupService $backups,
        protected RestoreLog $restoreLog,
    ) {}

    public function index(Request $request): View
    {
        $search = (string) $request->query('search');
        $sort = (string) $request->query('sort', 'newest');

        $backups = $this->backups->all();

        if ($search !== '') {
            $backups = array_values(array_filter(
                $backups,
                fn ($b) => stripos($b['name'], $search) !== false
            ));
        }

        usort($backups, match ($sort) {
            'oldest' => fn ($a, $b) => $a['modified'] <=> $b['modified'],
            'largest' => fn ($a, $b) => $b['size'] <=> $a['size'],
            'smallest' => fn ($a, $b) => $a['size'] <=> $b['size'],
            default => fn ($a, $b) => $b['modified'] <=> $a['modified'],
        });

        return view('backups.index', [
            'backups' => $backups,
            'isEmpty' => $this->backups->isEmpty(),
            'isFileBased' => $this->backups->isFileBased(),
            'search' => $search,
            'sort' => $sort,
            'restoreLog' => $this->restoreLog->all(),
        ]);
    }

    /** Create a snapshot on the server. */
    public function store(): RedirectResponse
    {
        $path = $this->backups->create();

        return $path
            ? back()->with('success', 'Backup created: '.basename($path))
            : back()->with('error', $this->backups->isFileBased()
                ? 'No database file was found to back up.'
                : 'Could not create a database dump. Ensure pg_dump/mysqldump is available in the runtime.');
    }

    /** Download a snapshot of the live database (export). */
    public function downloadCurrent(): BinaryFileResponse
    {
        if (! $this->backups->isFileBased()) {
            $path = $this->backups->create('export');
            abort_unless($path, 404);

            return response()->download($path, basename($path))->deleteFileAfterSend(true);
        }

        $database = $this->backups->databasePath();
        abort_unless(file_exists($database), 404);

        return response()->download($database, 'shoeboy-backup-'.now()->format('Ymd_His').'.sqlite');
    }

    /** Download a stored backup. */
    public function download(string $file): BinaryFileResponse
    {
        $path = $this->backups->find($file);
        abort_unless($path, 404);

        return response()->download($path, basename($path));
    }

    /** Replace the database with a stored backup. */
    public function restore(string $file): RedirectResponse
    {
        $path = $this->backups->find($file);
        abort_unless($path, 404);

        // Refuse before touching anything, with a reason the owner can act on.
        if ($reason = $this->backups->restorePreflight($path)) {
            return back()->with('error', $reason);
        }

        $result = $this->backups->restore($path, basename($path));

        return back()->with($result->ok ? 'success' : 'error', $result->message);
    }

    /** Import an uploaded .sqlite file and restore it (works on an empty install too). */
    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'backup' => ['required', 'file', 'max:51200'],
        ], [
            'backup.required' => 'Choose a backup file to import.',
            'backup.max' => 'That backup file is too large (max 50 MB).',
        ]);

        $file = $request->file('backup');

        if ($this->backups->isFileBased()) {
            if (! $this->backups->isValidSqlite($file->getRealPath())) {
                return back()->with('error', 'That file is not a valid SQLite database backup.');
            }
        } elseif (! $this->backups->looksLikePostgresDump($file->getRealPath())) {
            return back()->with('error', 'That file is not a PostgreSQL dump. Upload the .sql file created by Create backup.');
        }

        $result = $this->backups->import($file);

        return back()->with($result->ok ? 'success' : 'error', $result->message);
    }

    public function destroy(string $file): RedirectResponse
    {
        abort_unless($this->backups->delete($file), 404);

        return back()->with('undo', [
            'message' => 'Backup '.basename($file).' deleted.',
            'url' => route('backups.undo', basename($file)),
        ]);
    }

    /** Undo a backup deletion (move it back out of the trash). */
    public function undo(string $file): RedirectResponse
    {
        abort_unless($this->backups->restoreTrashed($file), 404);

        return back()->with('success', 'Backup '.basename($file).' restored.');
    }
}
