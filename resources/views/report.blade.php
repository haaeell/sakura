@extends('layout')
@section('title','Laporan')
@push('head')
<link rel="stylesheet" href="/dashboard.css">
<link rel="stylesheet" href="/report.css">
@endpush
@section('content')
@php
$start=\Carbon\Carbon::parse($from);
$end=\Carbon\Carbon::parse($to);
$total=$daily->sum('total');
$done=$daily->sum('selesai');
$peak=max(1,$daily->max('total'));
@endphp
<div class="row">
<div><h2>Laporan Kunjungan</h2>
<small>Klinik Sakura Indramayu · {{$start->locale('id')->translatedFormat('j M Y')}} – {{$end->locale('id')->translatedFormat('j M Y')}} · {{request('type')?:'Semua jenis'}} · {{request('inst')?:'Semua instansi'}}</small></div>
<div class="line tools">
@can('reports.print')<a class="soft" target="_blank" href="{{request()->fullUrlWithQuery(['print'=>1])}}"><i data-lucide="printer"></i>Cetak / PDF</a>@endcan
@can('reports.export')
<a class="btn" href="{{url()->query('/laporan',['from'=>$from,'to'=>$to,'format'=>'csv']+request()->only('inst','type'))}}"><i data-lucide="download"></i>Unduh CSV</a>@endcan
</div></div>
<section class="filters">
<form class="line" action="/laporan">
<label>Dari tanggal<input type="date" name="from" value="{{$from}}" required></label>
<label>Sampai tanggal<input type="date" name="to" value="{{$to}}" required></label>
<label>Jenis kunjungan<select name="type"><option value="">Semua jenis</option>@foreach(['Umum','MCU'] as $type)<option @selected(request('type')===$type)>{{$type}}</option>@endforeach</select></label>
<label>Instansi<select name="inst"><option value="">Semua instansi</option>@foreach($institutions as $inst)<option @selected(request('inst')===$inst)>{{$inst}}</option>@endforeach</select></label>
<button><i data-lucide="list-filter"></i>Terapkan</button><a class="icon" href="/laporan" title="Atur ulang filter"><i data-lucide="rotate-ccw"></i></a>
</form></section>
<div class="metrics">
@foreach([['Total Kunjungan',$total,'users-round','blue'],['Pasien Umum',$daily->sum('umum'),'user-round','purple'],['Pasien MCU',$daily->sum('mcu'),'clipboard-check','orange'],['Pemeriksaan Selesai',$done,'circle-check-big','green']] as [$label,$count,$icon,$tone])
<div class="metric {{$tone}}"><div class="line"><b class="tile"><i data-lucide="{{$icon}}"></i></b>{{$label}}</div><strong>{{$count}}</strong> <small>kunjungan</small></div>
@endforeach
</div>
<div class="analytics">
<section>
<div class="row"><h2>Rekap Harian</h2><div class="legend line"><span>Umum</span><span>MCU</span></div></div>
<div class="scroll">
<table><thead><tr><th>Tanggal</th><th>Umum</th><th>MCU</th><th>Total</th><th>Belum selesai</th><th>Selesai</th></tr></thead>
<tbody>
@forelse($daily as $day)
<tr><td><a title="Lihat kunjungan" href="{{url()->query('/',['date'=>$day->tanggal]+request()->only('type','inst'))}}#patients">{{date('d/m/Y',strtotime($day->tanggal))}}</a></td>
<td>{{$day->umum}}</td><td>{{$day->mcu}}</td>
<td><div class="line"><strong>{{$day->total}}</strong><div class="bars"><div style="width:{{$day->umum*100/$peak}}%"></div><div style="width:{{$day->mcu*100/$peak}}%"></div></div></div></td>
<td>{{$day->total-$day->selesai}}</td><td>{{$day->selesai}}</td></tr>
@empty<tr><td colspan="6" class="empty"><i data-lucide="calendar-x"></i>Tidak ada kunjungan untuk filter ini.</td></tr>
@endforelse
</tbody>
@if($total)<tfoot><tr><td>Total</td><td>{{$daily->sum('umum')}}</td><td>{{$daily->sum('mcu')}}</td><td>{{$total}}</td><td>{{$total-$done}}</td><td>{{$done}}</td></tr></tfoot>@endif
</table></div>
</section>
<section><h2>Penyelesaian Divisi</h2><small>Tugas selesai dari seluruh tugas</small>
@foreach(['perawat'=>'heart-pulse','lab'=>'flask-conical','radiologi'=>'scan-line','farmasi'=>'pill'] as $key=>$icon)
@php
$count=$units[$key]->total??0;
$finished=$units[$key]->done??0;
$pct=$count?round($finished*100/$count):0;
@endphp
<div class="division line {{['blue','purple','orange','green'][$loop->index]}}">
<b class="tile"><i data-lucide="{{$icon}}"></i></b><div><div class="line">{{\App\Http\Controllers\Clinic::ROLES[$key]}}<small>{{$finished}}/{{$count}}</small><strong>{{$count?$pct.'%':'—'}}</strong></div><div class="track"><div style="--pct:{{$pct}}%"></div></div></div></div>
@endforeach
<hr><small>Status terkini berdasarkan tanggal pendaftaran. Kunjungan selesai jika seluruh tugasnya selesai.</small>
</section>
</div>
@include('print-mode',['printing'=>request()->boolean('print')])
@endsection
