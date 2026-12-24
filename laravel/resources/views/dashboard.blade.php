<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>SoilScan — Farm dashboard</title>@include('partials.tailwind')<link rel="stylesheet" href="{{ asset('style.css') }}"></head><body class="workspace {{ $page === 'map' ? 'map-workspace' : '' }}">@include('partials.sidebar')<main class="workspace-main"><div class="welcome" id="overview"><div><small>GOOD TO SEE YOU, {{ mb_strtoupper(explode(' ',trim(auth()->user()->name))[0]) }}</small><h1>{{ $pageTitle }}</h1></div><span class="welcome-date">{{ now()->format('l, j F Y') }}</span></div>@if(session('status'))<aside>{{ session('status') }}</aside>@endif
@if($errors->any())<aside>@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</aside>@endif
<div class="page-content page-{{ $page }}">
@if($page==='overview')
@include('partials.overview-selector')
@include('partials.overview')
<script src="{{ asset('overview-live.js').'?v=2' }}" defer></script>
@endif
@if($page==='weather')
@include('partials.weather')
@endif
@if(in_array($page,['account','users']))
@include('partials.accounts')
@endif
@if($page==='map')
@include('partials/map')
@endif
@if($page==='reports')
@include('partials.reports')
@endif
@if($page==='devices')
@include('partials.devices')
@endif
@if($page==='datasets')
@include('partials.datasets')
@endif
@if($page==='sensors')
@include('partials.sensor-summary')
@endif
@if($page!=='overview')
@include('partials.analytics')
@endif
@if($page==='sensors')
@include('partials.sensor-readings')
@include('partials.soil-chemistry')
@endif

@if($page==='farms')
@include('partials.parcels')
<div class="field-grid"><section><h2>Tell us about your farm</h2><p class="form-hint">Give your field a name you recognise, then add its location.</p><form method="post" action="{{ url('farm') }}">@csrf
@foreach(['name'=>'Farm name','crop_code'=>'What are you growing?','size_ha'=>'Area (ha)','latitude'=>'Latitude','longitude'=>'Longitude','altitude'=>'Altitude (m, optional)'] as $key=>$label)<label>{{ $label }}<input name="{{ $key }}" @if(!in_array($key,['name','crop_code'])) type="number" step="any" @endif @if($key!=='altitude') required @endif value="{{ old($key) }}"></label>@endforeach<button>Save farm</button></form></section>
<section><h2>Keep your farm story growing</h2><p class="form-hint">Connect a sensor or jot down a harvest or fertilizer application.</p>@if($farms->isEmpty())<p>Start by adding a farm on this page. Then you can connect a sensor and record your work.</p>@else
@foreach(['device','log'] as $action)<form method="post" action="{{ url($action) }}" @if($action==='log') id="record-entry" @endif>@csrf<label>Farm<select name="farm_id">@foreach($farms as $farm)<option value="{{ $farm->id }}">{{ $farm->name }}</option>@endforeach</select></label>
@if($action==='device')<label>Sensor serial number<input name="serial" required></label>@else
<label>Type<select name="kind"><option value="harvest">Harvest</option><option value="nutrient">Fertilizer application</option></select></label><label>Crop or fertilizer name<input name="item" required></label><label>Quantity (kg)<input name="quantity_kg" type="number" step="any" min="0.000001" required></label><label>Date<input name="event_date" type="date" required value="{{ date('Y-m-d') }}"></label>@endif<button>{{ $action==='device'?'Register device':'Save record' }}</button></form>@endforeach @endif</section></div>
@foreach($farms as $farm)<section><div class="farmhead"><div><small>FIELD OVERVIEW</small><h2>{{ $farm->name }}</h2><p>{{ $farm->crop_code }} · {{ $farm->size_ha }} ha · {{ $farm->altitude ?? '—' }} m elevation</p></div><a class="text-blue-700 underline" href="{{ url('dashboard/weather') }}">View farm weather</a></div>
@include('partials.edit-farm')
<div class="scroll"><table><tr><th>Device / time</th>@foreach(['N','P','K','pH','Moisture %','Temp °C','EC µS/cm','H+ activity','EC dS/m','P₂O₅ equiv. mg/kg','K₂O equiv. mg/kg'] as $label)<th>{{ $label }}</th>@endforeach</tr>@forelse($farm->devices->concat($farm->archivedDevices ?? collect()) as $device)<tr><td>{{ $device->serial }}@if($device->is_archived ?? false)<small> ? Previous assignment</small>@endif<br><small>{{ $device->reading->recorded_at ?? 'Waiting for its first reading' }}</small></td>@foreach(['n','p','k','ph','moisture','temperature','ec'] as $key)<td>{{ $device->reading->$key ?? '—' }}</td>@endforeach
@foreach(['hydrogen_activity','ec_ds_m','p2o5_equivalent','k2o_equivalent'] as $derivedKey)<td>@if(isset($device->reading->derived[$derivedKey])){{ $derivedKey==='hydrogen_activity'?sprintf('%.3e',$device->reading->derived[$derivedKey]):number_format($device->reading->derived[$derivedKey],3) }}@else — @endif</td>@endforeach
</tr>@empty<tr><td colspan="12">No sensors here yet. Register one above to start seeing your soil readings.</td></tr>@endforelse</table></div>
@include('partials.field-notebook')
</section>@endforeach

@endif</div><footer>N/P/K: mg/kg · EC: µS/cm · Weather: <a href="https://open-meteo.com/">Open-Meteo</a> model estimates. Calendar: NISR.</footer></main><script src="{{ asset('navigation.js') }}" defer></script><script src="{{ asset('weather.js') }}" defer></script><script src="{{ asset('notebook.js') }}" defer></script></body></html>
