@php
$fixMapTileUrls = array_values(array_filter(array_map('trim', [
    config('web.map_tile_url'),
    'https://a.basemaps.cartocdn.com/light_all/{z}/{x}/{y}.png',
    'https://{s}.tile.openstreetmap.fr/hot/{z}/{x}/{y}.png',
])));
@endphp
<link rel="stylesheet" href="{{ asset('js/leaflet/leaflet.css') }}">
<style>
.fix-map-container { background-color: #e7f0e3; background-image: linear-gradient(rgba(40,125,27,.08) 1px, transparent 1px), linear-gradient(90deg, rgba(40,125,27,.08) 1px, transparent 1px); background-size: 32px 32px; }
.fix-map-status { position: absolute; left: 12px; bottom: 12px; z-index: 500; max-width: calc(100% - 24px); border-radius: 12px; background: rgba(255,255,255,.94); color: #334155; padding: 6px 12px; font-size: 12px; box-shadow: 0 4px 16px rgba(15,23,42,.12); }
</style>
<script src="{{ asset('js/leaflet/leaflet.js') }}"></script>
<script>
(function(){
  var tileUrls = @json($fixMapTileUrls);
  var tileAttr = @json(config('web.map_tile_attribution'));

  window.FixMap = {
    tileUrls: tileUrls,
    whenReady: function(cb, onError){
      if (window.L) { cb(window.L); return; }
      var tries = 0, done = false;
      function finish(){ if(done) return; done = true; window.removeEventListener('fixcycle:leaflet-ready', ready); clearInterval(timer); }
      function ready(){
        if (window.L) { finish(); cb(window.L); }
        else if (++tries > 80) { finish(); if (onError) onError(new Error('Leaflet failed to load.')); }
      }
      window.addEventListener('fixcycle:leaflet-ready', ready);
      var timer = setInterval(ready, 100);
    },
    create: function(id, options){
      options = options || {};
      var el = document.getElementById(id);
      if (!el || !window.L) return null;
      if (el._fixMap) return el._fixMap;
      el.classList.add('fix-map-container');
      var map = window.L.map(id, {
        center: options.center || [-15.4167, 28.2833],
        zoom: options.zoom || 12,
        minZoom: options.minZoom || 10,
        maxZoom: options.maxZoom || 19,
        maxBounds: options.maxBounds || null,
        maxBoundsViscosity: options.maxBounds ? 1.0 : 0,
        scrollWheelZoom: options.scrollWheelZoom !== false,
        zoomControl: options.zoomControl !== false
      });
      var index = 0, errors = 0;
      var layer = null;
      function addTiles(){
        if (layer) map.removeLayer(layer);
        errors = 0;
        layer = window.L.tileLayer(tileUrls[index] || tileUrls[0], {
          maxZoom: 19,
          attribution: options.attribution || tileAttr
        }).addTo(map);
        layer.on('tileerror', function(){
          errors++;
          if (errors >= 3 && index + 1 < tileUrls.length) { index++; addTiles(); }
        });
      }
      addTiles();
      el._fixMap = map;
      setTimeout(function(){ try { map.invalidateSize(); } catch(e){} }, 120);
      return map;
    }
  };
})();
</script>
