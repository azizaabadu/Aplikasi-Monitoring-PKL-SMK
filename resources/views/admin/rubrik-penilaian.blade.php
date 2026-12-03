@extends('layouts.admin')

@section('title', 'Rubrik Penilaian DUDI - PKL.ID')

@section('content')
    <div class="mx-auto max-w-6xl space-y-4">
        <header class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Panduan Penilaian DUDI</h1>
                <p class="mt-1 text-sm leading-relaxed text-slate-600">Acuan rentang nilai teknis dan nonteknis siswa (0–100).</p>
            </div>
            <a href="{{ route('admin.rekapitulasi-nilai') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-slate-600 transition hover:text-sky-700">
                <i class="fa-solid fa-arrow-left text-xs" aria-hidden="true"></i>
                Kembali ke rekap
            </a>
        </header>

        @if (session('status'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800" role="status">
                <i class="fa-solid fa-circle-check mr-1.5" aria-hidden="true"></i>{{ session('status') }}
            </div>
        @endif

        <section aria-label="Panduan rentang nilai" class="grid gap-4 lg:grid-cols-2">
            @foreach ($komponenRubrik as $component => $label)
                <article class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                    <div class="border-b border-slate-200 px-4 py-3">
                        <h2 class="font-bold text-slate-900">{{ $label }}</h2>
                    </div>
                    <ol class="divide-y divide-slate-100 px-4">
                        @forelse ($rubrikPenilaian->get($component, collect()) as $range)
                            <li class="grid grid-cols-[5.5rem_minmax(0,1fr)] items-start gap-3 py-3">
                                <span class="text-sm font-semibold tabular-nums text-slate-700">
                                    {{ $range->nilai_min }}–{{ $range->nilai_max }}
                                </span>
                                <p class="text-sm leading-relaxed text-slate-600">{{ $range->deskripsi }}</p>
                            </li>
                        @empty
                            <li class="py-4 text-sm text-slate-500">Rubrik belum diatur. Silakan atur rentang di bagian bawah.</li>
                        @endforelse
                    </ol>
                </article>
            @endforeach
        </section>

        <p class="text-sm text-slate-500">Setiap komponen mencakup nilai 0–100 tanpa celah atau rentang yang tumpang tindih.</p>

        <details class="group overflow-hidden rounded-xl border border-slate-200 bg-white" @if ($errors->any()) open @endif>
            <summary class="flex cursor-pointer list-none items-center justify-between gap-4 px-4 py-4">
                <span>
                    <span class="block font-bold text-slate-900">Atur rentang nilai</span>
                    <span class="mt-1 block text-sm text-slate-500">Ubah rentang atau kriteria yang digunakan pembimbing DUDI.</span>
                </span>
                <span class="inline-flex shrink-0 items-center gap-2 text-sm font-semibold text-sky-700">
                    Edit
                    <i class="fa-solid fa-chevron-down text-xs transition group-open:rotate-180" aria-hidden="true"></i>
                </span>
            </summary>

            <div class="border-t border-slate-200 p-4">
                @if ($errors->any())
                    <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                        Periksa kembali isian. Rentang harus mencakup nilai 0–100 tanpa celah atau tumpang tindih.
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.rubrik-penilaian.update') }}" class="space-y-4">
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

                        <fieldset class="space-y-3 border-b border-slate-200 pb-4 last:border-0 last:pb-0">
                            <legend class="font-bold text-slate-900">{{ $label }}</legend>
                            <p class="text-sm text-slate-500">Atur empat rentang nilai dan kriterianya.</p>
                            @error('rubrik.'.$component)
                                <p class="rounded-lg bg-rose-50 px-3 py-2 text-sm font-semibold text-rose-700" role="alert">{{ $message }}</p>
                            @enderror

                            @foreach ($ranges as $index => $range)
                                <div class="grid gap-3 border-b border-slate-100 py-3 last:border-0 md:grid-cols-[minmax(120px,150px)_minmax(120px,150px)_minmax(0,1fr)]">
                                    <p class="text-sm font-semibold text-slate-700 md:col-span-3">Rentang {{ $index + 1 }}</p>
                                    <div>
                                        <label for="{{ $component }}-min-{{ $index }}" class="mb-1 block text-sm font-medium text-slate-600">Nilai minimum</label>
                                        <input id="{{ $component }}-min-{{ $index }}" name="rubrik[{{ $component }}][{{ $index }}][nilai_min]" type="number" min="0" max="100" required value="{{ $range['nilai_min'] ?? '' }}" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
                                        @error('rubrik.'.$component.'.'.$index.'.nilai_min')
                                            <span class="mt-1 block text-xs text-rose-700">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    <div>
                                        <label for="{{ $component }}-max-{{ $index }}" class="mb-1 block text-sm font-medium text-slate-600">Nilai maksimum</label>
                                        <input id="{{ $component }}-max-{{ $index }}" name="rubrik[{{ $component }}][{{ $index }}][nilai_max]" type="number" min="0" max="100" required value="{{ $range['nilai_max'] ?? '' }}" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
                                        @error('rubrik.'.$component.'.'.$index.'.nilai_max')
                                            <span class="mt-1 block text-xs text-rose-700">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    <div>
                                        <label for="{{ $component }}-description-{{ $index }}" class="mb-1 block text-sm font-medium text-slate-600">Kriteria penilaian</label>
                                        <textarea id="{{ $component }}-description-{{ $index }}" name="rubrik[{{ $component }}][{{ $index }}][deskripsi]" required maxlength="1000" rows="2" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">{{ $range['deskripsi'] ?? '' }}</textarea>
                                        @error('rubrik.'.$component.'.'.$index.'.deskripsi')
                                            <span class="mt-1 block text-xs text-rose-700">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>
                            @endforeach
                        </fieldset>
                    @endforeach

                    <div class="flex flex-col gap-3 border-t border-slate-200 pt-4 sm:flex-row sm:items-center sm:justify-between">
                        <p class="text-sm text-slate-500">Perubahan langsung menjadi acuan penilaian DUDI.</p>
                        <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#13294B] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#1E3F73]">
                            <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
                            Simpan perubahan
                        </button>
                    </div>
                </form>
            </div>
        </details>
    </div>
@endsection
