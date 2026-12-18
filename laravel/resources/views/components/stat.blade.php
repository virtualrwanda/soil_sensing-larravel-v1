@props(['label','value','note','icon'=>'grid','href'=>null])
<article class="stat-widget compact-metric relative rounded-xl border border-slate-200 bg-white shadow-sm">
<div class="metric-heading"><span class="metric-icon"><x-icon :name="$icon" /></span><p class="metric-label">{{ $label }}</p>@if($href)<a href="{{ $href }}" class="metric-link" aria-label="View details for {{ $label }}" title="View details for {{ $label }}">&nearr;</a>@endif</div>
<p class="metric-value">{{ $value }}</p><p class="metric-note">{{ $note }}</p>
</article>
