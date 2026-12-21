<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Live Fleet Map | Villa Shipping TV</title>
    <link rel="icon" href="{{ asset('logo.jpg') }}">
    @vite(['resources/css/app.css'])
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    <link rel="stylesheet" href="{{ asset('css/shipping-tv.css') }}?v=20261221">
</head>
<body>
<main id="live-fleet-map-section" class="tv-screen" data-tv-display>
    <header class="tv-toolbar">
        <div class="tv-brand"><img src="{{ asset('images/companies/villa-shipping-lines.webp') }}" alt="Villa Shipping Lines"><div><p>VILLA SHIPPING LINES</p><h1>Live Voyage Map</h1></div></div>
        <div class="tv-clock"><strong id="dashboard-live-time">--:--:--</strong><span id="dashboard-live-date">Philippine time</span><small id="dashboard-live-sync" role="status">Connecting to fleet updates...</small></div>
        <nav class="tv-controls" aria-label="Map controls">
            <div class="vsli-map-filter" role="group" aria-label="Voyage history"><button type="button" class="is-active" data-dashboard-map-filter="active" aria-pressed="true">Active</button><button type="button" data-dashboard-map-filter="previous" aria-pressed="false">Previous</button></div>
            <button type="button" id="dashboard-map-details-toggle" aria-expanded="true"><span>Hide details</span></button>
            <button type="button" id="dashboard-map-fullscreen"><span>Full screen</span></button>
            <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">Sign out</button></form>
        </nav>
    </header>
    <div class="tv-map-wrapper">
        <div class="vsli-dashboard-map-layout" id="dashboard-map-layout">
            <div id="executive-fleet-map" aria-label="Live vessel locations"><p class="tv-map-loading">Loading live vessel map...</p></div>
            <aside class="vsli-map-details" aria-label="Voyage information"><div class="tv-panel-heading"><strong id="dashboard-map-details-title">Active Voyages</strong><span id="dashboard-map-count">0 tracks</span></div><div id="dashboard-map-details-list"></div></aside>
        </div>
        <div class="tv-empty d-none" id="dashboard-map-empty"><span></span></div>
    </div>
</main>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script src="{{ asset('js/voyage-route-matcher.js') }}?v=20261014-completion-route"></script>
<script src="{{ asset('js/vsli-live-map.js') }}?v=20261221-tv"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (!window.L || !window.initializeVsliLiveMap) {
        document.getElementById('dashboard-live-sync').textContent = 'Map unavailable. Retrying in 30 seconds...';
        window.setTimeout(function () { window.location.reload(); }, 30000);
        return;
    }
    window.initializeVsliLiveMap({
        tracks: {{ Illuminate\Support\Js::from($tracks) }},
        liveFleetUrl: {{ Illuminate\Support\Js::from(route('shipping.tv.feed')) }},
        weatherUrl: {{ Illuminate\Support\Js::from(route('shipping.tv.weather')) }},
        onSessionExpired: function () { window.location.replace({{ Illuminate\Support\Js::from(route('login')) }}); }
    });
    // Supported browsers may keep the screen awake; TV power settings still apply.
    var wakeLock;
    function keepAwake() {
        if (!document.hidden && navigator.wakeLock) {
            navigator.wakeLock.request('screen').then(function (lock) { wakeLock = lock; }).catch(function () {});
        }
    }
    keepAwake();
    document.addEventListener('visibilitychange', keepAwake);
});
</script>
</body>
</html>
