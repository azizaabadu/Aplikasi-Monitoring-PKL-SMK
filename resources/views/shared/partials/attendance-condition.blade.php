@php
    $healthLabel = match ($attendance->kondisi) {
        'baik' => 'Baik & Sehat',
        'kurang_sehat' => 'Kurang Sehat',
        default => null,
    };
    $hasFieldIssue = (bool) $attendance->ada_kendala || $attendance->kondisi === 'ada_kendala';
@endphp

<span class="inline-flex flex-wrap items-center gap-x-1">
    @if ($healthLabel)
        <span class="{{ $attendance->kondisi === 'kurang_sehat' ? 'font-semibold text-amber-700' : 'font-semibold text-emerald-700' }}">{{ $healthLabel }}</span>
    @elseif (! $hasFieldIssue)
        <span class="text-slate-500">Tidak dilaporkan</span>
    @endif
    @if ($hasFieldIssue)
        @if ($healthLabel)
            <span aria-hidden="true" class="text-slate-400">·</span>
        @endif
        <span class="font-semibold text-rose-700">Ada kendala lapangan</span>
    @endif
</span>
