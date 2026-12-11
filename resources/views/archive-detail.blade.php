@extends('layouts.app')
@section('title', 'Detail Arsip - SIMARSIP')
@section('content')
<div class="mx-auto max-w-5xl space-y-6">
    <h1 class="text-2xl font-black tracking-tight text-[#0b1f51]">Detail Arsip</h1>
    @if (! $archive)
        <p class="rounded-2xl border border-slate-200 bg-white p-8 text-sm">Data arsip tidak ditemukan.</p>
    @else
        <section class="space-y-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex items-center gap-3 border-b border-slate-100 pb-5">
                <span class="material-icons-outlined rounded-xl bg-blue-50 p-3 text-blue-600">description</span>
                <div class="min-w-0 flex-1">
                    <p class="text-xs font-semibold text-slate-500">{{ $archive->number }}</p>
                    <h2 class="break-words text-base font-bold">{{ $archive->document_name }}</h2>
                </div>
                @if (auth()->user()->canManageArchive($archive))
                    <a href="{{ route('archives.edit', $archive) }}" class="text-xs font-bold text-blue-600">Edit Arsip</a>
                @endif
            </div>
            <dl class="grid gap-5 text-xs sm:grid-cols-2">
                @foreach ([
                    'Tanggal arsip' => ($archive->archive_date ?? $archive->created_at)->format('d/m/Y'),
                    'Kategori' => $archive->category?->name ?? 'Tanpa kategori',
                    'Dibuat oleh' => $archive->user?->name ?? 'Sistem',
                    'Status' => ucfirst($archive->status),
                    'Dokumen' => $archive->original_name ?? (basename((string) $archive->document_path) ?: '-'),
                    'Terakhir diperbarui' => $archive->updated_at->format('d/m/Y H:i').' UTC',
                ] as $label => $value)
                    <div><dt class="text-slate-500">{{ $label }}</dt><dd class="mt-1.5 break-words font-bold">{{ $value }}</dd></div>
                @endforeach
            </dl>
            <div class="flex flex-wrap items-center gap-4 border-t border-slate-100 pt-5 text-xs font-bold">
                @if (! $available)
                    <p class="text-amber-700">Dokumen tidak tersedia.</p>
                @elseif (auth()->user()->hasArchivePermission('download'))
                    <a class="rounded-xl bg-[#0b1f51] px-4 py-3 text-white" href="{{ route('archives.download', $archive) }}">Unduh Dokumen</a>
                @endif
                @if ($archive->status === 'menunggu' && in_array(auth()->user()->role->name, ['Pimpinan', 'Validator'], true))
                    @foreach (['approve' => 'Setujui', 'reject' => 'Tolak'] as $action => $label)
                        @if (auth()->user()->hasArchivePermission($action))
                            <form method="POST" action="{{ route('pimpinan.archives.'.$action, $archive) }}" onsubmit="return confirm('{{ $label }} dokumen ini?')">
                                @csrf
                                @method('PATCH')
                                <button class="rounded-xl px-4 py-3 text-white {{ $action === 'approve' ? 'bg-emerald-600' : 'bg-rose-600' }}">{{ $label }}</button>
                            </form>
                        @endif
                    @endforeach
                @endif
            </div>
        </section>
        @if (auth()->user()->canManageArchive($archive) && auth()->user()->hasArchivePermission('upload'))
            <form id="upload" method="POST" action="{{ route('archives.attach', $archive) }}" enctype="multipart/form-data" class="flex flex-wrap items-end gap-4 rounded-2xl border border-slate-200 bg-white p-6 text-xs shadow-sm">
                @csrf
                <label class="flex flex-1 flex-col gap-3 font-bold">{{ $available ? 'Ganti dokumen dan ajukan ulang' : 'Upload Dokumen' }}
                    <input type="file" name="document" required accept=".pdf,.doc,.docx,.zip,.xls,.xlsx" class="rounded-xl border border-slate-200 p-3 font-medium file:mr-3 file:font-bold file:text-blue-600">
                </label>
                <button class="rounded-xl bg-[#1877F2] px-5 py-3 font-bold text-white">Upload</button>
            </form>
        @endif
    @endif
</div>
@endsection
