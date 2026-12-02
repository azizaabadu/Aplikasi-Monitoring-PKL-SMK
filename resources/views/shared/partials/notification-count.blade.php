@if (($jumlahPemberitahuanBelumDibaca ?? 0) > 0)
  <span class="absolute -right-1 -top-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-rose-600 px-1 text-[9px] font-extrabold leading-none text-white ring-2 ring-white" aria-hidden="true">
    {{ $jumlahPemberitahuanBelumDibaca > 99 ? '99+' : $jumlahPemberitahuanBelumDibaca }}
  </span>
@endif
