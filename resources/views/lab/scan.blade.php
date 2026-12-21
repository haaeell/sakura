@extends('layout')
@section('title','Scan Lab')
@push('head')
<link rel="stylesheet" href="/lab-label.css">
<script defer src="/lab-scan.js"></script>
@endpush
@section('content')
<div id="scan-lab">
    <div class="row scan-page-head">
        <div>
            <h2>Scan Barcode Laboratorium</h2>
            <small>Scan label tabung (scanner USB) atau ketik nomor pendaftaran, lalu Enter.</small>
        </div>
        <a class="soft" href="/?unit=lab"><i data-lucide="flask-conical" aria-hidden="true"></i>Dashboard Lab</a>
    </div>

    <section class="scan-card">
        <form action="/scan-lab/cari" method="get" class="scan-form" id="scan-form">
            <label class="field-label" for="scan-code">Kode barcode / No. pendaftaran</label>
            <div class="scan-row">
                <div class="input-wrap scan-input-wrap">
                    <span class="icon-left" aria-hidden="true"><i data-lucide="scan-line"></i></span>
                    <input id="scan-code" name="code" type="text" value="{{old('code',$code)}}" placeholder="Contoh: KSI251200001" autocomplete="off" autocapitalize="characters" spellcheck="false" autofocus required>
                </div>
                <button type="submit" class="btn"><i data-lucide="search" aria-hidden="true"></i>Cari kunjungan</button>
            </div>
            <p class="scan-hint"><i data-lucide="info" aria-hidden="true"></i><span>Scanner USB biasanya langsung mengisi kode dan menekan Enter. Pastikan kursor ada di kolom ini.</span></p>
        </form>

        <div class="scan-camera">
            <div class="scan-camera-head">
                <div>
                    <strong>Scan pakai kamera</strong>
                    <small>Opsional. Gunakan jika perangkat mendukung deteksi barcode browser.</small>
                </div>
                <button type="button" class="soft" id="camera-toggle"><i data-lucide="camera" aria-hidden="true"></i>Mulai kamera</button>
            </div>
            <div class="camera-box" id="camera-box" hidden>
                <video id="camera-video" autoplay playsinline muted></video>
                <div class="camera-status" id="camera-status">Mengaktifkan kamera...</div>
            </div>
        </div>
    </section>

    <section class="scan-help">
        <h3>Cara pakai</h3>
        <div class="scan-steps">
            <div class="scan-step"><b>1</b><div><strong>Cetak label</strong><small>Buka kunjungan pasien lab, klik <em>Barcode Lab</em>, lalu cetak dan tempel di tabung.</small></div></div>
            <div class="scan-step"><b>2</b><div><strong>Scan / ketik</strong><small>Arahkan scanner ke barcode atau ketik kode pendaftaran (mis. <code>KSI251200001</code>).</small></div></div>
            <div class="scan-step"><b>3</b><div><strong>Buka tugas lab</strong><small>Sistem membuka detail kunjungan dan langsung menuju seksi Laboratorium.</small></div></div>
        </div>
    </section>
</div>
@endsection
