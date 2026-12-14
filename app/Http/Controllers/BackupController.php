<?php

namespace App\Http\Controllers;

use App\Services\BackupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BackupController extends Controller
{
    public function __construct(protected BackupService $backups) {}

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

        $name = basename($path);

        if (! $this->backups->isFileBased() && ! $this->backups->looksLikePostgresDump($path)) {
            return back()->with('error', 'That file is not a PostgreSQL dump this app can replay.');
        }

        if (! $this->backups->restore($path, $name)) {
            return back()->with('error', $this->backups->isFileBased()
                ? 'That backup could not be restored — it is not a valid SQLite database.'
                : 'The restore failed and the database was left unchanged. Check storage/logs/laravel.log for the psql output.');
        }

        return back()->with('success', 'Database restored from '.$name.'. You may need to sign in again.');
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

        if (! $this->backups->import($file)) {
            return back()->with('error', 'The import failed and the database was left unchanged.');
        }

        return back()->with('success', 'Backup imported — the database has been restored.');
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
