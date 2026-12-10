@extends('layouts.admin')

@section('title', 'Rekapitulasi Nilai Akhir PKL & Sertifikasi Industri - Portal PKL.ID')

@section('content')
  <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs" aria-labelledby="page-title">
    <h1 id="page-title" class="text-xl font-bold text-slate-900">Rekapitulasi Nilai dan Sertifikat</h1>
    <p class="mt-2 text-sm text-slate-600">Halaman ini belum menampilkan data penilaian atau sertifikat dari database.</p>
    <a href="{{ route('admin.rubrik-penilaian') }}" class="mt-4 inline-flex rounded-lg border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-500">Panduan Penilaian DUDI</a>
  </section>
@endsection
