@php
$groups=['Menu Utama'=>[['Dashboard','layout-dashboard','/']]];
if($admin) $groups['Menu Utama'][]=['Pendaftaran','clipboard-plus','/daftar'];
$groups['Menu Utama'][]=['Data Pasien','users-round','/?view=patients'];
foreach(['perawat'=>'heart-pulse','lab'=>'flask-conical','radiologi'=>'scan-line','dokter'=>'stethoscope','farmasi'=>'pill'] as $key=>$icon){
    if($admin || $role==='dokter'||$key===$role)
        $groups['Pemeriksaan'][]=[$key==='dokter'?'Monitoring Dokter':$roles[$key],$icon,$key==='dokter'?'/?view=doctor':'/?unit='.$key];
}
if($admin){
    $groups['Manajemen'][]=['Laporan','chart-no-axes-combined','/laporan'];
    foreach(['inst'=>'building-2','doctor'=>'user-round-check','rad'=>'scan-line','test'=>'microscope','package'=>'package'] as $key=>$icon)
        $groups['Master Data'][]=[$key==='package'?'Paket Pemeriksaan':\App\Http\Controllers\Clinic::KINDS[$key],$icon,'/master?kind='.$key];
}
if($role==='superadmin') $groups['Manajemen'][]=['Pengguna','users','/master?users=1'];
$current=match(request()->path()){
    '/'=>request('unit')?'/?unit='.request('unit'):(request('view')?'/?view='.request('view'):'/'),
    'master'=>request('users')?'/master?users=1':'/master?kind='.request('kind','test'),
    default=>'/'.request()->path()
};
@endphp
<div id="shade"></div>
<nav id="sidebar" aria-label="Navigasi utama">
<x-brand/>
<div class="menus">
@foreach($groups as $group=>$links)
<button class="group" aria-expanded="true">{{$group}}<i data-lucide="chevron-down"></i></button>
<div class="menu">
@foreach($links as [$text,$icon,$href])
<a href="{{$href}}" title="{{$text}}" @if($current===$href) aria-current="page" @endif><i data-lucide="{{$icon}}"></i><span>{{$text}}</span></a>
@endforeach
</div>
@endforeach
</div>
<div class="account">
<b class="avatar">{{$initials}}</b>
<div>{{$user->name}}<small>{{$roles[$role]}}</small></div>
<form action="/logout" method="post">@csrf<button class="icon exit" title="Keluar"><i data-lucide="log-out"></i></button></form>
</div>
</nav>
