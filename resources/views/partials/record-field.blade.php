@php($val=old('details.'.$key,$details[$key]??''))<label for="f-{{ $key }}">{{ $f[0] }}</label>
@if($f[2]==='select')<select id="f-{{ $key }}" name="details[{{ $key }}]" @required(str_contains($f[1],'required'))><option value="">Pilih</option>@foreach($f[3] as $option)<option value="{{ $option }}" @selected($val===$option)>{{ ucfirst(str_replace('_',' ',$option)) }}</option>@endforeach</select>
@elseif($f[2]==='textarea')<textarea id="f-{{ $key }}" name="details[{{ $key }}]" @required(str_contains($f[1],'required'))>{{ $val }}</textarea>
@else<input id="f-{{ $key }}" name="details[{{ $key }}]" type="{{ $f[2]==='number'?'number':'text' }}" value="{{ $val }}" @required(str_contains($f[1],'required'))>@endif
