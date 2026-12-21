@extends('layout')
@section('title','Detail Pasien')
@push('head')
<link rel="stylesheet" href="/visit.css">
<script defer src="/lab.js"></script>
<script defer src="/visit.js"></script>
@endpush
@section('content')
@php
$viewer=auth()->user();
$monitor=!$printing && !$tasks->contains(fn($task)=>\App\Support\Access::writable($task));
$icons=['perawat'=>'heart-pulse','lab'=>'flask-conical','radiologi'=>'scan-line','farmasi'=>'pill'];
$tasks=$tasks->sortBy(fn($task)=>array_search($task->unit,array_keys($icons)));
$birth=\Carbon\Carbon::parse($p->birth)->locale('id');
$initials=collect(explode(' ',trim($p->name)))->take(2)->map(fn($word)=>mb_substr($word,0,1))->join('');
$meta=[
    ['hash','No. pendaftaran',\App\Http\Controllers\Clinic::code($v)],
    ['calendar-days','Tanggal kunjungan',\Carbon\Carbon::parse($v->created_at)->locale('id')->translatedFormat('j M Y · H:i').' WIB'],
    ['building-2','Instansi',$order['inst']],
    ['package','Paket',$order['package']],
    ['stethoscope','Dokter pengirim',$order['doctor']],
    ['wallet','Biaya',$viewer->can('registrations.view')?'Rp '.number_format($order['price'],0,',','.'):'']
];
@endphp
<div id="visit" data-monitor="{{$monitor?1:0}}">
<div class="row visit-tools">
<a href="{{\App\Support\Access::landing($viewer)}}"><i data-lucide="arrow-left"></i>Kembali ke kunjungan</a>
<div class="line">
@if($history->count())
<details class="history">
<summary class="outline"><i data-lucide="history"></i>Riwayat ({{$history->count()}})<i data-lucide="chevron-down"></i></summary>
<div class="popup">
<strong>Kunjungan lain</strong>
@foreach($history as $h)
<a href="/kunjungan/{{$h->id}}">{{date('d/m/Y · H:i',strtotime($h->created_at))}} · {{$h->type}}<small>{{\App\Http\Controllers\Clinic::code($h)}}</small></a>
@endforeach
</div>
</details>
@endif
@if($canPrint)<a class="btn" href="?print=1" target="_blank" title="Cetak hasil yang diizinkan"><i data-lucide="printer"></i>Cetak / PDF</a>@endif
</div>
</div>
<section class="patient-head">
<b class="avatar">{{$initials}}</b>
<div class="person">
<div class="line"><h2>{{$p->name}}</h2><b class="kind">{{$v->type}}</b></div>
<div class="demographics">
<b>RM{{sprintf('%05d',$p->id)}}</b>
<div>{{$p->sex==='L'?'Laki-laki':'Perempuan'}}</div>
<div>{{$birth->translatedFormat('j M Y')}} ({{(int)$birth->diffInYears($v->created_at)}} tahun)</div>
</div>
</div>
<div class="completion" id="completion">
@php $finished=$tasks->where('status','Selesai')->count(); @endphp
<strong>{{$finished}} dari {{$tasks->count()}} pemeriksaan selesai</strong>
<div class="meter"><div style="width:{{$finished/$tasks->count()*100}}%"></div></div>
</div>
</section>
<section class="metadata">
@foreach($meta as [$icon,$label,$value])
@if(filled($value))
<div><small><i data-lucide="{{$icon}}"></i>{{$label}}</small><strong>{{$value}}</strong></div>
@endif
@endforeach
</section>
@if($tasks->count()>1)
<div id="division-tabs" role="group" aria-label="Tampilkan hasil divisi">
<button type="button" data-panel="all" aria-pressed="true"><i data-lucide="layers"></i>Semua</button>
@foreach($tasks as $t)
<button type="button" data-panel="task{{$t->id}}" aria-controls="task{{$t->id}}" aria-pressed="false">
<i data-lucide="{{$icons[$t->unit]}}"></i>{{\App\Http\Controllers\Clinic::ROLES[$t->unit]}}
<b class="state {{$t->status}}" title="{{$t->status}}" aria-label="{{$t->status}}"></b>
</button>
@endforeach
</div>
@endif
<div id="results">
<div id="provisional">
@if(!$tasks->every('status','Selesai'))
<aside class="warn"><i data-lucide="info"></i>Pemeriksaan belum lengkap. Hasil sementara masih bisa berubah.</aside>
@endif
</div>
@foreach($tasks as $t)
@php
$module=\App\Support\Access::UNITS[$t->unit];
$own=!$printing&&($t->status==='Selesai'?$viewer->can($module.'.revise'):\App\Support\Access::writable($t));
$editable=$own&&$t->status!=='Selesai';
@endphp
<section id="task{{$t->id}}" class="exam {{$t->unit}}" data-version="{{$t->version}}">
<div class="exam-heading">
<b><i data-lucide="{{$icons[$t->unit]}}"></i></b>
<div><h2>{{\App\Http\Controllers\Clinic::ROLES[$t->unit]}}</h2>
@if($t->writer)<small>{{$t->writer}} · {{date('d/m/Y H:i',strtotime($t->updated_at))}} WIB · Versi {{$t->version}}</small>@endif
</div>
<x-badge :status="$t->status"/>
</div>
@include('visit.form')
</section>
@endforeach
</div>
</div>
@include('print-mode')
@endsection
