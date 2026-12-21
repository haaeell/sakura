@extends('layout')
@section('title','Data master')
@push('head')
<script defer src="/lab.js"></script>
@endpush
@section('content')
@php
$kinds=\App\Http\Controllers\Clinic::KINDS;
$kind=array_key_exists(request('kind','test'),$kinds)?request('kind','test'):'test';
$rows=$cat->where('kind',$kind);
$edit=$rows->get(request()->integer('edit'));
$d=$edit->data??[];
@endphp
@php
$module=\App\Support\Access::MASTERS[$kind];
$kinds=array_filter($kinds,fn($key)=>auth()->user()->can(\App\Support\Access::MASTERS[$key].'.view'),ARRAY_FILTER_USE_KEY);
@endphp
<div class="tabs">@foreach($kinds as $k=>$label)<a href="?kind={{$k}}" class="{{$k===$kind?'btn':'soft'}}">{{$label}}</a>@endforeach</div>
@can($module.($edit?'.update':'.create'))
<section><h2>{{$edit?'Edit':'Tambah'}} · {{$kinds[$kind]}}</h2>
<form method="post" id="master-form">@csrf<input type="hidden" name="kind" value="{{$kind}}"><input type="hidden" name="id" value="{{$edit?->id}}">
<div class="grid"><label>Nama<input name="name" value="{{old('name',$edit?->name)}}" required></label>
@if(in_array($kind,['test','package']))<label>Harga (Rp)<input type="number" name="price" value="{{old('price',$d['price']??0)}}" min="0" required></label>@endif
@if($kind==='test')
<label>Kategori<input required name="category" value="{{old('category',$d['category']??'')}}" list="categories"></label><datalist id="categories">@foreach($rows->pluck('data.category')->unique() as $c)<option value="{{$c}}">@endforeach</datalist>
<label>Tipe hasil<select name="mode">@foreach(['teks'=>'Teks','angka'=>'Angka','foto'=>'Foto radiologi'] as $k=>$s)<option value="{{$k}}" @selected(old('mode',$d['mode']??'')===$k)>{{$s}}</option>@endforeach</select></label>
<label>Divisi pemeriksaan<select name="department">@foreach(['lab'=>'Laboratorium','radiologi'=>'Radiologi'] as $k=>$s)<option value="{{$k}}" @selected(old('department',$d['department']??\App\Support\SamplePlan::department(['category'=>$d['category']??'', 'mode'=>$d['mode']??'teks']))===$k)>{{$s}}</option>@endforeach</select></label>
<label>Jenis sampel / wadah <small>Hanya untuk Laboratorium; pemeriksaan dengan wadah sama berbagi satu label.</small><input name="specimen" list="specimens" value="{{old('specimen',$d['specimen']??\App\Support\SamplePlan::specimen(['name'=>$edit?->name,'category'=>$d['category']??'']))}}"><datalist id="specimens">@foreach(\App\Support\SamplePlan::SPECIMENS as $s)<option value="{{$s}}">@endforeach</datalist></label>
<label>Pilihan hasil teks <small>Satu pilihan per baris. Kosongkan untuk isian bebas.</small><textarea name="result_options" rows="3">{{old('result_options',implode("\n",\App\Support\ResultOptions::forTest(['name'=>$edit?->name]+$d)))}}</textarea></label>
<label>Satuan<input name="unit" value="{{old('unit',$d['unit']??'')}}"></label>
@include('reference-editor')
@endif</div>
@if($kind==='package')@include('picker',['selected'=>$d['items']??[]])<label><input type="checkbox" name="nurse" @checked($d['nurse']??false)> Pemeriksaan perawat dan catatan dokter</label>@endif
<div class="line"><button>Simpan</button> @if($edit)<a href="?kind={{$kind}}">Kembali ke daftar</a>@endif</div></form></section>
@endcan
@if($kind==='test' && $edit && $d['mode']!=='foto')
@include('reference-approval')
@endif
<section><div class="row"><h2>{{$rows->count()}} data · {{$kinds[$kind]}}</h2>
@if($kind==='test')<input id="test-search" type="search" placeholder="Cari pemeriksaan..." aria-label="Cari pemeriksaan">@endif</div>
<table id="catalog">
@if($kind==='test')<thead><tr><th>Pemeriksaan</th><th>Kategori</th><th>Harga</th><th>Rujukan</th><th>Aksi</th></tr></thead>@endif
@foreach($rows as $row)<tr><td>{{$row->name}}</td><td>{{$row->data['category']??''}} @if(isset($row->data['items'])){{count($row->data['items'])}} parameter @endif</td><td>{{isset($row->data['price'])?'Rp '.number_format($row->data['price'],0,',','.'):''}}</td>@if($kind==='test')<td>@if($row->data['mode']!=='foto')<span class="badge {{($row->data['verified']??false)?'Selesai':'Draft'}}">{{($row->data['verified']??false)?'Terverifikasi':'Belum diverifikasi'}}</span>
@php
$l=\App\Support\LabReference::describe($row->data,'L')['label']??'—';
$female=\App\Support\LabReference::describe($row->data,'P')['label']??'—';
@endphp
@if($l==='—' && $female==='—' && !empty($row->data['reference_source']['note']))
<small>{{$row->data['reference_source']['note']}}</small>
@else
<small>{{$l===$female?$l:"L $l · P $female"}} {{$row->data['unit']??''}}</small>
@endif
@if(isset($row->data['reference_source']))<small><a href="{{$row->data['reference_source']['url']}}" target="_blank" rel="noopener noreferrer">{{$row->data['reference_source']['title']}} ↗</a></small>@endif
@else — @endif</td>@endif<td>@canany([$module.'.update',$module.'.verify'])<a href="?kind={{$kind}}&edit={{$row->id}}">Edit</a>@endcanany</td></tr>@endforeach</table></section>
@endsection
