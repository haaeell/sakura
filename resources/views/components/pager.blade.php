<div class="row pager"><small>{{$page->total()}} data · Halaman {{$page->currentPage()}} dari {{$page->lastPage()}}</small><div class="line">
@if($page->previousPageUrl())<a class="soft" href="{{$page->previousPageUrl()}}">Sebelumnya</a>@endif
@if($page->nextPageUrl())<a class="soft" href="{{$page->nextPageUrl()}}">Berikutnya</a>@endif
</div></div>
