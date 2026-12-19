@props(['name'=>'fuel'])
<svg {{ $attributes->merge(['class'=>'icon']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
@switch($name)
@case('dashboard')<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>@break
@case('in')<path d="M12 3v12m-5-5 5 5 5-5M4 16v5h16v-5"/>@break
@case('out')<path d="M12 15V3m-5 5 5-5 5 5M4 16v5h16v-5"/>@break
@case('stock')<path d="m3 8 9-5 9 5v13H3zM7 21v-9h10v9M7 16h10"/>@break
@case('pin')<path d="M20 10c0 6-8 11-8 11S4 16 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2"/>@break
@case('car')<path d="m3 13 2-7h14l2 7v6H3zM3 13h18M7 19v2m10-2v2M7 16h1m8 0h1"/>@break
@case('generator')<path d="m13 2-9 12h7l-1 8 10-12h-7z"/>@break
@case('donor')<path d="M3 21V7l9-4 9 4v14M1 21h22M8 10v2m8-2v2m-8 4v2m8-2v2"/>@break
@case('report')<path d="M5 3h10l4 4v14H5zM14 3v5h5M9 17v-3m3 3v-6m3 6v-4"/>@break
@case('edit')<path d="m14 5 5 5M4 20l5-1L21 7l-5-5L4 14z"/>@break
@case('users')<circle cx="9" cy="8" r="3"/><path d="M2 20v-3a7 7 0 0 1 14 0v3M17 5a3 3 0 0 1 0 6m1 3c3 0 4 3 4 6"/>@break
@case('audit')<path d="m12 3 8 3v6c0 5-4 8-8 10-4-2-8-5-8-10V6zM8 12l3 3 5-6"/>@break
@case('settings')<circle cx="12" cy="12" r="3"/><path d="M12 2v3m0 14v3M2 12h3m14 0h3M5 5l2 2m10 10 2 2M5 19l2-2M17 7l2-2"/><circle cx="12" cy="12" r="7"/>@break
@case('logout')<path d="M10 3H4v18h6m4-14 5 5-5 5m-5-5h10"/>@break
@case('alert')<path d="M12 3 2 21h20zM12 9v5m0 3h.01"/>@break
@default<path d="M3 22h12M4 22V4h10v18M4 10h10m0 4h2a2 2 0 0 1 2 2v2a2 2 0 0 0 4 0v-7l-4-4"/>
@endswitch
</svg>
