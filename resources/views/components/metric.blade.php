<a href="{{$href}}" class="metric {{$tone}}">
<div class="line"><b class="tile"><i data-lucide="{{$icon}}"></i></b>{{$label}}<i data-lucide="arrow-up-right"></i></div>
<strong>{{$value}}</strong> <small>{{$suffix}}</small>
<svg class="wave" viewBox="0 0 140 60" fill="none" aria-hidden="true">
@for($i=0;$i<13;$i++)
<path d="M0 62 C54 {{$i*3+20}} 70 {{$i*5+80}} 145 {{$i*3+1}}" stroke="currentColor" stroke-opacity=".24"/>
@endfor
</svg></a>
