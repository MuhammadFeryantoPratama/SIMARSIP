@extends('layouts.app')
@section('title', 'Metadata Arsip - SIMARSIP')
@section('content')
<div class="mx-auto max-w-4xl space-y-6">
    <h1 class="text-2xl font-black tracking-tight text-[#0b1f51]">{{ $archive ? 'Edit Arsip '.$archive->number : 'Tambah Arsip' }}</h1>
    <form method="POST" action="{{ $archive ? route('archives.update', $archive) : route('archives.store') }}" class="grid gap-5 rounded-2xl border border-slate-200 bg-white p-6 text-xs font-bold shadow-sm sm:grid-cols-2">
        @csrf
        @if ($archive) @method('PATCH') @endif
        <label class="flex flex-col gap-2 sm:col-span-2">Judul arsip
            <input name="title" required maxlength="255" value="{{ old('title', $archive?->document_name) }}" class="rounded-xl border border-slate-200 p-3 text-sm font-medium">
            @error('title')<span class="text-rose-600">{{ $message }}</span>@enderror
        </label>
        <label class="flex flex-col gap-2">Tanggal arsip
            <input name="archive_date" type="date" required value="{{ old('archive_date', ($archive?->archive_date ?? $archive?->created_at ?? today())->format('Y-m-d')) }}" class="rounded-xl border border-slate-200 p-3 font-medium">
        </label>
        <label class="flex flex-col gap-2">Kategori
            <select name="category_id" required class="rounded-xl border border-slate-200 bg-white p-3 font-medium">
                <option value="">Pilih kategori</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected(old('category_id', $archive?->category_id) == $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </label>
        <div class="flex flex-wrap items-center justify-end gap-4 border-t border-slate-100 pt-5 sm:col-span-2">
            @if (! $archive)<p class="mr-auto font-medium text-slate-500">Dokumen dapat diunggah setelah metadata disimpan.</p>@endif
            <a href="{{ url()->previous() }}" class="text-slate-500">Batal</a>
            <button class="rounded-xl bg-[#1877F2] px-5 py-3 text-white">Simpan</button>
        </div>
    </form>
</div>
@endsection
