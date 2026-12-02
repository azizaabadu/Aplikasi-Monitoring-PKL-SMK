@extends($layout)

@section('title', 'Sertifikat Digital PKL - PKL.ID')

@section('content')
<div class="mx-auto max-w-6xl space-y-5">
    <header><h1 class="text-xl font-black text-slate-900">Sertifikat Digital DUDI</h1><p class="mt-1 text-sm text-slate-600">Sertifikat siswa ditampilkan dengan halaman depan dan belakang.</p></header>
    <section class="grid gap-4 xl:grid-cols-2">
        @forelse ($certificates as $certificate)
            @include('shared.partials.sertifikat-card', ['certificate' => $certificate])
        @empty
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">Belum ada sertifikat digital yang diunggah untuk data yang dapat Anda lihat.</div>
        @endforelse
    </section>
    <div>{{ $certificates->links() }}</div>
</div>
@endsection
