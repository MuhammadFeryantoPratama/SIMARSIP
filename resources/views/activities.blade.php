@extends('layouts.app')

@section('title', 'Riwayat Aktivitas - SIMARSIP')

@section('content')
<div class="max-w-7xl mx-auto space-y-6">
    <div>
        <h1 class="text-2xl font-black text-[#0b1f51] tracking-tight">Riwayat Aktivitas</h1>
        <p class="text-xs text-slate-500 mt-1">Telusuri penambahan, perubahan, penghapusan, dan unduhan arsip. Waktu ditampilkan dalam UTC.</p>
    </div>
    <section class="overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-sm">
        <form action="{{ route('activities.index') }}" class="flex flex-wrap items-end gap-4 border-b border-slate-100 p-5 text-xs font-semibold">
            @foreach (['start' => 'Tanggal awal', 'end' => 'Tanggal akhir'] as $field => $label)
                <label class="flex flex-col gap-2 text-slate-700">
                    {{ $label }}
                    <input type="date" name="{{ $field }}" value="{{ request($field) }}" class="rounded-xl border border-slate-200 px-3 py-2 font-medium focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                </label>
            @endforeach
            <button class="flex items-center gap-2 rounded-xl bg-[#0b1f51] px-4 py-2.5 font-bold text-white hover:bg-[#122b6c]">
                <span class="material-icons-outlined text-base">filter_list</span> Terapkan Filter
            </button>
            <a href="{{ route('activities.index') }}" class="py-2.5 text-blue-600 hover:underline">Reset</a>
        </form>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Waktu (UTC)</th>
                        <th class="px-5 py-3">Pengguna</th>
                        <th class="px-5 py-3">Aktivitas</th>
                        <th class="px-5 py-3">Arsip</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($activities as $activity)
                        <tr class="hover:bg-slate-50">
                            <td class="whitespace-nowrap px-5 py-4 tabular-nums">{{ $activity->created_at->format('d/m/Y H:i:s') }}</td>
                            <td class="max-w-60 break-words px-5 py-4">
                                <p class="font-bold">{{ $activity->actor_name }}</p>
                                <p class="mt-1 text-slate-500">{{ $activity->username }}</p>
                            </td>
                            <td class="px-5 py-4">
                                <span class="whitespace-nowrap rounded-full px-2.5 py-1 text-[11px] font-bold {{ match ($activity->action) {
                                    'Tambah arsip' => 'bg-emerald-50 text-emerald-700',
                                    'Hapus arsip' => 'bg-rose-50 text-rose-700',
                                    'Edit arsip' => 'bg-amber-50 text-amber-700',
                                    default => 'bg-blue-50 text-blue-700',
                                } }}">{{ $activity->action }}</span>
                            </td>
                            <td class="max-w-sm break-words px-5 py-4 font-semibold">{{ $activity->archive_name }} <span class="text-slate-400">#{{ $activity->archive_id }}</span></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-14 text-center text-slate-500">
                                <span class="material-icons-outlined mb-2 block text-3xl text-slate-300">history</span>
                                <p>{{ request()->anyFilled(['start', 'end']) ? 'Tidak ada aktivitas pada periode ini.' : 'Riwayat aktivitas belum tersedia.' }}</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($activities->hasPages())
            <div class="border-t border-slate-100 p-5">{{ $activities->onEachSide(1)->links() }}</div>
        @endif
    </section>
</div>
@endsection
