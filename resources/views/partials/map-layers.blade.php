{{--
    Map types shared by every map on the site (route page, 3D terrain, live position).
    window.rsMaps:
      list                     the map types: id, label, url, sub, native (deepest zoom the tiles exist at), attribution
      get(id), saved()         the chosen type (remembered in localStorage), OSM when nothing is chosen
      attach(map, select?)     puts the chosen type on a Leaflet map and follows the <select data-map-type> boxes
      tiles(def)               the tile URLs without {s}, for MapLibre
      exportPng(opts)          draws the tiles and the trail on a canvas and downloads it as a PNG
    Tile providers are listed on the privacy page (resources/views/legal/privacy.blade.php).
--}}
@once
<script>
(function () {
    var KEY = 'rs_map_type';
    var osm = '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a>';
    var list = [
        { id: 'osm', label: @js(__('Standar')), url: 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', sub: 'abc', native: 19, attribution: osm },
        { id: 'topo', label: @js(__('Topografi (garis kontur)')), url: 'https://{s}.tile.opentopomap.org/{z}/{x}/{y}.png', sub: 'abc', native: 17,
          attribution: osm + ', SRTM | <a href="https://opentopomap.org" target="_blank" rel="noopener">OpenTopoMap</a> (CC-BY-SA)' },
        { id: 'satelit', label: @js(__('Satelit')), url: 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', sub: '', native: 18,
          attribution: 'Tiles &copy; Esri, Maxar, Earthstar Geographics' },
        { id: 'setapak', label: @js(__('Jalan setapak (CyclOSM)')), url: 'https://{s}.tile-cyclosm.openstreetmap.fr/cyclosm/{z}/{x}/{y}.png', sub: 'abc', native: 19,
          attribution: osm + ' | <a href="https://www.cyclosm.org" target="_blank" rel="noopener">CyclOSM</a>' },
    ];
    var get = function (id) { return list.filter(function (d) { return d.id === id; })[0] || list[0]; };
    var saved = function () { try { return get(localStorage.getItem(KEY)); } catch (e) { return list[0]; } };
    var selects = function () { return Array.prototype.slice.call(document.querySelectorAll('select[data-map-type]')); };
    var plain = function (html) { var d = document.createElement('div'); d.innerHTML = html; return d.textContent.replace(/\s+/g, ' ').trim(); };

    var choose = function (id) {
        var def = get(id);
        try { localStorage.setItem(KEY, def.id); } catch (e) {}
        selects().forEach(function (s) { s.value = def.id; });
        document.dispatchEvent(new CustomEvent('rs:map-type', { detail: def }));
    };

    document.addEventListener('DOMContentLoaded', function () {
        var now = saved();
        selects().forEach(function (s) {
            if (!s.options.length) list.forEach(function (d) { s.add(new Option(d.label, d.id)); });
            s.value = now.id;
            s.addEventListener('change', function () { choose(s.value); });
        });
    });

    window.rsMaps = {
        list: list, get: get, saved: saved, choose: choose,
        tiles: function (def) {
            return def.sub ? def.sub.split('').map(function (s) { return def.url.replace('{s}', s); }) : [def.url];
        },
        leaflet: function (def, maxZoom) {
            return L.tileLayer(def.url, { subdomains: def.sub || 'abc', maxNativeZoom: def.native, maxZoom: maxZoom || 19, attribution: def.attribution, crossOrigin: 'anonymous' });
        },
        attach: function (map, maxZoom) {
            var layer = window.rsMaps.leaflet(saved(), maxZoom).addTo(map);
            document.addEventListener('rs:map-type', function (e) {
                map.removeLayer(layer);
                layer = window.rsMaps.leaflet(e.detail, maxZoom).addTo(map);
                layer.bringToBack();
            });
        },
        /**
         * opts: coords [[lat, lng], ...], name (file name without extension), title, type? (map type id).
         * Resolves when the file is offered; rejects when a tile cannot be read.
         */
        exportPng: function (opts) {
            var def = get(opts.type || saved().id), coords = opts.coords, MAX = 1280, PAD = 48, FOOT = 34;
            var px = function (lat, lng, z) {
                var n = 256 * Math.pow(2, z), s = Math.sin(lat * Math.PI / 180);
                return [(lng + 180) / 360 * n, (0.5 - Math.log((1 + s) / (1 - s)) / (4 * Math.PI)) * n];
            };
            var box = function (z) {
                var b = [Infinity, Infinity, -Infinity, -Infinity];
                coords.forEach(function (c) { var p = px(c[0], c[1], z); b = [Math.min(b[0], p[0]), Math.min(b[1], p[1]), Math.max(b[2], p[0]), Math.max(b[3], p[1])]; });
                return b;
            };
            var z = Math.min(def.native, 16), b = box(z);
            while (z > 3 && (b[2] - b[0] + 2 * PAD > MAX || b[3] - b[1] + 2 * PAD > MAX)) { z--; b = box(z); }
            // At least 640 px wide and 480 px high, so a short trail still gets a readable map around it.
            var w = Math.max(640, Math.ceil(b[2] - b[0]) + 2 * PAD), h = Math.max(480, Math.ceil(b[3] - b[1]) + 2 * PAD);
            var x0 = Math.round((b[0] + b[2]) / 2 - w / 2), y0 = Math.round((b[1] + b[3]) / 2 - h / 2);
            var canvas = document.createElement('canvas');
            canvas.width = w; canvas.height = h + FOOT;
            var ctx = canvas.getContext('2d');
            ctx.fillStyle = '#e7efe9'; ctx.fillRect(0, 0, w, h);

            var urls = window.rsMaps.tiles(def), jobs = [], n = Math.pow(2, z);
            for (var tx = Math.floor(x0 / 256); tx * 256 < x0 + w; tx++) {
                for (var ty = Math.floor(y0 / 256); ty * 256 < y0 + h; ty++) {
                    if (ty < 0 || ty >= n) continue;
                    (function (tx, ty) {
                        jobs.push(new Promise(function (resolve, reject) {
                            var img = new Image();
                            img.crossOrigin = 'anonymous';
                            img.onload = function () { ctx.drawImage(img, tx * 256 - x0, ty * 256 - y0); resolve(); };
                            img.onerror = function () { reject(new Error('tile')); };
                            img.src = urls[(tx + ty) % urls.length].replace('{z}', z).replace('{x}', ((tx % n) + n) % n).replace('{y}', ty);
                        }));
                    })(tx, ty);
                }
            }

            return Promise.all(jobs).then(function () {
                var path = function () {
                    ctx.beginPath();
                    coords.forEach(function (c, i) { var p = px(c[0], c[1], z); ctx[i ? 'lineTo' : 'moveTo'](p[0] - x0, p[1] - y0); });
                    ctx.stroke();
                };
                ctx.save();
                ctx.beginPath(); ctx.rect(0, 0, w, h); ctx.clip();
                ctx.lineJoin = 'round'; ctx.lineCap = 'round';
                ctx.strokeStyle = '#ffffff'; ctx.lineWidth = 8; path();
                ctx.strokeStyle = '#047857'; ctx.lineWidth = 4.5; path();
                var dot = function (c, fill) {
                    var p = px(c[0], c[1], z);
                    ctx.beginPath(); ctx.arc(p[0] - x0, p[1] - y0, 8, 0, 2 * Math.PI);
                    ctx.fillStyle = fill; ctx.fill(); ctx.strokeStyle = '#ffffff'; ctx.lineWidth = 3; ctx.stroke();
                };
                dot(coords[0], '#053b30'); dot(coords[coords.length - 1], '#f59e0b');
                ctx.restore();

                ctx.fillStyle = '#053b30'; ctx.fillRect(0, h, w, FOOT);
                ctx.fillStyle = '#ffffff'; ctx.textBaseline = 'middle';
                ctx.font = '600 14px system-ui, sans-serif';
                var title = opts.title || '';
                ctx.fillText(title, 12, h + FOOT / 2, w * 0.5);
                ctx.font = '12px system-ui, sans-serif'; ctx.textAlign = 'right';
                ctx.fillText(plain(def.attribution).replace(/\(c\)|©/g, '©'), w - 12, h + FOOT / 2, w * 0.46);

                return new Promise(function (resolve, reject) {
                    canvas.toBlob(function (blob) {
                        if (!blob) { reject(new Error('blob')); return; }
                        var a = document.createElement('a');
                        a.href = URL.createObjectURL(blob);
                        a.download = (opts.name || 'peta') + '-' + def.id + '.png';
                        document.body.appendChild(a); a.click(); a.remove();
                        setTimeout(function () { URL.revokeObjectURL(a.href); }, 4000);
                        resolve();
                    }, 'image/png');
                });
            });
        },
    };
})();
</script>
@endonce
