@if(count($villages)===1 && ($value ?? $villages[0]->id)==$villages[0]->id)<input type="hidden" id="village_id" name="village_id" value="{{ $villages[0]->id }}"><p class="muted">Wilayah: <strong>{{ $villages[0]->name }}</strong>, {{ $villages[0]->district_name }}</p>@else
<label for="village_id">Desa/kelurahan</label><select id="village_id" name="village_id" required @if($filter ?? false) data-village-filter @endif><option value="">Pilih wilayah</option>@foreach($villages as $v)@if($v->active || ($value ?? null)==$v->id)<option value="{{ $v->id }}" @selected(old('village_id',$value ?? (count($villages)===1?$v->id:null))==$v->id)>{{ $v->district_name }} / {{ $v->name }}</option>@endif
@endforeach</select>
@endif
