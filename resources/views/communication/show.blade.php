@extends($layout)

@section('title', 'Percakapan - Portal PKL')

@section('content')
@php
    $isParent = (int) $conversation->orang_tua_id === (int) auth()->id();
    $otherParticipant = $isParent ? $conversation->penerima : $conversation->orangTua;
    $participantLabel = $isParent
        ? ($conversation->peran_penerima === 'guru' ? 'Guru pembimbing' : 'Pembimbing tempat PKL')
        : 'Orang tua/wali';
@endphp
<div class="mx-auto max-w-4xl space-y-5">
    <header class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <a href="{{ route($routePrefix.'.pesan.index') }}" class="inline-flex min-h-11 items-center gap-2 text-sm font-bold text-sky-900 underline decoration-sky-300 underline-offset-4">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Kembali ke daftar pesan
        </a>
        <h1 class="mt-4 text-xl font-black text-slate-950">{{ $conversation->siswa->nama }}</h1>
        <p class="mt-1 text-sm text-slate-700">{{ $participantLabel }}: {{ $otherParticipant->name }}</p>
        <p class="mt-2 text-sm text-slate-600">Percakapan pribadi antara orang tua dan pembimbing yang dituju.</p>
    </header>

    <section aria-label="Isi percakapan" class="space-y-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
        @forelse ($conversation->messages as $message)
            @php($isOwnMessage = (int) $message->pengirim_id === (int) auth()->id())
            <article class="flex {{ $isOwnMessage ? 'justify-end' : 'justify-start' }}">
                <div class="max-w-[90%] rounded-2xl border p-4 sm:max-w-[75%] {{ $isOwnMessage ? 'border-sky-200 bg-sky-50' : 'border-slate-200 bg-slate-50' }}">
                    <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1">
                        <p class="text-sm font-extrabold text-slate-900">{{ $isOwnMessage ? 'Anda' : $message->pengirim->name }}</p>
                        <time class="text-xs text-slate-500">{{ $message->created_at->translatedFormat('d M Y, H:i') }}</time>
                    </div>
                    <p class="mt-2 whitespace-pre-wrap break-words text-base leading-relaxed text-slate-800">{{ $message->isi }}</p>
                    @if ($isOwnMessage)
                        <p class="mt-2 text-xs text-slate-600">{{ $message->dibaca_pada ? 'Sudah dibaca' : 'Terkirim' }}</p>
                    @endif
                </div>
            </article>
        @empty
            <p class="rounded-xl bg-slate-50 p-4 text-sm text-slate-600">Belum ada pesan dalam percakapan ini.</p>
        @endforelse
    </section>

    <form action="{{ route($routePrefix.'.pesan.reply', $conversation) }}" method="POST" class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        @csrf
        <div>
            <label for="balasan-pesan" class="mb-2 block text-sm font-bold text-slate-800">Tulis balasan</label>
            <textarea id="balasan-pesan" name="isi" rows="4" maxlength="3000" required class="w-full rounded-xl border border-slate-300 px-4 py-3 text-base leading-relaxed text-slate-900 focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20" placeholder="Ketik pesan Anda di sini.">{{ old('isi') }}</textarea>
            @error('isi')
                <p class="mt-2 text-sm font-semibold text-rose-700">{{ $message }}</p>
            @enderror
        </div>
        <button type="submit" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-[#0F1E38] px-5 text-sm font-bold text-white transition hover:bg-[#1E3A6D] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-700">
            <i class="fa-regular fa-paper-plane" aria-hidden="true"></i> Kirim balasan
        </button>
    </form>
</div>
@endsection
