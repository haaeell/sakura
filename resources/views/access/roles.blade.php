@extends('access.base')
@section('title','Role & Permission')
@section('panel')
@php
$standard=['view','create','update','delete','print'];
$actions=\App\Support\Access::ACTIONS;
$activeNames=$selected->permissions->pluck('name')->sort();
$change=$editable($selected)&&auth()->user()->can('roles.assign-permission');
@endphp
<div class="role-layout">
<section class="role-list">
<div class="row"><h2>Role <small>{{$roles->count()}}</small></h2>
@can('roles.create')<button data-title="Tambah role" data-url="/roles" data-open="role-edit" title="Tambah role"><i data-lucide="plus"></i>Tambah</button>@endcan</div>
<div class="search"><input type="search" placeholder="Cari role..." aria-label="Cari role" id="role-search"><i data-lucide="search"></i></div>
@foreach($roles as $item)
<div class="role-card {{$item->is($selected)?'current':''}}" data-record="{{json_encode($item->only('name','description','active','id'))}}">
<a href="/roles?id={{$item->id}}"><i data-lucide="{{$item->legacy_key==='superadmin'?'shield-check':'contact-round'}}"></i><div>{{$item->name}}<small>{{$item->users_count}} pengguna · {{$item->permissions->count()}} izin</small><small class="{{$item->active?'on':''}}">{{$item->active?'Aktif':'Nonaktif'}}</small></div></a>
@if(($editable($item)&&auth()->user()->canAny(['roles.update','roles.delete'])) || (auth()->user()->can('roles.create')&&auth()->user()->can('roles.assign-permission')&&$item->permissions->pluck('name')->diff(auth()->user()->abilities())->isEmpty()))
<details><summary class="icon" title="Aksi {{$item->name}}"><i data-lucide="ellipsis-vertical"></i></summary>
<div class="popup">
@if($editable($item))
@can('roles.update')<button data-title="Edit role" data-open="role-edit" data-url="/roles/{{$item->id}}">Edit & status</button>@endcan
@can('roles.delete')<form method="post" data-ajax data-method="DELETE" action="/roles/{{$item->id}}" data-confirm="Hapus role {{$item->name}}?"><button>Hapus role</button></form>@endcan
@endif
@if(auth()->user()->can('roles.create')&&auth()->user()->can('roles.assign-permission')&&$item->permissions->pluck('name')->diff(auth()->user()->abilities())->isEmpty())
<button data-title="Duplikat role" data-copy="1" data-open="role-edit" data-url="/roles">Duplikat</button>
@endif
</div></details>
@endif
</div>
@endforeach
</section>
<section class="role-detail">
<div class="row"><div><h2>{{$selected->name}}</h2><small>{{$selected->description?:'Konfigurasi akses modul klinik'}}</small></div><b id="perm-count" class="badge Draft"></b></div>
@if(!$change)<p class="soft-info"><i data-lucide="lock-keyhole"></i>Hanya baca. Role dilindungi, digunakan akun Anda, atau di luar kewenangan Anda.</p>@endif
<form method="post" data-ajax id="matrix" action="/roles/{{$selected->id}}/permissions">
<input type="hidden" name="revision" value="{{$activeNames->implode('|')?:'none'}}">
<div class="row"><div class="search"><input type="search" id="perm-search" placeholder="Cari modul atau izin..." aria-label="Cari izin"><i data-lucide="search"></i></div>
@if($change)<button type="button" class="soft" data-all="1">Pilih semua</button><button type="button" class="outline" data-all="0">Batalkan semua</button>@endif
</div>
@if($change)
<details class="extra action-groups"><summary>Pilih berdasarkan tindakan khusus</summary>
<div class="line">@foreach(array_diff_key($actions,array_flip($standard)) as $key=>$label)
<label><input type="checkbox" data-column="{{$key}}">{{$label}}</label>
@endforeach</div></details>
@endif
<small id="scope-note">Pilih atau batalkan hanya izin yang terlihat dan dapat diedit. Izin tersembunyi oleh pencarian atau lipatan tetap sama.</small>
<div class="scroll">
<table><thead><tr><th>Modul</th>@foreach($standard as $action)<th><label>@if($change)<input type="checkbox" data-column="{{$action}}">@endif{{$actions[$action]}}</label></th>@endforeach</tr></thead>
@foreach(\App\Support\Access::MODULES as $key=>[$module,$list])
@php
$available=explode(' ',$list);
$special=array_diff($available,$standard);
@endphp
<tbody data-module="{{strtolower($module.' '.$key)}}">
<tr><td><div class="line">@if($change)<input type="checkbox" data-module-toggle aria-label="Semua izin {{$module}}">@endif<strong>{{$module}}</strong>
@if($special)<button type="button" class="icon fold" title="Izin khusus {{$module}}" aria-expanded="true"><i data-lucide="chevron-down"></i></button>@endif</div></td>
@foreach($standard as $action)
<td>@if(in_array($action,$available))
@include('access.permission',['extra'=>false])
@else — @endif</td>
@endforeach</tr>
@if($special)<tr class="special"><td colspan="6"><div class="line">
@foreach($special as $action)
@include('access.permission',['extra'=>true])
@endforeach
</div></td></tr>@endif
</tbody>
@endforeach</table>
</div>
@if($change)<div class="actions"><button type="reset" class="soft">Batalkan</button> <button type="submit">Simpan perubahan</button></div>@endif
</form>
</section>
</div>
<x-drawer id="role-edit" title="Tambah role"><form method="post" data-ajax>
<input type="hidden" name="copy">
<label>Nama role<input name="name" required maxlength="80"></label>
<label>Deskripsi<textarea name="description" maxlength="350" rows="4"></textarea></label>
<x-switch :checked="true">Role aktif</x-switch><button>Simpan role</button>
</form></x-drawer>
@endsection
