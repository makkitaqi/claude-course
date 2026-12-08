{{-- شعار المنصة: ثلاث درجات صاعدة ترمز إلى المستويات، على مربع برتقالي متدرّج --}}
@php($gid = 'lm'.substr(md5((string) $attributes), 0, 6))
<svg {{ $attributes->merge(['class' => 'size-9 shrink-0']) }} viewBox="0 0 32 32" aria-hidden="true" focusable="false">
    <defs>
        <linearGradient id="{{ $gid }}" x1="0" y1="0" x2="32" y2="32" gradientUnits="userSpaceOnUse">
            <stop offset="0" stop-color="#f07a3e"/>
            <stop offset="1" stop-color="#b8461a"/>
        </linearGradient>
    </defs>
    <rect width="32" height="32" rx="9" fill="url(#{{ $gid }})"/>
    <rect x="7" y="8" width="5" height="17" rx="2" fill="#fff"/>
    <rect x="13.5" y="13" width="5" height="12" rx="2" fill="#fff" fill-opacity=".82"/>
    <rect x="20" y="18" width="5" height="7" rx="2" fill="#fff" fill-opacity=".62"/>
</svg>
