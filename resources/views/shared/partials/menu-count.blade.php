@if (($count ?? 0) > 0)
    <span data-menu-count="{{ $menu ?? 'update' }}" aria-label="{{ number_format($count) }} pembaruan belum dibaca" class="ml-auto flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full bg-rose-500 px-1 text-[9px] font-extrabold leading-none text-white">
        {{ $count > 99 ? '99+' : $count }}
    </span>
@endif
