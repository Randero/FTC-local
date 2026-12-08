<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Backup;
use App\Services\BackupService;
use App\Support\Audit;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class BackupController extends Controller
{
    public function __construct(protected BackupService $service) {}

    public function index(): View
    {
        $backups = Backup::query()->with('creator')->latest('created_at')->paginate(20);
        $last = Backup::query()->where('status', 'success')->latest('created_at')->first();
        $dir = $this->service->directory();

        return view('admin.backups', [
            'backups' => $backups, 'last' => $last, 'dir' => $dir,
            'free' => @disk_free_space($dir) ?: null, 'total' => @disk_total_space($dir) ?: null,
            'keepDaily' => Settings::get('backup_keep_daily'), 'keepMonthly' => Settings::get('backup_keep_monthly'), 'time' => Settings::get('backup_time'),
            'external' => ! str_starts_with(str_replace('\\', '/', $dir), str_replace('\\', '/', storage_path())),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        try {
            $b = $this->service->create('manual', $request->user()->id, $request->input('note'));
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Backup saved: {$b->filename} ({$b->sizeLabel()}).");
    }

    public function download(Backup $backup): BinaryFileResponse
    {
        abort_unless(is_file($backup->path), 404, 'The backup file is no longer on disk.');
        Audit::export('database backup '.$backup->filename);

        return response()->download($backup->path, $backup->filename);
    }

    public function restore(Request $request, Backup $backup): RedirectResponse
    {
        $request->validate(['confirm' => ['required', 'in:RESTORE']], ['confirm.in' => 'Type the word RESTORE exactly to confirm.']);
        try {
            $this->service->restore($backup, $request->user()->id);
        } catch (Throwable $e) {
            return back()->with('error', 'Restore stopped: '.$e->getMessage().' A safety copy was taken first.');
        }

        return redirect()->route('login')->with('success', 'The database was restored from '.$backup->filename.'. Please sign in again.');
    }

    public function destroy(Backup $backup): RedirectResponse
    {
        File::delete($backup->path);
        $backup->delete();

        return back()->with('success', 'Backup file deleted.');
    }
}
