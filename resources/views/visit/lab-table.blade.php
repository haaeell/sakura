<h3>{{$title}}</h3>
<table class="lab-table">
<thead><tr><th>Parameter</th><th>Hasil</th><th>Satuan</th><th>Rujukan & indikator</th></tr></thead>
<tbody>
@foreach($fields as $k=>$f)
@php
$test=$order['tests'][substr($k,1)];
$val=$t->data[$k]??null;
@endphp
<tr>
<th scope="row">{{$test['name']}}</th>
<td><strong>{{filled($val)?$val:'—'}}</strong></td>
<td>{{$test['unit']?:'—'}}</td>
<td>
@if(($test['verified']??false) && \App\Support\LabReference::describe($test,$p->sex))
<x-lab-reference :test="$test" :sex="$p->sex" :value="$val"/>
@else
—
@endif
</td>
</tr>
@endforeach
</tbody></table>
