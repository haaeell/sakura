<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title') · Klinik Sakura</title>
<link rel="icon" href="/sakura.svg">
<script>
document.documentElement.classList.toggle('dark',localStorage.theme==='dark');
document.documentElement.classList.toggle('mini',localStorage.mini==='true');
</script>
<link rel="stylesheet" href="/app.css">
<script src="/jquery.js"></script>
<script defer src="/lib/lucide.min.js"></script>
<script defer src="/lib/sweetalert2.all.min.js"></script>
<script defer src="/app.js"></script>
@stack('head')
</head>
<body>
@auth
@php
$user=auth()->user();
$role=$user->role;
$roles=\App\Http\Controllers\Clinic::ROLES;
$admin=in_array($role,['admin','superadmin']);
$initials=collect(explode(' ',$user->name))->take(2)->map(fn($part)=>mb_substr($part,0,1))->join('');
@endphp
@include('sidebar')
@include('navbar')
@endauth
<main>
@if(session('ok'))<aside data-toast="success">{{session('ok')}}</aside>@endif
@if($errors->any())<aside data-toast="error" class="warn">{{ $errors->first() }} @if($errors->count()>1) (+{{$errors->count()-1}} lainnya) @endif</aside>@endif
@yield('content')
<footer>Klinik Sakura Indramayu &nbsp; · &nbsp; Demo lokal — Gunakan data fiktif.</footer>
</main>
</body></html>
