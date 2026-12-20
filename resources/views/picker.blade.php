<input type="search" class="filter" placeholder="Cari pemeriksaan…">
<div class="picker">
@foreach($cat->where('kind','test')->sortBy('data.category')->groupBy('data.category') as $group=>$rows)
<small>{{$group}}</small><div class="grid">
@foreach($rows as $t)<label class="item"><input type="checkbox" name="items[]" value="{{$t->id}}" data-price="{{$t->data['price']}}" @checked(in_array($t->id,old('items',$selected??[])))> {{$t->name}}</label>@endforeach</div>
@endforeach</div>
