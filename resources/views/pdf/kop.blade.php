<div class="kaki">SI-LISDA, Sistem Informasi Linmas Satu Data</div>
@php($kop = config('silisda.kop'))
<div class="kop"><div class="kop-isi"><img src="data:image/png;base64,{{ base64_encode(file_get_contents(resource_path('brand/kop-lambang.png'))) }}" alt="Lambang Kabupaten Tanah Bumbu">
<div class="k k1">{{ $kop['pemkab'] }}</div><div class="k k2">{{ $kop['instansi'][0] }}</div><div class="k k3">{{ $kop['instansi'][1] }}</div>
<div class="k k4">{{ $kop['alamat'][0] }}</div><div class="k k5">{{ $kop['alamat'][1] }}</div>
<div class="k k6">Laman : <u>{{ $kop['laman'] }}</u> Email : <u>{{ $kop['email'] }}</u></div></div></div>
<div class="judul-kop">{{ $judul }}</div>
