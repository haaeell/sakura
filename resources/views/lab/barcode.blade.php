@extends('layout')
@section('title','Barcode Lab')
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
    <div class="line">
        <a class="soft" href="/scan-lab"><i data-lucide="scan-line" aria-hidden="true"></i>Scan Lab</a>
    </div>
</div>

<section class="label-hero no-print">
    <div class="label-hero-main">
        <b class="tile blue"><i data-lucide="scan-line"></i></b>
        <div>
            <h2>Label Barcode Laboratorium</h2>
            <small>Tempel pada tabung/spesimen. Scanner USB (mode ketik) atau kamera bisa membaca kode ini.</small>
        </div>
    </div>
    <form class="label-actions no-print" method="get">
        <label class="copies-field" for="copies">
            <span>Jumlah label</span>
            <input id="copies" name="copies" type="number" min="1" max="24" value="{{$copies}}">
        </label>
        <button type="submit" class="soft">Terapkan</button>
        <button type="button" class="btn" onclick="window.print()"><i data-lucide="printer" aria-hidden="true"></i>Cetak label</button>
    </form>
</section>

<div class="label-preview no-print">
    <span class="label-preview-title"><i data-lucide="eye" aria-hidden="true"></i>Pratinjau label</span>
    <span class="label-preview-meta">{{$copies}} label · Kode {{$code}}</span>
</div>
<div class="label-sheet">
@for($i=0;$i<$copies;$i++)
    <article class="tube-label">
        <div class="label-top">
            <div class="label-brand">
                <img src="/sakura.svg" alt="" class="label-logo">
                <div>
                    <strong>Sakura Klinik &amp; Laboratorium</strong>
                    <span>Label Spesimen Lab</span>
                </div>
            </div>
            <span class="label-type">{{$v->type}}</span>
        </div>
        <div class="barcode-box">
            <svg class="barcode" data-code="{{$code}}" aria-label="Barcode {{$code}}" role="img"></svg>
        </div>
        <div class="label-code">{{$code}}</div>
        <dl class="label-meta">
            <div><dt>Pasien</dt><dd>{{$p->name}}</dd></div>
            <div><dt>RM / JK</dt><dd>RM{{sprintf('%05d',$p->id)}} · {{$p->sex==='L'?'Laki-laki':'Perempuan'}} · {{$age}} th</dd></div>
            <div><dt>Tgl lahir</dt><dd>{{$birth->translatedFormat('j M Y')}}</dd></div>
            <div><dt>Waktu</dt><dd>{{\Carbon\Carbon::parse($v->created_at)->locale('id')->translatedFormat('j M Y, H:i')}} WIB</dd></div>
        </dl>
        @if($tests->isNotEmpty())
        <p class="label-tests"><span>Pemeriksaan:</span> {{$tests->take(4)->join(', ')}}@if($tests->count()>4) +{{$tests->count()-4}} lainnya @endif</p>
        @endif
    </article>
@endfor
</div>
<section class="label-note-card no-print">
    <i data-lucide="info" aria-hidden="true"></i>
    <p><strong>Format Code 128.</strong> Nilai barcode adalah nomor pendaftaran <code>{{$code}}</code>. Untuk membuka kunjungan, gunakan menu <a href="/scan-lab">Scan Lab</a> atau scanner USB pada kolom scan.</p>
</section>
@endsection
@section('footer')
@endsection