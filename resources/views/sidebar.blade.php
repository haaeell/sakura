@php
$groups=[];
if($user->can('dashboard.view'))$groups['Menu Utama'][]=['Dashboard','layout-dashboard','/'];
if($user->can('registrations.view')&&$user->can('patients.view'))$groups['Menu Utama'][]=['Pendaftaran','clipboard-plus','/daftar'];
if($user->can('patients.view'))$groups['Menu Utama'][]=['Data Pasien','users-round','/?view=patients'];
if ($user->can('dashboard.view')&&$user->can('patients.view')){
    foreach(['perawat'=>'heart-pulse','lab'=>'flask-conical','radiologi'=>'scan-line','farmasi'=>'pill'] as $key=>$icon){
        if($user->can(\App\Support\Access::UNITS[$key].'.view'))$groups['Pemeriksaan'][]=[$roles[$key],$icon,'/?unit='.$key];
    }
    if($user->can('doctor.view')&&$user->can('doctor.monitoring'))$groups['Pemeriksaan'][]=['Monitoring Dokter','stethoscope','/?view=doctor'];
}
if($user->can('laboratory.view'))$groups['Pemeriksaan'][]=['Scan Lab','scan-line','/scan-lab'];
if($user->can('reports.view'))$groups['Manajemen'][]=['Laporan','chart-no-axes-combined','/laporan'];
foreach(['users'=>['Pengguna','users','/users'],'roles'=>['Role & Permission','shield-check','/roles'],'activity-logs'=>['Log Aktivitas','scroll-text','/activity']] as $key=>$link){
    if($user->can($key.'.view'))$groups['Manajemen Akses'][]=$link;
}
foreach(['inst'=>'building-2','doctor'=>'user-round-check','rad'=>'scan-line','test'=>'microscope','package'=>'package'] as $key=>$icon){
    if($user->can(\App\Support\Access::MASTERS[$key].'.view'))$groups['Master Data'][]=[$key==='package'?'Paket Pemeriksaan':\App\Http\Controllers\Clinic::KINDS[$key],$icon,'/master?kind='.$key];
}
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
<div>{{$user->name}}<small>{{$roleLabel}}</small></div>
<form action="/logout" method="post">@csrf<button class="icon exit" title="Keluar"><i data-lucide="log-out"></i></button></form>
</div>
</nav>
