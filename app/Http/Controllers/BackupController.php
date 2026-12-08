<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Artisan;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BackupController extends Controller
{
    public function index()
    {
        // Backups live in storage/app/backups (not the "local" disk, whose root
        // is storage/app/private), where create() and the Docker backup job write.
        $backups = collect(glob(storage_path('app/backups/*.sql')) ?: [])
            ->sortByDesc(fn ($path) => filemtime($path))
            ->map(fn ($path) => [
                'name'       => basename($path),
                'path'       => 'backups/' . basename($path),
                'size'       => $this->formatBytes(filesize($path)),
                'created_at' => date('d/m/Y H:i:s', filemtime($path)),
            ])
            ->values()
            ->all();

        return Inertia::render('backup/index', ['backups' => $backups]);
    }

    public function create()
    {
        try {
            $filename = 'rskmc-backup-' . now()->format('Ymd-His') . '.sql';
            $path     = storage_path("app/backups/{$filename}");

            if (!is_dir(dirname($path))) {
                mkdir(dirname($path), 0755, true);
            }

            $db   = config('database.connections.mysql.database');
            $user = config('database.connections.mysql.username');
            $pass = config('database.connections.mysql.password');
            $host = config('database.connections.mysql.host');
            $port = config('database.connections.mysql.port', 3306);

            $command = sprintf(
                'mysqldump --no-tablespaces --single-transaction --host=%s --port=%s --user=%s --password=%s %s > %s',
                escapeshellarg($host),
                escapeshellarg((string) $port),
                escapeshellarg($user),
                escapeshellarg($pass),
                escapeshellarg($db),
                escapeshellarg($path),
            );
            exec($command, $output, $code);

            if ($code !== 0 || !file_exists($path)) {
                return back()->with('error', 'Backup failed. Ensure mysqldump is available.');
            }

            // MariaDB's mysqldump (used in the Docker image) prepends a "sandbox mode"
            // line that Oracle's mysql client rejects on restore — strip it.
            $handle = fopen($path, 'r+');
            $first  = fgets($handle);
            if ($first !== false && str_starts_with($first, '/*M!999999')) {
                $rest = stream_get_contents($handle);
                ftruncate($handle, 0);
                rewind($handle);
                fwrite($handle, $rest);
            }
            fclose($handle);

            return back()->with('success', "Backup created: {$filename}");
        } catch (\Exception $e) {
            return back()->with('error', 'Backup error: ' . $e->getMessage());
        }
    }

    public function download(string $filename): BinaryFileResponse
    {
        $path = $this->backupPath($filename);

        abort_unless(file_exists($path), 404);

        return response()->download($path);
    }

    public function destroy(string $filename)
    {
        $path = $this->backupPath($filename);

        if (file_exists($path)) {
            unlink($path);
        }

        return back()->with('success', 'Backup deleted.');
    }

    /**
     * Resolve a backup file name to its path, rejecting anything that isn't a
     * plain "*.sql" file name inside the backups directory.
     */
    private function backupPath(string $filename): string
    {
        abort_unless(preg_match('/^[A-Za-z0-9._-]+\.sql$/', $filename) === 1, 404);

        return storage_path("app/backups/{$filename}");
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes >= 1048576) return round($bytes / 1048576, 2) . ' MB';
        if ($bytes >= 1024)    return round($bytes / 1024, 2) . ' KB';
        return $bytes . ' B';
    }
}
