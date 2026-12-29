<article class="field-dataset rounded-2xl border border-slate-200 bg-white p-5 shadow-sm" id="field-records-dataset">
 <div class="mb-4 flex flex-wrap items-center justify-between gap-3"><div><h2 class="text-xl font-semibold">Harvest &amp; fertilizer dataset</h2><p class="text-sm text-slate-500">Actual farm records, including farms without sensor readings.</p></div><div class="flex flex-wrap gap-3"><button type="button" id="field-records-reload">Refresh records</button><a id="field-records-export" href="{{ url('datasets/field-records/export') }}" data-base-url="{{ url('datasets/field-records/export') }}" class="text-sm font-semibold text-blue-600 underline">Download matching CSV</a></div></div>
 <form id="field-records-filters" class="field-records-filters" aria-label="Filter harvest and fertilizer records">
  <label>Farm<select name="farm_id"><option value="">All your farms</option>@foreach($farms as $farm)<option value="{{ $farm->id }}">{{ $farm->name }}</option>@endforeach</select></label>
  <label>Record type<select name="kind"><option value="">Harvest &amp; fertilizer</option><option value="harvest">Harvest</option><option value="nutrient">Fertilizer application</option></select></label>
  <label>From date<input type="date" name="from"></label><label>To date<input type="date" name="to"></label><button type="submit">Apply filters</button><button type="reset">Clear filters</button>
 </form>
 <div class="field-records-totals" aria-label="Totals for matching field records"><div><span>Matching records</span><strong id="field-records-count">-</strong></div><div><span>Logged harvest (kg)</span><strong id="field-records-harvest">-</strong></div><div><span>Logged fertilizer (kg)</span><strong id="field-records-fertilizer">-</strong></div></div>
 <p id="field-records-status" class="my-3 text-xs text-slate-500" role="status" aria-live="polite">Loading harvest and fertilizer records...</p>
 <table id="field-records-table" class="display nowrap" style="width:100%" data-url="{{ url('datasets/field-records/table') }}"><thead><tr>@foreach(['Date','Farm','Record type','Crop / product / fertilizer','Quantity kg','Current farm crop','UPI','District','Sector','Cell','Village','Farm latitude','Farm longitude','Farm altitude m','Registered area ha','Season'] as $heading)<th>{{ $heading }}</th>@endforeach</tr></thead><tbody></tbody></table>
 <p class="mt-3 text-xs leading-6 text-slate-500">Each row is one harvest or fertilizer event. Season follows the event date using the Rwanda A/B/C calendar; Season A uses its ending year. Search by a label such as A 2027. Totals count each event once and reflect your filters and table search. Latitude, longitude and altitude come from farm registration. CSV downloads include every matching record, across all pages.</p>
 @if($farms->isNotEmpty())
 <details class="field-records-add"><summary>Add a harvest or fertilizer record</summary><form method="post" action="{{ url('log') }}" class="field-records-add-form">@csrf
  <label>Farm<select name="farm_id" required>@foreach($farms as $farm)<option value="{{ $farm->id }}">{{ $farm->name }}</option>@endforeach</select></label>
  <label>Record type<select name="kind" required><option value="harvest">Harvest</option><option value="nutrient">Fertilizer application</option></select></label>
  <label>Crop, product or fertilizer name<input name="item" required maxlength="150" placeholder="For example: Beans or Urea"></label>
  <label>Quantity (kg)<input name="quantity_kg" type="number" required step="any" min="0.000001" max="100000000"></label>
  <label>Event date<input name="event_date" type="date" required value="{{ now('Africa/Kigali')->toDateString() }}"></label><button>Save farm record</button>
 </form></details>
 @else<p class="mt-4 text-sm"><a href="{{ url('dashboard/farms') }}" class="text-blue-700 underline">Register a farm</a> to add harvest and fertilizer records.</p>@endif
 <noscript><p>Enable JavaScript for filtering and the interactive records table, or download the CSV.</p></noscript>
</article>
<script src="{{ asset('field-dataset.js').'?v=1' }}" defer></script>
