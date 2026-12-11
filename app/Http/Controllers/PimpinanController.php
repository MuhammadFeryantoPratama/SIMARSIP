<?php

namespace App\Http\Controllers;

use App\Models\DataArsip;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class PimpinanController extends Controller
{
    public function dashboard(): View
    {
        $today = now()->startOfDay();

        return view('pimpinan.dashboard', [
            'lastBackup' => DB::table('backup_runs')->whereNotNull('filename')->where('status', 'Berhasil')->latest('id')->value('created_at'),
            'userCount' => \App\Models\User::count(),
            'categoryCount' => \App\Models\Category::count(),
            'archiveCount' => DataArsip::query()->count(),
            'pendingArchiveCount' => DataArsip::query()->where('status', 'menunggu')->count(),
            'todayArchiveCount' => DataArsip::query()->where('created_at', '>=', $today)->count(),
            'approvedTodayCount' => DataArsip::query()->where('status', 'disetujui')->where('updated_at', '>=', $today)->count(),
            'rejectedArchiveCount' => DataArsip::query()->where('status', 'ditolak')->count(),
            'recentArchives' => DataArsip::query()->with('category')->latest()->limit(5)->get(),
            'recentArchiveRows' => DataArsip::query()->where('status', 'menunggu')->latest()->limit(5)->get()->map(fn (DataArsip $archive): array => [
                'id' => $archive->id,
                'name' => $archive->document_name,
                'date' => $archive->created_at->diffForHumans(),
            ])->values(),
        ]);
    }

    public function approvals(): View
    {
        return view('pimpinan.persetujuan', [
            'archives' => DataArsip::query()->with(['category', 'user'])->where('status', 'menunggu')->latest()->get(),
            'pendingArchiveCount' => DataArsip::query()->where('status', 'menunggu')->count(),
            'approvedTodayCount' => DataArsip::query()->where('status', 'disetujui')->where('updated_at', '>=', now()->startOfDay())->count(),
            'rejectedArchiveCount' => DataArsip::query()->where('status', 'ditolak')->count(),
        ]);
    }

    public function approve(Request $request, DataArsip $dataArsip): RedirectResponse|JsonResponse
    {
        return $this->decide($request, $dataArsip, 'disetujui');
    }

    public function reject(Request $request, DataArsip $dataArsip): RedirectResponse|JsonResponse
    {
        $request->validate(['reason' => ['nullable', 'string', 'max:1000']]);

        return $this->decide($request, $dataArsip, 'ditolak');
    }

    private function decide(Request $request, DataArsip $archive, string $status): RedirectResponse|JsonResponse
    {
        abort_unless($request->user()->hasArchivePermission($status === 'disetujui' ? 'approve' : 'reject'), 403);
        try {
            $changed = DB::transaction(function () use ($archive, $status): bool {
                $pending = DataArsip::whereKey($archive->id)->where('status', 'menunggu')->lockForUpdate()->first();

                return $pending && $pending->update(['status' => $status]);
            });
        } catch (Throwable $exception) {
            report($exception);
            $changed = false;
        }

        $message = $changed ? 'Arsip berhasil '.$status.'.' : 'Persetujuan gagal diproses. Periksa kembali status dokumen.';

        return $request->wantsJson() ? response()->json(['message' => $message], $changed ? 200 : 409)
            : back()->with($changed ? 'success' : 'error', $message);
    }
}
