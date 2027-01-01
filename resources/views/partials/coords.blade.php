<div class="row" data-coords>
<div><label for="lat">Latitude</label><input id="lat" name="lat" type="number" step="any" min="-90" max="90" value="{{ old('lat', $lat ?? '') }}" @required($required ?? false)></div>
<div><label for="lon">Longitude</label><input id="lon" name="lon" type="number" step="any" min="-180" max="180" value="{{ old('lon', $lon ?? '') }}" @required($required ?? false)></div>
<div><button type="button" class="secondary" data-gps>Ambil lokasi perangkat</button><p class="muted" role="status" data-gps-status>Lokasi hanya diambil saat tombol ditekan.</p></div>
</div>
