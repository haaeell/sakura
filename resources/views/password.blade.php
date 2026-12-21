@extends('layout')
@section('title','Kata sandi')
@section('content')
<section style="max-width:540px;margin:auto">
<h2>Ubah kata sandi</h2>
@if(auth()->user()->must_change_password)<p>Ganti kata sandi sementara sebelum membuka aplikasi.</p>
@elseif(\App\Support\Access::landing(auth()->user())==='/password')<p>Belum ada menu yang dapat diakses. Hubungi administrator untuk memeriksa role Anda.</p>@endif
<form method="post">@csrf
<label>Kata sandi saat ini<input type="password" autocomplete="current-password" name="current_password" required></label>
<label>Kata sandi baru<input type="password" autocomplete="new-password" name="password" required minlength="12" maxlength="72" placeholder="Minimal 12 karakter"></label>
<label>Konfirmasi kata sandi<input type="password" autocomplete="new-password" name="password_confirmation" required></label>
<button>Simpan perubahan</button></form></section>
@endsection
