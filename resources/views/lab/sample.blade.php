@extends('layout')
@section('title','Data Sampel')
@push('head')
<link rel="stylesheet" href="/lab-label.css">
@endpush
@section('content')
@php $code=\App\Support\SamplePlan::code($sample->id); @endphp
<div class="row"><div><h1>Data Sampel {{$code}}</h1><small>Jenis sampel: {{$sample->specimen}}</small></div><a class="soft" href="/scan-lab"><i data-lucide="scan-line"></i>Scan sampel lain</a></div>
<section class="scan-card sample-card">
    <dl class="label-meta">
        <div><dt>Sample ID</dt><dd>{{$code}}</dd></div>
        <div><dt>Pasien</dt><dd>{{$p->name}}</dd></div>
        <div><dt>No. RM</dt><dd>RM{{sprintf('%05d',$p->id)}}</dd></div>
        <div><dt>Tanggal lahir</dt><dd>{{\Carbon\Carbon::parse($p->birth)->locale('id')->translatedFormat('j F Y')}}</dd></div>
        <div><dt>Kunjungan</dt><dd>{{\App\Http\Controllers\Clinic::code($v)}}</dd></div>
        <div><dt>Jenis sampel</dt><dd>{{$sample->specimen}} · wadah {{$sample->sequence}}</dd></div>
    </dl>
    <h2>Pemeriksaan pada sampel ini</h2>
    <ul>@foreach($tests as $test)<li>{{$test}}</li>@endforeach</ul>
    <div class="line"><a class="btn" href="/kunjungan/{{$v->id}}/barcode-lab?sample={{$sample->id}}" target="_blank"><i data-lucide="printer"></i>Cetak ulang label</a><a class="soft" href="/kunjungan/{{$v->id}}#task{{$task->id}}">Buka kunjungan</a></div>
    @can('laboratory.create')<form method="post" action="/sampel/{{$sample->id}}/wadah">@csrf<button type="submit" class="soft">Tambah wadah {{$sample->specimen}} lain</button></form>@endcan
</section>
@endsection
