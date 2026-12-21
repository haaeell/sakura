@if($printing)
<script>window.addEventListener('load',()=>window.print())</script>
@else
<style>@media print{body>main{display:none!important}}</style>
@endif
