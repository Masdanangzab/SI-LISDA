{{-- $c: hasil Cards::face(); $src: fn(nama berkas) => alamat gambar --}}
<div class="kta-muka"><img class="air" style="top:18.9mm" src="{{ $src('linmas.png') }}" alt=""><img class="kiri" src="{{ $src('kemendagri.png') }}" alt="Kementerian Dalam Negeri"><img class="kanan" src="{{ $src('tanah-bumbu.png') }}" alt="Kabupaten Tanah Bumbu"><div class="judul">KARTU TANDA ANGGOTA<br>SATLINMAS</div>
@if($c->foto)<img class="foto" src="{{ $c->foto }}" alt="Foto anggota">@else<div class="foto kosong">Belum ada foto</div>@endif
@foreach($c->baris as [$y,$x,$xv,$label,$isi,$besar])<div class="tepat" style="left:{{ $x }}mm;top:{{ $y }}mm">{{ $label }}</div><div class="tepat" style="left:{{ $xv }}mm;top:{{ round($y + (2.1 - $besar) * .85, 2) }}mm;font-size:{{ $besar }}mm">{{ $label===''?'':': ' }}{{ $isi }}</div>@endforeach
<div class="noreg tepat">No Registrasi : {{ $c->reg_no }}</div><div class="qr"><img src="{{ $c->qr }}" alt="QR status keanggotaan"></div></div>
