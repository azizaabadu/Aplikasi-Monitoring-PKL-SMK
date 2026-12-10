@extends('layouts.orangtua')

@section('title', 'Kirim Pesan ke Pembimbing')

@section('content')
<div class="mx-auto max-w-3xl space-y-5">
    <header class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <a href="{{ route('orangtua.pesan.index') }}" class="inline-flex min-h-11 items-center gap-2 text-sm font-bold text-sky-900 underline decoration-sky-300 underline-offset-4">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Kembali ke pesan
        </a>
        <h1 class="mt-4 text-2xl font-black text-slate-950">Pesan {{ $recipientLabel }}</h1>
        <p class="mt-2 text-sm leading-relaxed text-slate-700">
            Untuk {{ $student->nama }} · Kepada {{ $recipient->name }}.
            Percakapan ini hanya dapat dibaca oleh akun orang tua dan pembimbing yang dituju.
        </p>
    </header>

    <form action="{{ route('orangtua.pesan.store', ['siswa' => $student, 'recipientRole' => $recipientRole]) }}" method="POST" class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        @csrf
        <div>
            <label for="isi-pesan" class="mb-2 block text-sm font-bold text-slate-800">Pesan</label>
            <textarea id="isi-pesan" name="isi" rows="6" maxlength="3000" required class="w-full rounded-xl border border-slate-300 px-4 py-3 text-base leading-relaxed text-slate-900 focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20" placeholder="Tuliskan pertanyaan atau informasi yang ingin disampaikan.">{{ old('isi') }}</textarea>
            @error('isi')
                <p class="mt-2 text-sm font-semibold text-rose-700">{{ $message }}</p>
            @enderror
        </div>
        <p class="text-sm text-slate-600">Jangan kirim informasi rahasia seperti kata sandi atau data keuangan.</p>
        <button type="submit" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-[#0F1E38] px-5 text-sm font-bold text-white transition hover:bg-[#1E3A6D] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-700">
            <i class="fa-regular fa-paper-plane" aria-hidden="true"></i> Kirim pesan
        </button>
    </form>
</div>
@endsection
