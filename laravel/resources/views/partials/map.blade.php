<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<div class="map-canvas-shell">
<div id="farm-map" aria-label="Map of your registered farms" tabindex="0"></div>
<div class="map-floating-toolbar"><div><h1>Farm map</h1><span>{{ $farms->count() }} registered farms</span></div><button type="button" id="show-all-farms">Show all farms</button></div>
<details class="map-farm-drawer"><summary>Browse your farms <span>{{ $farms->count() }}</span></summary><div id="map-farm-list">
@forelse($farms as $farm)
<article class="map-farm rounded-2xl border border-slate-200 bg-white p-5" data-id="{{ $farm->id }}" data-lat="{{ $farm->latitude }}" data-lon="{{ $farm->longitude }}" data-name="{{ $farm->name }}" data-crop="{{ $farm->crop_code }}" data-area="{{ $farm->size_ha }}" data-upi="{{ $farm->upi }}" data-parcel-area="{{ $farm->parcel_area_m2 }}" data-boundary="{{ $farm->parcel_boundary }}"><h2 class="text-lg font-semibold">{{ $farm->name }}</h2><p class="text-sm text-slate-500">{{ $farm->crop_code }} · {{ $farm->size_ha }} ha</p><p class="mt-2 text-xs text-slate-500">Latitude {{ $farm->latitude }} · Longitude {{ $farm->longitude }}</p><p class="mt-2 text-xs text-slate-500">UPI: {{ $farm->upi ?? 'Not linked' }} · Parcel: {{ $farm->parcel_area_m2 ? number_format($farm->parcel_area_m2,2).' m² ('.number_format($farm->parcel_area_m2/10000,4).' ha)' : 'Area not entered' }}</p><p class="text-xs text-slate-500">{{ $farm->district }} {{ $farm->sector }} {{ $farm->cell }} {{ $farm->village }} · Source: {{ $farm->parcel_source ?? 'User-entered farm pin' }}</p><div class="mt-3 flex flex-wrap items-center gap-4"><button type="button" class="focus-farm">Find on map</button><a href="{{ url('dashboard/weather') }}" class="text-sm text-blue-700 underline">Check weather</a></div></article>
@empty<article class="rounded-2xl border border-slate-200 bg-white p-6"><h2 class="font-semibold">Your map is ready for its first farm</h2><p class="text-sm text-slate-500">Add a farm and its coordinates to place your first pin.</p><a href="{{ url('dashboard/farms') }}" class="text-blue-700 underline">Add a farm</a></article>@endforelse
</div></details>
<div class="map-status-panel"><p id="map-status" role="status" aria-live="polite">Loading your farm map...</p><small>Pins: registered locations · Blue outlines: user-imported boundaries, not registry-verified.</small></div>
</div>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" defer></script>
<script src="{{ asset('farm-map.js') }}" defer></script>
