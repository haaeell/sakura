@extends('layout')
@section('title','Label Sampel Lab')
@section('bodyClass','label-page')
@section('mainClass','label-shell')
@section('hideAlerts','1')
@push('head')
<link rel="stylesheet" href="/visit.css">
<link rel="stylesheet" href="/lab-label.css">
<script defer src="/lib/jsbarcode.min.js"></script>
<script defer src="/lab-barcode.js"></script>
@endpush
@section('content')
@php
$birth=\Carbon\Carbon::parse($p->birth)->locale('id');
$age=(int)$birth->diffInYears($v->created_at);
@endphp
<div class="row visit-tools no-print label-page-head">
    <a href="/kunjungan/{{$v->id}}#task{{$task->id}}"><i data-lucide="arrow-left" aria-hidden="true"></i>Kembali ke kunjungan</a>
    <a class="soft" href="/scan-lab"><i data-lucide="scan-line" aria-hidden="true"></i>Scan Lab</a>
</div>
<section class="label-hero no-print">
    <div class="label-hero-main"><b class="tile blue"><i data-lucide="scan-line"></i></b><div><h2>Label Sampel Laboratorium</h2><small>Satu barcode untuk setiap jenis sampel/wadah. Cetak ulang label dari detail sampel bila perlu.</small></div></div>
    <div class="label-actions"><button type="button" class="btn" onclick="window.print()"><i data-lucide="printer" aria-hidden="true"></i>Cetak label</button></div>
</section>
<div class="label-preview no-print"><span class="label-preview-title"><i data-lucide="eye" aria-hidden="true"></i>Pratinjau label</span><span class="label-preview-meta">{{$samples->count()}} sampel · {{\App\Http\Controllers\Clinic::code($v)}}</span></div>
<div class="label-sheet">
@foreach($samples as $sample)
@php
$code=\App\Support\SamplePlan::code($sample->id);
$tests=collect(json_decode($sample->tests,true))->map(fn($id)=>$order['tests'][$id]['name']??null)->filter()->values();
@endphp
    <article class="tube-label">
        <div class="label-top"><div class="label-brand"><img src="/sakura.svg" alt="" class="label-logo"><div><strong>Sakura Klinik &amp; Laboratorium</strong><span>Label Sampel Lab</span></div></div><span class="label-type">{{$sample->specimen}} #{{$sample->sequence}}</span></div>
        <div class="barcode-box"><svg class="barcode" data-code="{{$code}}" aria-label="Barcode {{$code}}" role="img"></svg></div>
        <div class="label-code">{{$code}}</div>
        <dl class="label-meta">
            <div><dt>Pasien</dt><dd>{{$p->name}}</dd></div>
            <div><dt>RM / JK</dt><dd>RM{{sprintf('%05d',$p->id)}} · {{$p->sex==='L'?'Laki-laki':'Perempuan'}} · {{$age}} th</dd></div>
            <div><dt>Tgl lahir</dt><dd>{{$birth->translatedFormat('j M Y')}}</dd></div>
            <div><dt>Sampel</dt><dd>{{$sample->specimen}}</dd></div>
        </dl>
        <p class="label-tests"><span>Pemeriksaan:</span> {{$tests->join(', ')}}</p>
        <a class="no-print sample-detail-link" href="/sampel/{{$sample->id}}">Lihat data sampel →</a>
    </article>
@endforeach
</div>
<section class="label-note-card no-print"><i data-lucide="info" aria-hidden="true"></i><p>Barcode berisi <strong>Sample ID</strong>, bukan nomor RM atau nomor pendaftaran. Periksa identitas pasien dan jenis sampel sebelum menempelkan label.</p></section>
@endsection
@section('footer')
@endsection
