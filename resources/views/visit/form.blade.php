<form action="/tugas/{{$t->id}}" method="post" enctype="multipart/form-data">@csrf
<input type="hidden" name="task_id" value="{{$t->id}}">
<input type="hidden" name="version" value="{{$t->version}}">
@if($t->unit==='radiologi')
<strong>RAD{{date('y',strtotime($v->created_at))}} {{sprintf('%05d',$t->id)}} · {{collect($order['tests'])->filter(fn($test)=>\App\Support\SamplePlan::department($test)==='radiologi')->pluck('name')->join(', ')}}</strong>
@if($t->photo)<a href="/foto/{{$t->id}}" target="_blank"><img src="/foto/{{$t->id}}" alt="Buka foto ukuran penuh"></a>@endif
@if($editable && $viewer->can('radiology.upload') && collect($order['tests'])->contains(fn($test)=>\App\Support\SamplePlan::department($test)==='radiologi' && $test['mode']==='foto'))<label>Foto rontgen · PNG atau JPG, maks. 8 MB<input name="photo" type="file" accept="image/png,image/jpeg"></label><p>Gunakan **teks** untuk huruf tebal.</p>@endif
@endif
@if($t->unit==='lab' && !$printing && $viewer->can('laboratory.view'))
<div class="lab-tools no-print">
    <div class="lab-tools-copy">
        <strong><i data-lucide="scan-line" aria-hidden="true"></i>Barcode spesimen</strong>
        <small>Cetak label tabung, lalu scan untuk membuka kunjungan ini.</small>
    </div>
    <div class="line">
        <a class="soft" href="/kunjungan/{{$v->id}}/barcode-lab" target="_blank"><i data-lucide="printer" aria-hidden="true"></i>Cetak barcode</a>
        <a class="soft" href="/scan-lab"><i data-lucide="scan-line" aria-hidden="true"></i>Scan</a>
    </div>
</div>
@endif
@if($t->unit==='lab' && !empty($t->abnormal))
<aside class="warn abnormal">
    <i data-lucide="triangle-alert"></i>
    <div>
        <strong>Hasil di luar rujukan</strong>
        <p>Informasikan ke dokter pemeriksa.</p>
        <ul>
        @foreach($t->abnormal as $f)
            <li><strong>{{$f['name']}}</strong>: {{$f['value']}} {{$f['unit']}} <span class="badge {{$f['flag']==='H'?'Revisi':'Draft'}}">{{$f['flag']}} · {{$f['label']}}</span> <small>(rujukan {{$f['ref']}} {{$f['unit']}})</small></li>
        @endforeach
        </ul>
    </div>
</aside>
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
@php $val=$editable&&old('task_id')==$t->id?old('d.'.$k,$t->data[$k]??null):($t->data[$k]??null); @endphp
<div class="form-field {{!$editable&&$f[1]==='choice'&&$val==='Ya'?'positive':''}} {{$f[1]==='textarea'?'wide':''}}"><label class="field-label" for="field-{{$t->id}}-{{$k}}">{{$f[0]}} {{$editable&&($f[2]??false)?'*':''}}</label>
@if($editable)
@if($f[1]==='textarea')<textarea id="field-{{$t->id}}-{{$k}}" name="d[{{$k}}]" rows="3">{{$val}}</textarea>
@elseif($f[1]==='choice')
<x-options name="d[{{$k}}]" :options="['Tidak'=>'Tidak','Ya'=>'Ya']" :current="$val"/>
@elseif($f[1]==='select')
<select id="field-{{$t->id}}-{{$k}}" name="d[{{$k}}]"><option value="">Pilih hasil</option>@foreach($f[3] as $option)<option value="{{$option}}" @selected($val===$option)>{{$option}}</option>@endforeach</select>
@elseif(in_array($f[1],['rad','doctor']))
<select id="field-{{$t->id}}-{{$k}}" name="d[{{$k}}]"><option value="">Pilih</option>@foreach($f[1]==='choice'?['Tidak','Ya']:$cat->where('kind',$f[1])->pluck('name') as $opt)<option @selected($val===$opt)>{{$opt}}</option>@endforeach</select>
@else<input type="{{$f[1]}}" id="field-{{$t->id}}-{{$k}}" name="d[{{$k}}]" value="{{$val}}" @if($f[1]==='number') step="any" @endif>
@if($t->unit==='lab' && $f[1]==='text' && in_array($order['tests'][substr($k,1)]['name'],['Rapid Antigen','PCR','Morphine','Cocaine','Benzodiazephine','Amphetamine','Metamphetamine','Marijuana (THC)'],true))
<div class="result-options" role="group" aria-label="Pilihan cepat {{$f[0]}}">
@foreach(['Positif','Negatif'] as $answer)
<button type="button" aria-pressed="{{$val===$answer?'true':'false'}}" value="{{$answer}}">{{$answer}}</button>
@endforeach
</div>
@endif
@endif
@else
<div class="answer">@if($t->unit==='radiologi'&&$k==='note'){!! preg_replace('/\*\*(.+?)\*\*/','<strong>$1</strong>',e($val??'—')) !!}@elseif($f[1]==='datetime-local' && filled($val)){{date('d/m/Y · H:i',strtotime($val)).' WIB'}}@elseif(filled($val)){{$val}}@else<em>Belum diisi</em>@endif</div>
@endif
@if($t->unit==='lab')
<x-lab-reference :test="$order['tests'][substr($k,1)]" :sex="$p->sex" :value="$val"/>
@endif
</div>
@endforeach</div>
@if($title==='Pemeriksaan fisik' && isset($t->data['imt']))<p>IMT terakhir tersimpan · {{$t->data['imt']}} kg/m²</p>@endif
@endforeach
@if($editable)<div class="actions"><button class="soft" name="status" value="Draft">Simpan draft</button> @can($module.'.complete')<button name="status" value="Selesai">Selesaikan pemeriksaan</button>@endcan</div>
@elseif($own)
<button class="soft" name="status" value="Revisi">Buka untuk revisi</button>
@endif</form>
