@props(['name'=>'grid'])
<svg {{ $attributes->merge(['class'=>'h-5 w-5']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
@switch($name)
@case('farm')<path d="m3 10 9-7 9 7v10H3Z"/><path d="M9 20v-7h6v7M3 10h18"/>@break
@case('crop')<path d="M12 21V9m0 6C3 16 3 9 3 6c7 0 9 3 9 9Zm0-4c0-7 4-9 9-9 0 6-2 10-9 9Z"/>@break
@case('harvest')<path d="m3 8 3 12h12l3-12H3Zm4 0 5-6 5 6M9 12v4m6-4v4"/>@break
@case('fertilizer')<path d="M8 3h8l-1 4 5 5v8H4v-8l5-5-1-4Zm-4 11h16M10 17h4"/>@break
@case('sensor')<path d="M8 8a6 6 0 0 1 8 0M5 5a10 10 0 0 1 14 0M12 12v9"/><circle cx="12" cy="12" r="2"/>@break
@case('spark')<path d="m12 3 2.5 6.5L21 12l-6.5 2.5L12 21l-2.5-6.5L3 12l6.5-2.5L12 3Z"/>@break
@default<rect x="3" y="3" width="7" height="7" rx="2"/><rect x="14" y="3" width="7" height="7" rx="2"/><rect x="3" y="14" width="7" height="7" rx="2"/><rect x="14" y="14" width="7" height="7" rx="2"/>
@endswitch
</svg>
