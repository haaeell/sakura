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
@if(auth()->check() && !request()->is('login','password') && !request()->boolean('print'))
<meta name="access-stamp" content="{{auth()->user()->accessStamp()}}">
@endif
<meta name="csrf-token" content="{{csrf_token()}}">
<link rel="stylesheet" href="/lib/tom-select.min.css">
<link rel="stylesheet" href="/app.css">
<script src="/jquery.js"></script>
<script defer src="/lib/lucide.min.js"></script>
<script defer src="/lib/sweetalert2.all.min.js"></script>
<script defer src="/app.js"></script>
@stack('head')
<link rel="stylesheet" href="/forms.css">
<script defer src="/lib/tom-select.complete.min.js"></script>
<script defer src="/forms.js"></script>
</head>
<body class="@yield('bodyClass')">
@auth
@php
$user=auth()->user();
$roleLabel=$user->roleLabel();
$roles=\App\Http\Controllers\Clinic::ROLES;
$landing=\App\Support\Access::landing($user);
$initials=collect(explode(' ',$user->name))->take(2)->map(fn($part)=>mb_substr($part,0,1))->join('');
@endphp
@include('sidebar')
@include('navbar')
@endauth
<main class="@yield('mainClass')">
@unless(trim($__env->yieldContent('hideAlerts')))
@if(session('ok'))<aside data-toast="success">{{session('ok')}}</aside>@endif
@if($errors->any())<aside data-toast="error" class="warn">{{ $errors->first() }} @if($errors->count()>1) (+{{$errors->count()-1}} lainnya) @endif</aside>@endif
@endunless
@yield('content')
@hasSection('footer')
@yield('footer')
@else
<footer>Klinik Sakura Indramayu &nbsp; · &nbsp; Demo lokal — Gunakan data fiktif.</footer>
@endif
</main>
</body></html>
