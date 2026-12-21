<label class="permission" title="{{$module}} · {{$actions[$action]}}">
<input type="checkbox" name="permissions[]" data-action="{{$action}}" data-title="{{strtolower($actions[$action])}}" value="{{$key}}.{{$action}}" aria-label="{{$module}} · {{$actions[$action]}}" @checked($activeNames->contains($key.'.'.$action)) @disabled(!$change || !auth()->user()->can($key.'.'.$action))>
@if($extra){{$actions[$action]}}@endif
</label>
