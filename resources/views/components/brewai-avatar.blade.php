@props(['size' => 28, 'animated' => true])
@php($uid = 'brewai_' . substr(md5(uniqid('', true)), 0, 8))

<svg
    width="{{ $size }}"
    height="{{ $size }}"
    viewBox="0 0 64 64"
    fill="none"
    xmlns="http://www.w3.org/2000/svg"
    class="brewai-svg {{ $animated ? 'brewai-animated' : '' }}"
    aria-hidden="true"
>
    <defs>
        <linearGradient id="{{ $uid }}_blue" x1="12" y1="6" x2="52" y2="54" gradientUnits="userSpaceOnUse">
            <stop offset="0%" stop-color="#3b82f6"/>
            <stop offset="52%" stop-color="#1a56db"/>
            <stop offset="100%" stop-color="#0d1b3e"/>
        </linearGradient>
        <linearGradient id="{{ $uid }}_steam" x1="28" y1="6" x2="39" y2="21" gradientUnits="userSpaceOnUse">
            <stop offset="0%" stop-color="#60a5fa"/>
            <stop offset="100%" stop-color="#1a56db"/>
        </linearGradient>
    </defs>

    <!-- Flowing Steam Wisps -->
    <g class="brewai-steam-group">
        <path
            class="brewai-steam brewai-steam-1"
            d="M30.2 21.2C27.4 16.5 33.4 12.6 30.2 6.8C34.4 10.6 32.1 15.8 32.3 21.2Z"
            fill="url(#{{ $uid }}_steam)"
        />
        <path
            class="brewai-steam brewai-steam-2"
            d="M34.2 20.6C34.6 16.6 38.2 13.8 36.6 9.4C39.6 12.8 37.1 16.8 35.8 20.6Z"
            fill="url(#{{ $uid }}_steam)"
            opacity="0.9"
        />
    </g>

    <!-- Swirl Crema Top -->
    <g class="brewai-swirl">
        <!-- Outer Rim & Cup Top Sweep -->
        <path
            d="M15.6 26.8C15.6 23.1 22.6 21.2 30.4 21.2C38.8 21.2 44.8 23.6 44.8 27.2C44.8 30.4 38.8 32.6 30.4 32.6C23.1 32.6 17.8 30.9 16.6 28.4C19.5 30.2 24.6 31.1 30.3 31.1C37.1 31.1 42.1 29.5 42.1 27.1C42.1 24.7 36.8 22.9 30.4 22.9C24.2 22.9 19.6 24.5 18.8 26.6C18.2 28.2 21.8 29.8 27.2 30.1C21.4 30.3 15.6 29.1 15.6 26.8Z"
            fill="url(#{{ $uid }}_blue)"
        />
        <!-- Inner Spiral Swirl -->
        <path
            d="M21.8 26.9C21.8 25.1 25.6 24.1 30.2 24.1C35.1 24.1 38.5 25.3 38.5 27C38.5 28.5 35.2 29.6 30.6 29.6C26.5 29.6 23.9 28.7 23.9 27.4C23.9 26.4 26.4 25.6 29.8 25.6C32.9 25.6 34.7 26.3 34.7 27.1C34.7 27.9 32.5 28.4 29.7 28.4C27.5 28.4 26.1 27.9 26.1 27.3C26.1 26.8 27.6 26.4 29.7 26.4C31.3 26.4 32.3 26.7 32.3 27.1C32.3 27.4 31.4 27.7 30.1 27.7"
            fill="url(#{{ $uid }}_blue)"
        />
    </g>

    <!-- Cup Body & Tapered Right Bowl -->
    <path
        d="M44.5 27.4C44.3 37.8 39.2 46.8 29.8 47.6C24.2 48.1 19.8 45.5 17.5 41.6C20.5 44.8 24.6 46.1 28.8 45.7C35.8 45.0 39.8 37.4 40.3 29.6L44.5 27.4Z"
        fill="url(#{{ $uid }}_blue)"
    />
    <path
        d="M16.2 28.2C16.8 34.5 19.3 40.2 23.1 43.7C19.8 40.1 17.8 34.6 17.4 29.2L16.2 28.2Z"
        fill="url(#{{ $uid }}_blue)"
        opacity="0.85"
    />

    <!-- Right Cup Handle -->
    <path
        d="M42.8 28.4C49.5 26.7 52.8 31.3 50.6 36.8C48.9 41.1 44.2 42.3 40.7 40.4L41.6 37.8C44.1 39.0 46.7 38.1 47.7 35.6C48.8 32.8 47.0 30.4 42.7 31.4L42.8 28.4Z"
        fill="url(#{{ $uid }}_blue)"
    />

    <!-- Curved Saucer -->
    <path
        d="M14.4 44.2C10.9 46.3 11.4 50.4 21.4 52.5C33.8 55.1 48.6 52.1 48.6 46.9C48.6 44.5 45.6 43.1 42.4 42.7C45.3 44.0 46.2 45.8 45.0 47.5C41.5 51.8 23.4 52.6 15.6 48.1C13.6 46.9 13.5 45.4 14.4 44.2Z"
        fill="url(#{{ $uid }}_blue)"
    />
</svg>
