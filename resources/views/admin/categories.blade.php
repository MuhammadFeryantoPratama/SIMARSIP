@extends('layouts.app')
@section('title', 'Kategori Arsip - SIMARSIP')
@section('content')
<div class="mx-auto max-w-7xl space-y-6">
    <header>
        <h1 class="text-2xl font-black tracking-tight text-[#0b1f51]">Kategori Arsip</h1>
        <p class="mt-1 text-xs text-slate-500">Kelola klasifikasi dokumen. Hanya kategori tanpa arsip yang dapat dihapus.</p>
    </header>
    <form class="flex flex-wrap items-end gap-4 rounded-2xl border border-slate-200 bg-white p-5 text-xs font-bold shadow-sm" method="POST" action="{{ route('admin.categories.store') }}">
        @csrf
        <label class="flex flex-1 flex-col gap-2">Nama kategori
            <input name="name" required maxlength="255" placeholder="Contoh: Surat Keputusan" class="rounded-xl border border-slate-200 p-3 font-medium">
        </label>
        <button class="rounded-xl bg-[#0b1f51] px-5 py-3 text-white">Tambah Kategori</button>
    </form>
    <section class="divide-y divide-slate-100 rounded-2xl border border-slate-200 bg-white text-xs shadow-sm">
        @forelse ($categories as $category)
            <div class="flex flex-wrap items-center gap-4 p-5">
                <span class="material-icons-outlined rounded-xl bg-blue-50 p-2 text-blue-600">folder_open</span>
                <form method="POST" action="{{ route('admin.categories.update', $category) }}" class="flex flex-1 items-center gap-4">
                    @csrf
                    @method('PATCH')
                    <input name="name" aria-label="Edit {{ $category->name }}" required maxlength="255" value="{{ $category->name }}" class="min-w-0 flex-1 rounded-lg border border-slate-200 p-2.5 font-semibold">
                    <span class="text-slate-500">{{ $category->archives_count }} arsip</span>
                    <button class="font-bold text-blue-600">Simpan</button>
                </form>
                <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" onsubmit="return confirm('Hapus kategori ini?')">
                    @csrf
                    @method('DELETE')
                    <button @disabled($category->archives_count > 0) class="font-bold text-rose-600 disabled:text-slate-300">Hapus</button>
                </form>
            </div>
        @empty
            <p class="p-10 text-center text-slate-500">Belum ada kategori arsip.</p>
        @endforelse
    </section>
</div>
@endsection
