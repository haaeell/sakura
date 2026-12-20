@php
$range=($test['verified']??false)===true ? \App\Support\LabReference::describe($test,$sex) : null;
@endphp
@if($range)
@php($flag=\App\Support\LabReference::flag($range,$value))
<div class="reference">
<small>Rujukan · {{$range['label']}} {{$test['unit']??''}}</small>
@if(array_key_exists('min',$range))
<b class="lab-flag" data-low="{{$range['min']}}" data-high="{{$range['max']}}" data-flag="{{$flag}}" aria-live="polite">@if($flag){{$flag}} · {{\App\Support\LabReference::LABELS[$flag]}}@endif</b>
@endif
</div>
@endif
