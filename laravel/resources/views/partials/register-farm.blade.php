<section><h2>Register this field</h2><p class="form-hint">Allow location access while standing on your farm. Add boundary points in order around the field to estimate its area.</p>
<form method="post" action="{{ url('farm') }}" id="farm-registration">@csrf
<div class="mb-4 rounded-xl border border-blue-100 bg-blue-50 p-3">
<div class="flex flex-wrap gap-2"><button type="button" data-location-action="detect">Detect my location</button><button type="button" data-location-action="corner">Add boundary point</button><button type="button" data-location-action="undo">Undo point</button><button type="button" data-location-action="clear">Clear boundary</button></div>
<p id="farm-location-status" class="mt-2 text-xs text-slate-600" role="status" aria-live="polite">Location will be requested when this form opens.</p>
<p id="farm-boundary-status" class="mt-2 text-xs text-slate-600">No boundary points yet. Capture at least 3 different corners in order. GPS area is an estimate, not a land survey.</p>
<svg id="farm-boundary-preview" viewBox="0 0 320 160" class="mt-3 h-40 w-full rounded-lg bg-white" role="img" aria-label="Captured field boundary preview" hidden><polygon fill="#dbeafe" stroke="#2563eb" stroke-width="2" points="" /></svg>
</div>
@foreach(['name'=>'Farm name','crop_code'=>'What are you growing?','district'=>'District (optional)','sector'=>'Sector (optional)','cell'=>'Cell (optional)','size_ha'=>'Area (ha)','latitude'=>'Latitude','longitude'=>'Longitude','altitude'=>'Altitude (m, optional)'] as $key=>$label)<label>{{ $label }}<input name="{{ $key }}" @if(!in_array($key,['name','crop_code','district','sector','cell'])) type="number" step="any" @endif @if(!in_array($key,['altitude','district','sector','cell'])) required @endif value="{{ old($key) }}" @if($key==='size_ha') placeholder="Calculated from boundary, or enter manually" @endif></label>@endforeach
<input type="hidden" name="field_boundary" value="{{ old('field_boundary') }}">
<p class="form-hint">You can correct the location manually. Clear the boundary to enter area manually. If altitude is unavailable, leave it blank.</p>
<button>Save farm</button></form><script src="{{ asset('farm-location.js') }}" defer></script></section>
