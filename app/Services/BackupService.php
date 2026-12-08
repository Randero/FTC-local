<?php

namespace App\Services;

use App\Models\Backup;
use App\Models\School;
use App\Support\Audit;
use App\Support\Settings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Throwable;

/**
 * Database backups written by PHP itself, so no mysqldump binary is needed on the clinic PC.
 * The file is a gzip-compressed SQL script with one statement per line. Restore replays it.
 * Retention: the newest N daily backups plus one per month for M months. Manual backups are never removed.
 */
class BackupService
{
    /** Tables whose rows are not worth backing up (they rebuild themselves). */
    protected array $skipData = ['sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs'];

    public function directory(): string
    {
        $dir = config('clinic.backup_path') ?: storage_path('app/backups');
        File::ensureDirectoryExists($dir);

        return rtrim($dir, '\\/');
    }

    public function create(string $type = 'manual', ?int $userId = null, ?string $note = null): Backup
    {
        $filename = 'clinic-'.now()->format('Ymd-His').'-'.$type.'.sql.gz';
        $path = $this->directory().DIRECTORY_SEPARATOR.$filename;

        try {
            $this->dump($path);
            $backup = Backup::query()->withoutGlobalScopes()->create([
                'school_id' => School::currentId(), 'filename' => $filename, 'path' => $path, 'size_bytes' => filesize($path),
                'type' => $type, 'status' => 'success', 'note' => $note, 'created_by' => $userId,
            ]);
            Audit::record('backup', null, "Database backup created ($type): $filename");
            $this->prune();

            return $backup;
        } catch (Throwable $e) {
            File::delete($path);
            Backup::query()->withoutGlobalScopes()->create([
                'school_id' => School::currentId(), 'filename' => $filename, 'path' => $path, 'size_bytes' => 0, 'type' => $type, 'status' => 'failed',
                'note' => mb_substr($e->getMessage(), 0, 500), 'created_by' => $userId,
            ]);
            throw new RuntimeException('Backup failed: '.$e->getMessage(), 0, $e);
        }
    }

    protected function dump(string $path): void
    {
        $pdo = DB::connection()->getPdo();
        $db = DB::connection()->getDatabaseName();
        $gz = gzopen($path, 'wb6');
        if (! $gz) {
            throw new RuntimeException("Cannot write to $path. Check the backup folder exists and is writable.");
        }

        gzwrite($gz, "-- School Clinic backup of `$db` created ".now()->toDateTimeString()."\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET UNIQUE_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n");

        foreach (Schema::getTableListing(schemaQualified: false) as $table) {
            $create = DB::selectOne('SHOW CREATE TABLE `'.$table.'`');
            $ddl = collect((array) $create)->values()->get(1);
            gzwrite($gz, "DROP TABLE IF EXISTS `$table`;\n".preg_replace('/\s*\R\s*/', ' ', $ddl).";\n");

            if (in_array($table, $this->skipData, true)) {
                continue;
            }
            $columns = collect(Schema::getColumnListing($table))->map(fn ($c) => "`$c`")->implode(',');
            $stmt = $pdo->query('SELECT * FROM `'.$table.'`', \PDO::FETCH_NUM);
            $batch = [];
            while ($row = $stmt->fetch()) {
                $batch[] = '('.collect($row)->map(fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v))->implode(',').')';
                if (count($batch) >= 200) {
                    gzwrite($gz, "INSERT INTO `$table` ($columns) VALUES ".implode(',', $batch).";\n");
                    $batch = [];
                }
            }
            if ($batch) {
                gzwrite($gz, "INSERT INTO `$table` ($columns) VALUES ".implode(',', $batch).";\n");
            }
        }

        gzwrite($gz, "SET FOREIGN_KEY_CHECKS=1;\nSET UNIQUE_CHECKS=1;\n-- end of backup\n");
        gzclose($gz);
    }

    /** Replace the whole database with the contents of a backup. A safety backup is taken first. */
    public function restore(Backup $backup, ?int $userId = null): void
    {
        if (! is_file($backup->path)) {
            throw new RuntimeException('The backup file is missing from the backup folder.');
        }

        $safety = $this->create('pre_restore', $userId, 'Automatic safety copy before restoring '.$backup->filename);

        $pdo = DB::connection()->getPdo();
        $gz = gzopen($backup->path, 'rb');
        if (! $gz) {
            throw new RuntimeException('The backup file could not be opened.');
        }

        $count = 0;
        $keys = ['school_id', 'filename', 'path', 'size_bytes', 'type', 'status', 'note', 'created_by', 'created_at'];
        $saved = [$backup->only($keys), $safety->only($keys)];
        try {
            while (($line = gzgets($gz)) !== false) {
                $line = trim($line);
                if ($line === '' || str_starts_with($line, '--')) {
                    continue;
                }
                $pdo->exec($line);
                $count++;
            }
        } finally {
            gzclose($gz);
            $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
        }

        // the restored database only knows the backups that existed when it was made: put these records back
        foreach ($saved as $record) {
            if (! Backup::query()->withoutGlobalScopes()->where('filename', $record['filename'])->exists()) {
                Backup::query()->withoutGlobalScopes()->create($record);
            }
        }
        Settings::flush();
        Audit::record('restore', null, "Database restored from {$backup->filename} ($count statements)");
    }

    /** Keep the newest N daily backups and the first backup of each of the last M months. */
    public function prune(): void
    {
        $keepDaily = (int) Settings::get('backup_keep_daily', 30);
        $keepMonthly = (int) Settings::get('backup_keep_monthly', 12);

        $auto = Backup::query()->withoutGlobalScopes()->where('type', 'auto')->where('status', 'success')->orderByDesc('created_at')->get();
        $keep = $auto->take($keepDaily)->pluck('id')->all();
        $monthKeep = $auto->sortBy('created_at')->groupBy(fn ($b) => $b->created_at->format('Y-m'))->sortKeysDesc()->take($keepMonthly)->map(fn ($g) => $g->first()->id)->all();
        $keep = array_merge($keep, $monthKeep);

        $auto->reject(fn ($b) => in_array($b->id, $keep))->each(function ($b) {
            File::delete($b->path);
            $b->delete();
        });
    }
}
