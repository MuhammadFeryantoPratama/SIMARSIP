@extends('layouts.app')

@php
    $report = $report ?? false;
    $viewer = auth()->user();
    $title = $report ? 'Laporan Arsip' : 'Daftar Arsip';
@endphp

@section('title', $title.' - SIMARSIP')

@section('content')
<div class="mx-auto max-w-7xl space-y-6">
    <header class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black tracking-tight text-[#0b1f51]">{{ $title }}</h1>
            <p class="mt-1 text-xs text-slate-500">{{ $report ? 'Tampilkan dan ekspor laporan berdasarkan tanggal arsip dan kategori.' : 'Kelola metadata dan dokumen arsip instansi.' }}</p>
        </div>
        <div class="flex items-center gap-3 text-xs font-bold">
            @if ($viewer->hasArchivePermission('export') && $archives->total())
                <a class="flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 shadow-sm hover:bg-slate-50" href="{{ route('archives.export', request()->only(['search', 'start', 'end', 'category_id', 'status'])) }}">
                    <span class="material-icons-outlined text-base">file_download</span>Ekspor CSV
                </a>
            @endif
            @if (! $report && $viewer->hasArchivePermission('create'))
                <a href="{{ route('archives.create') }}" class="flex items-center gap-2 rounded-xl bg-[#0b1f51] px-4 py-2.5 text-white shadow-sm hover:bg-[#122b6c]">
                    <span class="material-icons-outlined text-base">add</span>Tambah Arsip
                </a>
            @endif
        </div>
    </header>
    @include('components.archive-filters')
    <section class="overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-sm">
        <div class="flex items-center gap-2 border-b border-slate-100 px-5 py-4 text-sm font-bold">
            {{ $report ? 'Hasil laporan' : 'Arsip Digital' }}
            <span class="rounded-full bg-blue-50 px-2.5 py-1 text-xs text-blue-700">{{ $archives->total() }} arsip</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                    <tr><th class="px-5 py-3">Judul arsip</th><th class="p-3">Kategori</th><th class="p-3">Tanggal arsip</th><th class="p-3">Status</th><th class="p-3 text-center">Aksi</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($archives as $archive)
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-5 py-4">
                                <a class="flex items-center gap-3 hover:text-blue-700" href="{{ route('archives.show', $archive) }}">
                                    <span class="material-icons-outlined rounded-lg bg-blue-50 p-2 text-blue-600">{{ $archive->document_path ? 'description' : 'insert_drive_file' }}</span>
                                    <div class="max-w-xs break-words"><p class="font-bold">{{ $archive->document_name }}</p><p class="mt-1 text-[11px] text-slate-500">{{ $archive->number }} &middot; {{ $archive->user?->name ?? 'Sistem' }}</p></div>
                                </a>
                            </td>
                            <td class="p-3">{{ $archive->category?->name ?? 'Tanpa kategori' }}</td>
                            <td class="whitespace-nowrap p-3">{{ ($archive->archive_date ?? $archive->created_at)->format('d/m/Y') }}</td>
                            <td class="p-3"><span class="rounded-full px-2.5 py-1 text-[11px] font-bold {{ match ($archive->status) {
                                'disetujui' => 'bg-emerald-50 text-emerald-700',
                                'ditolak' => 'bg-rose-50 text-rose-700',
                                default => 'bg-amber-50 text-amber-700',
                            } }}">{{ ucfirst($archive->status) }}</span></td>
                            <td class="p-3">
                                <div class="flex items-center justify-center gap-3 font-bold text-blue-600">
                                    <a href="{{ route('archives.show', $archive) }}">Detail</a>
                                    @if ($archive->document_path && $viewer->hasArchivePermission('download'))
                                        <a title="Unduh" href="{{ route('archives.download', $archive) }}"><span class="material-icons-outlined text-lg">download</span></a>
                                    @endif
                                    @if (! $report && $viewer->canManageArchive($archive))
                                        @if (! $archive->document_path && $viewer->hasArchivePermission('upload'))
                                            <a href="{{ route('archives.show', $archive) }}#upload">Upload</a>
                                        @endif
                                        <a href="{{ route('archives.edit', $archive) }}">Edit</a>
                                        <form method="POST" action="{{ route('archives.destroy', $archive) }}" onsubmit="return confirm('Hapus arsip {{ $archive->number }} dan dokumennya?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="text-rose-600">Hapus</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="p-12 text-center text-slate-500">{{ $report ? 'Data laporan tidak tersedia.' : 'Arsip tidak ditemukan.' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($archives->hasPages())<div class="border-t border-slate-100 p-5">{{ $archives->links() }}</div>@endif
    </section>
</div>
@endsection
