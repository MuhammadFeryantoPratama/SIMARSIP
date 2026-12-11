@extends('layouts.app')

@section('title', 'Profil Saya - SIMARSIP')

@section('content')
<div class="max-w-7xl mx-auto space-y-6">
    <div>
        <h1 class="text-2xl font-black text-[#0b1f51] tracking-tight">Profil Saya</h1>
        <p class="text-xs text-slate-500 mt-1">Lihat informasi akun dan perbarui data pribadi Anda.</p>
    </div>
    <div class="grid items-start gap-6 lg:grid-cols-3">
        <section class="rounded-2xl border border-slate-200/90 bg-white p-6 shadow-sm">
            <div class="flex items-center gap-3 border-b border-slate-100 pb-5">
                <span class="material-icons-outlined rounded-xl bg-blue-50 p-3 text-blue-600">person_outline</span>
                <h2 class="break-all text-sm font-bold text-slate-800">{{ $profile->name }}</h2>
            </div>
            <dl class="mt-5 space-y-5 text-xs">
                <div>
                    <dt class="mb-1.5 text-slate-500">Username</dt>
                    <dd class="break-all font-semibold">{{ $profile->username }}</dd>
                </div>
                <div>
                    <dt class="mb-2 text-slate-500">Role</dt>
                    <dd class="inline-block rounded-full bg-blue-50 px-3 py-1 font-bold text-blue-700">{{ $profile->role->name }}</dd>
                </div>
            </dl>
        </section>
        <form method="POST" action="{{ route('profile.update') }}" class="space-y-5 rounded-2xl border border-slate-200/90 bg-white p-6 shadow-sm lg:col-span-2">
            @csrf
            @method('PATCH')
            <h2 class="border-b border-slate-100 pb-4 text-sm font-black">Informasi Pribadi</h2>
            @foreach (['name' => 'Nama lengkap', 'email' => 'Email'] as $field => $label)
                <div>
                    <label for="{{ $field }}" class="mb-2 block text-xs font-bold text-slate-700">{{ $label }}</label>
                    <input id="{{ $field }}" name="{{ $field }}" type="{{ $field === 'email' ? 'email' : 'text' }}"
                        value="{{ old($field, $profile->$field) }}" autocomplete="{{ $field }}" required maxlength="255"
                        class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                    @error($field)
                        <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
            @endforeach
            <div class="flex justify-end border-t border-slate-100 pt-5">
                <button class="flex items-center gap-2 rounded-xl bg-[#1877F2] px-5 py-2.5 text-xs font-bold text-white shadow-sm hover:bg-blue-700">
                    <span class="material-icons-outlined text-base">save</span> Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
