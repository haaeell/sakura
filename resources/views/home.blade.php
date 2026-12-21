@extends('layout')
@section('title', request('view')==='patients'?'Data Pasien':(request('view')==='doctor'?'Monitoring Dokter':(request('unit') && $unit ? \App\Http\Controllers\Clinic::ROLES[$unit]:'Dashboard')))
@push('head')
<link rel="stylesheet" href="/dashboard.css">
<script defer src="/lib/apexcharts.min.js"></script>
<script defer src="/dashboard.js"></script>
@endpush
@section('content')
@php
$roles=\App\Http\Controllers\Clinic::ROLES;
$base=request()->only('view','unit');
$directory=request('view')==='patients';
$context=$directory?$base:($base+['period'=>$period]);
$hasFilters=request()->anyFilled(['date','type','status','inst','q'])||($directory&&$period!=='all');
$pharmacy=$unit==='farmasi';
$cards=[
 ['visits',$unit?'Total Pasien '.$roles[$unit]:'Total Kunjungan','users-round','blue',[]],
 $unit?['pending',$pharmacy?'Belum Dilayani':'Belum Dikerjakan','clipboard-list','purple',['status'=>'pending']]:['mcu','Pasien MCU','clipboard-check','purple',['type'=>'MCU']],
 $unit?['working','Dalam Proses','clock-3','orange',['status'=>'working']]:['active','Dalam Pemeriksaan','clock-3','orange',['status'=>'active']],
 ['complete',$pharmacy?'Sudah Dilayani':'Pemeriksaan Selesai','circle-check-big','green',['status'=>'complete']]
];
@endphp
<div id="dashboard">
@if(request('view')!=='patients' && auth()->user()->can('dashboard.statistics'))
<div class="row overview"><h2>Ringkasan {{$unit?$roles[$unit]:'Kunjungan'}}</h2>
<div class="line"><i data-lucide="calendar-days"></i>{{now()->locale('id')->translatedFormat('l, j F Y')}}
<form>
@foreach($base as $k=>$v)<input type="hidden" name="{{$k}}" value="{{$v}}">@endforeach
<select name="period" aria-label="Periode" onchange="this.form.submit()">@foreach($periods as $k=>$label)<option value="{{$k}}" @selected($period===$k)>{{$label}}</option>@endforeach</select></form></div></div>
<div class="metrics">
@foreach($cards as [$key,$label,$icon,$tone,$params])
<x-metric :href="url()->query('/', $context+$params).'#patients'" :label="$label" :icon="$icon" :tone="$tone" :value="$summary->$key" :suffix="$key==='visits'&&!$unit?'Kunjungan':'Pasien'"/>
@endforeach
</div>
@if(!$unit)
<div class="analytics">
<section>
<div class="row"><h2>Statistik Kunjungan</h2>
<div class="ranges">@foreach($series as $range=>$data)<button type="button">{{$range}}</button>@endforeach</div></div>
<div class="legend line"><span>Umum</span><span>MCU</span></div>
<div id="chart" data-values="{{json_encode($series)}}"></div>
</section>
<section><h2>Progres Pemeriksaan</h2>
@foreach($units as $key=>$icon)
@php
$total=$progress[$key]->total??0;
$done=$progress[$key]->done??0;
$pct=$total?round(100*$done/$total):0;
@endphp
<a class="division line {{['blue','purple','orange','green'][$loop->index]}}" href="{{url()->query('/',['unit'=>$key,'period'=>$period])}}">
<b class="tile"><i data-lucide="{{$icon}}"></i></b>
<div><div class="line">{{$roles[$key]}} <small>{{$done}}/{{$total}}</small><strong>{{$pct}}%</strong></div>
<div class="track"><div style="--pct:{{$pct}}%"></div></div></div></a>
@endforeach
</section></div>
@endif
@endif
@can('patients.view')
<section id="patients">
<div class="row"><h2>{{$directory?'Kunjungan Terakhir':($pharmacy?'Pelayanan Obat':'Kunjungan Pasien')}} <small>{{$visits->total()}} {{$directory?'pasien':'kunjungan'}}</small></h2>
<form id="filters" action="/#patients" class="line">
@foreach($context as $k=>$v)<input type="hidden" name="{{$k}}" value="{{$v}}">@endforeach
<div class="search"><input type="search" name="q" placeholder="Cari pasien, RM, NIK..." value="{{request('q')}}" aria-label="Cari kunjungan"><i data-lucide="search"></i></div>
<button class="outline" type="button" id="filter-toggle" aria-controls="options"><i data-lucide="sliders-horizontal"></i>Filter</button>
</form></div>
<div id="options" @unless($hasFilters) hidden @endunless>
@if($directory)<label>Periode<select form="filters" name="period">@foreach($periods as $k=>$label)<option value="{{$k}}" @selected($period===$k)>{{$label}}</option>@endforeach</select></label>@endif
<label>Tanggal<input form="filters" type="date" name="date" value="{{request('date')}}"></label>
@foreach(['inst'=>['Instansi',$institutions->mapWithKeys(fn($i)=>[$i=>$i])],'type'=>['Jenis Kunjungan',['Umum'=>'Umum','MCU'=>'MCU']],'status'=>['Status',['active'=>'Dalam pemeriksaan','complete'=>'Pemeriksaan selesai','pending'=>'Belum dimulai','working'=>'Dalam proses','Draft'=>'Draft','Revisi'=>'Revisi','Belum'=>'Tugas belum dikerjakan','Selesai'=>'Tugas selesai']]] as $name=>[$label,$options])
<label>{{$label}}<select form="filters" name="{{$name}}"><option value="">Semua</option>@foreach($options as $value=>$text)<option value="{{$value}}" @selected(request($name)===(string)$value)>{{$text}}</option>@endforeach</select></label>
@endforeach
<button form="filters">Terapkan</button><a class="soft" href="{{url()->query('/',$context)}}#patients">Reset</a>
</div>
<div class="scroll"><table>
<thead><tr><th>Pasien</th><th>No. Pendaftaran</th><th>Jenis Kunjungan</th><th>Instansi</th>
@if($unit)
@if($unit==='radiologi')<th>Foto</th>@endif
<th>Status</th><th>{{$unit==='lab'?'Parameter':'Isian wajib'}}</th>
@else
<th>Perawat</th><th>Laboratorium</th><th>Radiologi</th>
@endif
<th>Progres</th><th>Aksi</th></tr></thead>
<tbody>
@forelse($visits as $v)
@php
$group=$tasks[$v->id]->keyBy('unit');
$pct=round(100*($unit?$v->filled/max(1,$v->required):$v->done/$v->total));
@endphp
<tr><td><div class="line"><b class="avatar">{{mb_substr($v->name,0,1)}}</b><div><strong>{{$v->name}}</strong><small>RM{{sprintf('%05d',$v->patient_id)}}</small></div></div></td>
<td>{{\App\Http\Controllers\Clinic::code($v)}}<small>{{date('d/m/Y H:i',strtotime($v->created_at))}}</small></td>
<td>{{$v->type}}</td><td>{{$v->order['inst']?:'—'}}</td>
@if($unit)
@if($unit==='radiologi')<td>{{$group[$unit]->photo?'Diunggah':'Belum'}}</td>@endif
<td><x-badge :status="$group[$unit]->status"/></td><td>{{$v->filled}}/{{$v->required}}</td>
@else
@foreach(['perawat','lab','radiologi'] as $key)<td><x-badge :status="$group[$key]->status??null"/>@if($key==='lab' && !empty($v->abnormal))<small class="warn-flag" title="Ada hasil lab di luar rujukan"><i data-lucide="triangle-alert"></i>{{count($v->abnormal)}} di luar rujukan</small>@endif</td>@endforeach
@endif
<td>{{$pct}}%<div class="track"><div style="--pct:{{$pct}}%"></div></div></td>
<td><a class="icon detail" title="Detail kunjungan" href="/kunjungan/{{$v->id}}{{$unit?'#task'.$group[$unit]->id:''}}"><i data-lucide="arrow-up-right"></i></a></td></tr>
@empty
<tr><td colspan="9" class="empty"><i data-lucide="clipboard-list"></i>Belum ada kunjungan yang sesuai.</td></tr>
@endforelse
</tbody></table></div>
<div class="row pages"><small>Halaman {{$visits->currentPage()}} dari {{$visits->lastPage()}}</small>
<div class="line">@foreach([$visits->previousPageUrl(),$visits->nextPageUrl()] as $link)<a class="icon" @if($link) href="{{$link}}#patients" @else aria-disabled="true" @endif title="{{$loop->first?'Sebelumnya':'Berikutnya'}}"><i data-lucide="chevron-{{$loop->first?'left':'right'}}"></i></a>@endforeach</div></div>
</section>
@else
<p>Gunakan menu di samping untuk membuka layanan Anda.</p>
@endcan
</div>
@endsection
