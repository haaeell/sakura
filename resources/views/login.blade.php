@extends('layout')
@section('title','Masuk')
@section('content')
<section class="login">
<x-brand/>
<h1>Masuk ke portal petugas</h1><p>Klinik Sakura Indramayu, Jawa Barat</p>
<form method="post" action="/login">@csrf
<label>Email<input name="email" type="email" required autofocus autocomplete="username" placeholder="nama@sakura.test"></label>
<label>Kata sandi<input name="password" type="password" required autocomplete="current-password"></label>
<button>Masuk <i data-lucide="arrow-right"></i></button></form>
</section>
@endsection
