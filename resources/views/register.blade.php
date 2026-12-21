@extends('layout')
@section('title','Pendaftaran')
@push('head')
<link rel="stylesheet" href="/register.css">
<script defer src="/register.js"></script>
@endpush
@section('content')
@php
$initial=["selected"=>$selectedPatient,"matches"=>$patients];
$existing=$selectedPatient || request()->filled('find');
$tests=$cat->where('kind','test')->sortBy('data.category')->groupBy('data.category');
@endphp
<form method="post" id="registration" action="/daftar">
@csrf
<div class="entry">
<section>
<div class="row step"><h2><b>1</b>Identitas pasien</h2><small><em>*</em> Wajib diisi</small></div>
<div class="segments" role="group" aria-label="Status pasien">
<button type="button" data-mode="new" aria-pressed="{{!$existing?'true':'false'}}"><i data-lucide="user-plus"></i>Pasien baru</button>
<button type="button" data-mode="return" aria-pressed="{{$existing?'true':'false'}}"><i data-lucide="users-round"></i>Pasien lama</button>
</div>
<div id="return" @if(!$existing) hidden @endif>
<input type="hidden" name="patient_id" id="patient" value="{{$selectedPatient?->id}}">
<label for="lookup">Cari pasien terdaftar</label>
<div class="search"><input type="search" id="lookup" autocomplete="off" placeholder="Nama, nomor RM, atau NIK" value="{{request('find')}}"><i data-lucide="search"></i></div>
<small id="lookup-info" aria-live="polite"></small>
<div id="matches"></div>
<div id="picked" hidden><b class="avatar"></b><div><strong></strong><small></small></div><button type="button" class="soft">Ganti</button></div>
</div>
<div id="new" @if($existing) hidden @endif>
<div class="pair">
<label>Nama lengkap <em>*</em><input name="name" value="{{old('name')}}" required maxlength="150" placeholder="Sesuai identitas"></label>
<label>NIK<input name="nik" value="{{old('nik')}}" inputmode="numeric" pattern="[0-9]{16}" maxlength="16" placeholder="16 digit" title="Masukkan 16 digit NIK">
<em class="input-error" id="nik-error" hidden>Masukkan tepat 16 angka.</em>
@error('nik')<em class="input-error">Periksa NIK atau cari di Pasien lama.</em>@enderror</label>
<label>Tanggal lahir <em>*</em><input name="birth" value="{{old('birth')}}" type="date" required max="{{today()->toDateString()}}"></label>
<label>Jenis kelamin <em>*</em><select name="sex" required><option value="">Pilih jenis kelamin</option><option value="L" @selected(old('sex')==='L')>Laki-laki</option><option value="P" @selected(old('sex')==='P')>Perempuan</option></select></label>
<label>WhatsApp<input name="phone" type="tel" value="{{old('phone')}}" placeholder="08..." maxlength="25"></label>
<label>Alamat<input name="address" value="{{old('address')}}" placeholder="Jalan, desa, kecamatan" maxlength="500"></label>
</div>
<details class="extra" @if(old('place')||old('job')||old('marital')) open @endif>
<summary><i data-lucide="chevron-down"></i>Data tambahan <small>Tempat lahir, pekerjaan, status pernikahan</small></summary>
<div class="pair">
@foreach(['place'=>'Tempat lahir','job'=>'Pekerjaan','marital'=>'Status pernikahan'] as $k=>$label)
<label>{{$label}}<input name="{{$k}}" value="{{old($k)}}" maxlength="{{['place'=>80,'job'=>100,'marital'=>60][$k]}}"></label>
@endforeach
</div>
</details>
</div>
</section>
<section>
<div class="row step"><h2><b>2</b>Layanan pemeriksaan</h2></div>
<div class="segments" id="type">
@foreach(['Umum'=>'stethoscope','MCU'=>'clipboard-check'] as $type=>$icon)
<label><input type="radio" name="type" value="{{$type}}" @checked(old('type','Umum')===$type)><i data-lucide="{{$icon}}"></i>{{$type}}</label>
@endforeach
</div>
<div id="mcu" class="pair" hidden>
@foreach(['inst'=>'Instansi','doctor'=>'Dokter pengirim','package'=>'Paket MCU'] as $k=>$label)
<label @class(['wide'=>$k==='package'])>{{$label}} <em>*</em>
<select required name="{{$k}}"><option value="">Pilih {{strtolower($label)}}</option>
@foreach($cat->where('kind',$k) as $i)
<option value="{{$i->id}}" @selected(old($k)==$i->id) data-price="{{$i->data['price']??0}}" data-nurse="{{(int)($i->data['nurse']??false)}}" data-tests="{{json_encode($cat->only($i->data['items']??[])->pluck('name'))}}">{{$i->name}}</option>
@endforeach
</select></label>
@endforeach
</div>
<div id="general">
<div class="row subheading"><strong>Pilih pemeriksaan <em>*</em></strong><small id="count"></small></div>
<div class="pair test-filters">
<div class="search"><input type="search" id="test-query" placeholder="Cari pemeriksaan..." aria-label="Cari pemeriksaan"><i data-lucide="search"></i></div>
<select id="category" aria-label="Kategori pemeriksaan"><option value="">Semua kategori</option>
@foreach($tests as $category=>$items)<option>{{$category}}</option>@endforeach
</select>
</div>
<div id="test-list">
@foreach($tests as $category=>$items)
<div class="category" data-category="{{$category}}">
<small>{{$category}}</small>
<div class="pair">
@foreach($items as $item)
<label class="choice"><input type="checkbox" name="items[]" value="{{$item->id}}" data-price="{{$item->data['price']}}" data-name="{{$item->name}}" @checked(in_array($item->id,(array)old('items',[])))>{{$item->name}}</label>
@endforeach
</div>
</div>
@endforeach
<p hidden id="nothing">Pemeriksaan tidak ditemukan. Coba kata kunci lain.</p>
</div>
<label class="choice addon"><input type="checkbox" name="nurse" @checked(old('nurse'))>Pemeriksaan perawat dan catatan dokter</label>
</div>
<label class="choice addon"><input type="checkbox" name="pharmacy" @checked(old('pharmacy'))>Pelayanan farmasi</label>
</section>
</div>
<section class="receipt">
<div class="row step"><h2><b>3</b>Ringkasan pendaftaran</h2></div>
<div class="summary-patient"><b class="avatar"><i data-lucide="user-round"></i></b><div><strong id="who"></strong><small id="who-info"></small></div></div>
<dl><dt>Jenis kunjungan</dt><dd id="visit-type"></dd></dl>
<div id="mcu-summary"></div>
<div class="row subheading"><strong>Pemeriksaan</strong><small id="total-tests"></small></div>
<ul id="summary"></ul>
<div id="extras"></div>
<div class="row cost"><b>Total biaya</b><strong id="price"></strong></div>
<small id="checklist" aria-live="polite"></small>
<button type="submit" id="save-visit"><i data-lucide="clipboard-plus"></i>Simpan pendaftaran</button>
</section>
</form>
<script id="registration-data" type="application/json">@json($initial)</script>
@endsection
