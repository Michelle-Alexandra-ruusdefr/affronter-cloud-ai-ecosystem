/* Affronter Fortress v3.0.0 — Standalone Marketplace Controller (Pills, Chips, Magiccards & Native <dialog>). */
(function () {
  'use strict';
  const $ = id => document.getElementById(id);
  if (!$('aff-mp-root')) return;

  const S = {
    extensions: [],
    filter: 'all',
    search: '',
    sort: 'new',
    unlocked: !!AFFORT.unlocked,
    activeExt: null,
  };
  let unlockPromise = null, unlockResolve = null;

  /* ---- Native <dialog> Backdrop-Click Fallback for Safari / older browsers ---- */
  function wireDialogBackdrop(dlg, onClose) {
    if (!dlg || dlg.dataset.backdropWired) return;
    dlg.dataset.backdropWired = '1';
    let downOnBackdrop = false;
    dlg.addEventListener('pointerdown', e => { downOnBackdrop = (e.target === dlg); });
    dlg.addEventListener('pointerup', e => {
      if (downOnBackdrop && e.target === dlg) {
        dlg.close('backdrop');
        if (onClose) onClose();
      }
      downOnBackdrop = false;
    });
  }

  function openDialog(dlg) {
    if (!dlg) return;
    wireDialogBackdrop(dlg);
    if (typeof dlg.showModal === 'function') {
      if (!dlg.open) dlg.showModal();
    } else {
      dlg.setAttribute('open', '');
    }
  }

  function closeDialog(dlg) {
    if (!dlg) return;
    if (typeof dlg.close === 'function' && dlg.open) dlg.close();
    else dlg.removeAttribute('open');
  }

  async function api(name, data = {}) {
    const body = new FormData();
    body.append('action', 'affronter_fortress_' + name);
    body.append('nonce', AFFORT.nonce);
    Object.keys(data).forEach(k => body.append(k, data[k]));
    const r = await fetch(AFFORT.ajax, { method: 'POST', credentials: 'same-origin', body });
    let j;
    try { j = await r.json(); } catch (e) { throw new Error('Ungültige Serverantwort.'); }
    if (!j.success) {
      const err = new Error(j.data && j.data.message ? j.data.message : 'Anfrage fehlgeschlagen.');
      err.code = j.data && j.data.code ? j.data.code : '';
      err.stepUp = !!(j.data && j.data.step_up) || err.message.includes('Step-up');
      throw err;
    }
    return j.data;
  }

  let toastTimer = null;
  function toast(msg, bad = false) {
    const e = $('aff-toast');
    if (!e) return;
    e.textContent = msg;
    e.className = bad ? 'bad' : 'ok';
    e.hidden = false;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => { e.hidden = true; }, 4800);
  }

  function clear(el) { while (el && el.firstChild) el.removeChild(el.firstChild); }
  function el(tag, txt, cls) {
    const node = document.createElement(tag);
    if (cls) node.className = cls;
    if (txt !== undefined && txt !== null && txt !== '') node.textContent = String(txt);
    return node;
  }
  function btn(label, fn, cls = 'button') {
    const b = el('button', label, cls);
    b.type = 'button';
    b.addEventListener('click', fn);
    return b;
  }

  function downloadBlob(d) {
    if (!d || !d.base64) return;
    const bytes = Uint8Array.from(atob(d.base64), c => c.charCodeAt(0));
    const a = document.createElement('a');
    a.href = URL.createObjectURL(new Blob([bytes], { type: d.mime || 'application/octet-stream' }));
    a.download = d.filename || 'affronter-export.json';
    document.body.appendChild(a);
    a.click();
    setTimeout(() => { URL.revokeObjectURL(a.href); a.remove(); }, 1200);
    if (d.note) toast(d.note);
  }

  async function copyText(v) {
    try { await navigator.clipboard.writeText(v); toast('In Zwischenablage kopiert.'); }
    catch (e) {
      const t = document.createElement('textarea'); t.value = v;
      document.body.appendChild(t); t.select(); document.execCommand('copy'); t.remove();
      toast('Kopiert.');
    }
  }

  /* ---- Step-up Auth via Native <dialog> ---- */
  function lockUI() {
    const e = $('aff-lock-state');
    if (!e) return;
    e.textContent = S.unlocked ? '🔓 Step-up aktiv' : '🔒 gesperrt';
    e.className = S.unlocked ? 'good' : 'warn';
  }

  function requestStepUpPassword() {
    if (unlockPromise) return unlockPromise;
    const dlg = $('aff-stepup-dialog'), inp = $('aff-stepup-password');
    openDialog(dlg);
    unlockPromise = new Promise(resolve => { unlockResolve = resolve; });
    setTimeout(() => { if (inp) inp.focus(); }, 20);
    return unlockPromise;
  }

  function closeStepUp(value = null) {
    const dlg = $('aff-stepup-dialog'), inp = $('aff-stepup-password');
    if (inp) inp.value = '';
    closeDialog(dlg);
    const resolve = unlockResolve;
    unlockPromise = null; unlockResolve = null;
    if (resolve) resolve(value);
  }

  async function unlock() {
    const p = await requestStepUpPassword();
    if (p === null) return false;
    try {
      await api('unlock', { password: p });
      S.unlocked = true; lockUI(); toast('Step-up für 15 Minuten aktiviert.');
      return true;
    } catch (e) { toast(e.message, true); return false; }
  }

  /* ---- Live Mars Sol + MTC Ticker ---- */
  function updateMarsSol() {
    const chip = $('aff-mars-sol-chip');
    if (!chip) return;
    const now = new Date();
    const msd = ((2440587.5 + now.getTime() / 86400000 + 69.184 / 86400 - 2451545.0 - 4.5) / 1.0274912517) + 44796.0 - 0.0009626;
    const sol = Math.floor(msd);
    const sec = Math.round((msd - sol) * 86400);
    const mtc = String(Math.floor(sec / 3600) % 24).padStart(2, '0') + ':' + String(Math.floor((sec % 3600) / 60)).padStart(2, '0') + ':' + String(sec % 60).padStart(2, '0');
    chip.textContent = '🔴 Sol ' + sol + ' · ' + mtc + ' MTC';
  }

  /* ---- Mars-Night Dark Mode Toggle ---- */
  function initTheme() {
    const root = $('aff-mp-root');
    const toggle = $('aff-theme-toggle');
    const saved = localStorage.getItem('aff_fortress_theme') || 'light';
    const apply = mode => {
      const dark = mode === 'dark';
      root.classList.toggle('aff-dark', dark);
      if (toggle) {
        toggle.textContent = dark ? '☀️ Daylight' : '🌙 Mars Night';
        toggle.setAttribute('aria-pressed', dark ? 'true' : 'false');
      }
    };
    apply(saved);
    if (toggle) {
      toggle.addEventListener('click', () => {
        const next = root.classList.contains('aff-dark') ? 'light' : 'dark';
        localStorage.setItem('aff_fortress_theme', next);
        apply(next);
      });
    }
  }

  /* ---- KPIs & Posture Refresh ---- */
  async function refreshPosture() {
    try {
      const p = await api('security_posture');
      if ($('aff-mp-kpi-total')) $('aff-mp-kpi-total').textContent = String(p.total_extensions);
      if ($('aff-mp-kpi-active')) $('aff-mp-kpi-active').textContent = String(p.active_extensions);
      if ($('aff-mp-kpi-new')) $('aff-mp-kpi-new').textContent = String(p.new_v32_count != null ? p.new_v32_count : p.new_v3_count);
      if ($('aff-mp-kpi-custom')) $('aff-mp-kpi-custom').textContent = String(p.custom_count);
      if ($('aff-mp-kpi-grade')) {
        const g = $('aff-mp-kpi-grade');
        clear(g);
        g.append(document.createTextNode(p.grade + ' '));
        const sm = el('small', p.score + '/100');
        sm.style.fontSize = '14px'; sm.style.opacity = '.85';
        g.append(sm);
      }
    } catch (e) { /* quiet */ }
  }

  /* ---- Render Mars-Excel Table inside Dialog ---- */
  function buildMarsExcelTable(rows) {
    const wrap = el('div', '', 'aff-mars-excel-wrap');
    const tbl = el('table', '', 'aff-mars-excel');
    const thead = document.createElement('thead');
    const trH = document.createElement('tr');
    ['#', 'Bereich / Prüfpunkt', 'Status', 'Detail'].forEach(h => trH.append(el('th', h)));
    thead.append(trH);
    tbl.append(thead);
    const tbody = document.createElement('tbody');
    (rows || []).forEach((r, idx) => {
      const tr = document.createElement('tr');
      tr.append(el('td', String(idx + 1), 'aff-excel-idx'));
      tr.append(el('td', r['Bereich'] || r.area || '—'));
      const stVal = String(r['Status'] || r.status || 'INFO');
      const tdSt = document.createElement('td');
      const bad = /WARN|MODIFIED|MISSING|FAIL|SPIKE|ARMED|INAKTIV|FEHLT|PROBE|OFF|LEAK/i.test(stVal);
      const ok = /OK|AKTIV|BEREIT|BELEGT|SEALED|VERBUNDEN|BASELINE|GROUNDING|GESCHÜTZT|ENCRYPTED|ONLINE|READY/i.test(stVal);
      tdSt.append(el('span', stVal, 'aff-chip ' + (bad ? 'aff-chip--warn' : (ok ? 'aff-chip--ok' : 'aff-chip--info'))));
      tr.append(tdSt);
      tr.append(el('td', r['Detail'] || r.detail || ''));
      tbody.append(tr);
    });
    tbl.append(tbody);
    wrap.append(tbl);
    return wrap;
  }

  /* ---- Open Live Execution Result in Native <dialog> ---- */
  async function runExtensionAction(ext, action = 'run') {
    const dlg = $('aff-mp-dialog');
    const body = $('aff-mp-dialog-body');
    const foot = $('aff-mp-dialog-foot');
    $('aff-mp-dialog-badge').textContent = (ext.icon || '🧩') + ' ' + (ext.category_label || 'Extension');
    $('aff-mp-dialog-title').textContent = ext.name + ' — Live Ausführung';
    clear(body); clear(foot);
    body.append(el('p', '⏳ Führe Live-Diagnose / Aktion aus …', 'aff-muted'));
    foot.append(btn('Schließen', () => closeDialog(dlg), 'button'));
    openDialog(dlg);

    try {
      const res = await api('extension_run', { id: ext.id, ext_action: action });
      clear(body); clear(foot);

      const banner = el('div', '', 'aff-mp-result-banner');
      const left = el('div', '');
      left.append(el('strong', res.title || ext.name));
      left.append(el('p', res.summary || '', 'aff-muted'));
      const gradePill = el('span', (res.grade || 'OK') + (typeof res.score === 'number' ? ' · ' + res.score + '/100' : ''), 'aff-pill aff-pill--mars');
      banner.append(left, gradePill);
      body.append(banner);

      if (res.rows && res.rows.length) {
        body.append(buildMarsExcelTable(res.rows));
      }

      if (res.code_output) {
        const cHead = el('div', '', 'aff-bar-head');
        cHead.style.marginTop = '14px';
        cHead.append(el('strong', res.code_label || 'Ausgabe'));
        cHead.append(btn('📋 Kopieren', () => copyText(res.code_output), 'button button-small'));
        body.append(cHead);
        const pre = el('pre', res.code_output, 'aff-output');
        pre.style.maxHeight = '260px';
        body.append(pre);
      }

      if (res.download) {
        foot.append(btn('⬇️ Snapshot herunterladen', () => downloadBlob(res.download), 'button button-primary'));
      }
      if (ext.secondary_action) {
        foot.append(btn('⚡ ' + (ext.secondary_label || ext.secondary_action), () => runExtensionAction(ext, ext.secondary_action), 'button'));
      }
      if (ext.has_settings) {
        foot.append(btn('⚙️ Konfigurieren', () => openConfigDialog(ext), 'button'));
      }
      foot.append(btn('Schließen', () => closeDialog(dlg), 'button'));
      refreshPosture();
    } catch (e) {
      clear(body);
      body.append(el('p', '⚠️ ' + e.message, 'aff-muted'));
      if (e.stepUp) {
        closeDialog(dlg);
        if (await unlock()) return runExtensionAction(ext, action);
      } else {
        toast(e.message, true);
      }
    }
  }

  /* ---- Open Extension Config & SDK Drawer in Native <dialog> ---- */
  function openConfigDialog(ext) {
    const dlg = $('aff-mp-dialog');
    const body = $('aff-mp-dialog-body');
    const foot = $('aff-mp-dialog-foot');
    $('aff-mp-dialog-badge').textContent = (ext.icon || '🧩') + ' Konfiguration · v' + (ext.version || '1.0.0');
    $('aff-mp-dialog-title').textContent = ext.name;
    clear(body); clear(foot);

    body.append(el('p', ext.long_description || ext.description || '', 'aff-muted'));

    const chipsRow = el('div', '', 'aff-chip-row');
    (ext.badges || []).forEach(b => chipsRow.append(el('span', b, 'aff-pill aff-pill--mars')));
    (ext.chips || []).forEach(c => chipsRow.append(el('span', c, 'aff-chip')));
    body.append(chipsRow);

    if (ext.hooks && ext.hooks.length) {
      const hk = el('p', '', 'aff-muted');
      hk.style.marginTop = '10px';
      hk.append(el('strong', 'WordPress / SDK Hooks: '), document.createTextNode(ext.hooks.join(', ')));
      body.append(hk);
    }

    const schema = Array.isArray(ext.config_schema) ? ext.config_schema : [];
    const cfg = ext.config || {};
    const form = el('form', '', 'aff-mp-cfg-form');

    if (schema.length) {
      schema.forEach(f => {
        const row = el('div', '', 'aff-mp-cfg-row');
        const fid = 'aff-cfg-' + f.key;
        if (f.type === 'checkbox') {
          const lbl = el('label', '', 'aff-mp-cfg-check');
          const inp = document.createElement('input');
          inp.type = 'checkbox'; inp.id = fid; inp.name = f.key;
          inp.checked = !!cfg[f.key];
          lbl.append(inp, el('span', f.label));
          row.append(lbl);
        } else if (f.type === 'select') {
          const lbl = el('label', f.label); lbl.htmlFor = fid;
          const sel = document.createElement('select'); sel.id = fid; sel.name = f.key;
          Object.keys(f.options || {}).forEach(ok => {
            const opt = el('option', f.options[ok]); opt.value = ok;
            if (String(cfg[f.key]) === String(ok)) opt.selected = true;
            sel.append(opt);
          });
          row.append(lbl, sel);
        } else {
          const lbl = el('label', f.label); lbl.htmlFor = fid;
          const inp = document.createElement('input');
          inp.type = f.type === 'number' ? 'number' : 'text';
          inp.id = fid; inp.name = f.key;
          inp.value = cfg[f.key] != null ? String(cfg[f.key]) : '';
          row.append(lbl, inp);
        }
        form.append(row);
      });
      body.append(form);

      foot.append(btn('💾 Konfiguration speichern', async () => {
        const payload = {};
        schema.forEach(f => {
          const node = form.elements[f.key];
          if (!node) return;
          payload[f.key] = f.type === 'checkbox' ? (node.checked ? '1' : '0') : node.value;
        });
        try {
          await api('extension_config_save', { id: ext.id, config_json: JSON.stringify(payload) });
          toast('Konfiguration gespeichert: ' + ext.name);
          closeDialog(dlg);
          await loadExtensions();
        } catch (e) {
          if (e.stepUp) {
            closeDialog(dlg);
            if (await unlock()) openConfigDialog(ext);
          } else {
            toast(e.message, true);
          }
        }
      }, 'button button-primary'));
    } else {
      body.append(el('p', 'Diese Extension arbeitet vollautomatisch ohne zusätzliche Konfigurationsfelder.', 'aff-muted'));
    }

    if (ext.has_action) {
      foot.append(btn('⚡ ' + (ext.action_label || 'Ausführen'), () => runExtensionAction(ext, 'run'), 'button'));
    }
    foot.append(btn('📦 Manifest ZIP', () => exportExt(ext.id), 'button'));
    foot.append(btn('Schließen', () => closeDialog(dlg), 'button'));
    openDialog(dlg);
  }

  async function exportExt(id) {
    try {
      const d = await api('extension_export', { id: id || '' });
      downloadBlob(d);
    } catch (e) { toast(e.message, true); }
  }

  /* ---- Render Marketplace Magiccards Grid ---- */
  function filteredExtensions() {
    const q = S.search.trim().toLowerCase();
    const cats = ['automation', 'collab', 'security', 'zero-trust', 'mcp-ai', 'threat-intel', 'compliance', 'growth', 'devops', 'operations', 'declarative'];
    let list = S.extensions.filter(x => {
      if (S.filter === 'v32' && x.release_wave !== '3.2') return false;
      if (S.filter === 'v31' && x.release_wave !== '3.1') return false;
      if (S.filter === 'v30' && !(x.type === 'extension-v3')) return false;
      if (S.filter === 'enabled' && !x.enabled) return false;
      if (S.filter === 'disabled' && x.enabled) return false;
      if (cats.includes(S.filter) && (x.category || '') !== S.filter) return false;
      if (q) {
        const hay = [
          x.id, x.name, x.description, x.category_label,
          ...(x.badges || []), ...(x.chips || []), ...(x.hooks || []), ...(x.capabilities || [])
        ].join(' ').toLowerCase();
        if (!hay.includes(q)) return false;
      }
      return true;
    });

    list.sort((a, b) => {
      if (S.sort === 'new') {
        const rank = x => x.release_wave === '3.2' ? 3 : (x.release_wave === '3.1' ? 2 : (x.is_new ? 1 : 0));
        if (rank(a) !== rank(b)) return rank(b) - rank(a);
        return String(a.name).localeCompare(String(b.name));
      }
      if (S.sort === 'active') {
        if (!!a.enabled !== !!b.enabled) return a.enabled ? -1 : 1;
        return String(a.name).localeCompare(String(b.name));
      }
      if (S.sort === 'category') {
        return String(a.category_label || '').localeCompare(String(b.category_label || '')) || String(a.name).localeCompare(String(b.name));
      }
      return String(a.name).localeCompare(String(b.name));
    });
    return list;
  }

  function renderGrid() {
    const grid = $('aff-mp-grid');
    if (!grid) return;
    clear(grid);
    const items = filteredExtensions();
    if ($('aff-mp-count-pill')) $('aff-mp-count-pill').textContent = items.length + ' Treffer';
    if (!items.length) {
      const empty = el('div', '', 'aff-card');
      empty.style.gridColumn = '1 / -1';
      empty.append(el('h3', 'Keine passenden Extensions gefunden'), el('p', 'Filter zurücksetzen oder Suchbegriff anpassen.', 'aff-muted'));
      grid.append(empty);
      return;
    }

    items.forEach(x => {
      const accent = x.accent || 'deep-blue';
      const card = el('article', '', 'aff-mp-magiccard aff-mp-accent--' + accent + (x.enabled ? ' is-enabled' : ' is-disabled'));

      const top = el('div', '', 'aff-mp-card-top');
      const pillsLeft = el('div', '', 'aff-pill-group');
      pillsLeft.append(el('span', x.category_label || 'Extension', 'aff-pill aff-pill--cat'));
      if (x.release_wave === '3.2') pillsLeft.append(el('span', '🔥 NEU v3.2', 'aff-pill aff-pill--mars'));
      else if (x.release_wave === '3.1') pillsLeft.append(el('span', '⚡ v3.1', 'aff-pill aff-pill--new'));
      else if (x.is_new) pillsLeft.append(el('span', '🆕 v3.0', 'aff-pill aff-pill--new'));
      if (x.requires_stepup) pillsLeft.append(el('span', '🔐 Step-up', 'aff-pill aff-pill--ochre'));

      const statusPill = el('span', x.enabled ? '● Aktiv' : '○ Inaktiv', 'aff-pill ' + (x.enabled ? 'aff-pill--on' : 'aff-pill--off'));
      top.append(pillsLeft, statusPill);
      card.append(top);

      const head = el('div', '', 'aff-mp-card-head');
      const iconBox = el('div', x.icon || '🧩', 'aff-mp-emblem');
      const titleWrap = el('div', '', 'aff-mp-title-wrap');
      const h3 = el('h3', x.name);
      const metaLine = el('div', '', 'aff-mp-meta-line');
      metaLine.append(el('span', 'v' + (x.version || '1.0.0'), 'aff-chip aff-chip--ver'));
      const typeLabel = x.type === 'extension-v32' ? 'Enterprise v3.2 Pack' : (x.type === 'extension-v31' ? 'AI-Cloud v3.1 Pack' : (x.type === 'extension-v3' ? 'Official v3.0 Suite' : (x.type === 'declarative' ? 'Declarative ZIP' : 'Fortress Core')));
      metaLine.append(el('span', typeLabel, 'aff-chip'));
      titleWrap.append(h3, metaLine);
      head.append(iconBox, titleWrap);
      card.append(head);

      card.append(el('p', x.description || '', 'aff-mp-desc'));

      const chipBox = el('div', '', 'aff-chip-row');
      (x.chips || []).forEach(c => chipBox.append(el('span', c, 'aff-chip aff-chip--cap')));
      card.append(chipBox);

      const foot = el('div', '', 'aff-mp-card-foot');
      const toggleLabel = el('label', '', 'aff-switch-pill');
      const chk = document.createElement('input');
      chk.type = 'checkbox';
      chk.checked = !!x.enabled;
      chk.setAttribute('aria-label', x.name + ' aktivieren oder deaktivieren');
      chk.addEventListener('change', async () => {
        try {
          await api('extension_toggle', { id: x.id, enabled: chk.checked ? '1' : '0' });
          x.enabled = chk.checked;
          toast(x.name + (x.enabled ? ' aktiviert.' : ' deaktiviert.'));
          renderGrid();
          refreshPosture();
        } catch (e) {
          chk.checked = !chk.checked;
          if (e.stepUp) {
            if (await unlock()) {
              chk.checked = !chk.checked;
              chk.dispatchEvent(new Event('change'));
            }
          } else {
            toast(e.message, true);
          }
        }
      });
      const slider = el('span', '', 'aff-switch-track');
      const swText = el('span', x.enabled ? 'An' : 'Aus', 'aff-switch-txt');
      toggleLabel.append(chk, slider, swText);

      const actWrap = el('div', '', 'aff-mp-card-actions');
      if (x.has_action) {
        actWrap.append(btn('⚡ Ausführen', () => runExtensionAction(x, 'run'), 'button button-primary button-small'));
      }
      actWrap.append(btn(x.has_settings ? '⚙️ Konfigurieren' : 'ℹ️ Details', () => openConfigDialog(x), 'button button-small'));
      if (x.type === 'declarative') {
        actWrap.append(btn('🗑️', async () => {
          if (!confirm('Deklarative Extension "' + x.name + '" entfernen?')) return;
          try {
            await api('extension_delete', { id: x.id });
            toast('Extension entfernt.');
            await loadExtensions();
          } catch (e) {
            if (e.stepUp) { if (await unlock()) await loadExtensions(); }
            else toast(e.message, true);
          }
        }, 'button button-small'));
      }
      foot.append(toggleLabel, actWrap);
      card.append(foot);

      grid.append(card);
    });
  }

  async function loadExtensions() {
    try {
      S.extensions = await api('extensions');
      renderGrid();
      refreshPosture();
    } catch (e) { toast(e.message, true); }
  }

  async function activatePowerPack(packId) {
    try {
      const r = await api('extension_pack_activate', { pack_id: packId });
      toast((r.label || packId) + ': ' + r.activated + ' Extensions aktiviert!');
      await loadExtensions();
    } catch (e) {
      if (e.stepUp) {
        if (await unlock()) return activatePowerPack(packId);
      } else {
        toast(e.message, true);
      }
    }
  }

  /* ---- Command Palette (Ctrl+K / Cmd+K) ---- */
  function openCommandPalette() {
    const dlg = $('aff-cmd-dialog');
    const inp = $('aff-cmd-input');
    const list = $('aff-cmd-list');
    const commands = [
      { label: '← Zurück zur Fortress Ops & AI Console', run: () => { window.location.href = AFFORT.consoleUrl; } },
      { label: '🔥 Filter: Die 25 neuen AI-Cloud Extensions (v3.1) anzeigen', run: () => setFilter('v31') },
      { label: '⚡ Filter: Zapier-Killer Automation anzeigen', run: () => setFilter('automation') },
      { label: '💬 Filter: Slack-Killer Collaboration anzeigen', run: () => setFilter('collab') },
      { label: '✨ Filter: Alle 35 Extensions anzeigen', run: () => setFilter('all') },
      { label: '🌙 Mars-Night Dark Mode umschalten', run: () => $('aff-theme-toggle').click() },
      { label: '🔓 Step-up Authentifizierung freigeben', run: () => unlock() },
      { label: '📦 Starter-Extension ZIP herunterladen', run: () => exportExt('') },
      ...S.extensions.map(x => ({
        label: (x.icon || '🧩') + ' Ausführen: ' + x.name,
        run: () => runExtensionAction(x, 'run')
      })),
    ];

    function renderCmds(q) {
      clear(list);
      const ql = (q || '').trim().toLowerCase();
      commands.filter(c => !ql || c.label.toLowerCase().includes(ql)).forEach(c => {
        const b = btn(c.label, () => { closeDialog(dlg); c.run(); }, 'aff-cmd-item');
        list.append(b);
      });
    }
    inp.value = '';
    renderCmds('');
    inp.oninput = () => renderCmds(inp.value);
    openDialog(dlg);
    setTimeout(() => inp.focus(), 20);
  }

  function setFilter(f) {
    S.filter = f;
    document.querySelectorAll('#aff-mp-pills .aff-filter-pill').forEach(p => {
      p.classList.toggle('is-active', p.dataset.filter === f);
    });
    renderGrid();
  }

  function bind() {
    lockUI();
    initTheme();
    updateMarsSol();
    setInterval(updateMarsSol, 1000);

    document.querySelectorAll('[data-close-dialog]').forEach(b => {
      b.addEventListener('click', () => closeDialog($(b.dataset.closeDialog)));
    });

    const stepDlg = $('aff-stepup-dialog');
    wireDialogBackdrop(stepDlg, () => closeStepUp(null));
    $('aff-stepup-form').addEventListener('submit', e => {
      e.preventDefault();
      const val = $('aff-stepup-password').value;
      $('aff-stepup-password').value = '';
      closeStepUp(val);
    });
    $('aff-stepup-cancel').addEventListener('click', () => closeStepUp(null));
    $('aff-stepup-cancel-x').addEventListener('click', () => closeStepUp(null));
    $('aff-unlock').addEventListener('click', unlock);
    $('aff-lock').addEventListener('click', async () => { await api('lock'); S.unlocked = false; lockUI(); toast('Step-up gesperrt.'); });

    document.querySelectorAll('.aff-pack-btn').forEach(b => {
      b.addEventListener('click', () => activatePowerPack(b.dataset.pack));
    });

    document.querySelectorAll('#aff-mp-pills .aff-filter-pill').forEach(p => {
      p.addEventListener('click', () => setFilter(p.dataset.filter));
    });
    $('aff-mp-search').addEventListener('input', e => { S.search = e.target.value; renderGrid(); });
    $('aff-mp-sort').addEventListener('change', e => { S.sort = e.target.value; renderGrid(); });
    $('aff-mp-refresh').addEventListener('click', loadExtensions);

    $('aff-mp-ext-import').addEventListener('click', async () => {
      const inp = $('aff-mp-ext-file');
      if (!inp.files[0]) return toast('Bitte eine .zip Extension-Datei auswählen.', true);
      try {
        await api('extension_import', { archive: inp.files[0] });
        inp.value = '';
        toast('Deklarative Extension erfolgreich importiert!');
        loadExtensions();
      } catch (e) {
        if (e.stepUp) { if (await unlock()) $('aff-mp-ext-import').click(); }
        else toast(e.message, true);
      }
    });
    $('aff-mp-export-starter').addEventListener('click', () => exportExt(''));

    $('aff-wh-save').addEventListener('click', async () => {
      try {
        const res = await api('webhook_save', {
          provider: $('aff-wh-provider').value,
          url: $('aff-wh-url').value,
          enabled: $('aff-wh-enabled').checked ? '1' : '0',
        });
        $('aff-wh-url').value = '';
        $('aff-wh-status').textContent = res.configured ? ('Gespeichert · Host: ' + res.host) : 'Deaktiviert';
        toast('Webhook verschlüsselt gespeichert.');
      } catch (e) {
        if (e.stepUp) { if (await unlock()) $('aff-wh-save').click(); }
        else toast(e.message, true);
      }
    });
    $('aff-wh-test').addEventListener('click', async () => {
      try {
        const res = await api('webhook_test');
        toast(res.message || 'Test-Alarm gesendet!');
      } catch (e) {
        if (e.stepUp) { if (await unlock()) $('aff-wh-test').click(); }
        else toast(e.message, true);
      }
    });

    if ($('aff-cmd-open')) $('aff-cmd-open').addEventListener('click', openCommandPalette);
    document.addEventListener('keydown', e => {
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
        e.preventDefault();
        openCommandPalette();
      }
    });

    loadExtensions();
  }

  document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', bind) : bind();
})();
