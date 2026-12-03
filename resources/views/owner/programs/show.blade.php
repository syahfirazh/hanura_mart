@extends('layouts.panel')
@section('title', $program->name)
@section('heading', 'Laporan Program')
@section('actions')
    <a href="{{ route('owner.programs.index') }}" class="btn-press bg-white border border-gold/30 px-4 py-3 rounded-2xl text-sm font-bold"><i class="fa-solid fa-arrow-left mr-1"></i>Semua Program</a>
    <button onclick="window.print()" class="btn-press bg-[#1c170c] text-gold px-4 py-3 rounded-2xl text-sm font-bold"><i class="fa-solid fa-print mr-1"></i>Cetak</button>
@endsection
@section('content')
@include('programs._info', ['program' => $program])
<h2 class="font-display font-extrabold text-xl mt-8 mb-4">Hasil Penjualan</h2>
@include('programs._report', ['program' => $program, 's' => $s, 'orders' => $orders, 'viewer' => 'owner'])
@endsection
