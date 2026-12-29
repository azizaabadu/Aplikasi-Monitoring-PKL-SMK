@if (($partnerSchools ?? collect())->isNotEmpty())
    <form method="GET" action="{{ $action }}" class="flex flex-wrap items-end gap-2">
        @foreach ($hidden ?? [] as $name => $value)
            @if ($value !== null && $value !== '')
                <input type="hidden" name="{{ $name }}" value="{{ $value }}">
            @endif
        @endforeach
        <div>
            <label for="filter-sekolah_id" class="mb-1 block text-[11px] font-bold text-slate-600">Sekolah Mitra</label>
            <select id="filter-sekolah_id" name="sekolah_id" class="min-w-52 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs">
                <option value="">Semua sekolah mitra</option>
                @foreach ($partnerSchools as $partnerSchool)
                    <option value="{{ $partnerSchool->id }}" @selected((int) ($selectedSchoolId ?? 0) === (int) $partnerSchool->id)>{{ $partnerSchool->nama_sekolah }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="rounded-lg bg-slate-800 px-3 py-2 text-xs font-bold text-white hover:bg-slate-900">Terapkan</button>
    </form>
@endif
