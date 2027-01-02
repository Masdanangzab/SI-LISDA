'use strict';
(() => {
  const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const root = document.documentElement;
  const el = (tag, text, cls) => { const e = document.createElement(tag); if (text !== undefined) e.textContent = text; if (cls) e.className = cls; return e; };

  document.addEventListener('click', e => {
    const t = e.target.closest('[data-menu],[data-menu-close],[data-theme-toggle],[data-print],[data-fullscreen],[data-check-all]');
    if (!t) return;
    if (t.matches('[data-menu],[data-menu-close]')) { const open = document.body.classList.toggle('menu-open', t.matches('[data-menu]') ? undefined : false); $('[data-menu]').setAttribute('aria-expanded', open); if (open) $('.side a').focus(); }
    if (t.matches('[data-theme-toggle]')) { const dark = root.dataset.theme === 'dark'; root.dataset.theme = dark ? 'light' : 'dark'; try { localStorage.setItem('silisda-theme', root.dataset.theme); } catch {} }
    if (t.matches('[data-print]')) window.print();
    if (t.matches('[data-fullscreen]')) document.fullscreenElement ? document.exitFullscreen() : $(t.dataset.fullscreen).requestFullscreen?.();
    if (t.matches('[data-check-all]')) $$(t.dataset.checkAll).forEach(c => { c.checked = t.checked; });
  });
  document.addEventListener('keydown', e => { if (e.key === 'Escape') document.body.classList.remove('menu-open'); });

  // Konfirmasi dan keadaan memuat pada setiap formulir.
  const ask = text => new Promise(ok => { const d = $('#confirm'); $('p', d).textContent = text; d.returnValue = 'no'; d.showModal(); d.addEventListener('close', () => ok(d.returnValue === 'yes'), { once: true }); });
  document.addEventListener('submit', async e => {
    const f = e.target; if (f.method === 'dialog' || e.defaultPrevented) return;
    const b = e.submitter, text = b?.dataset.confirm ?? f.dataset.confirm;
    if (text && !f.dataset.ok) { e.preventDefault(); if (await ask(text)) { f.dataset.ok = '1'; f.requestSubmit(b); delete f.dataset.ok; } return; }
    if (f.method === 'post' && !f.matches('[data-download]')) setTimeout(() => $$('button', f).forEach(x => { x.disabled = true; x.setAttribute('aria-busy', 'true'); }));
  });
  addEventListener('pageshow', () => $$('button[aria-busy]').forEach(b => { b.disabled = false; b.removeAttribute('aria-busy'); }));

  // Ponsel: baris tabel tampil sebagai kartu berlabel, saringan dilipat.
  $$('main table').forEach(t => {
    const h = t.rows[0], body = t.tBodies[0]; if (!h || !body || $('td,[colspan],[rowspan],input', h)) return;
    const names = [...h.cells].map(x => x.textContent.trim()); if (names.length < 3) return;
    const label = () => [...body.rows].forEach(r => [...r.cells].forEach((c, n) => { if (c.tagName === 'TD' && c.colSpan === 1 && names[n]) c.dataset.label = names[n]; }));
    if ([...(body.rows[1] ?? body.rows[0])?.cells ?? []].filter(c => c.matches('.num')).length > 4) return;
    label(); new MutationObserver(label).observe(body, { childList: true }); h.classList.add('heads'); t.classList.add('stack');
  });
  if (matchMedia('(max-width:860px)').matches) $$('main form.filters').forEach(f => {
    if (f.method !== 'get' || f.querySelectorAll('input:not([type=hidden]),select').length < 3) return;
    const d = el('details', undefined, 'folded'), s = el('summary', $('select[name=tahun]', f) ? 'Pilih bulan, tahun, dan lainnya' : 'Saring data'); f.before(d); d.append(s, f);
  });
  // Pilihan bulan dan tahun mengisi rentang tanggal; mengubah tanggal sendiri mengosongkan pilihan itu.
  $$('select[name=tahun]').forEach(y => {
    const m = $('select[name=bulan]', y.form), a = $('input[name=from]', y.form), b = $('input[name=to]', y.form); if (!m || !a || !b) return;
    const pad = n => String(n).padStart(2, '0');
    const fill = () => {
      if (m.value && !y.value) y.value = new Date().getFullYear();
      if (!y.value) { a.value = b.value = ''; return; }
      const from = m.value || 1, to = m.value || 12; a.value = `${y.value}-${pad(from)}-01`; b.value = `${y.value}-${pad(to)}-${pad(new Date(y.value, to, 0).getDate())}`;
    };
    y.addEventListener('change', () => { if (!y.value) m.value = ''; fill(); }); m.addEventListener('change', fill);
    [a, b].forEach(i => i.addEventListener('change', () => { y.value = m.value = ''; }));
  });
  const per = $('select[name=period]'); if (per && $('[data-periode]')) per.addEventListener('change', () => {
    const daily = ['harian', 'mingguan'].includes(per.value); $$('[data-periode]').forEach(d => { d.hidden = d.dataset.periode === 'tanggal' ? !daily : daily || (d.dataset.periode === 'bulan' && per.value === 'tahunan'); });
  });

  // Pencarian menu menampilkan semua halaman yang boleh dibuka akun ini.
  const find = $('[data-menu-find]'); if (find) {
    const all = $('[data-menu-all]'), links = $$('a', all);
    const run = () => {
      const words = find.value.toLowerCase().split(/\s+/).filter(Boolean); all.hidden = !words.length; $('[data-menu-main]').hidden = !!words.length;
      const hits = links.filter(a => { a.hidden = !words.every(w => a.dataset.words.includes(w)); return !a.hidden; }); $('[data-menu-none]').hidden = hits.length > 0;
    };
    find.addEventListener('input', run); run();
    find.addEventListener('keydown', e => { if (e.key === 'Enter') { const a = links.find(x => !x.hidden); if (a && find.value.trim()) location.href = a.href; } if (e.key === 'Escape') { find.value = ''; run(); } });
  }
  const tabOn = $('.subtabs a[aria-current]'); if (tabOn) tabOn.parentElement.scrollLeft = tabOn.offsetLeft - 60;

  // Menu aktif langsung terlihat pada bilah samping.
  const side = $('.side'), on = $('.side a.active'); if (side && on && on.offsetTop > side.clientHeight - 60) side.scrollTop = on.offsetTop - side.clientHeight / 2;

  // Lokasi perangkat hanya atas tindakan pengguna.
  $$('[data-gps]').forEach(b => b.addEventListener('click', () => {
    const box = b.closest('[data-coords]') ?? b.form, out = $('[data-gps-status]', box);
    if (!isSecureContext || !navigator.geolocation) { out.textContent = 'Lokasi memerlukan HTTPS dan dukungan perangkat. Isi koordinat secara manual.'; return; }
    b.disabled = true; out.textContent = 'Meminta izin lokasi…';
    navigator.geolocation.getCurrentPosition(p => {
      $('[name=lat]', box).value = p.coords.latitude.toFixed(6); $('[name=lon]', box).value = p.coords.longitude.toFixed(6);
      out.textContent = `Lokasi terisi, perkiraan akurasi ${Math.round(p.coords.accuracy)} m.`; b.disabled = false;
    }, () => { out.textContent = 'Lokasi tidak tersedia atau izin ditolak. Isi koordinat secara manual.'; b.disabled = false; }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 });
  }));

  // Pilihan yang bergantung pada wilayah (anggota, pos, Posyandu).
  $$('[data-village-filter]').forEach(src => {
    const apply = () => $$('[data-village]', src.form).forEach(o => { const hide = src.value !== '' && o.dataset.village !== src.value; o.hidden = o.disabled = hide; if (hide) { o.selected = false; } $$('input', o).forEach(i => { i.disabled = hide; }); if (o.matches('details')) o.open = !hide && src.value !== ''; });
    src.addEventListener('change', apply); apply();
  });

  // Keterangan grafik untuk penunjuk dan papan ketik.
  $$('.chart').forEach(c => {
    const tip = el('div', '', 'tip'); tip.hidden = true; c.append(tip);
    const show = g => { const a = g.getBoundingClientRect(), b = c.getBoundingClientRect(); tip.textContent = g.dataset.tip; tip.hidden = false; tip.style.left = Math.min(Math.max(a.left - b.left + a.width / 2, 70), b.width - 70) + 'px'; tip.style.top = a.top - b.top + 24 + 'px'; };
    $$('.col', c).forEach(g => { g.addEventListener('pointerenter', () => show(g)); g.addEventListener('focus', () => show(g)); g.addEventListener('pointerleave', () => { tip.hidden = true; }); g.addEventListener('blur', () => { tip.hidden = true; }); });
  });

  // Ruang kendali: data disegarkan berkala, selalu sebagai teks.
  const wall = $('[data-feed]');
  if (wall) {
    const row = cells => { const tr = el('tr'); cells.forEach(c => { const td = el('td'); td.append(c); tr.append(td); }); return tr; };
    const link = r => { const a = el('a', r.report_no); a.href = wall.dataset.report.replace('/0', '/' + r.id); return a; };
    const tag = (text, cls) => el('span', text, 'tag ' + cls);
    const fill = (body, rows, none) => body.replaceChildren(...(rows.length ? rows : [(() => { const tr = el('tr'), td = el('td', none); td.colSpan = 5; tr.append(td); return tr; })()]));
    const load = async () => {
      try {
        const r = await fetch(wall.dataset.feed, { headers: { Accept: 'application/json' } }); if (!r.ok) throw new Error(r.status);
        const d = await r.json();
        $('[data-metrics]', wall).replaceChildren(...Object.entries(d.metrics).map(([k, v]) => { const c = el('div', undefined, 'card'); c.append(el('small', k), el('div', v.toLocaleString('id-ID'), 'metric')); return c; }));
        fill($('[data-cases]', wall), d.cases.map(x => row([link(x), x.title, x.village, tag(x.priority ?? '—', x.priority === 'kritis' || x.priority === 'tinggi' ? 'bad' : 'wait'), tag(d.labels.handling[x.handling_status] ?? '—', x.handling_status === 'dikoordinasikan' ? 'warn' : 'wait')])), 'Tidak ada kasus terbuka.');
        fill($('[data-recent]', wall), d.recent.map(x => row([link(x), x.title, x.village, tag(d.labels.verify[x.verify_status], { terverifikasi: 'good', ditolak: 'bad', perbaikan: 'warn' }[x.verify_status] ?? 'wait')])), 'Belum ada laporan.');
        $('[data-at]', wall).textContent = 'Diperbarui ' + d.at + ' WITA';
      } catch { $('[data-at]', wall).textContent = 'Gagal memperbarui data. Mencoba lagi otomatis.'; }
    };
    load(); setInterval(() => { if (!document.hidden) load(); }, 30000);
  }

  // Antrean laporan luring untuk portal anggota.
  const form = $('[data-offline]'), box = $('[data-queue]'), net = $('[data-net]');
  let user = $('[data-queue-user]')?.dataset.queueUser;
  // Halaman luring statis tidak mengenal sesi; nomor akun terakhir pada perangkat ini dipakai menandai antrean.
  try { if (user) localStorage.setItem('silisda-portal', user); else if (user === '') user = localStorage.getItem('silisda-portal') ?? ''; } catch {}
  if ($('[data-offline-page]')) { $('[data-offline-page]').hidden = !user; $('[name=client_uuid]').value = crypto.randomUUID(); const t = new Date(); t.setMinutes(t.getMinutes() - t.getTimezoneOffset()); $('[name=occurred_at]').value = t.toISOString().slice(0, 16); }
  const db = () => new Promise((ok, no) => { const q = indexedDB.open('silisda', 1); q.onupgradeneeded = () => q.result.createObjectStore('laporan', { keyPath: 'uuid' }); q.onsuccess = () => ok(q.result); q.onerror = () => no(q.error); });
  const tx = async (mode, fn) => { const d = await db(); return new Promise((ok, no) => { const t = d.transaction('laporan', mode), r = fn(t.objectStore('laporan')); t.oncomplete = () => { d.close(); ok(r.result); }; t.onabort = t.onerror = () => { d.close(); no(t.error); }; }); };
  const mine = async () => (await tx('readonly', s => s.getAll())).filter(x => x.user === user);
  const online = () => { if (net) { net.hidden = navigator.onLine; net.textContent = 'Luring'; } };
  addEventListener('online', online); addEventListener('offline', online); online();

  const draw = async () => {
    if (!box) return; const items = await mine(); box.hidden = !items.length;
    $('[data-queue-list]', box).replaceChildren(...items.map(x => {
      const li = el('li', `${x.label} · ${new Date(x.at).toLocaleString('id-ID')} · ${x.error ?? 'menunggu koneksi'} `);
      if (x.error) { const b = el('button', 'Hapus dari perangkat', 'secondary small'); b.type = 'button'; b.onclick = async () => { await tx('readwrite', s => s.delete(x.uuid)); draw(); }; li.append(b); }
      return li;
    }));
  };
  let busy = false;
  const sync = async () => {
    if (busy || !user || !navigator.onLine || !box?.dataset.csrf) return; busy = true;
    try {
      const items = (await mine()).filter(x => !x.error);
      if (items.length) {
        // Sesi bisa berganti saat luring; laporan hanya dikirim oleh akun yang membuatnya.
        const c = await fetch(box.dataset.csrf, { headers: { Accept: 'application/json' } }); if (!c.ok) return;
        const { token, user: now } = await c.json(); if (String(now) !== user) return;
        for (const x of items) {
          const body = new FormData(); x.fields.forEach(([k, v]) => body.append(k, v)); x.files.forEach(f => body.append('attachments[]', f.blob, f.name));
          const r = await fetch(box.dataset.url, { method: 'POST', body, headers: { Accept: 'application/json', 'X-CSRF-TOKEN': token } });
          if (r.ok) await tx('readwrite', s => s.delete(x.uuid));
          else if (r.status === 422 || r.status === 409 || r.status === 413) { const m = await r.json().catch(() => ({})); await tx('readwrite', s => s.put({ ...x, error: 'Ditolak server: ' + (Object.values(m.errors ?? {})[0]?.[0] ?? m.message ?? r.status) })); }
          else break;
        }
        const left = (await mine()).filter(x => !x.error).length; if (!left) $('[data-queue-done]', box).hidden = false;
      }
    } catch { /* dicoba lagi saat koneksi kembali */ } finally { busy = false; draw(); }
  };
  if (box && window.indexedDB) { draw().then(sync); addEventListener('online', sync); setInterval(sync, 60000); }
  if (form && window.indexedDB) form.addEventListener('submit', async e => {
    if (navigator.onLine) return;
    e.preventDefault(); e.stopImmediatePropagation();
    const d = new FormData(form), files = d.getAll('attachments[]').filter(f => f.size);
    try {
      await tx('readwrite', s => s.put({ uuid: d.get('client_uuid'), user, at: Date.now(), label: $('[name=category] option:checked', form).textContent, fields: [...d].filter(([k]) => k !== '_token' && k !== 'attachments[]'), files: files.map(f => ({ name: f.name, blob: f.slice(0, f.size, f.type) })) }));
      form.reset(); $('[name=client_uuid]', form).value = crypto.randomUUID(); await draw(); box.scrollIntoView();
    } catch { $('[data-offline-error]', form).hidden = false; }
  }, true);
  // Antrean di perangkat bersama dihapus saat keluar setelah pengguna diberi tahu.
  $('[data-logout]')?.addEventListener('submit', async e => {
    const f = e.target; if (f.dataset.clean || !user || !window.indexedDB) return; e.preventDefault(); e.stopImmediatePropagation();
    const n = (await mine().catch(() => [])).length;
    if (n && !await ask(`${n} laporan belum terkirim dan akan dihapus dari perangkat ini. Tetap keluar?`)) return;
    for (const x of await mine().catch(() => [])) await tx('readwrite', s => s.delete(x.uuid));
    try { localStorage.removeItem('silisda-portal'); } catch {}
    f.dataset.clean = '1'; f.submit();
  }, true);
})();
