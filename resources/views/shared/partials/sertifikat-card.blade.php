<article class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
    <header class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 pb-3">
        <div><h2 class="text-sm font-black text-slate-900">{{ $certificate->siswa?->nama ?? 'Siswa' }}</h2><p class="mt-1 text-xs text-slate-600">{{ $certificate->dudi?->nama_dudi ?? 'DUDI' }} · NIS {{ $certificate->siswa?->nis ?? '-' }}</p></div>
        <div class="text-right text-xs text-slate-500">{{ $certificate->nomor ?: 'Tanpa nomor' }}<br>{{ $certificate->tanggal_terbit?->translatedFormat('d F Y') ?? 'Tanggal belum diisi' }}</div>
    </header>
    <div class="grid gap-3 sm:grid-cols-2">
        @foreach (['depan' => 'Halaman Depan', 'belakang' => 'Halaman Belakang'] as $side => $label)
            @php($path = $side === 'depan' ? $certificate->halaman_depan : $certificate->halaman_belakang)
            @php($fileUrl = route('sertifikat.file', [$certificate, $side]))
            <div class="space-y-2">
                <h3 class="text-xs font-bold text-slate-700">{{ $label }}</h3>
                @if (strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'pdf')
                    <iframe src="{{ $fileUrl }}" title="{{ $label }} sertifikat {{ $certificate->siswa?->nama }}" class="h-64 w-full rounded-xl border border-slate-200"></iframe>
                @else
                    <a href="{{ $fileUrl }}" target="_blank" rel="noopener" class="block overflow-hidden rounded-xl border border-slate-200 bg-slate-50"><img src="{{ $fileUrl }}" alt="{{ $label }} sertifikat {{ $certificate->siswa?->nama }}" class="h-64 w-full object-contain"></a>
                @endif
                <a href="{{ $fileUrl }}" target="_blank" rel="noopener" class="inline-flex text-xs font-bold text-sky-700 hover:underline">Buka {{ strtolower($label) }}</a>
            </div>
        @endforeach
    </div>
    @if ($certificate->catatan)<p class="rounded-lg bg-slate-50 p-3 text-xs text-slate-600">{{ $certificate->catatan }}</p>@endif
</article>
