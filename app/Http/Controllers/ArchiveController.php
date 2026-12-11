<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\DataArsip;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ArchiveController extends Controller
{
    public function index(Request $request): View
    {
        return $this->listing($request, 'arsips');
    }

    public function report(Request $request): View
    {
        return $this->listing($request, 'reports');
    }

    private function listing(Request $request, string $view): View
    {
        $query = $this->filtered($request);

        return view($view, [
            'layout' => 'layouts.app',
            'archives' => $query->paginate(20)->withQueryString(),
            'categories' => Category::orderBy('name')->get(),
            'pendingArchiveCount' => DataArsip::where('status', 'menunggu')->count(),
        ]);
    }

    /** @return Builder<DataArsip> */
    private function filtered(Request $request): Builder
    {
        abort_unless($request->user()->hasArchivePermission('view'), 403);
        $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'status' => ['nullable', 'in:menunggu,disetujui,ditolak'],
            'start' => ['nullable', 'date_format:Y-m-d'],
            'end' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('start'), 'after_or_equal:start')],
        ], ['end.after_or_equal' => 'Tanggal akhir tidak boleh mendahului tanggal awal.']);

        $query = DataArsip::with(['category', 'user'])->latest()->latest('id');
        if ($request->filled('search')) {
            $term = $request->string('search')->trim()->value();
            if (preg_match('/^ARS-0*(\d+)$/i', $term, $matches)) {
                $query->whereKey((int) $matches[1]);
            } else {
                $query->where(function (Builder $query) use ($term): void {
                    $query->where('title', 'like', '%'.$term.'%')
                        ->orWhere('original_name', 'like', '%'.$term.'%')
                        ->orWhereHas('category', fn (Builder $category): Builder => $category->where('name', 'like', '%'.$term.'%'));
                });
            }
        }
        foreach (['category_id', 'status'] as $field) {
            if ($request->filled($field)) {
                $query->where($field, $request->input($field));
            }
        }
        if ($request->filled('start')) {
            $query->whereRaw('COALESCE(archive_date, DATE(created_at)) >= ?', [$request->input('start')]);
        }
        if ($request->filled('end')) {
            $query->whereRaw('COALESCE(archive_date, DATE(created_at)) <= ?', [$request->input('end')]);
        }

        return $query;
    }

    public function export(Request $request): StreamedResponse
    {
        abort_unless($request->user()->hasArchivePermission('export'), 403);
        $query = $this->filtered($request);

        return response()->streamDownload(function () use ($query): void {
            $output = fopen('php://output', 'wb');
            fputcsv($output, ['Nomor', 'Judul', 'Kategori', 'Status', 'Tanggal Arsip']);
            foreach ($query->lazy() as $archive) {
                $row = [$archive->number, $archive->document_name, $archive->category?->name ?? '-', $archive->status, ($archive->archive_date ?? $archive->created_at)->format('Y-m-d')];
                fputcsv($output, array_map(fn (string $value): string => preg_match('/^\s*[=+@-]/', $value) ? "'".$value : $value, $row));
            }
            fclose($output);
        }, 'simarsip-arsip.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function show(Request $request, DataArsip $dataArsip): View
    {
        abort_unless($request->user()->hasArchivePermission('view'), 403);

        return view('archive-detail', [
            'archive' => $dataArsip->load(['category', 'user']),
            'available' => $dataArsip->document_path && Storage::disk('local')->exists($dataArsip->document_path),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function create(Request $request): View
    {
        abort_unless($request->user()->hasArchivePermission('create'), 403);

        return view('archive-form', ['archive' => null, 'categories' => Category::orderBy('name')->get()]);
    }

    public function edit(Request $request, DataArsip $dataArsip): View
    {
        abort_unless($request->user()->canManageArchive($dataArsip), 403);

        return view('archive-form', ['archive' => $dataArsip, 'categories' => Category::orderBy('name')->get()]);
    }

    /** @return array{title:string, category_id:int, archive_date?:string, status?:string} */
    private function metadata(Request $request, bool $create): array
    {
        $values = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'archive_date' => [$create ? 'required' : 'sometimes', 'date_format:Y-m-d'],
            'status' => ['sometimes', 'in:menunggu,disetujui,ditolak'],
        ], [
            'title.required' => 'Judul arsip wajib diisi.',
            'category_id.required' => 'Kategori wajib dipilih.',
            'archive_date.required' => 'Tanggal arsip wajib diisi.',
        ]);
        if ($request->user()->role->name !== 'Admin') {
            unset($values['status']);
        }

        return $values;
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasArchivePermission('create'), 403);
        $values = $this->metadata($request, true);
        $archive = DB::transaction(fn (): DataArsip => $request->user()->archives()->create($values));

        return to_route('archives.show', $archive)->with('success', 'Arsip berhasil ditambahkan.');
    }

    public function update(Request $request, DataArsip $dataArsip): RedirectResponse|JsonResponse
    {
        abort_unless($request->user()->canManageArchive($dataArsip), 403);
        $values = $this->metadata($request, false);
        DB::transaction(fn (): bool => $dataArsip->update($values));
        $message = 'Metadata arsip berhasil diperbarui.';

        return $request->wantsJson() ? response()->json(['message' => $message])
            : to_route('archives.show', $dataArsip)->with('success', $message);
    }

    public function upload(Request $request): RedirectResponse|JsonResponse
    {
        abort_unless($request->user()->hasArchivePermission('create'), 403);
        $values = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'archive_date' => ['sometimes', 'date_format:Y-m-d'],
            'status' => ['nullable', 'in:menunggu,disetujui,ditolak'],
        ]);
        $archive = new DataArsip([
            'user_id' => $request->user()->id,
            'title' => $values['title'] ?? null,
            'archive_date' => $values['archive_date'] ?? today(),
            'category_id' => $values['category_id'] ?? Category::orderBy('id')->value('id'),
            'status' => $request->user()->role->name === 'Admin' ? ($values['status'] ?? 'menunggu') : 'menunggu',
        ]);

        return $this->saveDocument($request, $archive);
    }

    public function attach(Request $request, DataArsip $dataArsip): RedirectResponse|JsonResponse
    {
        abort_unless($request->user()->canManageArchive($dataArsip), 403);

        return $this->saveDocument($request, $dataArsip);
    }

    private function saveDocument(Request $request, DataArsip $archive): RedirectResponse|JsonResponse
    {
        abort_unless($request->user()->hasArchivePermission('upload'), 403);
        $request->validate([
            'document' => ['required', 'file', 'mimes:pdf,doc,docx,zip,xls,xlsx', 'extensions:pdf,doc,docx,zip,xls,xlsx', 'max:51200'],
        ], [
            'document.required' => 'File wajib dipilih.',
            'document.mimes' => 'Format file tidak didukung.',
            'document.extensions' => 'Format file tidak didukung.',
            'document.uploaded' => 'Unggahan gagal. Periksa ukuran file.',
        ]);
        $file = $request->file('document');
        $oldPath = $archive->document_path;
        $path = null;
        try {
            $path = $file->store('archives', 'local');
            if (! $path) {
                throw new \RuntimeException('Penyimpanan dokumen gagal.');
            }
            if ($archive->exists) {
                $archive->status = 'menunggu';
            }
            $archive->document_path = $path;
            $archive->original_name = $file->getClientOriginalName();
            $archive->title ??= $archive->original_name;
            DB::transaction(function () use ($archive): void {
                if (! $archive->save()) {
                    throw new \RuntimeException('Arsip gagal disimpan.');
                }
            });
        } catch (Throwable $exception) {
            report($exception);
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw ValidationException::withMessages(['document' => 'Dokumen gagal disimpan. Silakan coba lagi.']);
        }
        if ($oldPath && $oldPath !== $path) {
            Storage::disk('local')->delete($oldPath);
        }
        $message = 'Dokumen berhasil diunggah.';

        return $request->wantsJson() ? response()->json(['message' => $message]) : back()->with('success', $message);
    }

    public function download(Request $request, DataArsip $dataArsip): StreamedResponse|Response
    {
        abort_unless($request->user()->hasArchivePermission('download'), 403);
        $disk = Storage::disk('local');
        if (! $dataArsip->document_path || ! $disk->exists($dataArsip->document_path)) {
            return response()->view('archive-detail', ['archive' => $dataArsip, 'available' => false], 404);
        }
        $response = $disk->download($dataArsip->document_path, $dataArsip->original_name ?? basename($dataArsip->document_path));
        \App\Models\ArchiveActivity::record($dataArsip, 'Download arsip');

        return $response;
    }

    public function destroy(Request $request, DataArsip $dataArsip): RedirectResponse|JsonResponse
    {
        abort_unless($request->user()->canManageArchive($dataArsip), 403);
        DB::transaction(fn (): bool => $dataArsip->delete());
        if ($dataArsip->document_path) {
            Storage::disk('local')->delete($dataArsip->document_path);
        }
        $message = 'Arsip berhasil dihapus.';

        return $request->wantsJson() ? response()->json(['message' => $message]) : back()->with('success', $message);
    }
}
