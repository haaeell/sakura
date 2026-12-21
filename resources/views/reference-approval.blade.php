<section id="approval">
<div class="row"><h2>Verifikasi rujukan · {{$edit->name}}</h2>
<span class="badge {{($d["verified"]??false)?'Selesai':'Draft'}}">{{($d["verified"]??false)?'Terverifikasi':'Belum diverifikasi'}}</span></div>
@if(isset($d['reference_source']))
<p>Sumber · <a href="{{$d['reference_source']['url']}}" target="_blank" rel="noopener noreferrer">{{$d['reference_source']['title']}} ↗</a> {{$d['reference_source']['note']}}</p>
<small>Contoh dari literatur. Periksa kesesuaian usia pasien, metode, alat dan satuan sebelum menyetujui.</small>
@endif
<div class="grid">
@foreach(['L'=>'Laki-laki','P'=>'Perempuan'] as $sex=>$label)
<div><small>{{$label}}</small><strong>{{\App\Support\LabReference::describe($d,$sex)['label']??'—'}} {{$d['unit']??''}}</strong></div>
@endforeach
</div>
@if(($d["verified"]??false))
<p>Dicatat oleh {{\App\Models\User::find($d['verified_by'])?->name??'Super Admin'}} · {{$d['verified_at']}} WIB</p>
@else
<p>Periksa nilai, satuan dan arah batas terhadap rujukan yang disetujui klinik. Hanya Super Admin yang dapat mencatat verifikasi.</p>
@endif
<small>Perubahan berlaku untuk pendaftaran baru. Rujukan kunjungan sebelumnya tetap mengikuti data saat pendaftaran.</small>
@if(auth()->user()->can('examinations.verify'))
<form method="post" action="/master/{{$edit->id}}/rujukan" id="verify-reference">
@csrf
<input type="hidden" name="revision" value="{{hash('sha256',json_encode([$edit->name,$d]))}}">
<input type="hidden" name="decision" value="{{($d["verified"]??false)?'revoke':'approve'}}">
@if(!($d["verified"]??false))
<label><input type="checkbox" name="confirmed" required> Saya sudah mencocokkan nilai di atas dengan rujukan yang disetujui klinik.</label>
@endif
<button class="{{($d["verified"]??false)?'soft':''}}" @disabled($errors->any() && old('kind')==='test')><i data-lucide="{{($d["verified"]??false)?'shield-x':'shield-check'}}"></i>{{($d["verified"]??false)?'Cabut verifikasi':'Verifikasi rujukan'}}</button>
<small id="unsaved" hidden>Simpan perubahan sebelum memverifikasi rujukan.</small>
</form>
@endif
</section>
