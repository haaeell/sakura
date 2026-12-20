@extends('layout')
@section('title','Pendaftaran')
@section('content')

<section><h2>01 &nbsp; Identitas pasien</h2><form class="row"><input name="find" value="{{request('find')}}" placeholder="Cari pasien lama dengan nama, NIK atau RM"><button class="soft">Cari</button></form>
@if(request('find')&&$patients->isEmpty())<p>Pasien tidak ditemukan. Periksa kembali atau buat data baru.</p>@endif
<form method="post" id="registration">@csrf
<label>Rekam medis<select name="patient_id" id="patient"><option value="">＋ Pasien baru</option>@foreach($patients as $p)<option value="{{$p->id}}" @selected(old('patient_id',$patients->count()==1?$p->id:null)==$p->id)>RM{{sprintf('%05d',$p->id)}} · {{$p->name}} · {{$p->birth}}</option>@endforeach</select></label>
<div class="grid" id="new">
@foreach(['name'=>'Nama lengkap *','nik'=>'NIK','place'=>'Tempat lahir','birth'=>'Tanggal lahir *','phone'=>'WhatsApp','address'=>'Alamat','job'=>'Pekerjaan','marital'=>'Status pernikahan'] as $k=>$label)
<label>{{$label}}<input name="{{$k}}" type="{{$k==='birth'?'date':'text'}}" value="{{old($k)}}" @required(in_array($k,['name','birth']))></label>
@endforeach
<label>Jenis kelamin *<select name="sex" required><option value="">Pilih</option><option value="L" @selected(old('sex')==='L')>Laki-laki</option><option value="P" @selected(old('sex')==='P')>Perempuan</option></select></label></div>
<hr><h2>02 &nbsp; Pilih layanan</h2>
<label>Jenis kunjungan<select name="type" id="type"><option>Umum</option><option @selected(old('type')==='MCU')>MCU</option></select></label>
<div id="mcu" class="grid">
@foreach(['inst'=>'Instansi','doctor'=>'Dokter pengirim','package'=>'Paket MCU'] as $k=>$label)
<label>{{$label}}<select required name="{{$k}}"><option value="">Pilih</option>@foreach($cat->where('kind',$k) as $i)<option value="{{$i->id}}" data-price="{{$i->data['price']??0}}" data-info="{{isset($i->data['items'])?$cat->only($i->data['items'])->pluck('name')->join(', ').($i->data['nurse']?' · Perawat':''):''}}" @selected(old($k)==$i->id)>{{$i->name}}</option>@endforeach</select></label>
@endforeach</div>
<div id="general">@include('picker')<label><input type="checkbox" name="nurse" @checked(old('nurse'))> Sertakan pemeriksaan perawat dan catatan dokter</label></div>
<label><input type="checkbox" name="pharmacy" @checked(old('pharmacy'))> Sertakan pelayanan farmasi</label>
<hr><h2>03 &nbsp; Konfirmasi</h2><p id="summary"></p><div class="row"><strong id="price"></strong><button>Simpan pendaftaran →</button></div></form></section>
<script>
function block(id,on){$(id).toggle(on).find(':input').prop('disabled',!on)}
function update(){let m=$('#type').val()==='MCU';block('#mcu',m);block('#general',!m);block('#new',!$('#patient').val());
let p=$('[name=package] option:selected'),inputs=$('.item input:checked');
$('#summary').text(m?p.data('info')||'Pilih paket':inputs.map(function(){return this.parentNode.textContent.trim()}).get().join(', ')||'Pilih minimal satu pemeriksaan');
$('#price').text('Rp '+Number(m?p.data('price')||0:inputs.get().reduce((s,x)=>s+Number(x.dataset.price),0)).toLocaleString('id-ID'))}
$(document).on('change',update);update();
</script>
@endsection
