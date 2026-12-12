@props(['name'])

<svg {{ $attributes->merge(['class' => 'ui-icon', 'viewBox' => '0 0 24 24', 'aria-hidden' => 'true', 'focusable' => 'false']) }}>
    @switch($name)
        @case('dashboard')
            <rect x="3" y="3" width="7" height="7" rx="1"/>
            <rect x="14" y="3" width="7" height="5" rx="1"/>
            <rect x="14" y="12" width="7" height="9" rx="1"/>
            <rect x="3" y="14" width="7" height="7" rx="1"/>
            @break
        @case('announcement')
            <path d="M4 11v2h3l8 5V6l-8 5H4Z"/>
            <path d="m7 13 1.5 5H12l-2-4"/>
            <path d="M18 9a4 4 0 0 1 0 6"/>
            @break
        @case('message')
            <path d="M20 11.5a7.5 7.5 0 0 1-7.5 7.5H6l-3 2v-6.5a7.5 7.5 0 1 1 17-3Z"/>
            <path d="M8 11h8M8 14h5"/>
            @break
        @case('employee')
            <circle cx="12" cy="8" r="3.5"/>
            <path d="M5 20v-1a7 7 0 0 1 14 0v1H5Z"/>
            @break
        @case('building')
            <path d="M4 21V4h11v17M15 9h5v12M2 21h20"/>
            <path d="M7 8h2M11 8h1M7 12h2M11 12h1M7 16h2M11 16h1M18 13h1M18 17h1"/>
            @break
        @case('org-chart')
            <rect x="8" y="3" width="8" height="5" rx="1"/>
            <rect x="2" y="16" width="7" height="5" rx="1"/>
            <rect x="15" y="16" width="7" height="5" rx="1"/>
            <path d="M12 8v4M5.5 12h13M5.5 12v4M18.5 12v4"/>
            @break
        @case('calendar')
            <rect x="3" y="5" width="18" height="16" rx="2"/>
            <path d="M16 3v4M8 3v4M3 10h18M8 14h2M14 14h2M8 17h2"/>
            @break
        @case('document')
            <path d="M6 3h8l5 5v13H6z"/>
            <path d="M14 3v6h5M9 13h7M9 17h7"/>
            @break
        @case('book')
            <path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v17H6.5A2.5 2.5 0 0 0 4 22V5.5Z"/>
            <path d="M4 18a2.5 2.5 0 0 1 2.5-2.5H20M8 7h8M8 10h7"/>
            @break
        @case('support')
            <path d="M3 13v-1a9 9 0 0 1 18 0v1"/>
            <rect x="3" y="12" width="4" height="7" rx="2"/>
            <rect x="17" y="12" width="4" height="7" rx="2"/>
            <path d="M17 20a5 5 0 0 1-5 2h-1"/>
            @break
        @case('chart')
            <path d="M4 20V4M4 20h17"/>
            <rect x="7" y="12" width="3" height="5" rx="0.5"/>
            <rect x="13" y="8" width="3" height="9" rx="0.5"/>
            <rect x="19" y="5" width="2" height="12" rx="0.5"/>
            @break
        @case('star')
            <path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2-5.6-3-5.6 3 1.1-6.2L3 9.6l6.2-.9L12 3Z"/>
            @break
        @case('checklist')
            <rect x="5" y="4" width="14" height="17" rx="2"/>
            <path d="M9 4.5V3h6v1.5M8 11l1.5 1.5L12 10M13.5 11h3M8 16l1.5 1.5L12 15M13.5 16h3"/>
            @break
        @case('bell')
            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9Z"/>
            <path d="M10 21h4"/>
            @break
        @case('profile')
            <rect x="3" y="4" width="18" height="16" rx="2"/>
            <circle cx="9" cy="10" r="2.5"/>
            <path d="M5.5 16a3.5 3.5 0 0 1 7 0M15 9h3M15 13h3M15 17h3"/>
            @break
        @case('users')
            <circle cx="9" cy="8" r="3"/>
            <path d="M3 20v-1a6 6 0 0 1 12 0v1H3ZM16 5.2a3 3 0 0 1 0 5.6M18 14a5 5 0 0 1 3 4.6v1.4"/>
            @break
        @case('activity')
            <path d="M3 12h4l3-7 4 14 3-7h4"/>
            @break
        @case('arrow-right')
            <path d="M4 12h15M13 6l6 6-6 6"/>
            @break
        @case('check')
            <path d="m5 12 4 4L19 6"/>
            @break
        @case('clock')
            <circle cx="12" cy="12" r="9"/>
            <path d="M12 7v5l3 2"/>
            @break
        @case('plus')
            <path d="M12 5v14M5 12h14"/>
            @break
        @case('menu')
            <path d="M4 6h16M4 12h16M4 18h16"/>
            @break
        @case('search')
            <circle cx="10.8" cy="10.8" r="6.8"/>
            <path d="m16 16 5 5"/>
            @break
        @case('sun')
            <circle cx="12" cy="12" r="4"/>
            <path d="M12 2v2M12 20v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"/>
            @break
        @case('moon')
            <path d="M20.5 15.5A8.5 8.5 0 0 1 8.5 3.5 8.5 8.5 0 1 0 20.5 15.5Z"/>
            @break
        @case('eye')
            <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/>
            <circle cx="12" cy="12" r="3"/>
            @break
        @case('eye-off')
            <path d="m3 3 18 18"/>
            <path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"/>
            <path d="M9.9 5.1A10.7 10.7 0 0 1 12 5c5.5 0 9 7 9 7a13.2 13.2 0 0 1-4.1 4.7"/>
            <path d="M6.6 6.6C3.6 8.6 2 12 2 12s3.5 7 10 7a10.7 10.7 0 0 0 3.1-.5"/>
            @break
        @case('email')
            <rect x="3" y="5" width="18" height="14" rx="2"/>
            <path d="m4 7 8 6 8-6"/>
            @break
        @case('phone')
            <path d="M7 3h3l1.5 4-2 1.5a15 15 0 0 0 6 6l1.5-2 4 1.5v3A2 2 0 0 1 19 19C10.7 19 5 13.3 5 5a2 2 0 0 1 2-2Z"/>
            @break
        @case('download')
            <path d="M12 3v12M7 10l5 5 5-5M4 20h16"/>
            @break
        @case('trash')
            <path d="M4 7h16M10 11v6M14 11v6M5 7l1 14h12l1-14M9 7V4h6v3"/>
            @break
        @case('edit')
            <path d="m4 16.5-.8 4.3 4.3-.8L20 7.5 16.5 4 4 16.5Z"/>
            <path d="m14.5 6 3.5 3.5"/>
            @break
        @case('logout')
            <path d="M10 4H5v16h5M14 8l4 4-4 4M8 12h10"/>
            @break
        @case('audio')
            <path d="M4 10v4h4l5 4V6l-5 4H4Z"/>
            <path d="M16 9a5 5 0 0 1 0 6M18.5 6.5a9 9 0 0 1 0 11"/>
            @break
        @case('filter')
            <path d="M4 5h16l-6.5 7.5V19l-3 1v-7.5L4 5Z"/>
            @break
        @case('file')
            <path d="M6 3h8l5 5v13H6z"/>
            <path d="M14 3v6h5"/>
            @break
        @case('chat')
            <path d="M20 11.5a7.5 7.5 0 0 1-7.5 7.5H6l-3 2v-6.5a7.5 7.5 0 1 1 17-3Z"/>
            @break
        @case('upload')
            <path d="M12 16V4M7 9l5-5 5 5M4 20h16"/>
            @break
        @case('arrows-horizontal')
            <path d="M7 7 3 12l4 5M3 12h18M17 7l4 5-4 5"/>
            @break
        @case('user-remove')
            <circle cx="9" cy="8" r="3"/>
            <path d="M3 20v-1a6 6 0 0 1 12 0v1H3ZM17 10h5"/>
            @break
        @case('user-add')
            <circle cx="9" cy="8" r="3"/>
            <path d="M3 20v-1a6 6 0 0 1 12 0v1H3ZM19 8v6M16 11h6"/>
            @break
    @endswitch
</svg>
