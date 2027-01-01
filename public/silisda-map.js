'use strict';
addEventListener('DOMContentLoaded', () => {
  const box = document.getElementById('map'), status = document.getElementById('map-status'), form = document.getElementById('map-form');
  if (!box || !window.L) { if (status) status.textContent = 'Peta tidak dapat dimuat.'; return; }
  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => `&#${c.charCodeAt(0)};`);
  const map = L.map(box).setView([-3.35, 115.55], 9);
  const streets = L.tileLayer(box.dataset.tiles, { maxZoom: 19, attribution: esc(box.dataset.attr) }).addTo(map);
  let tileError = false;
  streets.on('tileerror', () => { if (!tileError) { tileError = true; note(); } });
  const bases = { Jalan: streets };
  if (box.dataset.sat) bases.Satelit = L.tileLayer(box.dataset.sat, { maxZoom: 19, attribution: esc(box.dataset.satAttr) });
  const cluster = L.markerClusterGroup({ maxClusterRadius: 45 }).addTo(map), heat = L.layerGroup(), bounds = L.layerGroup().addTo(map);
  L.control.layers(bases, { Titik: cluster, 'Peta panas laporan': heat, 'Batas desa': bounds }).addTo(map);
  L.control.scale({ imperial: false }).addTo(map);
  const colors = Object.fromEntries([...form.querySelectorAll('[data-color]')].map(c => [c.value, c.dataset.color]));
  let text = '', edge = ''; const note = () => { status.textContent = [text, edge, tileError ? 'Peta dasar tidak dapat dimuat; titik tetap ditampilkan.' : ''].filter(Boolean).join(' '); };

  const load = async () => {
    status.textContent = 'Memuat data…';
    try {
      const q = new URLSearchParams([...new FormData(form)].filter(([, v]) => v !== ''));
      if (!q.has('layers[]')) { cluster.clearLayers(); heat.clearLayers(); text = 'Pilih minimal satu lapisan.'; note(); return; }
      const r = await fetch(box.dataset.url + '?' + q, { headers: { Accept: 'application/json' } }); if (!r.ok) throw new Error(r.status);
      const d = await r.json(), count = {};
      cluster.clearLayers(); heat.clearLayers();
      cluster.addLayers(d.points.map(p => {
        count[p.layer] = (count[p.layer] ?? 0) + 1;
        const title = p.url ? `<a href="${esc(p.url)}">${esc(p.title)}</a>` : esc(p.title);
        return L.circleMarker([p.lat, p.lon], { radius: 8, weight: p.outside ? 3 : 2, color: p.outside ? '#d32f2f' : '#fff', fillColor: colors[p.layer], fillOpacity: p.verified ? 0.95 : 0.55 })
          .bindPopup(`<strong>${title}</strong><br>${esc(p.no)} · ${esc(p.village)}<br>${esc(p.date ?? '')} ${esc(p.status)}${p.outside ? '<br>Di luar batas desa' : ''}`);
      }));
      const hot = d.points.filter(p => p.date).map(p => [p.lat, p.lon, 0.6]);
      if (hot.length) heat.addLayer(L.heatLayer(hot, { radius: 24, blur: 18 }));
      document.querySelectorAll('[data-count]').forEach(s => { s.textContent = count[s.dataset.count] ?? 0; });
      document.getElementById('map-rows').replaceChildren(...d.points.slice(0, 300).map(p => { const tr = document.createElement('tr'); [p.no, p.title, p.layer, p.village, p.date ?? '—', p.status].forEach((v, i) => { const td = document.createElement('td'); if (i === 0 && p.url) { const a = document.createElement('a'); a.href = p.url; a.textContent = v; td.append(a); } else td.textContent = v; tr.append(td); }); return tr; }));
      text = d.points.length ? `${d.points.length} titik ditampilkan${d.truncated ? ' (dibatasi 5.000 laporan terbaru; persempit saringan)' : ''}.` : 'Tidak ada titik pada saringan ini.';
      if (d.points.length) map.fitBounds(cluster.getBounds().pad(0.1), { maxZoom: 15 });
    } catch { text = 'Data peta gagal dimuat. Muat ulang halaman atau coba lagi.'; }
    note();
  };
  form.addEventListener('submit', e => { e.preventDefault(); load(); });
  form.querySelectorAll('[name="layers[]"]').forEach(c => c.addEventListener('change', load));
  fetch(box.dataset.bounds, { headers: { Accept: 'application/json' } }).then(r => r.json()).then(g => {
    const max = Math.max(1, ...g.features.map(f => f.properties.members));
    if (g.features.length) L.geoJSON(g, { style: f => ({ color: '#1b3b66', weight: 1, fillColor: '#157f5b', fillOpacity: 0.05 + 0.4 * f.properties.members / max }), onEachFeature: (f, l) => l.bindPopup(`<strong>${esc(f.properties.name)}</strong><br>${esc(f.properties.district)}<br>${f.properties.members} anggota aktif`) }).addTo(bounds);
    edge = g.features.length ? `Batas tersedia untuk ${g.features.length} dari ${g.total} desa/kelurahan.` : 'Batas desa resmi belum diimpor.'; note();
  }).catch(() => {});
  load();
});
