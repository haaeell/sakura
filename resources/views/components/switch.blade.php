@props(['name'=>'active','checked'=>false])
<label class="switch-label"><input type="hidden" name="{{$name}}" value="0"><input type="checkbox" role="switch" name="{{$name}}" value="1" @checked($checked)>{{$slot}}</label>
