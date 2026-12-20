@php
$pairText=count($d['ref']??[])===4 && ($d['mode']??'')==='teks';
@endphp
<div id="reference-editor" class="wide">
<h3>Nilai rujukan</h3>
<small id="range-hint">Batas termasuk dalam rentang. Isi hanya minimum untuk ≥ atau hanya maksimum untuk ≤. Pastikan arah batas sesuai dokumen klinik.</small>
<div class="grid" id="references">
@foreach(['Minimum laki-laki','Maksimum laki-laki','Minimum perempuan','Maksimum perempuan'] as $i=>$label)
<label data-numeric="{{$label}}" data-text="{{($pairText?['Rujukan laki-laki 1','Rujukan laki-laki 2','Rujukan perempuan 1','Rujukan perempuan 2']:['Rujukan laki-laki','Rujukan perempuan'])[$i]??''}}">
<span>{{$label}}</span>
<input name="ref[]" value="{{old('ref.'.$i,$d['ref'][$i]??'')}}" maxlength="80">
</label>
@endforeach
</div>
<small>Perubahan nama, kategori, tipe, satuan atau rujukan perlu diverifikasi ulang. Indikator L/N/H hanya tersedia untuk hasil angka yang telah diverifikasi.</small>
</div>
