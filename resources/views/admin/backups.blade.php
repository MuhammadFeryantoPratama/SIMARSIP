@extends('layouts.app')
@section('title', 'Backup Data - SIMARSIP')
@section('content')
<div class="mx-auto max-w-7xl space-y-6">
    <header>
        <h1 class="text-2xl font-black tracking-tight text-[#0b1f51]">Backup Data</h1>
        <p class="mt-1 text-xs text-slate-500">Backup otomatis dijadwalkan setiap hari pukul 04.00 WIB melalui Laravel Scheduler.</p>
    </header>
    <div class="grid gap-5 lg:grid-cols-2">
        <form method="POST" action="{{ route('admin.backups.store') }}" class="flex flex-col items-start gap-4 rounded-2xl bg-[#0b1f51] p-6 text-white shadow-sm">
            @csrf
            <span class="material-icons-outlined rounded-xl bg-white/10 p-3">backup</span>
            <h2 class="text-base font-bold">Cadangkan data SIMARSIP</h2>
            <p class="text-xs leading-5 text-blue-100">Simpan akun, hak akses, kategori, arsip, riwayat aktivitas, dan dokumen dalam ZIP terenkripsi. Unduh salinannya untuk disimpan di lokasi lain.</p>
            <button class="mt-auto rounded-xl bg-white px-4 py-2.5 text-xs font-bold text-[#0b1f51] hover:bg-blue-50">Backup Sekarang</button>
        </form>
        <form action="{{ route('admin.backups.restore') }}" method="POST" enctype="multipart/form-data" class="flex flex-col items-start gap-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm" onsubmit="return confirm('Ganti data SIMARSIP dengan isi backup dan keluar dari akun?')">
            @csrf
            <h2 class="text-base font-bold">Pulihkan dari file ZIP</h2>
            <p class="text-xs leading-5 text-slate-500">Gunakan backup dari instalasi ini dengan kunci aplikasi yang sama. Untuk file besar, pilih Restore dari riwayat.</p>
            <input type="file" name="backup" aria-label="File backup" accept=".zip" required class="w-full rounded-xl border border-slate-200 p-3 text-xs file:mr-3 file:font-bold file:text-blue-700">
            <label class="flex items-center gap-2 text-xs text-slate-600"><input type="checkbox" name="confirmation" required> Saya memahami data saat ini akan diganti.</label>
            <button class="mt-auto rounded-xl bg-[#1877F2] px-5 py-2.5 text-xs font-bold text-white">Restore</button>
        </form>
    </div>
    <section class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
        <h2 class="p-5 text-sm font-bold">Riwayat Backup dan Restore</h2>
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500"><tr><th class="p-4">Waktu (WIB)</th><th>Jenis</th><th>Status</th><th>File</th><th>Tindakan</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($runs as $run)
                    <tr>
                        <td class="whitespace-nowrap p-4">{{ \Illuminate\Support\Carbon::parse($run->created_at)->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') }}</td>
                        <td>{{ $run->type }}</td>
                        <td><span class="rounded-full px-2 py-1 font-bold {{ $run->status === 'Berhasil' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">{{ $run->status }}</span></td>
                        <td class="p-3">{{ $run->filename ?? '-' }}</td>
                        <td>
                            @if ($run->filename)
                                <form action="{{ route('admin.backups.restore') }}" method="POST" class="flex gap-3 pr-4 font-bold" onsubmit="return confirm('Pulihkan backup {{ $run->filename }}? Data saat ini akan diganti dan Anda akan keluar dari akun.')">
                                    @csrf
                                    <input type="hidden" name="run" value="{{ $run->id }}">
                                    <input type="hidden" name="confirmation" value="1">
                                    <a class="text-blue-600" href="{{ route('admin.backups.download', $run->id) }}">Unduh</a>
                                    <button class="text-slate-700">Restore</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="p-10 text-center text-slate-500">Belum ada riwayat backup.</td></tr>
                @endforelse
            </tbody>
        </table>
        @if ($runs->hasPages())<div class="p-5">{{ $runs->links() }}</div>@endif
    </section>
</div>
@endsection
