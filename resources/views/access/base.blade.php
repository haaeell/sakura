@extends('layout')
@push('head')
<link rel="stylesheet" href="/access.css">
<script defer src="/access.js"></script>
@endpush
@section('content')
<div id="access">
@yield('panel')
</div>
@endsection
