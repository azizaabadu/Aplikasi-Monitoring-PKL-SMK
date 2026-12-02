@extends($layout)

@section('title', 'Hasil Pencarian - PKL.ID')

@section('content')
<div class="mx-auto max-w-5xl space-y-5">
    <header>
        <h1 class="text-xl font-black text-slate-900">Hasil Pencarian</h1>
        <p class="mt-1 text-sm text-slate-600">Hasil untuk <strong>{{ $query }}</strong></p>
    </header>

    <section class="space-y-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        @forelse ($results as $result)
            <a href="{{ $result['url'] }}" class="block rounded-xl border border-slate-200 p-4 transition hover:border-sky-300 hover:bg-sky-50/40">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="text-[10px] font-extrabold uppercase tracking-wide text-sky-700">{{ $result['type'] }}</span>
                    <i class="fa-solid fa-arrow-up-right-from-square text-xs text-slate-400" aria-hidden="true"></i>
                </div>
                <h2 class="mt-1 text-sm font-bold text-slate-900">{{ $result['title'] }}</h2>
                <p class="mt-1 whitespace-pre-line text-xs leading-relaxed text-slate-600">{{ $result['detail'] }}</p>
            </a>
        @empty
            <div class="rounded-xl border border-dashed border-slate-300 p-8 text-center">
                <p class="text-sm font-bold text-slate-700">Tidak ada hasil yang cocok.</p>
                <p class="mt-1 text-xs text-slate-500">Coba kata kunci lain seperti nama siswa, NIS, mitra, atau isi logbook.</p>
            </div>
        @endforelse
    </section>
</div>
@endsection
