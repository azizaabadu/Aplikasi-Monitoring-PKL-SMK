<a href="{{ $href }}" class="flex flex-col items-center gap-1 px-2 text-center">
    <span class="flex h-12 w-12 shrink-0 overflow-hidden rounded-xl shadow-md shadow-sky-500/20">
        <img src="{{ asset('images/pkl-id-icon.svg') }}" alt="" aria-hidden="true" class="h-full w-full object-cover">
    </span>
    <span class="min-w-0">
        <span class="block truncate text-[10px] font-medium text-slate-400">{{ $caption }}</span>
    </span>
</a>
