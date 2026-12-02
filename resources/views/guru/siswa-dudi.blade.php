@extends('layouts.guru')

@section('title', 'Siswa Bimbingan & Umpan Balik DUDI - PKL.ID')

@section('content')
<div class="space-y-6">
    <header>
        <h1 class="text-xl font-black text-slate-900">Siswa Bimbingan &amp; Umpan Balik DUDI</h1>
        <p class="mt-1 text-xs text-slate-500">Baca catatan dari mitra DUDI tentang siswa bimbingan Anda.</p>
    </header>

    @if (session('status'))
        <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-semibold text-emerald-800">{{ session('status') }}</div>
    @endif

    <section aria-labelledby="umpan-balik-dudi" class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
            <div>
                <h2 id="umpan-balik-dudi" class="text-lg font-extrabold text-slate-950">Umpan Balik dari DUDI</h2>
                <p class="mt-1 text-sm text-slate-600">Apresiasi, kendala, dan laporan pelanggaran yang ditujukan ke siswa bimbingan Anda.</p>
            </div>
            <div class="flex flex-wrap gap-2 text-xs font-bold">
                <span class="rounded-full bg-rose-50 px-3 py-1.5 text-rose-800">{{ $newFeedbackCount }} belum dibaca</span>
                <span class="rounded-full bg-slate-100 px-3 py-1.5 text-slate-700">{{ $feedbacks->total() }} catatan</span>
            </div>
        </div>

        <div class="space-y-3">
            @forelse ($feedbacks as $feedback)
                <article class="rounded-xl border p-4 {{ $feedback->status === 'baru' ? 'border-rose-200 bg-rose-50/40' : 'border-slate-200 bg-white' }}">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="space-y-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded-full px-2.5 py-1 text-[10px] font-extrabold {{ $feedback->kategori === 'Pelanggaran' ? 'bg-rose-600 text-white' : ($feedback->kategori === 'Kendala' ? 'bg-amber-100 text-amber-900' : 'bg-emerald-100 text-emerald-900') }}">{{ $feedback->kategori }}</span>
                                <span class="rounded-full px-2.5 py-1 text-[10px] font-bold {{ $feedback->status === 'baru' ? 'bg-rose-100 text-rose-800' : 'bg-slate-100 text-slate-700' }}">{{ $feedback->status === 'baru' ? 'Belum dibaca' : 'Sudah dibaca' }}</span>
                            </div>
                            <h3 class="text-sm font-extrabold text-slate-950">{{ $feedback->judul }}</h3>
                        </div>
                        <time class="text-xs text-slate-500">{{ $feedback->created_at?->translatedFormat('d M Y, H:i') }}</time>
                    </div>

                    <dl class="mt-3 grid gap-2 text-xs sm:grid-cols-2">
                        <div>
                            <dt class="font-bold text-slate-500">Siswa</dt>
                            <dd class="mt-0.5 font-semibold text-slate-900">{{ $feedback->siswa?->nama ?? 'Siswa' }} · {{ $feedback->siswa?->kelas }} {{ $feedback->siswa?->jurusan }}</dd>
                        </div>
                        <div>
                            <dt class="font-bold text-slate-500">Mitra DUDI</dt>
                            <dd class="mt-0.5 font-semibold text-slate-900">{{ $feedback->dudi?->nama_dudi ?? 'Mitra tidak tersedia' }}</dd>
                        </div>
                    </dl>

                    <div class="mt-3 rounded-lg bg-white/80 p-3 text-sm leading-relaxed text-slate-700">
                        <p class="whitespace-pre-line">{{ $feedback->deskripsi }}</p>
                    </div>

                    @if ($feedback->status === 'baru')
                        <form method="POST" action="{{ route('guru.feedback-dudi.read', $feedback) }}" class="mt-3">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="rounded-lg bg-slate-900 px-3 py-2 text-xs font-bold text-white transition hover:bg-slate-700">Tandai sudah dibaca</button>
                        </form>
                    @endif
                </article>
            @empty
                <div class="rounded-xl border border-dashed border-slate-300 px-4 py-10 text-center">
                    <p class="text-sm font-bold text-slate-700">Belum ada umpan balik dari DUDI.</p>
                    <p class="mt-1 text-xs text-slate-500">Catatan yang dikirim mitra untuk siswa bimbingan Anda akan muncul di sini.</p>
                </div>
            @endforelse
        </div>

        @if ($feedbacks->hasPages())
            <div>{{ $feedbacks->links() }}</div>
        @endif
    </section>

    <section aria-labelledby="daftar-siswa-dudi" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 p-5">
            <h2 id="daftar-siswa-dudi" class="text-sm font-extrabold text-slate-900">Siswa Bimbingan dan Mitra</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-slate-100 bg-slate-50 text-[10px] font-bold uppercase text-slate-500">
                    <tr>
                        <th scope="col" class="px-4 py-3">Siswa</th>
                        <th scope="col" class="px-4 py-3">Jurusan</th>
                        <th scope="col" class="px-4 py-3">Mitra DUDI</th>
                        <th scope="col" class="px-4 py-3">Kontak Mitra</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse ($siswas as $siswa)
                        <tr>
                            <td class="px-4 py-3 font-bold text-slate-900">{{ $siswa->nama }}</td>
                            <td class="px-4 py-3">{{ $siswa->kelas }} · {{ $siswa->jurusan }}</td>
                            <td class="px-4 py-3">{{ $siswa->dudi?->nama_dudi ?? 'Belum ditetapkan' }}</td>
                            <td class="px-4 py-3">{{ $siswa->dudi?->kontak ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-8 text-center text-slate-500">Belum ada siswa bimbingan yang terhubung.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
