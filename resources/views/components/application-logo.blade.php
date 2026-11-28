<svg viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg" {{ $attributes }}>
    <defs>
        <linearGradient id="calBg" x1="0%" y1="0%" x2="100%" y2="100%">
            <stop offset="0%" stop-color="#3B82F6" />
            <stop offset="100%" stop-color="#1D4ED8" />
        </linearGradient>
        <linearGradient id="badgeGrad" x1="0%" y1="0%" x2="100%" y2="100%">
            <stop offset="0%" stop-color="#2563EB" />
            <stop offset="100%" stop-color="#1E40AF" />
        </linearGradient>
    </defs>

    <!-- Calendar Base Card -->
    <rect x="6" y="10" width="52" height="48" rx="12" fill="#FFFFFF" stroke="#E2E8F0" stroke-width="2"/>
    
    <!-- Calendar Top Bar -->
    <path d="M6 22C6 15.3726 11.3726 10 18 10H46C52.6274 10 58 15.3726 58 22V24H6V22Z" fill="url(#calBg)"/>
    
    <!-- Calendar Binders -->
    <rect x="18" y="6" width="4" height="8" rx="2" fill="#1E40AF"/>
    <rect x="42" y="6" width="4" height="8" rx="2" fill="#1E40AF"/>

    <!-- Calendar Days / Grid Dots -->
    <circle cx="18" cy="32" r="2.5" fill="#93C5FD"/>
    <circle cx="28" cy="32" r="2.5" fill="#93C5FD"/>
    <circle cx="38" cy="32" r="2.5" fill="#93C5FD"/>
    <circle cx="18" cy="42" r="2.5" fill="#93C5FD"/>
    <circle cx="28" cy="42" r="2.5" fill="#2563EB"/>

    <!-- Clock / Attendance Badge -->
    <circle cx="44" cy="44" r="14" fill="url(#badgeGrad)" stroke="#FFFFFF" stroke-width="2.5"/>
    
    <!-- Clock Hands -->
    <path d="M44 36V44L49 46.5" stroke="#FFFFFF" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
    
    <!-- Clock Center Pivot -->
    <circle cx="44" cy="44" r="1.5" fill="#FFFFFF"/>
</svg>
