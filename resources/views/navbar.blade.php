<header>
<button class="icon" id="toggle" title="Buka atau tutup menu" aria-controls="sidebar"><i data-lucide="panel-left"></i></button>
<div class="heading"><h1>@yield('title')</h1><small><a href="{{$landing}}">Beranda</a> &nbsp; / &nbsp; @yield('title')</small></div>
@can('patients.view')
<button class="icon mobile"  id="search-toggle" title="Cari pasien"><i data-lucide="search"></i></button>
<form action="/" class="search global"><input type="hidden" name="view" value="patients"><input type="search" name="q" placeholder="Cari pasien..." aria-label="Pencarian pasien" required><i data-lucide="search"></i><kbd>⌘ K</kbd></form>
@endcan
@if($user->can('registrations.view')&&$user->can('patients.view'))<a class="btn quick" title="Pendaftaran pasien" href="/daftar"><i data-lucide="plus"></i><span>Daftar Pasien</span></a>@endif
<button class="icon" id="theme" title="Ubah tema"><i data-lucide="moon"></i><i data-lucide="sun"></i></button>
@if(request()->is('/')&&isset($events)&&$user->can('activity-logs.view'))
<details id="activity"><summary class="icon" title="Aktivitas terbaru"><i data-lucide="bell"></i>@if($events->count())<b class="dot"></b>@endif</summary>
<div class="popup"><strong>Aktivitas terbaru</strong>@forelse($events as $event)<p>{{$event->action}}<small>{{$event->created_at}}</small></p>@empty<p>Belum ada aktivitas.</p>@endforelse</div></details>
@endif
<details><summary title="Profil pengguna"><b class="avatar">{{$initials}}</b><i data-lucide="chevron-down"></i></summary>
<div class="popup"><strong>{{$user->name}}</strong><small>{{$roleLabel}}</small><p>{{$user->email}}</p><p><a href="/password">Ubah kata sandi</a></p><form method="post" action="/logout">@csrf<button class="soft"><i data-lucide="log-out"></i>Keluar</button></form></div></details>
</header>
