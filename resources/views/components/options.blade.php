@props(['name','options','current'=>null,'required'=>false])
<div class="radio-group">
@foreach($options as $value=>$text)
<label><input type="radio" name="{{$name}}" value="{{$value}}" @checked($current===$value) @required($required)>{{$text}}</label>
@endforeach
@if(!$required)<button type="button" class="icon" data-clear-answer title="Kosongkan jawaban"><i data-lucide="x"></i></button>@endif
</div>
