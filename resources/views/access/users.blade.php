@extends('access.base')
@section('title','Pengguna')
@section('panel')
<div class="row"><div><h2>Akun petugas</h2><small>{{$users->total()}} pengguna ditemukan</small></div>
@can('users.create')<button data-open="account-edit" data-url="/users" data-title="Tambah pengguna"><i data-lucide="user-plus"></i>Tambah pengguna</button>@endcan
</div>
<section>
<form class="access-filter">
<div class="search"><input name="q" type="search" value="{{request('q')}}" placeholder="Nama, username, email" aria-label="Cari pengguna"><i data-lucide="search"></i></div>
<select name="role" data-url="/users/options" aria-label="Filter role"><option value="">Semua role</option>
@foreach($roles->take(40)->merge($roles->where('id',request('role'))) as $role)<option value="{{$role->id}}" @selected(request()->integer('role')===$role->id)>{{$role->name}}</option>@endforeach</select>
<select name="active" aria-label="Filter status"><option value="">Semua status</option><option value="1" @selected(request('active')==='1')>Aktif</option><option value="0" @selected(request('active')==='0')>Nonaktif</option></select>
<button>Terapkan</button><a href="/users" class="icon" title="Atur ulang"><i data-lucide="rotate-ccw"></i></a>
</form>
<div class="scroll"><table class="accounts"><thead><tr><th>Pengguna</th><th>Username</th><th>Email</th><th>Role</th><th>Status</th><th>Terakhir login</th><th>Aksi</th></tr></thead>
<tbody>
@forelse($users as $account)
@php
$record=$account->only('name','username','email','phone','active','last_login_ip')+['roles'=>$account->roles->pluck('id'),'role_names'=>$account->roles->pluck('name')->join(', '),'last'=>$account->last_login_at?->format('d/m/Y H:i')??'Belum pernah'];
@endphp
<tr data-record="{{json_encode($record)}}">
<td><div class="line"><b class="avatar">{{mb_substr($account->name,0,1)}}</b><strong>{{$account->name}}</strong></div></td>
<td>{{$account->username}}</td><td>{{$account->email}}</td>
<td>@foreach($account->roles as $role)<div>{{$role->name}} {{$role->active?'':'(nonaktif)'}}</div>@endforeach</td>
<td>
@if($manageable($account)&&auth()->user()->can('users.deactivate'))
<form method="post" data-ajax data-confirm="Ubah status akun {{$account->name}}?" action="/users/{{$account->id}}/active"><x-switch :checked="$account->active">{{$account->active?'Aktif':'Nonaktif'}}</x-switch></form>
@else<span class="badge {{$account->active?'Selesai':''}}">{{$account->active?'Aktif':'Nonaktif'}}</span>@endif
@if($account->must_change_password)<small>Ganti sandi</small>@endif
</td>
<td>{{$record['last']}}</td>
<td><div class="line">
<button class="icon" title="Detail pengguna" data-open="account-info"><i data-lucide="eye"></i></button>
@if($manageable($account))
@can('users.update')<button class="icon" title="Edit pengguna" data-title="Edit pengguna" data-open="account-edit" data-url="/users/{{$account->id}}"><i data-lucide="pencil"></i></button>@endcan
@can('users.reset-password')<button class="icon" title="Reset kata sandi" data-open="account-reset" data-url="/users/{{$account->id}}/password"><i data-lucide="key-round"></i></button>@endcan
@endif</div></td></tr>
@empty<tr><td colspan="7">Tidak ada akun yang sesuai.</td></tr>@endforelse
</tbody></table></div>
<x-pager :page="$users"/>
</section>
<x-drawer id="account-info" title="Detail pengguna">
@foreach(['name'=>'Nama','username'=>'Username','email'=>'Email','phone'=>'Telepon','role_names'=>'Role','last'=>'Terakhir login','last_login_ip'=>'Alamat IP terakhir'] as $key=>$label)
<p><small>{{$label}}</small><strong data-text="{{$key}}"></strong></p>
@endforeach
</x-drawer>
<x-drawer id="account-edit" title="Tambah pengguna">
<form method="post" data-ajax>
@foreach(['name'=>'Nama lengkap','username'=>'Username','email'=>'Email','phone'=>'Telepon'] as $key=>$label)
<label>{{$label}}<input name="{{$key}}" type="{{$key==='email'?'email':($key==='phone'?'tel':'text')}}" @required($key!=='phone') autocomplete="off"></label>
@endforeach
@can('users.assign-role')
<label>Role<select name="roles[]" multiple required placeholder="Pilih satu atau beberapa role">
@foreach($assignable as $role)<option value="{{$role->id}}" data-inactive="{{(int)!$role->active}}">{{$role->name}}{{$role->active?'':' (nonaktif)'}}</option>@endforeach
</select></label>
@else<small>Penetapan role dilakukan oleh petugas berizin.</small>@endcan
@can('users.deactivate')<x-switch :checked="true">Akun aktif</x-switch>@endcan
<div data-create>@include('access.secret')</div>
<button>Simpan pengguna</button>
</form>
</x-drawer>
<x-drawer id="account-reset" title="Reset kata sandi"><strong data-text="name"></strong><form method="post" data-ajax data-confirm="Reset kata sandi dan akhiri sesi akun ini?">@include('access.secret')<button>Reset kata sandi</button></form></x-drawer>
@endsection
