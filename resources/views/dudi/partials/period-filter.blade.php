@if ($periods->isNotEmpty())
    <form method="GET" action="{{ url()->current() }}" class="flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-white p-3">
        @foreach (request()->except(['periode_pkl_id', 'page']) as $key => $value)
            @if (is_scalar($value))
                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
            @endif
        @endforeach
        <div>
            <label for="periode_pkl_id" class="mb-1 block text-[11px] font-bold text-slate-600">Periode PKL</label>
            <select id="periode_pkl_id" name="periode_pkl_id" class="min-w-52 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs" onchange="this.form.submit()">
                @foreach ($periods as $periodOption)
                    <option value="{{ $periodOption->id }}" @selected($selectedPeriod?->id === $periodOption->id)>
                        {{ $periodOption->tahun_ajaran }} ({{ $periodOption->status }})
                    </option>
                @endforeach
            </select>
        </div>
        <noscript><button type="submit" class="rounded-lg bg-slate-800 px-3 py-2 text-xs font-bold text-white">Terapkan</button></noscript>
    </form>
@endif
