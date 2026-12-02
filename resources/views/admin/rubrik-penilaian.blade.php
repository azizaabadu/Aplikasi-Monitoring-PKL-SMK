@extends('layouts.admin')

@section('title', 'Rubrik Penilaian DUDI - PKL.ID')

@section('content')
    <div class="mx-auto max-w-6xl space-y-5">
        <header>
            <p class="text-xs font-semibold text-slate-500">Admin <span class="px-1">/</span> Penilaian</p>
            <h1 class="mt-1 text-2xl font-black text-slate-900">Rubrik Penilaian DUDI</h1>
            <p class="mt-1 text-sm text-slate-500">Atur rentang nilai dan artinya untuk setiap komponen. Rentang tiap komponen harus mencakup nilai 0–100 tanpa celah atau tumpang tindih.</p>
        </header>

        @if (session('status'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800" role="status">{{ session('status') }}</div>
        @endif

        <form method="POST" action="{{ route('admin.rubrik-penilaian.update') }}" class="space-y-5">
            @csrf
            @method('PUT')

            @foreach ($komponenRubrik as $component => $label)
                @php
                    $storedRanges = $rubrikPenilaian->get($component, collect())->map(fn ($range): array => [
                        'nilai_min' => $range->nilai_min,
                        'nilai_max' => $range->nilai_max,
                        'deskripsi' => $range->deskripsi,
                    ])->all();
                    $ranges = old('rubrik.'.$component, $storedRanges);
                @endphp

                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <h2 class="text-sm font-black text-slate-900">{{ $label }}</h2>
                    @error('rubrik.'.$component)
                        <p class="mt-2 text-xs font-semibold text-rose-700" role="alert">{{ $message }}</p>
                    @enderror

                    <div class="mt-4 space-y-3">
                        @foreach ($ranges as $index => $range)
                            <div class="grid gap-3 rounded-xl bg-slate-50 p-3 md:grid-cols-[120px_120px_minmax(0,1fr)]">
                                <div>
                                    <label for="{{ $component }}-min-{{ $index }}" class="mb-1 block text-[11px] font-bold text-slate-700">Nilai minimum</label>
                                    <input id="{{ $component }}-min-{{ $index }}" name="rubrik[{{ $component }}][{{ $index }}][nilai_min]" type="number" min="0" max="100" required value="{{ $range['nilai_min'] ?? '' }}" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm">
                                    @error('rubrik.'.$component.'.'.$index.'.nilai_min')
                                        <span class="mt-1 block text-[10px] text-rose-700">{{ $message }}</span>
                                    @enderror
                                </div>
                                <div>
                                    <label for="{{ $component }}-max-{{ $index }}" class="mb-1 block text-[11px] font-bold text-slate-700">Nilai maksimum</label>
                                    <input id="{{ $component }}-max-{{ $index }}" name="rubrik[{{ $component }}][{{ $index }}][nilai_max]" type="number" min="0" max="100" required value="{{ $range['nilai_max'] ?? '' }}" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm">
                                    @error('rubrik.'.$component.'.'.$index.'.nilai_max')
                                        <span class="mt-1 block text-[10px] text-rose-700">{{ $message }}</span>
                                    @enderror
                                </div>
                                <div>
                                    <label for="{{ $component }}-description-{{ $index }}" class="mb-1 block text-[11px] font-bold text-slate-700">Arti / kriteria</label>
                                    <textarea id="{{ $component }}-description-{{ $index }}" name="rubrik[{{ $component }}][{{ $index }}][deskripsi]" required maxlength="1000" rows="2" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm">{{ $range['deskripsi'] ?? '' }}</textarea>
                                    @error('rubrik.'.$component.'.'.$index.'.deskripsi')
                                        <span class="mt-1 block text-[10px] text-rose-700">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endforeach

            <button type="submit" class="rounded-xl bg-[#13294B] px-5 py-3 text-sm font-extrabold text-white hover:bg-[#1E3F73]">Simpan rubrik</button>
        </form>
    </div>
@endsection
