<form method="GET" action="{{ url()->current() }}" class="flex flex-wrap items-end gap-3 rounded-2xl border border-slate-200 bg-white p-5 text-xs font-semibold text-slate-700 shadow-sm">
    <label class="flex min-w-48 flex-1 flex-col gap-2">Cari arsip
        <input type="search" name="search" value="{{ request('search') }}" placeholder="Judul atau ARS-001" class="rounded-xl border border-slate-200 px-3 py-2.5 font-medium">
    </label>
    <label class="flex flex-col gap-2">Kategori
        <select name="category_id" class="max-w-56 rounded-xl border border-slate-200 bg-white px-3 py-2.5 font-medium">
            <option value="">Semua kategori</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected(request('category_id') == $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
    </label>
    <label class="flex flex-col gap-2">Status
        <select name="status" class="rounded-xl border border-slate-200 bg-white px-3 py-2.5 font-medium">
            <option value="">Semua status</option>
            @foreach (['menunggu', 'disetujui', 'ditolak'] as $status)
                <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
            @endforeach
        </select>
    </label>
    @foreach (['start' => 'Tanggal awal', 'end' => 'Tanggal akhir'] as $field => $label)
        <label class="flex flex-col gap-2">{{ $label }}
            <input type="date" name="{{ $field }}" value="{{ request($field) }}" class="rounded-xl border border-slate-200 px-3 py-2.5 font-medium">
        </label>
    @endforeach
    <button class="rounded-xl bg-[#1877F2] px-4 py-2.5 font-bold text-white hover:bg-blue-700">{{ $report ? 'Tampilkan' : 'Cari' }}</button>
    <a class="py-2.5 text-blue-600" href="{{ url()->current() }}">Reset</a>
</form>
