<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Services\ArchiveBackup;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class BackupController extends Controller
{
    public function index(): View
    {
        return view('admin.backups', [
            'runs' => DB::table('backup_runs')->latest('id')->paginate(10),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function store(ArchiveBackup $backup): RedirectResponse
    {
        try {
            $backup->run('Manual');
        } catch (Throwable $exception) {
            report($exception);

            return back()->with('error', 'Backup gagal. Periksa ketersediaan dokumen dan ruang penyimpanan.');
        }

        return back()->with('success', 'Backup database dan dokumen berhasil disimpan.');
    }

    public function download(int $run): StreamedResponse
    {
        $file = $this->filename($run);

        return Storage::disk('local')->download('backups/'.$file);
    }

    public function restore(Request $request, ArchiveBackup $backup): RedirectResponse
    {
        abort_unless($request->user()->hasArchivePermission('restore'), 403);
        $request->validate([
            'confirmation' => ['accepted'],
            'backup' => ['required_without:run', 'prohibits:run', 'file', 'extensions:zip', 'mimes:zip'],
            'run' => ['required_without:backup', 'integer'],
        ], [
            'confirmation.accepted' => 'Konfirmasikan pemulihan terlebih dahulu.',
            'backup.*' => 'Pilih file ZIP backup SIMARSIP yang valid.',
            'run.required_without' => 'Pilih sumber pemulihan.',
        ]);
        $source = $request->hasFile('backup') ? $request->file('backup')->getPathname()
            : Storage::disk('local')->path('backups/'.$this->filename($request->integer('run')));

        try {
            $backup->run('Restore', $source);
        } catch (Throwable $exception) {
            report($exception);

            return back()->with('error', 'Restore gagal. Periksa integritas file dan kunci aplikasi.');
        }

        Auth::logoutCurrentDevice();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('login')->with('success', 'Data berhasil dipulihkan. Silakan masuk kembali.');
    }

    private function filename(int $run): string
    {
        $file = DB::table('backup_runs')->where('id', $run)->where('status', 'Berhasil')->value('filename');
        abort_unless($file && Storage::disk('local')->exists('backups/'.$file), 404);

        return $file;
    }
}
