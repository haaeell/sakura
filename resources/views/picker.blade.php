@php
$sets=$cat->where('kind','test')->sortBy('data.category')->groupBy('data.category');
$checkedItems=(array)old('items',$selected??[]);
@endphp
<div class="test-picker">
<div class="row subheading"><strong>Pilih pemeriksaan <em>*</em></strong><small id="count"></small></div>
<div class="pair test-filters">
<div class="search"><input type="search" id="test-query" placeholder="Cari pemeriksaan..." aria-label="Cari pemeriksaan"><i data-lucide="search"></i></div>
<select id="category" aria-label="Kategori pemeriksaan"><option value="">Semua kategori</option>
@foreach($sets as $category=>$items)<option>{{$category}}</option>@endforeach
</select>
</div>
<div class="bulk row"><label><input type="checkbox" id="all-tests"> Pilih semua yang tampil</label><button type="button" class="soft" id="none-tests">Batalkan semua</button></div>
<div id="test-list">
@foreach($sets as $category=>$items)
<div class="category" data-category="{{$category}}">
<label class="category-label"><input type="checkbox" class="category-toggle">{{$category}}</label>
<div class="pair">
@foreach($items as $item)
<label class="choice"><input type="checkbox" name="items[]" value="{{$item->id}}" data-price="{{$item->data['price']}}" data-name="{{$item->name}}" @checked(in_array($item->id,$checkedItems))><i data-lucide="{{$item->data['mode']==='foto'?'scan-line':'test-tube-diagonal'}}"></i>{{$item->name}}</label>
@endforeach
</div>
</div>
@endforeach
<p hidden id="nothing">Pemeriksaan tidak ditemukan. Coba kata kunci lain.</p>
</div>
@if(isset($selected))<div class="bulk-summary"><strong id="test-cost"></strong><small id="test-names"></small></div>@endif
</div>
