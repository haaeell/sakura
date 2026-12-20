<form action="/tugas/{{$t->id}}" method="post" enctype="multipart/form-data">@csrf
<input type="hidden" name="version" value="{{$t->version}}">
@if($t->unit==='radiologi')
<strong>RAD{{date('y',strtotime($v->created_at))}} {{sprintf('%05d',$t->id)}} · {{collect($order['tests'])->where('mode','foto')->pluck('name')->join(', ')}}</strong>
@if($t->photo)<a href="/foto/{{$t->id}}" target="_blank"><img src="/foto/{{$t->id}}" alt="Buka foto ukuran penuh"></a>@endif
@if($editable)<label>Foto rontgen · PNG atau JPG, maks. 8 MB<input name="photo" type="file" accept="image/png,image/jpeg"></label><p>Gunakan **teks** untuk huruf tebal.</p>@endif
@endif
@php
$groups=$t->fields;
if (!$editable && $t->unit==='perawat') {
    $groups=array_intersect_key($groups,array_flip(['Pemeriksaan fisik','Pemeriksaan dokter']))+$groups;
}
@endphp
@foreach($groups as $title=>$fields)
@if(!$editable && $t->unit==='lab')
@include('visit.lab-table')
@continue
@endif
<h3>{{$title}}</h3>
<div class="grid {{$title==='Pemeriksaan fisik'?'vitals':''}} {{$editable?'inputs':'readings'}} {{$title==='Riwayat penyakit'?'conditions':''}}">
@foreach($fields as $k=>$f)
@php $val=$editable?old('d.'.$k,$t->data[$k]??null):($t->data[$k]??null); @endphp
<label class="{{!$editable&&$f[1]==='choice'&&$val==='Ya'?'positive':''}} {{$f[1]==='textarea'?'wide':''}}"><div class="field-label">{{$f[0]}} {{$editable&&($f[2]??false)?'*':''}}</div>
@if($editable)
@if($f[1]==='textarea')<textarea name="d[{{$k}}]" rows="3">{{$val}}</textarea>
@elseif(in_array($f[1],['choice','rad','doctor']))
<select name="d[{{$k}}]"><option value="">Pilih</option>@foreach($f[1]==='choice'?['Tidak','Ya']:$cat->where('kind',$f[1])->pluck('name') as $opt)<option @selected($val===$opt)>{{$opt}}</option>@endforeach</select>
@else<input type="{{$f[1]}}" name="d[{{$k}}]" value="{{$val}}" @if($f[1]==='number') step="any" @endif>
@endif
@else
<div class="answer">@if($t->unit==='radiologi'&&$k==='note'){!! preg_replace('/\*\*(.+?)\*\*/','<strong>$1</strong>',e($val??'—')) !!}@elseif($f[1]==='datetime-local' && filled($val)){{date('d/m/Y · H:i',strtotime($val)).' WIB'}}@elseif(filled($val)){{$val}}@else<em>Belum diisi</em>@endif</div>
@endif
@if($t->unit==='lab')
<x-lab-reference :test="$order['tests'][substr($k,1)]" :sex="$p->sex" :value="$val"/>
@endif
</label>
@endforeach</div>
@if($title==='Pemeriksaan fisik' && isset($t->data['imt']))<p>IMT terakhir tersimpan · {{$t->data['imt']}} kg/m²</p>@endif
@endforeach
@if($editable)<div class="actions"><button class="soft" name="status" value="Draft">Simpan draft</button> <button name="status" value="Selesai">Selesaikan pemeriksaan</button></div>
@elseif($own)
<button class="soft" name="status" value="Revisi">Buka untuk revisi</button>
@endif</form>
