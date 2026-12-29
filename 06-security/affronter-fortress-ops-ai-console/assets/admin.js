/* Affronter Fortress 2.3.0 admin UI — DOM-only & allowlist-sanitized GFM+HTML rendering. */
(function(){
  'use strict';
  const $ = id => document.getElementById(id);
  const MAX_AGENTS = Number(AFFORT.maxAgents || 25);
  const S = {
    project: 0, chat: 0, file: '', profiles: [], agents: [], skills: [],
    selectedAgents: new Set(), unlocked: !!AFFORT.unlocked,
    visFilter: 'all', visTimer: null, gfmMode: 'markdown'
  };
  let unlockPromise = null, unlockResolve = null;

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

  function toast(m, bad = false) {
    const e = $('aff-toast');
    if (!e) return;
    e.textContent = m;
    e.className = bad ? 'bad' : 'ok';
    e.hidden = false;
    setTimeout(() => { e.hidden = true; }, 4500);
  }
  function clear(e) { while (e && e.firstChild) e.removeChild(e.firstChild); }
  function text(tag, value, cls) {
    const e = document.createElement(tag);
    if (cls) e.className = cls;
    e.textContent = value == null ? '' : String(value);
    return e;
  }
  function button(label, fn, cls = 'button') {
    const b = text('button', label, cls);
    b.type = 'button';
    b.addEventListener('click', fn);
    return b;
  }
  function pretty(v) { return JSON.stringify(v, null, 2); }
  function option(value, label) { const o = text('option', label); o.value = value; return o; }

  function download(d) {
    const a = document.createElement('a');
    if (d.url) { a.href = d.url; a.rel = 'noopener noreferrer'; }
    else {
      const bytes = Uint8Array.from(atob(d.base64), c => c.charCodeAt(0));
      a.href = URL.createObjectURL(new Blob([bytes], { type: d.mime }));
    }
    a.download = d.filename || 'affronter-export';
    document.body.appendChild(a);
    a.click();
    setTimeout(() => { if (!d.url) URL.revokeObjectURL(a.href); a.remove(); }, 1200);
    if (d.note) toast(d.note);
  }

  /* Strict DOM-based GFM Markdown + Safe HTML Sanitizer */
  const SAFE_TAGS = new Set(['DIV','SPAN','P','H1','H2','H3','H4','H5','H6','BR','HR','STRONG','B','EM','I','DEL','S','CODE','PRE','BLOCKQUOTE','UL','OL','LI','TABLE','THEAD','TBODY','TR','TH','TD','DETAILS','SUMMARY','KBD','MARK','A','IMG','INPUT']);
  function sanitizeNode(node, doc) {
    if (node.nodeType === 3) return document.createTextNode(node.textContent);
    if (node.nodeType !== 1) return null;
    if (!SAFE_TAGS.has(node.tagName)) return null;
    const el = document.createElement(node.tagName.toLowerCase());
    if (node.tagName === 'A') {
      const href = node.getAttribute('href') || '';
      if (/^(https?:\/\/|\/|#)/i.test(href)) {
        el.setAttribute('href', href);
        el.setAttribute('target', '_blank');
        el.setAttribute('rel', 'noopener noreferrer');
      }
    } else if (node.tagName === 'IMG') {
      const src = node.getAttribute('src') || '';
      if (!/^(https?:\/\/|\/|data:image\/(?:png|jpeg|webp);base64,)/i.test(src)) return null;
      el.setAttribute('src', src);
      el.setAttribute('alt', node.getAttribute('alt') || '');
    } else if (node.tagName === 'DETAILS' && node.hasAttribute('open')) {
      el.setAttribute('open', '');
    } else if (node.tagName === 'INPUT' && node.getAttribute('type') === 'checkbox') {
      el.type = 'checkbox';
      el.disabled = true;
      if (node.hasAttribute('checked')) el.checked = true;
    }
    if (node.hasAttribute('class')) el.setAttribute('class', node.getAttribute('class'));
    node.childNodes.forEach(ch => {
      const clean = sanitizeNode(ch, doc);
      if (clean) el.appendChild(clean);
    });
    return el;
  }

  function inlineGfm(str) {
    // Process inline code, links, bold, italic, strike while keeping existing safe inline HTML tags
    let out = str;
    out = out.replace(/`([^`\n]+)`/g, (_, c) => '<code>' + c.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;') + '</code>');
    out = out.replace(/\[([^\]]+)\]\((https?:\/\/[^\s)]+|\/[^\s)]*)\)/g, '<a href="$2">$1</a>');
    out = out.replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>');
    out = out.replace(/\*([^*\n]+)\*/g, '<em>$1</em>');
    out = out.replace(/~~([^~]+)~~/g, '<del>$1</del>');
    return out;
  }

  function renderGfmToContainer(md, container) {
    clear(container);
    const lines = String(md || '').replace(/\r\n/g, '\n').split('\n');
    let html = '', inCode = false, codeLang = '', codeBuf = [], inTable = false, tableRows = [], inList = false;

    const flushTable = () => {
      if (!inTable || !tableRows.length) return;
      html += '<table><thead><tr>' + tableRows[0].map(c => '<th>' + inlineGfm(c) + '</th>').join('') + '</tr></thead><tbody>';
      tableRows.slice(2).forEach(r => {
        html += '<tr>' + r.map(c => '<td>' + inlineGfm(c) + '</td>').join('') + '</tr>';
      });
      html += '</tbody></table>';
      inTable = false; tableRows = [];
    };
    const flushList = () => { if (inList) { html += '</ul>'; inList = false; } };

    lines.forEach(line => {
      const fence = line.match(/^```([\w+-]*)\s*$/);
      if (fence) {
        if (!inCode) { flushTable(); flushList(); inCode = true; codeLang = fence[1] || 'code'; codeBuf = []; }
        else {
          const escCode = codeBuf.join('\n').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
          html += '<pre data-lang="' + codeLang + '"><code>' + escCode + '</code></pre>';
          inCode = false;
        }
        return;
      }
      if (inCode) { codeBuf.push(line); return; }

      if (/^\|.+\|\s*$/.test(line)) {
        flushList();
        const cells = line.trim().slice(1, -1).split('|').map(c => c.trim());
        inTable = true;
        tableRows.push(cells);
        return;
      } else { flushTable(); }

      const h = line.match(/^(#{1,6})\s+(.*)$/);
      if (h) { flushList(); html += '<h' + h[1].length + '>' + inlineGfm(h[2]) + '</h' + h[1].length + '>'; return; }
      if (/^---+$/.test(line.trim())) { flushList(); html += '<hr>'; return; }

      const task = line.match(/^\s*[-*]\s+\[([ xX])\]\s+(.*)$/);
      if (task) {
        if (!inList) { html += '<ul>'; inList = true; }
        const chk = task[1].toLowerCase() === 'x' ? ' checked' : '';
        html += '<li><input type="checkbox"' + chk + '> ' + inlineGfm(task[2]) + '</li>';
        return;
      }
      const li = line.match(/^\s*[-*]\s+(.*)$/);
      if (li) {
        if (!inList) { html += '<ul>'; inList = true; }
        html += '<li>' + inlineGfm(li[1]) + '</li>';
        return;
      }
      flushList();

      if (line.startsWith('> ')) { html += '<blockquote>' + inlineGfm(line.slice(2)) + '</blockquote>'; return; }
      if (/^\s*<\/?(?:details|summary|table|thead|tbody|tr|th|td|div|blockquote|hr|br|p|h[1-6])/i.test(line)) {
        html += line + '\n';
        return;
      }
      if (line.trim() === '') { html += '<br>'; return; }
      html += '<p>' + inlineGfm(line) + '</p>';
    });
    flushTable(); flushList();

    const parsed = new DOMParser().parseFromString('<div>' + html + '</div>', 'text/html');
    const root = parsed.body.firstChild;
    if (root) {
      root.childNodes.forEach(n => {
        const clean = sanitizeNode(n, parsed);
        if (clean) container.appendChild(clean);
      });
    }
  }

  function setSelectProfiles(sel) {
    if (!sel) return;
    const old = sel.value;
    clear(sel);
    sel.append(option('', '— Profil wählen —'));
    S.profiles.forEach(p => sel.append(option(p.id, p.label + ' · ' + p.provider + ' · ' + p.model)));
    if ([...sel.options].some(o => o.value === old)) sel.value = old;
  }

  function lockUI() {
    const e = $('aff-lock-state');
    if (!e) return;
    e.textContent = S.unlocked ? '🔓 Step-up aktiv' : '🔒 gesperrt';
    e.className = S.unlocked ? 'good' : 'warn';
  }

  function wireDialogBackdrop(dlg, onClose) {
    if (!dlg || dlg.dataset.backdropWired) return;
    dlg.dataset.backdropWired = '1';
    let downOnBackdrop = false;
    dlg.addEventListener('pointerdown', e => { downOnBackdrop = (e.target === dlg); });
    dlg.addEventListener('pointerup', e => {
      if (downOnBackdrop && e.target === dlg) {
        if (typeof dlg.close === 'function' && dlg.open) dlg.close('backdrop');
        else dlg.removeAttribute('open');
        if (onClose) onClose();
      }
      downOnBackdrop = false;
    });
  }
  function openNativeDialog(dlg, onClose) {
    if (!dlg) return;
    wireDialogBackdrop(dlg, onClose);
    if (typeof dlg.showModal === 'function') { if (!dlg.open) dlg.showModal(); }
    else dlg.setAttribute('open', '');
  }
  function closeNativeDialog(dlg) {
    if (!dlg) return;
    if (typeof dlg.close === 'function' && dlg.open) dlg.close();
    else dlg.removeAttribute('open');
  }

  function requestStepUpPassword() {
    if (unlockPromise) return unlockPromise;
    const modal = $('aff-stepup-modal'), input = $('aff-stepup-password');
    openNativeDialog(modal, () => closeStepUp(null));
    unlockPromise = new Promise(resolve => { unlockResolve = resolve; });
    setTimeout(() => { if (input) input.focus(); }, 20);
    return unlockPromise;
  }
  function closeStepUp(value = null) {
    const modal = $('aff-stepup-modal'), input = $('aff-stepup-password');
    if (input) input.value = '';
    closeNativeDialog(modal);
    const resolve = unlockResolve; unlockPromise = null; unlockResolve = null;
    if (resolve) resolve(value);
  }
  async function unlock() {
    const p = await requestStepUpPassword();
    if (p === null) return false;
    try {
      await api('unlock', { password: p });
      S.unlocked = true; lockUI(); toast('Step-up aktiv.'); return true;
    } catch (e) { toast(e.message, true); return false; }
  }

  function tabs() {
    document.querySelectorAll('.aff-tabs button').forEach(b => b.addEventListener('click', () => {
      document.querySelectorAll('.aff-tabs button').forEach(x => x.classList.remove('active'));
      document.querySelectorAll('.aff-panel').forEach(x => x.classList.remove('active'));
      b.classList.add('active');
      $('aff-tab-' + b.dataset.tab).classList.add('active');
      if (b.dataset.tab === 'dashboard') { loadLiveStats(); loadVisitors(); }
      if (b.dataset.tab === 'providers') loadProfiles();
      if (b.dataset.tab === 'agents') loadAgents();
      if (b.dataset.tab === 'skills') { loadSkills(); loadExtensions(); }
      if (b.dataset.tab === 'console') { loadSshProfiles(); loadSmtpProfiles(); }
      if (b.dataset.tab === 'audit') loadAudit();
    }));
  }

  async function runtime() {
    try {
      const d = await api('runtime');
      const box = $('aff-runtime');
      clear(box);
      Object.keys(d).forEach(k => {
        const c = text('article', '', 'aff-card');
        c.append(text('h3', k.split('_').join(' ')));
        c.append(text('pre', typeof d[k] === 'object' ? pretty(d[k]) : d[k]));
        box.append(c);
      });
      S.unlocked = !!d.unlocked; lockUI();
    } catch (e) { toast(e.message, true); }
  }

  /* 12 Live Statistics Magiccards & Own vs WP.org Plugin Split */
  async function loadLiveStats() {
    try {
      const d = await api('stats_live');
      const grid = $('aff-live-stats-grid');
      if (grid) {
        clear(grid);
        (d.cards || []).forEach(c => {
          const card = text('article', '', 'aff-magic-card');
          card.append(text('span', c.cat, 'aff-mc-cat'));
          card.append(text('div', String(c.value), 'aff-mc-val'));
          card.append(text('div', c.title, 'aff-mc-title'));
          card.append(text('div', c.sub, 'aff-mc-sub'));
          grid.append(card);
        });
      }
      const split = $('aff-plugin-split');
      if (split) {
        clear(split);
        const h1 = text('p', '');
        h1.append(text('strong', '🚀 Eigene Affronter / Custom Plugins (' + (d.own_list || []).length + '): '));
        h1.append(text('span', (d.own_list || []).map(p => p.name + (p.active ? ' ✅' : ' (inaktiv)')).join(', ') || 'Keine'));
        const h2 = text('p', '');
        h2.append(text('strong', '📦 WordPress.org Verzeichnis-Plugins (' + (d.wporg_list || []).length + '): '));
        h2.append(text('span', (d.wporg_list || []).map(p => p.name + (p.active ? ' ✅' : ' (inaktiv)')).join(', ') || 'Keine'));
        split.append(h1, h2);
      }
    } catch (e) { toast(e.message, true); }
  }

  async function saveStatsMap() {
    try {
      await api('stats_map_save', {
        wiki_cpt: $('aff-map-wiki').value,
        forum_cpt: $('aff-map-forum').value,
        webcatalog_cpt: $('aff-map-webcatalog').value,
        classifieds_cpt: $('aff-map-classifieds').value,
        realestate_cpt: $('aff-map-realestate').value,
        shop_cpt: $('aff-map-shop').value,
        git_cpt: $('aff-map-git').value,
        photoblog_cpt: $('aff-map-photoblog').value,
      });
      toast('CPT-Zuordnung gespeichert.');
      loadLiveStats();
    } catch (e) { toast(e.message, true); }
  }

  /* Live Visitor / Bot / AI-Bot Dashboard */
  const VIS_LABELS = { human: '👤 Mensch', search_bot: '🔎 Suchmaschinen-Robot', ai_bot: '🤖 AI-Bot', other_bot: '🕷️ Bot' };
  async function loadVisitors() {
    try {
      const d = await api('visitors_live', { filter: S.visFilter, limit: 80 });
      if ($('aff-vis-track-toggle')) $('aff-vis-track-toggle').checked = !!d.tracking;
      const sumBox = $('aff-visitors-summary');
      if (sumBox) {
        clear(sumBox);
        const items = [
          ['👤 Menschen', d.summary.human],
          ['🔎 Suchmaschinen-Robots', d.summary.search_bot],
          ['🤖 AI-Bots', d.summary.ai_bot],
          ['🕷️ Sonstige Bots', d.summary.other_bot],
          ['⏱️ Letzte 24h / Gesamt', d.last_24h + ' / ' + d.summary.total]
        ];
        items.forEach(([lbl, val]) => {
          const c = text('article', '', 'aff-card');
          c.append(text('h3', lbl));
          c.append(text('div', String(val), 'aff-vis-num'));
          sumBox.append(c);
        });
      }
      const tbody = document.querySelector('#aff-visitors-table tbody');
      if (tbody) {
        clear(tbody);
        if (!d.rows || !d.rows.length) {
          const tr = document.createElement('tr');
          const td = text('td', 'Noch keine Frontend-Zugriffe protokolliert.');
          td.colSpan = 6;
          tr.append(td); tbody.append(tr);
        } else {
          d.rows.forEach(r => {
            const tr = document.createElement('tr');
            tr.append(text('td', r.visited_at));
            const tdType = document.createElement('td');
            tdType.append(text('span', VIS_LABELS[r.visitor_type] || r.visitor_type, 'aff-vis-pill aff-vis-pill--' + r.visitor_type));
            tr.append(tdType);
            tr.append(text('td', r.agent_name));
            tr.append(text('td', r.request_path));
            tr.append(text('td', r.referer_host || '—'));
            tr.append(text('td', r.masked_ip));
            tbody.append(tr);
          });
        }
      }
    } catch (e) { /* quiet on auto poll */ }
  }

  async function fileList(path) {
    try {
      const d = await api('file_list', { path });
      $('aff-file-path').value = d.path;
      const list = $('aff-file-list'); clear(list);
      d.items.forEach(i => {
        const row = text('button', '', 'aff-file-row'); row.type = 'button';
        row.append(text('span', (i.dir ? '📁 ' : '📄 ') + i.name));
        row.append(text('small', i.dir ? 'Ordner' : Math.round(i.size / 1024) + ' KB'));
        row.addEventListener('click', () => i.dir ? fileList(i.path) : readFile(i.path));
        list.append(row);
      });
    } catch (e) { toast(e.message, true); }
  }
  async function readFile(path) {
    try {
      const d = await api('file_read', { path });
      S.file = d.path; $('aff-current-file').textContent = d.path; $('aff-editor').value = d.content;
    } catch (e) { if (e.message.includes('Step-up') && await unlock()) readFile(path); else toast(e.message, true); }
  }
  async function saveFile() {
    if (!S.file) return toast('Keine Datei geöffnet.', true);
    try {
      const d = await api('file_save', { path: S.file, content: $('aff-editor').value });
      toast('Gespeichert, SHA-256 ' + d.sha256.slice(0, 16) + '…');
    } catch (e) { if (e.message.includes('Step-up')) await unlock(); else toast(e.message, true); }
  }
  async function scan() {
    try { $('aff-scan-output').textContent = 'Scan läuft …'; $('aff-scan-output').textContent = pretty(await api('scan', { path: $('aff-file-path').value })); }
    catch (e) { toast(e.message, true); }
  }

  function renderCode(code, lang) {
    const pre = text('pre', '', 'aff-code'); pre.dataset.lang = lang || 'code';
    const c = text('code', '');
    const parts = String(code).split(/(\/\*[\s\S]*?\*\/|\/\/[^\n]*|#[^\n]*|"(?:\\.|[^"\\])*"|'(?:\\.|[^'\\])*'|\b(?:function|class|public|private|protected|return|if|else|foreach|for|while|const|let|var|new|true|false|null|array)\b|\b\d+(?:\.\d+)?\b)/g);
    parts.forEach(p => {
      const s = text('span', p);
      if (/^\s*(\/\*|\/\/|#)/.test(p)) s.className = 'tok-comment';
      else if (/^['"]/.test(p)) s.className = 'tok-string';
      else if (/^(function|class|public|private|protected|return|if|else|foreach|for|while|const|let|var|new|true|false|null|array)$/.test(p)) s.className = 'tok-key';
      else if (/^\d/.test(p)) s.className = 'tok-num';
      c.append(s);
    });
    pre.append(c); return pre;
  }
  function renderMessageContent(content) {
    const wrap = text('div', '', 'aff-gfm-msg-body');
    renderGfmToContainer(content, wrap);
    return wrap;
  }
  async function copyText(v) {
    try { await navigator.clipboard.writeText(v); toast('Kopiert.'); }
    catch (e) { const t = document.createElement('textarea'); t.value = v; document.body.append(t); t.select(); document.execCommand('copy'); t.remove(); toast('Kopiert.'); }
  }
  function noteFromMessage(m) {
    $('aff-notebook').hidden = false; $('aff-note-message').value = m.id;
    $('aff-note-title').value = (m.role === 'assistant' ? 'AI-Antwort' : 'Nachricht') + ' ' + m.created_at;
    $('aff-note-text').value = m.content; $('aff-note-text').focus();
  }
  function renderMessages(rows) {
    const box = $('aff-messages'); clear(box);
    rows.forEach(m => {
      const a = text('article', '', 'aff-message ' + m.role);
      const h = text('header', '');
      h.append(text('strong', m.role === 'assistant' ? 'AI Assistant' : 'Du'));
      h.append(text('time', m.created_at));
      h.append(button('Kopieren', () => copyText(m.content), 'button button-small'));
      h.append(button('Notebook', () => noteFromMessage(m), 'button button-small'));
      h.append(button('Export', () => exportChat(m.id), 'button button-small'));
      a.append(h, renderMessageContent(m.content)); box.append(a);
    });
    box.scrollTop = box.scrollHeight;
  }

  async function loadProfiles() {
    try {
      const d = await api('ai_profiles'); S.profiles = d.profiles;
      const list = $('aff-ai-profiles'); clear(list);
      d.profiles.forEach(p => {
        const row = text('div', '', 'aff-list-row');
        row.append(text('span', p.label + ' — ' + p.provider + ' / ' + p.model + ' — ' + p.endpoint));
        row.append(button('Test', async () => { try { const x = await api('ai_profile_test', { id: p.id }); toast(x.message + ' ' + x.reply); } catch (e) { toast(e.message, true); } }, 'button button-small'));
        row.append(button('Löschen', async () => { if (!confirm('Profil löschen?')) return; try { await api('ai_profile_delete', { id: p.id }); loadProfiles(); } catch (e) { toast(e.message, true); } }, 'button button-small'));
        list.append(row);
      });
      setSelectProfiles($('aff-chat-profile')); setSelectProfiles($('aff-agent-profile')); setSelectProfiles($('aff-media-profile'));
      loadSshProfiles(); loadSmtpProfiles(); loadAgents();
    } catch (e) { toast(e.message, true); }
  }
  function providerChanged() {
    const p = $('aff-ai-provider').value;
    $('aff-ai-endpoint').value = AFFORT.endpoints[p] || '';
    const dl = $('aff-models'); clear(dl);
    (AFFORT.models[p] || []).forEach(m => dl.append(option(m, m)));
    $('aff-ai-model').value = (AFFORT.models[p] || [])[0] || '';
  }
  async function saveProfile() {
    try {
      await api('ai_profile_save', {
        label: $('aff-ai-label').value, provider: $('aff-ai-provider').value, endpoint: $('aff-ai-endpoint').value,
        model: $('aff-ai-model').value, image_model: $('aff-ai-image-model').value, audio_model: $('aff-ai-audio-model').value,
        video_model: $('aff-ai-video-model').value, api_version: $('aff-ai-version').value, api_key: $('aff-ai-key').value
      });
      $('aff-ai-key').value = ''; toast('AI-Profil gespeichert.'); loadProfiles();
    } catch (e) { if (e.message.includes('Step-up')) await unlock(); else toast(e.message, true); }
  }

  async function projects() {
    try {
      const rows = await api('projects'); const box = $('aff-projects'); clear(box);
      rows.forEach((p, i) => {
        const b = text('button', p.name, 'aff-side-item'); b.type = 'button';
        if ((!S.project && i === 0) || S.project === +p.id) { S.project = +p.id; b.classList.add('active'); }
        b.addEventListener('click', () => { S.project = +p.id; S.chat = 0; projects(); chats(); });
        box.append(b);
      });
      if (S.project) chats();
    } catch (e) { toast(e.message, true); }
  }
  async function chats() {
    try {
      const rows = await api('chats', { project_id: S.project }); const box = $('aff-chats'); clear(box);
      rows.forEach(c => {
        const b = text('button', c.title, 'aff-side-item'); b.type = 'button';
        if (S.chat === +c.id) b.classList.add('active');
        b.addEventListener('click', () => { S.chat = +c.id; chats(); messages(); loadNotes(); });
        box.append(b);
      });
      if (!S.chat && rows.length) { S.chat = +rows[0].id; chats(); messages(); loadNotes(); }
    } catch (e) { toast(e.message, true); }
  }
  async function messages() { if (!S.chat) { renderMessages([]); return; } try { renderMessages(await api('chat_messages', { chat_id: S.chat })); } catch (e) { toast(e.message, true); } }
  async function newProject() { const n = prompt('Projektname:', AFFORT.defaultProject); if (!n) return; try { S.project = +(await api('project_create', { name: n })); S.chat = 0; projects(); } catch (e) { toast(e.message, true); } }
  async function newChat() {
    if (!S.project) return toast('Zuerst Projekt wählen.', true);
    let profile = $('aff-chat-profile').value;
    if (!profile) { const agent = S.agents.find(a => S.selectedAgents.has(a.id) && a.profile_id); profile = agent ? agent.profile_id : ''; }
    if (!profile) return toast('Zuerst AI-Profil anlegen und einem Agenten zuweisen.', true);
    const title = prompt('Chat-Titel:', 'Neuer AI-Chat'); if (title === null) return;
    try { S.chat = +(await api('chat_create', { project_id: S.project, title, profile_id: profile })); chats(); messages(); } catch (e) { toast(e.message, true); }
  }
  function parseSlashMedia(raw) {
    const t = String(raw || '').trim();
    const rules = [
      { re: /^\/(?:bild|image|img)\s+([\s\S]+)$/i, type: 'image' },
      { re: /^\/(?:video|vid|omni)\s+([\s\S]+)$/i, type: 'video' },
      { re: /^\/(?:musik|music|song|lyria)\s+([\s\S]+)$/i, type: 'music' },
      { re: /^\/(?:radio|voice|tts|podcast)\s+([\s\S]+)$/i, type: 'radio' }
    ];
    for (const r of rules) {
      const m = t.match(r.re);
      if (m) return { type: r.type, prompt: m[1].trim() };
    }
    const mode = $('aff-chat-mode') ? $('aff-chat-mode').value : 'chat';
    if (mode !== 'chat') return { type: mode, prompt: t };
    return null;
  }

  function appendChatMediaBubble(title, d) {
    const box = $('aff-messages');
    if (!box || !d) return;
    const art = text('article', '', 'aff-message assistant');
    const hdr = text('header', '');
    hdr.append(text('strong', title || 'Affronter Media Agent'), text('time', new Date().toLocaleTimeString()));
    const body = text('div', '', 'aff-msg-body');
    const mime = String(d.mime || '').toLowerCase();
    const src = d.base64 ? ('data:' + mime + ';base64,' + d.base64) : (d.url || '');
    if (d.note) body.append(text('p', d.note));
    if (d.script) {
      const sp = text('p', '📻 Radio-Skript: ' + d.script);
      sp.style.fontStyle = 'italic';
      body.append(sp);
    }
    if (mime.startsWith('image/') && src) {
      const img = document.createElement('img');
      img.src = src; img.alt = d.filename || 'AI Image';
      img.style.maxWidth = '100%'; img.style.maxHeight = '360px'; img.style.borderRadius = '10px'; img.style.display = 'block'; img.style.marginTop = '8px';
      body.append(img);
    } else if (mime.startsWith('audio/') && src) {
      const aud = document.createElement('audio');
      aud.controls = true; aud.src = src; aud.style.width = '100%'; aud.style.marginTop = '8px';
      body.append(aud);
    } else if (mime.startsWith('video/') && src) {
      const vid = document.createElement('video');
      vid.controls = true; vid.src = src; vid.style.maxWidth = '100%'; vid.style.maxHeight = '360px'; vid.style.borderRadius = '10px'; vid.style.marginTop = '8px';
      body.append(vid);
    }
    const bar = text('div', '', 'aff-row');
    bar.style.marginTop = '8px';
    if (d.base64 || d.url) {
      bar.append(button('⬇️ Download', () => download(d), 'button button-small'));
    }
    if (d.base64 && ['image/png', 'image/jpeg', 'image/webp', 'audio/wav', 'audio/mpeg', 'video/mp4'].includes(mime)) {
      bar.append(button('🖼️ In WP-Mediathek', async () => {
        try {
          const r = await api('media_save_wp', { filename: d.filename, mime: d.mime, base64: d.base64 });
          toast('In WordPress-Mediathek gespeichert (ID #' + r.id + ')!');
        } catch (err) { toast(err.message, true); }
      }, 'button button-small button-primary'));
    }
    body.append(bar);
    art.append(hdr, body);
    box.append(art);
    box.scrollTop = box.scrollHeight;
  }

  async function pollChatVideo(profile, jobId, attempt = 0) {
    if (attempt >= 72) throw new Error('Video-Job läuft weiter im Hintergrund (' + jobId + ').');
    await new Promise(r => setTimeout(r, 5000));
    const d = await api('media_poll', { profile_id: profile, job_id: jobId });
    if (d.status === 'done') {
      appendChatMediaBubble('🎬 Chat-Video fertig', d);
      return;
    }
    if (d.status === 'failed') throw new Error(d.message || 'Video-Job fehlgeschlagen.');
    return pollChatVideo(profile, jobId, attempt + 1);
  }

  async function generateChatMedia(mediaType, promptText, overrideProfile, agentLabel) {
    if (!S.chat) { await newChat(); if (!S.chat) return; }
    let profile = overrideProfile || ($('aff-chat-profile') ? $('aff-chat-profile').value : '');
    if (!profile && S.selectedAgents.size) {
      const firstAg = (S.agents || []).find(a => S.selectedAgents.has(a.id) && a.profile_id);
      if (firstAg) profile = firstAg.profile_id;
    }
    if (!profile) return toast('Einzelagent-Profil oder Team-Agent mit AI-Profil wählen.', true);
    const btn = $('aff-send'); if (btn) btn.disabled = true;
    try {
      toast((agentLabel ? agentLabel + ': ' : '') + 'Chat-Media (' + mediaType + ') wird erzeugt …');
      const res = await api('chat_media', {
        chat_id: S.chat,
        profile_id: profile,
        media_type: mediaType,
        prompt: promptText,
        radio_preset: $('aff-chat-radio-preset') ? $('aff-chat-radio-preset').value : 'radio-fm',
        persist: $('aff-chat-persist').checked ? '1' : '0'
      });
      await messages();
      if (res && res.media) {
        const titlePrefix = agentLabel ? (agentLabel + ' · ') : '';
        if (res.media.job && res.media.job_id) {
          appendChatMediaBubble(titlePrefix + '⏳ Chat-Video gestartet', res.media);
          await pollChatVideo(profile, res.media.job_id);
        } else {
          appendChatMediaBubble(titlePrefix + '🎨 Chat-Media (' + mediaType.toUpperCase() + ')', res.media);
        }
      }
    } catch (e) {
      toast(e.message, true);
      const box = $('aff-messages');
      if (box) {
        const errArt = text('article', '', 'aff-message assistant');
        errArt.style.borderLeftColor = '#b42318';
        errArt.append(text('strong', '⚠️ Medien-Fehler (' + mediaType + ')'), text('p', e.message));
        box.append(errArt);
        box.scrollTop = box.scrollHeight;
      }
    }
    finally { if (btn) btn.disabled = false; }
  }

  async function send() {
    const p = $('aff-prompt').value.trim(); if (!p) return;
    const mediaReq = parseSlashMedia(p);
    if (mediaReq) {
      $('aff-prompt').value = '';
      return generateChatMedia(mediaReq.type, mediaReq.prompt);
    }
    if (!S.chat) { await newChat(); if (!S.chat) return; }
    if (!$('aff-chat-profile').value) return toast('Einzelagent-Profil wählen.', true);
    const btn = $('aff-send'); btn.disabled = true;
    try { $('aff-prompt').value = ''; await api('chat_send', { chat_id: S.chat, profile_id: $('aff-chat-profile').value, prompt: p, persist: $('aff-chat-persist').checked ? '1' : '0' }); await messages(); }
    catch (e) { toast(e.message, true); } finally { btn.disabled = false; }
  }
  async function teamSend() {
    const p = $('aff-prompt').value.trim(); if (!p) return;
    if (!S.selectedAgents.size) return toast('Mindestens einen Agenten-Tab wählen.', true);
    if (!S.chat) { await newChat(); if (!S.chat) return; }
    const mediaReq = parseSlashMedia(p);
    if (mediaReq) {
      $('aff-prompt').value = '';
      const activeAgents = (S.agents || []).filter(a => S.selectedAgents.has(a.id));
      for (const ag of activeAgents) {
        const pid = ag.profile_id || ($('aff-chat-profile') ? $('aff-chat-profile').value : '');
        const agPrompt = ag.name ? (mediaReq.prompt + ' [Agent-Rolle: ' + ag.name + (ag.role ? ' — ' + ag.role : '') + ']') : mediaReq.prompt;
        await generateChatMedia(mediaReq.type, agPrompt, pid, ag.name || 'Agent');
      }
      return;
    }
    const btn = $('aff-team-send'); btn.disabled = true;
    try {
      $('aff-prompt').value = '';
      const d = await api('team_send', { chat_id: S.chat, agent_ids: JSON.stringify([...S.selectedAgents]), prompt: p, persist: $('aff-chat-persist').checked ? '1' : '0' });
      await messages();
      if (d.warnings && d.warnings.length) toast(d.warnings.join(' | '), true);
      else toast(d.responses.length + ' Agentenantwort(en) gespeichert.');
    } catch (e) { toast(e.message, true); } finally { btn.disabled = false; }
  }
  async function exportChat(mid = 0) {
    if (!S.chat) return toast('Kein Chat gewählt.', true);
    try { download(await api('chat_export', { chat_id: S.chat, message_id: mid, format: $('aff-export-format').value })); } catch (e) { toast(e.message, true); }
  }
  async function deleteChat() {
    if (!S.chat || !confirm('Chat und alle verschlüsselten Nachrichten löschen?')) return;
    try { await api('chat_delete', { chat_id: S.chat }); S.chat = 0; chats(); renderMessages([]); }
    catch (e) { if (e.message.includes('Step-up')) await unlock(); else toast(e.message, true); }
  }

  /* Agent Avatars + GFM Editor Helpers */
  function buildAvatarEl(a) {
    const box = text('span', '', 'aff-avatar-badge');
    box.style.borderColor = a.color || '#315ad8';
    const type = a.avatar_type || 'emoji';
    if ((type === 'upload' || type === 'gravatar' || type === 'favatar') && a.avatar_resolved_url) {
      const img = document.createElement('img');
      img.src = a.avatar_resolved_url;
      img.alt = a.name || '';
      box.append(img);
    } else if (type === 'initials') {
      const ini = (a.name || 'AI').split(/\s+/).map(w => w[0] || '').join('').slice(0, 2).toUpperCase();
      box.textContent = ini;
      box.style.background = a.color || '#315ad8';
      box.style.color = '#fff';
    } else {
      box.textContent = a.avatar_emoji || '🤖';
    }
    return box;
  }

  function updateAvatarPreview() {
    const prev = $('aff-agent-avatar-preview');
    if (!prev) return;
    clear(prev);
    const type = $('aff-agent-avatar-type').value;
    const url = $('aff-agent-avatar-url').value.trim();
    const emoji = $('aff-agent-avatar-emoji').value.trim() || '🤖';
    const name = $('aff-agent-name').value.trim() || 'AI';
    prev.style.background = ''; prev.style.color = '';
    if ((type === 'upload' || type === 'favatar') && url) {
      const img = document.createElement('img'); img.src = url; img.alt = 'Avatar'; prev.append(img);
    } else if (type === 'favatar' && AFFORT.siteIcon) {
      const img = document.createElement('img'); img.src = AFFORT.siteIcon; img.alt = 'Favatar'; prev.append(img);
    } else if (type === 'initials') {
      prev.textContent = name.split(/\s+/).map(w => w[0] || '').join('').slice(0, 2).toUpperCase();
      prev.style.background = $('aff-agent-color').value || '#315ad8';
      prev.style.color = '#fff';
    } else if (type === 'gravatar') {
      prev.textContent = 'Gravatar';
      prev.style.fontSize = '12px';
    } else {
      prev.textContent = emoji;
      prev.style.fontSize = '26px';
    }
  }

  function updateGfmStats() {
    const ta = $('aff-agent-instructions');
    const st = $('aff-gfm-stats');
    if (!ta || !st) return;
    const v = ta.value;
    const words = v.trim() ? v.trim().split(/\s+/).length : 0;
    st.textContent = words + ' Wörter · ' + v.length + ' / 24.000 Zeichen';
  }

  function setGfmMode(mode) {
    S.gfmMode = mode;
    document.querySelectorAll('.aff-gfm-mode').forEach(b => {
      const active = b.dataset.mode === mode;
      b.classList.toggle('active', active);
      b.classList.toggle('button-primary', active);
    });
    const ta = $('aff-agent-instructions');
    const tb = $('aff-gfm-toolbar');
    const pv = $('aff-agent-gfm-preview');
    if (mode === 'preview') {
      ta.hidden = true; tb.hidden = true; pv.hidden = false;
      renderGfmToContainer(ta.value, pv);
    } else {
      ta.hidden = false; tb.hidden = (mode === 'source'); pv.hidden = true;
      ta.classList.toggle('aff-source-mode', mode === 'source');
    }
  }

  function insertIntoInstructions(wrapSpec, rawInsert) {
    const ta = $('aff-agent-instructions');
    const start = ta.selectionStart || 0, end = ta.selectionEnd || 0;
    const val = ta.value;
    const sel = val.slice(start, end);
    let rep = '';
    if (rawInsert) { rep = rawInsert; }
    else if (wrapSpec) {
      const parts = wrapSpec.split('|');
      rep = (parts[0] || '') + (sel || 'Text') + (parts[1] || '');
    }
    ta.value = val.slice(0, start) + rep + val.slice(end);
    ta.focus();
    ta.selectionStart = ta.selectionEnd = start + rep.length;
    updateGfmStats();
  }

  function renderAgentSkills(selected = []) {
    const box = $('aff-agent-skills'); clear(box);
    S.skills.forEach(s => {
      const l = text('label', '');
      const c = document.createElement('input'); c.type = 'checkbox'; c.value = s.id; c.checked = selected.includes(s.id);
      l.append(c, text('span', s.name)); box.append(l);
    });
  }

  function resetAgent() {
    ['aff-agent-id', 'aff-agent-name', 'aff-agent-role', 'aff-agent-instructions', 'aff-agent-avatar-email', 'aff-agent-avatar-url'].forEach(id => { if ($(id)) $(id).value = ''; });
    $('aff-agent-web').checked = false; $('aff-agent-dashboard').checked = false;
    $('aff-agent-color').value = '#315ad8'; $('aff-agent-profile').value = '';
    $('aff-agent-avatar-type').value = 'emoji'; $('aff-agent-avatar-emoji').value = '🤖'; $('aff-agent-avatar-att').value = '0';
    renderAgentSkills([]);
    updateAvatarPreview();
    updateGfmStats();
    setGfmMode('markdown');
  }

  function editAgent(a) {
    $('aff-agent-id').value = a.id;
    $('aff-agent-name').value = a.name;
    $('aff-agent-role').value = a.role;
    $('aff-agent-instructions').value = a.instructions;
    $('aff-agent-profile').value = a.profile_id || '';
    $('aff-agent-web').checked = !!a.web_search;
    $('aff-agent-dashboard').checked = !!a.dashboard_context;
    $('aff-agent-color').value = a.color || '#315ad8';
    $('aff-agent-avatar-type').value = a.avatar_type || 'emoji';
    $('aff-agent-avatar-emoji').value = a.avatar_emoji || '🤖';
    $('aff-agent-avatar-att').value = a.avatar_attachment_id || 0;
    $('aff-agent-avatar-email').value = a.avatar_email || '';
    $('aff-agent-avatar-url').value = a.avatar_resolved_url || a.avatar_url || '';
    renderAgentSkills(a.skills || []);
    updateAvatarPreview();
    updateGfmStats();
    if (S.gfmMode === 'preview') setGfmMode('preview');
  }

  async function loadAgents() {
    try {
      const d = await api('agents'); S.agents = d.agents; S.skills = d.skills;
      const list = $('aff-agents'), tabsBox = $('aff-team-tabs');
      clear(list); clear(tabsBox);
      S.agents.forEach(a => {
        const tab = text('label', '', 'aff-agent-tab');
        const c = document.createElement('input'); c.type = 'checkbox'; c.checked = S.selectedAgents.has(a.id);
        c.addEventListener('change', () => {
          if (c.checked) {
            if (S.selectedAgents.size >= MAX_AGENTS) { c.checked = false; return toast('Maximal ' + MAX_AGENTS + ' Agenten.', true); }
            S.selectedAgents.add(a.id);
          } else S.selectedAgents.delete(a.id);
        });
        tab.append(c, buildAvatarEl(a), text('span', a.name));
        tabsBox.append(tab);

        const row = text('div', '', 'aff-list-row');
        const left = text('span', '');
        left.style.display = 'inline-flex'; left.style.alignItems = 'center'; left.style.gap = '10px';
        left.append(buildAvatarEl(a), text('strong', a.name), text('small', ' — ' + a.role + (a.profile_id ? '' : ' — Profil fehlt')));
        row.append(left);
        row.append(button('Bearbeiten', () => editAgent(a), 'button button-small'));
        row.append(button('Löschen', async () => {
          if (!confirm('Agent löschen?')) return;
          try { await api('agent_delete', { id: a.id }); S.selectedAgents.delete(a.id); loadAgents(); }
          catch (e) { if (e.message.includes('Step-up')) await unlock(); else toast(e.message, true); }
        }, 'button button-small'));
        list.append(row);
      });
      renderAgentSkills([]);
    } catch (e) { toast(e.message, true); }
  }

  async function saveAgent() {
    const selected = [...document.querySelectorAll('#aff-agent-skills input:checked')].map(x => x.value);
    try {
      await api('agent_save', {
        id: $('aff-agent-id').value,
        name: $('aff-agent-name').value,
        role: $('aff-agent-role').value,
        instructions: $('aff-agent-instructions').value,
        profile_id: $('aff-agent-profile').value,
        skills: JSON.stringify(selected),
        web_search: $('aff-agent-web').checked ? '1' : '0',
        dashboard_context: $('aff-agent-dashboard').checked ? '1' : '0',
        color: $('aff-agent-color').value,
        avatar_type: $('aff-agent-avatar-type').value,
        avatar_emoji: $('aff-agent-avatar-emoji').value,
        avatar_attachment_id: $('aff-agent-avatar-att').value,
        avatar_email: $('aff-agent-avatar-email').value,
        avatar_url: $('aff-agent-avatar-url').value
      });
      toast('Agent gespeichert.'); resetAgent(); loadAgents();
    } catch (e) { toast(e.message, true); }
  }

  async function loadSkills() {
    try {
      S.skills = await api('skills'); const box = $('aff-skills'); clear(box);
      S.skills.forEach(s => {
        const row = text('div', '', 'aff-list-row');
        row.append(text('span', s.name + ' — ' + (s.description || '') + ' — v' + s.version));
        row.append(button('Löschen', async () => {
          if (!confirm('Skill löschen und von Agenten lösen?')) return;
          try { await api('skill_delete', { id: s.id }); loadSkills(); loadAgents(); }
          catch (e) { if (e.message.includes('Step-up')) await unlock(); else toast(e.message, true); }
        }, 'button button-small'));
        box.append(row);
      });
    } catch (e) { toast(e.message, true); }
  }
  async function importZip(kind) {
    const input = $(kind === 'skill' ? 'aff-skill-file' : 'aff-extension-file');
    if (!input.files[0]) return toast('ZIP-Datei wählen.', true);
    try { await api(kind + '_import', { archive: input.files[0] }); input.value = ''; toast(kind === 'skill' ? 'Skill importiert.' : 'Extension importiert.'); kind === 'skill' ? loadSkills() : loadExtensions(); }
    catch (e) { if (e.message.includes('Step-up')) await unlock(); else toast(e.message, true); }
  }
  async function loadExtensions() {
    try {
      const rows = await api('extensions'); const box = $('aff-extensions'); if (!box) return; clear(box);
      rows.forEach(x => {
        const c = text('article', '', 'aff-card aff-ext-mini');
        const head = text('div', '', 'aff-pill-group');
        head.style.marginBottom = '6px';
        head.append(text('span', (x.icon || '🧩') + ' ' + (x.category_label || x.type), 'aff-pill aff-pill--cat'));
        if (x.is_new) head.append(text('span', '🆕 NEU v3.0', 'aff-pill aff-pill--new'));
        c.append(head, text('h3', x.name), text('p', x.description));
        const chips = text('div', '', 'aff-chip-row');
        (x.chips || []).slice(0, 4).forEach(ch => chips.append(text('span', ch, 'aff-chip')));
        c.append(chips);
        const foot = text('div', '', 'aff-row');
        foot.style.marginTop = '10px';
        const l = text('label', ''); const t = document.createElement('input'); t.type = 'checkbox'; t.checked = !!x.enabled;
        t.addEventListener('change', async () => {
          try { await api('extension_toggle', { id: x.id, enabled: t.checked ? '1' : '0' }); toast('Extension-Status gespeichert.'); }
          catch (e) { t.checked = !t.checked; if (e.message.includes('Step-up')) await unlock(); else toast(e.message, true); }
        });
        l.append(t, text('span', ' Aktiv'));
        foot.append(l);
        if (AFFORT.marketplaceUrl) {
          const a = text('a', 'Im Marketplace →', 'button button-small');
          a.href = AFFORT.marketplaceUrl;
          foot.append(a);
        }
        c.append(foot); box.append(c);
      });
    } catch (e) { toast(e.message, true); }
  }
  async function loadNotes() {
    if (!S.chat) return;
    try {
      const rows = await api('notes', { chat_id: S.chat }); const box = $('aff-notes'); clear(box);
      rows.forEach(n => {
        const c = text('article', '', 'aff-note-card');
        c.append(text('strong', n.title), text('small', n.tags), text('p', n.note));
        c.append(button('Löschen', async () => {
          if (!confirm('Notiz löschen?')) return;
          try { await api('note_delete', { id: n.id }); loadNotes(); }
          catch (e) { if (e.message.includes('Step-up')) await unlock(); else toast(e.message, true); }
        }, 'button button-small'));
        box.append(c);
      });
    } catch (e) { toast(e.message, true); }
  }
  async function saveNote() {
    if (!S.chat) return toast('Zuerst Chat wählen.', true);
    try {
      await api('note_save', { chat_id: S.chat, message_id: $('aff-note-message').value, title: $('aff-note-title').value, note: $('aff-note-text').value, tags: $('aff-note-tags').value });
      $('aff-note-title').value = ''; $('aff-note-tags').value = ''; $('aff-note-text').value = ''; $('aff-note-message').value = '0';
      toast('Notiz verschlüsselt gespeichert.'); loadNotes();
    } catch (e) { toast(e.message, true); }
  }

  const MEDIA_PRESETS = {
    impressum: {
      type: 'image', aspect_ratio: '21:9', image_size: '2K', mime_type: 'image/jpeg', background: 'opaque', model: 'gemini-nano-banana-2.1',
      prompt: 'Photorealistic editorial architectural hero photograph for the corporate legal notice (Impressum) page of "Affronter II | AI-Development and Digital Services GmbH" in Herford, Germany (Leopoldstraße 2–8). Sleek European glass-and-brick tech headquarters facade glowing at dusk, subtle deep space blue (#0d2142) and Mars rust terracotta (#b84a2a) accent lighting inside a clean glass atrium showing holographic AI governance shields, §5 DDG & GDPR compliance geometry, and a subtle orbital Mars-Sol globe reflection. Ultra-crisp editorial photography, balanced wide 21:9 composition, no random distorted text.'
    },
    'mars-svg': {
      type: 'svg', aspect_ratio: '16:9', image_size: '2K', mime_type: 'image/png', background: 'transparent', model: 'gemini-nano-banana-3',
      prompt: 'Clean layered vector illustration of the Affronter Computing Planet Mars Sol architecture emblem: deep ocean navy (#0d2142), Mars terracotta (#b84a2a), ochre (#d68b38), crisp geometric orbit rings, server constellation nodes, flat modern enterprise tech badge.'
    },
    'tts-dialog': {
      type: 'speech', voice: 'Kore', style: 'warm and authoritative', model: 'gemini-3.8-flash-tts',
      prompt: 'Michelle: Willkommen im Affronter Cloud AI-Ecosystem! <short pause> Heute zeigen wir unsere Zero-Trust WordPress Konsole direkt vom Computing Planet Mars.\nFortress: Alle zwölf Statistik-Magiccards, der SMTP-TLS-Pin und Gemini Nano Banana 3 laufen produktiv und DSGVO-konform.'
    },
    'radio-mars-spot': {
      type: 'radio', voice: 'Charon', radio_preset: 'radio-mars', style: 'atmospheric late-night Mars Sol 104.8 Orbital Radio DJ voice', model: 'gemini-3.8-flash-tts',
      prompt: 'Willkommen bei Mars Sol 104.8 — dem Nachtstudio aus dem Affronter Cloud AI-Ecosystem. Direkt aus Herford in Westfalen bis zum Computing Planet Mars: sicherer Code, Nano Banana 3 Grafik und globale 20-Sprachen-Power.'
    },
    lyria: {
      type: 'music', model: 'lyria-4',
      prompt: 'Create a 90-second uplifting cosmic corporate synthwave instrumental track at 112 BPM in A minor: warm analog arpeggios, crisp electronic percussion, deep atmospheric Mars desert pads, futuristic optimistic tech reveal.'
    },
    'omni-video': {
      type: 'video', aspect_ratio: '16:9', image_size: '720P', model: 'gemini-omni-1.2-flash',
      prompt: 'Smooth cinematic tracking shot across a futuristic European AI engineering bridge in deep blue and warm Mars terracotta light, subtle golden data streams orbiting a translucent hologram of Planet Mars, calm ambient electronic pulse.'
    },
    decision: {
      type: 'decision', model: 'gemini-decision-2',
      prompt: 'Frage: Enthält dieser Text alle Pflichtangaben für ein deutsches GmbH-Impressum nach § 5 DDG (Firma, Rechtsform, Vertretung, Ladungsfähige Anschrift, elektronische Kontaktaufnahme, USt-IdNr.)?\nAffronter II | AI-Development and Digital Services GmbH, Geschäftsführung: Michelle-Sandra Affronter II, Leopoldstraße 2–8, 32051 Herford, Deutschland, E-Mail: legal@affronter-group.com, USt-IdNr.: DE319479453.'
    }
  };

  function renderMediaStage(d) {
    S.lastMedia = d || null;
    const stage = $('aff-media-stage'), body = $('aff-media-stage-body'), wpBtn = $('aff-media-stage-wp');
    if (!stage || !body || !d) return;
    clear(body);
    const mime = String(d.mime || '').toLowerCase();
    const src = d.base64 ? ('data:' + mime + ';base64,' + d.base64) : (d.url || '');
    const wpAllowed = ['image/png', 'image/jpeg', 'image/webp', 'audio/wav', 'audio/mpeg', 'video/mp4'].includes(mime) && !!d.base64;
    if (wpBtn) wpBtn.hidden = !wpAllowed;
    $('aff-media-stage-title').textContent = (d.filename || 'Medienausgabe') + (mime ? ' (' + mime + ')' : '');

    if (d.script) {
      const sp = text('p', 'Radio-Skript: ' + d.script, 'aff-muted');
      sp.style.marginBottom = '8px';
      body.append(sp);
    }

    if (mime.startsWith('image/') && src) {
      const img = document.createElement('img');
      img.src = src;
      img.alt = d.filename || 'Generated preview';
      img.style.maxWidth = '100%';
      img.style.maxHeight = '420px';
      img.style.borderRadius = '10px';
      img.style.border = '1px solid rgba(13,33,66,.2)';
      body.append(img);
    } else if (mime.startsWith('audio/') && src) {
      const aud = document.createElement('audio');
      aud.controls = true;
      aud.src = src;
      aud.style.width = '100%';
      body.append(aud);
    } else if (mime.startsWith('video/') && src) {
      const vid = document.createElement('video');
      vid.controls = true;
      vid.src = src;
      vid.style.maxWidth = '100%';
      vid.style.maxHeight = '420px';
      vid.style.borderRadius = '10px';
      body.append(vid);
    } else if (d.base64 && (mime.includes('markdown') || mime.includes('json') || mime.includes('text'))) {
      try {
        const txt = decodeURIComponent(escape(atob(d.base64)));
        const pre = text('pre', txt.slice(0, 12000), 'aff-output');
        body.append(pre);
      } catch (err) { body.append(text('p', d.note || 'Ausgabe bereit zum Download.')); }
    } else {
      body.append(text('p', d.note || 'Ausgabe bereit.'));
    }
    stage.hidden = false;
  }

  async function saveStageToWpMedia() {
    const d = S.lastMedia;
    if (!d || !d.base64) return toast('Keine speicherbare Mediendatei geladen.', true);
    const btn = $('aff-media-stage-wp');
    if (btn) btn.disabled = true;
    try {
      const r = await api('media_save_wp', { filename: d.filename, mime: d.mime, base64: d.base64 });
      toast('In WordPress-Mediathek gespeichert (ID #' + r.id + ')!');
      $('aff-media-output').textContent += '\nWP-Mediathek ID #' + r.id + ': ' + (r.url || '');
    } catch (e) { toast(e.message, true); }
    finally { if (btn) btn.disabled = false; }
  }

  async function pollMedia(profile, job, attempt = 0) {
    if (attempt >= 72) throw new Error('Asynchroner Job läuft weiter im Hintergrund (' + job + ').');
    await new Promise(r => setTimeout(r, 5000));
    const d = await api('media_poll', { profile_id: profile, job_id: job });
    $('aff-media-output').textContent = 'Job-Status: ' + d.status + ' (' + (attempt + 1) + '/72)';
    if (d.status === 'done') {
      $('aff-media-output').textContent = d.note || ('Datei bereit: ' + d.filename);
      renderMediaStage(d);
      download(d);
      return;
    }
    if (d.status === 'failed') throw new Error(d.message || 'Medien-Job fehlgeschlagen.');
    return pollMedia(profile, job, attempt + 1);
  }
  async function mediaGenerate() {
    const profile = $('aff-media-profile').value;
    if (!profile) return toast('AI-Profil wählen.', true);
    const btn = $('aff-media-generate'); if (btn) btn.disabled = true;
    try {
      $('aff-media-output').textContent = 'Erzeugung läuft (bei Nano Banana 3 / Lyria 4 / Omni 1.2 bitte bis zu 60–120s Geduld) …';
      const d = await api('media_generate', {
        profile_id: profile,
        type: $('aff-media-type').value,
        prompt: $('aff-media-prompt').value,
        model_override: $('aff-media-model-override') ? $('aff-media-model-override').value : '',
        aspect_ratio: $('aff-media-aspect') ? $('aff-media-aspect').value : '16:9',
        image_size: $('aff-media-size') ? $('aff-media-size').value : '2K',
        background: $('aff-media-bg') ? $('aff-media-bg').value : 'auto',
        mime_type: $('aff-media-mime') ? $('aff-media-mime').value : 'image/png',
        voice: $('aff-media-voice') ? $('aff-media-voice').value : 'Kore',
        style: $('aff-media-style') ? $('aff-media-style').value : 'warm and authoritative',
        radio_preset: $('aff-media-radio-preset') ? $('aff-media-radio-preset').value : 'radio-fm',
        radio_script: ($('aff-media-radio-script') && $('aff-media-radio-script').checked) ? '1' : '0'
      });
      if (d.job) { $('aff-media-output').textContent = (d.note || 'Job gestartet: ') + ' [' + d.job_id + ']'; await pollMedia(profile, d.job_id); return; }
      $('aff-media-output').textContent = d.note || ('Datei bereit: ' + d.filename);
      renderMediaStage(d);
      download(d);
    } catch (e) { $('aff-media-output').textContent = e.message; toast(e.message, true); }
    finally { if (btn) btn.disabled = false; }
  }

  function applyI18nLabels(dict) {
    if (!dict) return;
    const tAi = document.querySelector('.aff-tabs button[data-tab="ai"]');
    const tMedia = document.querySelector('.aff-tabs button[data-tab="media"]');
    if (tAi && dict.tab_ai) tAi.textContent = dict.tab_ai;
    if (tMedia && dict.tab_media) tMedia.textContent = dict.tab_media;
    const cm = $('aff-chat-mode');
    if (cm) {
      const mMap = { chat: dict.chat_mode_chat, image: dict.chat_mode_image, video: dict.chat_mode_video, music: dict.chat_mode_music, radio: dict.chat_mode_radio };
      Array.from(cm.options).forEach(opt => { if (mMap[opt.value]) opt.textContent = mMap[opt.value]; });
    }
    const pairs = [
      ['aff-mic-text', dict.mic_to_text], ['aff-mic-image', dict.mic_to_image], ['aff-mic-video', dict.mic_to_video],
      ['aff-mic-radio', dict.mic_to_radio], ['aff-mic-music', dict.mic_to_music],
      ['aff-chat-mic-text', dict.mic_to_text], ['aff-chat-mic-image', dict.mic_to_image], ['aff-chat-mic-video', dict.mic_to_video],
      ['aff-chat-mic-radio', dict.mic_to_radio], ['aff-chat-mic-music', dict.mic_to_music]
    ];
    pairs.forEach(([id, lbl]) => { const el = $(id); if (el && lbl) el.textContent = lbl; });
  }

  function blobToBase64(blob) {
    return new Promise((resolve, reject) => {
      const reader = new FileReader();
      reader.onload = () => {
        const res = String(reader.result || '');
        const idx = res.indexOf(',');
        resolve(idx >= 0 ? res.slice(idx + 1) : res);
      };
      reader.onerror = () => reject(new Error('Audio-Lesefehler.'));
      reader.readAsDataURL(blob);
    });
  }

  function createMicController(cfg) {
    let recorder = null;
    let stream = null;
    let chunks = [];
    let lastBlob = null;
    let lastMime = 'audio/webm';
    let lastSpeechText = '';

    const recBtn = $(cfg.recordId);
    const statusEl = $(cfg.statusId);
    const actionIds = [cfg.textId, cfg.imageId, cfg.videoId, cfg.radioId, cfg.musicId];
    if (!recBtn) return;

    function setActionsEnabled(en) {
      actionIds.forEach(id => { const b = $(id); if (b) b.disabled = !en; });
    }

    function stopTracks() {
      if (stream) {
        stream.getTracks().forEach(t => t.stop());
        stream = null;
      }
    }

    recBtn.onclick = async () => {
      if (recorder && recorder.state === 'recording') {
        recorder.stop();
        recBtn.textContent = (AFFORT.i18n && AFFORT.i18n.mic_record) || '🎙️ Aufnahme';
        return;
      }
      if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        const SR = window.SpeechRecognition || window.webkitSpeechRecognition;
        if (!SR) return toast('Browser-Mikrofon (HTTPS/MediaDevices) nicht verfügbar.', true);
        const sr = new SR();
        sr.lang = AFFORT.lang === 'en' ? 'en-US' : 'de-DE';
        if (statusEl) statusEl.textContent = 'Live-Spracherkennung aktiv …';
        sr.onresult = ev => {
          lastSpeechText = Array.from(ev.results).map(r => r[0].transcript).join(' ').trim();
          setActionsEnabled(!!lastSpeechText);
          if (statusEl) statusEl.textContent = 'Erkannt: "' + lastSpeechText.slice(0, 60) + '"';
        };
        sr.onerror = () => toast('Spracherkennung fehlgeschlagen.', true);
        sr.start();
        return;
      }
      try {
        stream = await navigator.mediaDevices.getUserMedia({ audio: true });
        chunks = [];
        lastBlob = null;
        lastSpeechText = '';
        const pref = ['audio/webm;codecs=opus', 'audio/webm', 'audio/ogg;codecs=opus', 'audio/mp4'].find(m => window.MediaRecorder && MediaRecorder.isTypeSupported(m)) || '';
        recorder = pref ? new MediaRecorder(stream, { mimeType: pref }) : new MediaRecorder(stream);
        lastMime = recorder.mimeType || pref || 'audio/webm';
        recorder.ondataavailable = ev => { if (ev.data && ev.data.size > 0) chunks.push(ev.data); };
        recorder.onstop = () => {
          stopTracks();
          lastBlob = new Blob(chunks, { type: lastMime });
          setActionsEnabled(lastBlob.size > 0);
          if (statusEl) statusEl.textContent = 'Aufnahme bereit (' + Math.round(lastBlob.size / 1024) + ' KB) — Ziel wählen!';
        };
        recorder.start();
        recBtn.textContent = (AFFORT.i18n && AFFORT.i18n.mic_stop) || '⏹ Stopp';
        if (statusEl) statusEl.textContent = '🔴 Aufnahme läuft … erneut klicken zum Stoppen';
      } catch (err) {
        stopTracks();
        toast('Mikrofonzugriff abgelehnt oder nicht verfügbar: ' + err.message, true);
      }
    };

    async function transcribeAndRun(target) {
      const profile = $(cfg.profileId) ? $(cfg.profileId).value : '';
      if (!profile) return toast('Zuerst AI-Profil wählen (Google Gemini für Transkription).', true);
      setActionsEnabled(false);
      try {
        let promptText = lastSpeechText;
        if (!promptText && lastBlob) {
          if (statusEl) statusEl.textContent = '⏳ Gemini Transcribe 1 transkribiert …';
          const b64 = await blobToBase64(lastBlob);
          const tr = await api('media_transcribe', { profile_id: profile, audio_b64: b64, mime_type: lastMime });
          promptText = (tr && tr.text) ? tr.text.trim() : '';
        }
        if (!promptText) throw new Error('Kein gesprochener Text erkannt.');
        if (statusEl) statusEl.textContent = '✓ Transkribiert: "' + promptText.slice(0, 70) + '"';
        await cfg.onTranscript(target, promptText);
      } catch (e) {
        if (statusEl) statusEl.textContent = e.message;
        toast(e.message, true);
      } finally {
        setActionsEnabled(!!lastBlob || !!lastSpeechText);
      }
    }

    if ($(cfg.textId)) $(cfg.textId).onclick = () => transcribeAndRun('text');
    if ($(cfg.imageId)) $(cfg.imageId).onclick = () => transcribeAndRun('image');
    if ($(cfg.videoId)) $(cfg.videoId).onclick = () => transcribeAndRun('video');
    if ($(cfg.radioId)) $(cfg.radioId).onclick = () => transcribeAndRun('radio');
    if ($(cfg.musicId)) $(cfg.musicId).onclick = () => transcribeAndRun('music');
  }

  function initMicControllers() {
    createMicController({
      recordId: 'aff-mic-record',
      statusId: 'aff-mic-status',
      profileId: 'aff-media-profile',
      textId: 'aff-mic-text',
      imageId: 'aff-mic-image',
      videoId: 'aff-mic-video',
      radioId: 'aff-mic-radio',
      musicId: 'aff-mic-music',
      onTranscript: async (target, txt) => {
        if ($('aff-media-prompt')) $('aff-media-prompt').value = txt;
        if (target === 'text') return toast('Diktat in Media-Prompt eingefügt.');
        if ($('aff-media-type')) $('aff-media-type').value = target;
        if (target === 'radio' && $('aff-media-radio-script')) $('aff-media-radio-script').checked = true;
        await mediaGenerate();
      }
    });
    createMicController({
      recordId: 'aff-chat-mic-record',
      statusId: 'aff-chat-mic-status',
      profileId: 'aff-chat-profile',
      textId: 'aff-chat-mic-text',
      imageId: 'aff-chat-mic-image',
      videoId: 'aff-chat-mic-video',
      radioId: 'aff-chat-mic-radio',
      musicId: 'aff-chat-mic-music',
      onTranscript: async (target, txt) => {
        if ($('aff-prompt')) $('aff-prompt').value = txt;
        if (target === 'text') return toast('Spracheingabe in Chat-Eingabe eingefügt.');
        await generateChatMedia(target, txt);
      }
    });
  }

  async function consoleCaps() {
    try {
      const d = await api('console_caps'); $('aff-console-note').textContent = d.capabilities.message;
      const s = $('aff-local-command'); clear(s); Object.keys(d.commands).forEach(k => s.append(option(k, d.commands[k])));
      $('aff-sftp-test').disabled = !d.capabilities.sftp; $('aff-remote-shell').hidden = !d.capabilities.remote_shell;
    } catch (e) { toast(e.message, true); }
  }
  async function runLocal() {
    try { $('aff-console-output').textContent = pretty(await api('console_run', { command: $('aff-local-command').value })); }
    catch (e) { if (e.message.includes('Step-up')) await unlock(); else toast(e.message, true); }
  }
  async function loadSshProfiles(selectId = '') {
    try {
      const prev = selectId || ($('aff-ssh-profile') ? $('aff-ssh-profile').value : '');
      const rows = await api('ssh_profiles'); const s = $('aff-ssh-profile'); clear(s);
      s.append(option('', '— SFTP-Profil wählen —'));
      rows.forEach(p => s.append(option(p.id, p.label + ' · ' + p.host + ':' + p.port + ' · ' + p.fingerprint_type)));
      if (prev && rows.some(p => p.id === prev)) { s.value = prev; }
      else if (rows.length === 1) { s.value = rows[0].id; }
    } catch (e) { toast(e.message, true); }
  }
  async function saveSsh() {
    try {
      const newId = await api('ssh_profile_save', { label: $('aff-ssh-label').value, host: $('aff-ssh-host').value, port: $('aff-ssh-port').value, username: $('aff-ssh-user').value, password: $('aff-ssh-password').value, fingerprint: $('aff-ssh-fp').value });
      $('aff-ssh-password').value = ''; toast('SFTP/SSH-Profil verschlüsselt gespeichert.'); loadSshProfiles(typeof newId === 'string' ? newId : '');
    } catch (e) { if (e.stepUp) { if (await unlock()) return saveSsh(); return; } toast(e.message, true); }
  }
  async function testSftp() {
    if (!$('aff-ssh-profile').value) return toast('SFTP-Profil wählen.', true);
    try { $('aff-console-output').textContent = 'SFTP-Verbindung wird geprüft …'; $('aff-console-output').textContent = pretty(await api('sftp_test', { profile_id: $('aff-ssh-profile').value })); toast('SFTP-Verbindung sicher bestätigt.'); }
    catch (e) { if (e.stepUp) { if (await unlock()) return testSftp(); return; } toast(e.message, true); $('aff-console-output').textContent = e.message; }
  }
  async function debugSftp() {
    if (!$('aff-ssh-profile').value) return toast('Bitte zuerst ein SFTP-Profil im Dropdown auswählen.', true);
    try { $('aff-console-output').textContent = 'Schritt-für-Schritt SFTP-Diagnose läuft …'; $('aff-console-output').textContent = pretty(await api('sftp_debug', { profile_id: $('aff-ssh-profile').value })); toast('SFTP-Diagnose abgeschlossen — Ergebnis in Konsole.'); }
    catch (e) { if (e.stepUp) { if (await unlock()) return debugSftp(); return; } toast(e.message, true); $('aff-console-output').textContent = e.message; }
  }

  /* SMTP Profiles & SHA256:Base64 Converter + Live Probe */
  async function loadSmtpProfiles() {
    try {
      const rows = await api('smtp_profiles'); const s = $('aff-smtp-profile'); if (!s) return;
      clear(s); s.append(option('', '— SMTP-Profil wählen —'));
      rows.forEach(p => s.append(option(p.id, p.label + ' · ' + p.host + ':' + p.port + ' (' + p.encryption.toUpperCase() + ')')));
    } catch (e) { toast(e.message, true); }
  }
  async function saveSmtp() {
    try {
      await api('smtp_profile_save', {
        label: $('aff-smtp-label').value, host: $('aff-smtp-host').value, port: $('aff-smtp-port').value,
        encryption: $('aff-smtp-enc').value, username: $('aff-smtp-user').value, password: $('aff-smtp-password').value,
        from_email: $('aff-smtp-from-email').value, from_name: $('aff-smtp-from-name').value, fingerprint: $('aff-smtp-fp').value
      });
      $('aff-smtp-password').value = ''; toast('SMTP-Profil verschlüsselt gespeichert.'); loadSmtpProfiles();
    } catch (e) { if (e.stepUp) { if (await unlock()) return saveSmtp(); return; } toast(e.message, true); }
  }
  async function testSmtp() {
    if (!$('aff-smtp-profile').value) return toast('SMTP-Profil wählen.', true);
    try {
      $('aff-console-output').textContent = 'SMTP TLS/STARTTLS & AUTH wird geprüft …';
      const d = await api('smtp_test', { profile_id: $('aff-smtp-profile').value, send_to: $('aff-smtp-test-to').value });
      $('aff-console-output').textContent = pretty(d);
      if (d.sha256_base64 && $('aff-probe-out')) $('aff-probe-out').textContent = d.sha256_base64;
      toast('SMTP-Verbindung erfolgreich geprüft!');
    } catch (e) { if (e.stepUp) { if (await unlock()) return testSmtp(); return; } toast(e.message, true); $('aff-console-output').textContent = e.message; }
  }
  async function hexToSha256Base64() {
    const input = ($('aff-fp-hex-in').value || '').trim();
    if (!input) return toast('64× Hex-Fingerprint oder OpenSSH .pub / ssh-keyscan-Zeile eingeben.', true);
    const pubMatch = input.match(/\b(?:ssh-ed25519|ssh-rsa|ecdsa-sha2-nistp(?:256|384|521)|sk-[^\s]+)\s+([A-Za-z0-9+/=]{20,})/);
    if (pubMatch) {
      try {
        if (!window.crypto || !window.crypto.subtle) return toast('WebCrypto (HTTPS) für .pub-Hashing benötigt.', true);
        const binStr = atob(pubMatch[1]);
        const bytes = new Uint8Array(binStr.length);
        for (let i = 0; i < binStr.length; i++) bytes[i] = binStr.charCodeAt(i);
        const digest = await crypto.subtle.digest('SHA-256', bytes);
        const arr = new Uint8Array(digest);
        let bStr = ''; arr.forEach(b => { bStr += String.fromCharCode(b); });
        const out = 'SHA256:' + btoa(bStr).replace(/=+$/, '');
        $('aff-fp-b64-out').textContent = out;
        toast('OpenSSH-Key zu SHA256:Base64 gehasht.');
      } catch (err) { toast('Ungültiger OpenSSH-Public-Key.', true); }
      return;
    }
    const raw = input.replace(/[:\s-]/g, '').toLowerCase();
    if (!/^[a-f0-9]{64}$/.test(raw)) return toast('Erwartet werden 64 Hex-Zeichen oder eine OpenSSH ssh-keyscan-Zeile.', true);
    const bytes = new Uint8Array(32);
    for (let i = 0; i < 32; i++) bytes[i] = parseInt(raw.slice(i * 2, i * 2 + 2), 16);
    let bin = ''; bytes.forEach(b => { bin += String.fromCharCode(b); });
    const out = 'SHA256:' + btoa(bin).replace(/=+$/, '');
    $('aff-fp-b64-out').textContent = out;
    toast('SHA256:Base64 erzeugt.');
  }
  function renderSshKeys(keys) {
    const box = $('aff-ssh-keys-out'); if (!box) return;
    clear(box);
    if (!keys || !keys.length) return;
    box.append(text('span', 'Gefundene Host-Keys (klicken zum Übernehmen): '));
    keys.forEach(k => {
      const btn = button((k.key_type || 'key') + ': ' + k.sha256_base64, () => {
        if ($('aff-ssh-fp')) $('aff-ssh-fp').value = k.sha256_base64;
        if ($('aff-probe-out')) $('aff-probe-out').textContent = k.sha256_base64;
        toast('Host-Key (' + k.key_type + ') in SFTP-Feld übernommen.');
      }, 'button button-small');
      btn.style.marginRight = '6px';
      btn.style.marginTop = '4px';
      box.append(btn);
    });
  }
  async function runHostProbe(host, port, targetInput, sourceBtn) {
    if (!host) return toast('Bitte zuerst einen Hostnamen (z. B. w021d52f.kasserver.com) eingeben.', true);
    if (sourceBtn) sourceBtn.disabled = true;
    try {
      const d = await api('tls_probe', { host, port });
      if ($('aff-probe-host') && !$('aff-probe-host').value) $('aff-probe-host').value = host;
      if ($('aff-probe-port')) $('aff-probe-port').value = port;
      if ($('aff-probe-out')) $('aff-probe-out').textContent = d.sha256_base64 || '—';
      if (d.sha256_base64 && targetInput) targetInput.value = d.sha256_base64;
      if (d.keys && d.keys.length) renderSshKeys(d.keys);
      toast((d.mode === 'ssh' ? 'SSH/SFTP Host-Key' : 'TLS-Zertifikat-Pin') + ' abgerufen: ' + (d.sha256_base64 || 'OK'));
    } catch (e) { toast(e.message, true); }
    finally { if (sourceBtn) sourceBtn.disabled = false; }
  }
  async function probeTls() {
    let host = $('aff-probe-host').value.trim();
    let port = parseInt($('aff-probe-port').value || '0', 10);
    if (!host) {
      if ($('aff-smtp-host') && $('aff-smtp-host').value.trim() && port !== 22) {
        host = $('aff-smtp-host').value.trim();
        port = parseInt($('aff-smtp-port').value || '587', 10);
      } else if ($('aff-ssh-host') && $('aff-ssh-host').value.trim()) {
        host = $('aff-ssh-host').value.trim();
        port = parseInt($('aff-ssh-port').value || '22', 10);
      }
    }
    if (!port) port = 22;
    const target = port === 22 ? $('aff-ssh-fp') : ($('aff-smtp-fp') && !$('aff-smtp-fp').value ? $('aff-smtp-fp') : null);
    return runHostProbe(host, port, target, $('aff-tls-probe'));
  }
  async function runSsh() {
    try { $('aff-console-output').textContent = pretty(await api('ssh_run', { profile_id: $('aff-ssh-profile').value, command: $('aff-ssh-command').value })); }
    catch (e) { if (e.stepUp) { if (await unlock()) return runSsh(); return; } toast(e.message, true); }
  }
  let lastAuditData = null;
  function renderAuditTable(q = '') {
    const tbody = document.querySelector('#aff-audit-table tbody');
    if (!tbody || !lastAuditData) return;
    clear(tbody);
    const ql = String(q || '').trim().toLowerCase();
    const recs = (lastAuditData.records || []).filter(r => {
      if (!ql) return true;
      return [r.time, r.area, r.action, r.status, r.detail, r.hash].join(' ').toLowerCase().includes(ql);
    });
    if (!recs.length) {
      const tr = document.createElement('tr');
      const td = text('td', 'Keine Audit-Einträge gefunden.');
      td.colSpan = 7; tr.append(td); tbody.append(tr);
      return;
    }
    recs.forEach((r, idx) => {
      const tr = document.createElement('tr');
      tr.append(text('td', String(idx + 1), 'aff-excel-idx'));
      tr.append(text('td', r.time || ''));
      tr.append(text('td', r.area || ''));
      tr.append(text('td', r.action || ''));
      const tdSt = document.createElement('td');
      const st = String(r.status || 'ok');
      tdSt.append(text('span', st.toUpperCase(), 'aff-chip ' + (st === 'ok' ? 'aff-chip--ok' : 'aff-chip--warn')));
      tr.append(tdSt);
      tr.append(text('td', r.detail || ''));
      tr.append(text('td', (r.hash || '').slice(0, 14) + '…'));
      tbody.append(tr);
    });
  }

  async function loadAudit() {
    try {
      const d = await api('audit');
      lastAuditData = d;
      if ($('aff-audit-output')) $('aff-audit-output').textContent = pretty(d);
      if ($('aff-audit-summary')) {
        const st = d.status || {};
        $('aff-audit-summary').textContent = (st.valid ? '✅ HMAC-Kette integer' : '⚠️ Integrität prüfen') + ' · ' + (st.count || 0) + ' Einträge protokolliert';
      }
      renderAuditTable($('aff-audit-filter') ? $('aff-audit-filter').value : '');
    } catch (e) { toast(e.message, true); }
  }

  function exportAudit(fmt) {
    if (!lastAuditData || !lastAuditData.records) return toast('Zuerst Audit laden.', true);
    if (fmt === 'json') {
      const raw = JSON.stringify(lastAuditData, null, 2);
      download({ filename: 'affronter-fortress-audit-' + new Date().toISOString().slice(0, 10) + '.json', mime: 'application/json', base64: btoa(unescape(encodeURIComponent(raw))) });
      return;
    }
    const header = ['time', 'user', 'area', 'action', 'status', 'detail', 'hash'];
    const csvRows = [header.join(',')].concat(lastAuditData.records.map(r => header.map(k => '"' + String(r[k] ?? '').replace(/"/g, '""') + '"').join(',')));
    const csv = csvRows.join('\n');
    download({ filename: 'affronter-fortress-audit-' + new Date().toISOString().slice(0, 10) + '.csv', mime: 'text/csv;charset=utf-8', base64: btoa(unescape(encodeURIComponent(csv))) });
  }

  const WORLD_CLOCKS = [
    { city: 'New York', tz: 'America/New_York', flag: '🇺🇸' },
    { city: 'Berlin', tz: 'Europe/Berlin', flag: '🇩🇪' },
    { city: 'Zürich', tz: 'Europe/Zurich', flag: '🇨🇭' },
    { city: 'Johannesburg', tz: 'Africa/Johannesburg', flag: '🇿🇦' },
    { city: 'Mexiko-Stadt', tz: 'America/Mexico_City', flag: '🇲🇽' },
    { city: 'Sydney', tz: 'Australia/Sydney', flag: '🇦🇺' },
    { city: 'Moskau', tz: 'Europe/Moscow', flag: '🇷🇺' },
    { city: 'Wladiwostok', tz: 'Asia/Vladivostok', flag: '🌏' },
    { city: 'Südpol', tz: 'Antarctica/McMurdo', flag: '🇦🇶' },
    { city: 'Nordpol', tz: 'UTC', flag: '🧭' },
  ];

  function updateWorldClocks() {
    const box = $('aff-world-clocks');
    if (!box) return;
    const now = new Date();
    if (!box.childElementCount) {
      WORLD_CLOCKS.forEach((c, idx) => {
        const chip = text('div', '', 'aff-clock-chip');
        chip.append(text('span', c.flag + ' ' + c.city, 'aff-clock-city'), text('strong', '--:--:--', 'aff-clock-time'));
        chip.dataset.idx = String(idx);
        box.append(chip);
      });
    }
    WORLD_CLOCKS.forEach((c, idx) => {
      const node = box.children[idx];
      if (!node) return;
      let val = '--:--:--';
      try {
        val = new Intl.DateTimeFormat('de-DE', { hour: '2-digit', minute: '2-digit', second: '2-digit', timeZone: c.tz, hour12: false }).format(now);
      } catch (e) { val = now.toISOString().slice(11, 19); }
      const strong = node.querySelector('.aff-clock-time');
      if (strong) strong.textContent = val;
    });
  }

  function initConsoleTheme() {
    const root = $('aff-ops-root');
    const toggle = $('aff-theme-toggle');
    if (!root) return;
    const apply = mode => {
      const dark = mode === 'dark';
      root.classList.toggle('aff-dark', dark);
      if (toggle) {
        toggle.textContent = dark ? '☀️ Daylight' : '🌙 Mars Night';
        toggle.setAttribute('aria-pressed', dark ? 'true' : 'false');
      }
    };
    apply(localStorage.getItem('aff_fortress_theme') || 'light');
    if (toggle) {
      toggle.addEventListener('click', () => {
        const next = root.classList.contains('aff-dark') ? 'light' : 'dark';
        localStorage.setItem('aff_fortress_theme', next);
        apply(next);
      });
    }
  }

  function openConsoleCommandPalette() {
    const dlg = $('aff-cmd-dialog');
    const inp = $('aff-cmd-input');
    const list = $('aff-cmd-list');
    if (!dlg || !inp || !list) return;
    const switchTab = t => {
      const b = document.querySelector('.aff-tabs button[data-tab="' + t + '"]');
      if (b) b.click();
    };
    const cmds = [
      { label: '🛒 Eigenständigen Extension-Marketplace öffnen (6 NEU)', run: () => { if (AFFORT.marketplaceUrl) window.location.href = AFFORT.marketplaceUrl; } },
      { label: '📊 Dashboard & 12 Live-Stats öffnen', run: () => switchTab('dashboard') },
      { label: '📁 Dateien & Heuristischer Scan öffnen', run: () => switchTab('files') },
      { label: '🔐 SSH / SFTP / SMTP Pinning öffnen', run: () => switchTab('console') },
      { label: '💬 Agent Team & Chat Studio öffnen', run: () => switchTab('ai') },
      { label: '🤖 25 Agenten (GFM + Avatare) öffnen', run: () => switchTab('agents') },
      { label: '🧩 Skills & Extensions öffnen', run: () => switchTab('skills') },
      { label: '🎨 Media Studio (Nano Banana / Lyria / Omni) öffnen', run: () => switchTab('media') },
      { label: '🔑 AI-Verbindungsprofile öffnen', run: () => switchTab('providers') },
      { label: '📜 HMAC Audit-Kette (Mars-Excel) öffnen', run: () => switchTab('audit') },
      { label: '🌙 Mars-Night Dark Mode umschalten', run: () => { if ($('aff-theme-toggle')) $('aff-theme-toggle').click(); } },
      { label: '🔓 Step-up Authentifizierung freigeben', run: () => unlock() },
    ];
    function render(q) {
      clear(list);
      const ql = String(q || '').trim().toLowerCase();
      cmds.filter(c => !ql || c.label.toLowerCase().includes(ql)).forEach(c => {
        list.append(button(c.label, () => { closeNativeDialog(dlg); c.run(); }, 'aff-cmd-item'));
      });
    }
    inp.value = '';
    render('');
    inp.oninput = () => render(inp.value);
    openNativeDialog(dlg);
    setTimeout(() => inp.focus(), 20);
  }

  function updateMarsSolHeader() {
    const el = $('aff-mars-sol-chip');
    if (!el) return;
    const now = new Date();
    const msd = ((2440587.5 + now.getTime() / 86400000 + 69.184 / 86400 - 2451545.0 - 4.5) / 1.0274912517) + 44796.0 - 0.0009626;
    const sol = Math.floor(msd);
    const sec = Math.round((msd - sol) * 86400);
    const mtc = String(Math.floor(sec / 3600) % 24).padStart(2, '0') + ':' + String(Math.floor((sec % 3600) / 60)).padStart(2, '0') + ':' + String(sec % 60).padStart(2, '0');
    el.textContent = '🔴 Sol ' + sol + ' · ' + mtc + ' MTC';
  }

  function bind() {
    tabs(); lockUI(); initConsoleTheme();
    updateMarsSolHeader(); updateWorldClocks();
    setInterval(() => { updateMarsSolHeader(); updateWorldClocks(); }, 1000);

    $('aff-stepup-form').addEventListener('submit', e => {
      e.preventDefault();
      const value = $('aff-stepup-password').value;
      $('aff-stepup-password').value = '';
      closeStepUp(value);
    });
    $('aff-stepup-cancel').onclick = () => closeStepUp(null);
    if ($('aff-stepup-cancel-x')) $('aff-stepup-cancel-x').onclick = () => closeStepUp(null);
    if ($('aff-cmd-open')) $('aff-cmd-open').onclick = openConsoleCommandPalette;
    if ($('aff-cmd-close')) $('aff-cmd-close').onclick = () => closeNativeDialog($('aff-cmd-dialog'));
    document.addEventListener('keydown', e => {
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); openConsoleCommandPalette(); }
    });
    $('aff-unlock').onclick = unlock;
    $('aff-lock').onclick = async () => { await api('lock'); S.unlocked = false; lockUI(); };
    $('aff-file-load').onclick = () => fileList($('aff-file-path').value);
    $('aff-file-save').onclick = saveFile;
    $('aff-scan').onclick = scan;
    $('aff-ai-provider').onchange = providerChanged;
    $('aff-ai-save').onclick = saveProfile;
    $('aff-project-new').onclick = newProject;
    $('aff-chat-new').onclick = newChat;
    $('aff-send').onclick = send;
    $('aff-team-send').onclick = teamSend;
    $('aff-prompt').addEventListener('keydown', e => { if (e.ctrlKey && e.key === 'Enter') teamSend(); });
    $('aff-chat-export').onclick = () => exportChat(0);
    $('aff-chat-delete').onclick = deleteChat;
    $('aff-notebook-toggle').onclick = () => { $('aff-notebook').hidden = !$('aff-notebook').hidden; if (!$('aff-notebook').hidden) loadNotes(); };
    $('aff-note-save').onclick = saveNote;

    /* Agents, Avatars & GFM+HTML Editor */
    $('aff-agent-save').onclick = saveAgent;
    $('aff-agent-reset').onclick = resetAgent;
    $('aff-agents-seed').onclick = async () => {
      try { const r = await api('agents_seed'); toast('Standard-Agenten aktualisiert: +' + r.added + ' neu, ' + r.upgraded + ' aktualisiert (gesamt ' + r.total + ').'); loadAgents(); }
      catch (e) { toast(e.message, true); }
    };
    $('aff-agents-export').onclick = async () => { try { download(await api('agents_export')); } catch (e) { toast(e.message, true); } };
    $('aff-agent-avatar-type').onchange = updateAvatarPreview;
    $('aff-agent-avatar-emoji').oninput = updateAvatarPreview;
    $('aff-agent-avatar-url').oninput = updateAvatarPreview;
    $('aff-agent-name').oninput = updateAvatarPreview;
    $('aff-agent-color').oninput = updateAvatarPreview;
    $('aff-agent-avatar-clear').onclick = () => { $('aff-agent-avatar-att').value = '0'; $('aff-agent-avatar-url').value = ''; $('aff-agent-avatar-emoji').value = '🤖'; $('aff-agent-avatar-type').value = 'emoji'; updateAvatarPreview(); };
    $('aff-agent-avatar-upload').onclick = () => {
      if (typeof wp === 'undefined' || !wp.media) return toast('WordPress Mediathek nicht geladen.', true);
      const frame = wp.media({ title: 'Agenten-Avatar wählen', button: { text: 'Als Avatar übernehmen' }, library: { type: 'image' }, multiple: false });
      frame.on('select', () => {
        const att = frame.state().get('selection').first().toJSON();
        $('aff-agent-avatar-type').value = 'upload';
        $('aff-agent-avatar-att').value = att.id || 0;
        $('aff-agent-avatar-url').value = (att.sizes && att.sizes.thumbnail) ? att.sizes.thumbnail.url : (att.url || '');
        updateAvatarPreview();
      });
      frame.open();
    };
    document.querySelectorAll('.aff-emoji-pick').forEach(b => b.addEventListener('click', () => {
      $('aff-agent-avatar-type').value = 'emoji';
      $('aff-agent-avatar-emoji').value = b.dataset.emoji;
      updateAvatarPreview();
    }));
    document.querySelectorAll('.aff-gfm-mode').forEach(b => b.addEventListener('click', () => setGfmMode(b.dataset.mode)));
    document.querySelectorAll('.aff-gfm-ins').forEach(b => b.addEventListener('click', () => insertIntoInstructions(b.dataset.wrap, b.dataset.insert)));
    $('aff-agent-instructions').addEventListener('input', updateGfmStats);

    /* Stats & Live Visitor Dashboard */
    $('aff-stats-refresh').onclick = loadLiveStats;
    $('aff-map-save').onclick = saveStatsMap;
    $('aff-vis-refresh').onclick = loadVisitors;
    $('aff-vis-track-toggle').onchange = async e => { try { await api('visitors_toggle', { enabled: e.target.checked ? '1' : '0' }); toast('Besucher-Tracking aktualisiert.'); } catch (err) { toast(err.message, true); } };
    $('aff-vis-clear').onclick = async () => {
      if (!confirm('Besucherprotokoll wirklich leeren?')) return;
      try { await api('visitors_clear'); toast('Protokoll geleert.'); loadVisitors(); }
      catch (e) { if (e.message.includes('Step-up')) await unlock(); else toast(e.message, true); }
    };
    document.querySelectorAll('.aff-vis-filter').forEach(b => b.addEventListener('click', () => {
      S.visFilter = b.dataset.filter;
      document.querySelectorAll('.aff-vis-filter').forEach(x => x.classList.remove('button-primary'));
      b.classList.add('button-primary');
      loadVisitors();
    }));
    setInterval(() => {
      if ($('aff-vis-autorefresh') && $('aff-vis-autorefresh').checked && $('aff-tab-dashboard').classList.contains('active')) {
        loadVisitors();
      }
    }, 10000);

    /* Console, SFTP, SMTP & SHA256 */
    $('aff-skill-import').onclick = () => importZip('skill');
    $('aff-extension-import').onclick = () => importZip('extension');
    $('aff-media-generate').onclick = mediaGenerate;
    if ($('aff-media-stage-dl')) $('aff-media-stage-dl').onclick = () => { if (S.lastMedia) download(S.lastMedia); };
    if ($('aff-media-stage-wp')) $('aff-media-stage-wp').onclick = saveStageToWpMedia;
    document.querySelectorAll('.aff-media-preset').forEach(b => b.addEventListener('click', () => {
      const p = MEDIA_PRESETS[b.dataset.preset];
      if (!p) return;
      if (p.type && $('aff-media-type')) $('aff-media-type').value = p.type;
      if (p.model && $('aff-media-model-override')) $('aff-media-model-override').value = p.model;
      if (p.aspect_ratio && $('aff-media-aspect')) $('aff-media-aspect').value = p.aspect_ratio;
      if (p.image_size && $('aff-media-size')) $('aff-media-size').value = p.image_size;
      if (p.background && $('aff-media-bg')) $('aff-media-bg').value = p.background;
      if (p.mime_type && $('aff-media-mime')) $('aff-media-mime').value = p.mime_type;
      if (p.voice && $('aff-media-voice')) $('aff-media-voice').value = p.voice;
      if (p.style && $('aff-media-style')) $('aff-media-style').value = p.style;
      if (p.radio_preset && $('aff-media-radio-preset')) $('aff-media-radio-preset').value = p.radio_preset;
      if (p.prompt && $('aff-media-prompt')) $('aff-media-prompt').value = p.prompt;
      toast('Preset geladen: ' + b.textContent.trim());
    }));
    if ($('aff-chat-mode')) {
      $('aff-chat-mode').onchange = () => {
        if ($('aff-chat-radio-preset')) {
          $('aff-chat-radio-preset').style.display = $('aff-chat-mode').value === 'radio' ? '' : 'none';
        }
      };
    }
    if ($('aff-lang-switch')) {
      $('aff-lang-switch').onchange = async e => {
        try {
          const res = await api('switch_lang', { lang: e.target.value });
          if (res && res.i18n) {
            AFFORT.lang = res.lang;
            AFFORT.i18n = res.i18n;
            applyI18nLabels(res.i18n);
          }
          toast('Sprache gespeichert: ' + e.target.value.toUpperCase());
        } catch (err) { toast(err.message, true); }
      };
    }
    initMicControllers();
    if (AFFORT && AFFORT.i18n) applyI18nLabels(AFFORT.i18n);
    $('aff-local-run').onclick = runLocal;
    $('aff-ssh-save').onclick = saveSsh;
    if ($('aff-ssh-probe')) $('aff-ssh-probe').onclick = () => runHostProbe(($('aff-ssh-host').value || '').trim(), parseInt($('aff-ssh-port').value || '22', 10), $('aff-ssh-fp'), $('aff-ssh-probe'));
    $('aff-sftp-test').onclick = testSftp;
    if ($('aff-sftp-debug')) $('aff-sftp-debug').onclick = debugSftp;
    $('aff-ssh-run').onclick = runSsh;
    $('aff-smtp-save').onclick = saveSmtp;
    if ($('aff-smtp-probe')) $('aff-smtp-probe').onclick = () => runHostProbe(($('aff-smtp-host').value || '').trim(), parseInt($('aff-smtp-port').value || '587', 10), $('aff-smtp-fp'), $('aff-smtp-probe'));
    $('aff-smtp-test').onclick = testSmtp;
    $('aff-fp-convert').onclick = hexToSha256Base64;
    $('aff-fp-use-ssh').onclick = () => { const v = $('aff-fp-b64-out').textContent; if (v && v !== '—') $('aff-ssh-fp').value = v; };
    $('aff-fp-use-smtp').onclick = () => { const v = $('aff-fp-b64-out').textContent; if (v && v !== '—') $('aff-smtp-fp').value = v; };
    $('aff-tls-probe').onclick = probeTls;
    $('aff-audit-load').onclick = loadAudit;
    if ($('aff-audit-filter')) $('aff-audit-filter').oninput = e => renderAuditTable(e.target.value);
    if ($('aff-audit-csv')) $('aff-audit-csv').onclick = () => exportAudit('csv');
    if ($('aff-audit-json')) $('aff-audit-json').onclick = () => exportAudit('json');

    providerChanged();
    updateAvatarPreview();
    updateGfmStats();
    runtime();
    loadLiveStats();
    loadVisitors();
    fileList('wp-content');
    loadProfiles();
    projects();
    consoleCaps();
    loadExtensions();
  }
  document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', bind) : bind();
})();
