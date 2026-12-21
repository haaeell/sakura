@extends('access.base')
@section('title','Log Aktivitas')
@section('panel')
<section>
<form class="row"><h2>Riwayat aktivitas</h2><input type="search" name="q" placeholder="Cari pengguna, modul, atau aktivitas" value="{{request('q')}}" aria-label="Cari aktivitas"><button>Cari</button></form>
<div class="scroll"><table><thead><tr><th>Waktu WIB</th><th>Pengguna</th><th>Modul</th><th>Aktivitas</th><th>ID terkait</th><th>IP</th></tr></thead>
<tbody>
@forelse($entries as $event)
<tr><td>{{date('d/m/Y H:i:s',strtotime($event->created_at))}}</td><td><strong>{{$event->actor??$event->name}}</strong><small>{{$event->roles??'—'}}</small></td>
<td>{{\App\Support\Access::MODULES[$event->module][0]??$event->module??'Arsip'}}</td><td>{{$event->action}}
@if($event->changes)<details class="extra"><summary>Detail perubahan</summary>
@foreach(json_decode($event->changes,true) as $key=>$value)<small>{{['before'=>'Sebelum','after'=>'Sesudah','added'=>'Ditambah','removed'=>'Dicabut','fields'=>'Kolom','roles_before'=>'ID role lama','roles_after'=>'ID role baru','active'=>'Aktif','copy'=>'Duplikat dari','name'=>'Nama'][$key]??$key}} · {{is_array($value)?implode(', ',$value):(is_bool($value)?($value?'Ya':'Tidak'):$value)}}</small>@endforeach
</details>@endif</td><td>{{$event->subject??'—'}}</td><td>{{$event->ip??'—'}}</td></tr>
@empty<tr><td colspan="6">Belum ada aktivitas yang sesuai.</td></tr>@endforelse
</tbody></table></div><x-pager :page="$entries"/></section>
@endsection
