/**
 * Affronter MCP Connector Integration v2.0.0 — Power-User Admin JavaScript
 * - Live Mars Sol Date (MSD/MTC) + 10 World Clocks (1s sync)
 * - 1400×650 Computing-Planet Banner Uploader (WP Media Library + Drag & Drop Direct Upload)
 * - Native <dialog> Modals (with closedby="any" Safari fallback)
 * - Connector Studio CRUD, Probe & Discovery, Batch Probe, Bulk Actions, Blueprints
 * - Interactive JSON-RPC 2.0 Playground & Tool Auto-Fill
 * - Universal Client Config Generator & Scoped Server Token Vault
 * - Interactive Zero-Dependency SVG Telemetry Chart & CSV Export
 * - Geek Command Palette (⌘K / Ctrl+K)
 */

(function($) {
    'use strict';

    let currentConfigTarget = 'claude';
    let wpMediaFrame = null;

    /* =========================================================================
     * 1. ACCESSIBLE TOAST NOTIFICATIONS
     * ========================================================================= */
    window.mcpToast = function(message, type) {
        type = type || 'info';
        const region = document.getElementById('mcp-toast-region');
        const announcer = document.getElementById('mcp-live-announcer');
        if (announcer) {
            announcer.textContent = message;
        }
        if (!region) {
            return;
        }
        const el = document.createElement('div');
        el.className = 'mcp-toast is-' + type;
        const span = document.createElement('span');
        span.textContent = message;
        const closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.setAttribute('aria-label', 'Meldung schließen');
        closeBtn.textContent = '✕';
        closeBtn.addEventListener('click', function() {
            el.remove();
        });
        el.appendChild(span);
        el.appendChild(closeBtn);
        region.appendChild(el);

        setTimeout(function() {
            if (el.isConnected && !el.contains(document.activeElement)) {
                el.remove();
            }
        }, 5500);
    };

    /* =========================================================================
     * 2. NATIVE <dialog> HELPERS + Safari closedby="any" Fallback
     * ========================================================================= */
    window.mcpOpenDialog = function(id) {
        const dlg = document.getElementById(id);
        if (dlg && typeof dlg.showModal === 'function') {
            dlg.showModal();
        }
    };

    window.mcpCloseDialog = function(id) {
        const dlg = document.getElementById(id);
        if (dlg && dlg.open) {
            dlg.close();
        }
    };

    function initDialogLightDismissFallback() {
        if ('closedBy' in HTMLDialogElement.prototype) {
            return;
        }
        const outside = function(e, dialog) {
            const r = dialog.getBoundingClientRect();
            return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
        };
        document.querySelectorAll('dialog[closedby="any"]').forEach(function(dialog) {
            let pressedOutside = false;
            dialog.addEventListener('pointerdown', function(e) {
                pressedOutside = outside(e, dialog);
            });
            dialog.addEventListener('pointerup', function(e) {
                if (pressedOutside && outside(e, dialog)) {
                    dialog.close();
                }
            });
        });
    }

    /* =========================================================================
     * 3. MARS SOL DATE (MSD / MTC) + 10 LIVE WORLD CLOCKS (1s Ticker)
     * ========================================================================= */
    const WORLD_ZONES = [
        { city: 'New York',     tz: 'America/New_York' },
        { city: 'Berlin',       tz: 'Europe/Berlin' },
        { city: 'Zürich',       tz: 'Europe/Zurich' },
        { city: 'Johannesburg', tz: 'Africa/Johannesburg' },
        { city: 'Mexiko-Stadt', tz: 'America/Mexico_City' },
        { city: 'Sydney',       tz: 'Australia/Sydney' },
        { city: 'Moskau',       tz: 'Europe/Moscow' },
        { city: 'Wladiwostok',  tz: 'Asia/Vladivostok' },
        { city: 'Südpol',       tz: 'Antarctica/McMurdo' },
        { city: 'Nordpol',      tz: 'UTC' }
    ];

    function updateMarsAndClocks() {
        const now = new Date();
        const jdUtc = now.getTime() / 86400000 + 2440587.5;
        const jdTt = jdUtc + 69.184 / 86400;
        const msd = ((jdTt - 2451549.5) / 1.0274912517) + 44796.0 - 0.0009626;
        const mtcHours = (msd % 1) * 24;
        const hh = Math.floor(mtcHours);
        const mm = Math.floor((mtcHours - hh) * 60);
        const ss = Math.floor((((mtcHours - hh) * 60) - mm) * 60);
        const pad = function(n) { return String(n).padStart(2, '0'); };

        const msdEl = document.getElementById('mcp-msd-live');
        const mtcEl = document.getElementById('mcp-mtc-live');
        if (msdEl) msdEl.textContent = 'MSD ' + msd.toFixed(4);
        if (mtcEl) mtcEl.textContent = pad(hh) + ':' + pad(mm) + ':' + pad(ss) + ' MTC';

        const grid = document.getElementById('mcp-world-clocks');
        if (grid) {
            if (!grid.dataset.built) {
                grid.innerHTML = WORLD_ZONES.map(function(z, idx) {
                    return '<div class="mcp-clock-card">' +
                        '<span class="mcp-clock-city">' + z.city + '</span>' +
                        '<span class="mcp-clock-time" id="mcp-wc-t-' + idx + '">--:--:--</span>' +
                        '<span class="mcp-clock-date" id="mcp-wc-d-' + idx + '">--</span>' +
                        '</div>';
                }).join('');
                grid.dataset.built = '1';
            }
            WORLD_ZONES.forEach(function(z, idx) {
                try {
                    const t = new Intl.DateTimeFormat('de-DE', {
                        hour: '2-digit', minute: '2-digit', second: '2-digit', timeZone: z.tz
                    }).format(now);
                    const d = new Intl.DateTimeFormat('de-DE', {
                        weekday: 'short', day: '2-digit', month: '2-digit', timeZone: z.tz
                    }).format(now);
                    const tEl = document.getElementById('mcp-wc-t-' + idx);
                    const dEl = document.getElementById('mcp-wc-d-' + idx);
                    if (tEl) tEl.textContent = t;
                    if (dEl) dEl.textContent = d;
                } catch (err) {
                    // Fallback if timezone unavailable
                }
            });
        }
    }

    /* =========================================================================
     * 4. COMPUTING-PLANET 1400×650 BANNER STUDIO (WP Media + Drag & Drop)
     * ========================================================================= */
    window.mcpOpenGeminiModal = function() {
        mcpOpenDialog('mcp-gemini-dialog');
    };

    window.mcpOpenBannerMediaPicker = function() {
        if (typeof wp === 'undefined' || !wp.media) {
            mcpToast('WordPress Mediathek nicht verfügbar. Bitte Direkt-Upload nutzen.', 'error');
            return;
        }
        if (!wpMediaFrame) {
            wpMediaFrame = wp.media({
                title: mcpConnector.strings.bannerMediaTitle,
                button: { text: mcpConnector.strings.bannerMediaBtn },
                library: { type: 'image' },
                multiple: false
            });
            wpMediaFrame.on('select', function() {
                const attachment = wpMediaFrame.state().get('selection').first().toJSON();
                if (!attachment || !attachment.url) return;
                applyBannerSelection(attachment.id, attachment.url, attachment.width || 0, attachment.height || 0);
            });
        }
        wpMediaFrame.open();
    };

    function applyBannerSelection(attachId, url, width, height) {
        const heroImg = document.getElementById('mcp-hero-banner-img');
        if (heroImg) heroImg.src = url;
        const urlInput = document.getElementById('mcp-banner-url-input');
        if (urlInput) urlInput.value = url;
        const idInput = document.getElementById('mcp-banner-attach-id');
        if (idInput) idInput.value = attachId || 0;

        const dimBadge = document.getElementById('mcp-banner-dim-badge');
        if (dimBadge && width && height) {
            dimBadge.textContent = 'Computing-Planet Banner · ' + width + ' × ' + height + ' px ' +
                ((width === 1400 && height === 650) ? '✓ 1400×650' : '(Ziel: 1400×650)');
        }

        $.post(mcpConnector.ajaxUrl, {
            action: 'mcp_save_banner',
            nonce: mcpConnector.nonce,
            banner_attachment_id: attachId || 0,
            banner_url: url,
            banner_alt: $('#mcp-banner-alt').val() || 'Computing Planet Mars — Affronter Cloud AI-Ecosystem Banner (1400×650)',
            banner_fit: $('#mcp-banner-fit').val() || 'cover',
            banner_position: $('#mcp-banner-pos').val() || 'center center',
            banner_show_on_all_pages: $('input[name="banner_show_on_all_pages"]').length ? ($('input[name="banner_show_on_all_pages"]').is(':checked') ? 1 : 0) : 1,
            banner_show_overlay: $('input[name="banner_show_overlay"]').length ? ($('input[name="banner_show_overlay"]').is(':checked') ? 1 : 0) : 1,
            banner_overlay_opacity: $('#mcp-banner-opacity').val() || 35,
            banner_subtitle: $('#mcp-banner-subtitle').val() || 'Computing Planet Mars · Model Context Protocol Command Center'
        }, function(resp) {
            if (resp && resp.success) {
                mcpToast(mcpConnector.strings.bannerSaved, 'success');
            } else {
                mcpToast('Fehler beim Speichern des Banners.', 'error');
            }
        });
    }

    window.mcpDirectUploadBanner = function(inputEl) {
        const file = inputEl.files && inputEl.files[0];
        if (!file) return;
        uploadBannerFile(file);
        inputEl.value = '';
    };

    function uploadBannerFile(file) {
        const fd = new FormData();
        fd.append('action', 'mcp_upload_banner_direct');
        fd.append('nonce', mcpConnector.nonce);
        fd.append('banner_file', file);

        mcpToast('Lade Computing-Planet Banner hoch…', 'info');

        $.ajax({
            url: mcpConnector.ajaxUrl,
            type: 'POST',
            data: fd,
            processData: false,
            contentType: false,
            success: function(resp) {
                if (resp.success) {
                    const d = resp.data;
                    const heroImg = document.getElementById('mcp-hero-banner-img');
                    if (heroImg) heroImg.src = d.url;
                    $('#mcp-banner-url-input').val(d.url);
                    $('#mcp-banner-attach-id').val(d.attachment_id);
                    const badge = document.getElementById('mcp-banner-dim-badge');
                    if (badge) {
                        badge.textContent = 'Computing-Planet Banner · ' + d.width + ' × ' + d.height + ' px ' + (d.exact_match ? '✓ 1400×650' : '(Ziel: 1400×650)');
                    }
                    mcpToast(d.message, 'success');
                } else {
                    mcpToast((resp.data && resp.data.message) || 'Upload fehlgeschlagen.', 'error');
                }
            },
            error: function() {
                mcpToast('Netzwerkfehler beim Banner-Upload.', 'error');
            }
        });
    }

    function initBannerDropzone() {
        const dz = document.getElementById('mcp-banner-dropzone');
        if (!dz) return;
        ['dragenter', 'dragover'].forEach(function(evt) {
            dz.addEventListener(evt, function(e) {
                e.preventDefault();
                dz.classList.add('is-dragover');
            });
        });
        ['dragleave', 'drop'].forEach(function(evt) {
            dz.addEventListener(evt, function(e) {
                e.preventDefault();
                dz.classList.remove('is-dragover');
            });
        });
        dz.addEventListener('drop', function(e) {
            const files = e.dataTransfer && e.dataTransfer.files;
            if (files && files[0]) {
                uploadBannerFile(files[0]);
            }
        });
    }

    window.mcpSaveBannerSettings = function(e) {
        e.preventDefault();
        const form = $(e.target);
        const data = {
            action: 'mcp_save_banner',
            nonce: mcpConnector.nonce,
            banner_attachment_id: form.find('[name="banner_attachment_id"]').val(),
            banner_url: form.find('[name="banner_url"]').val(),
            banner_alt: form.find('[name="banner_alt"]').val(),
            banner_subtitle: form.find('[name="banner_subtitle"]').val(),
            banner_fit: form.find('[name="banner_fit"]').val(),
            banner_position: form.find('[name="banner_position"]').val(),
            banner_overlay_opacity: form.find('[name="banner_overlay_opacity"]').val(),
            banner_show_on_all_pages: form.find('[name="banner_show_on_all_pages"]').is(':checked') ? 1 : 0,
            banner_show_overlay: form.find('[name="banner_show_overlay"]').is(':checked') ? 1 : 0
        };
        $.post(mcpConnector.ajaxUrl, data, function(resp) {
            if (resp.success) {
                mcpToast(resp.data.message, 'success');
                setTimeout(function() { location.reload(); }, 650);
            } else {
                mcpToast('Speichern fehlgeschlagen.', 'error');
            }
        });
    };

    window.mcpResetBanner = function() {
        $.post(mcpConnector.ajaxUrl, {
            action: 'mcp_reset_banner',
            nonce: mcpConnector.nonce
        }, function(resp) {
            if (resp.success) {
                const heroImg = document.getElementById('mcp-hero-banner-img');
                if (heroImg) heroImg.src = resp.data.url;
                $('#mcp-banner-url-input').val('');
                $('#mcp-banner-attach-id').val('0');
                mcpToast(resp.data.message, 'success');
            }
        });
    };

    /* =========================================================================
     * 5. CONNECTOR STUDIO CRUD + PROBE + BULK + BLUEPRINTS + IMPORT/EXPORT
     * ========================================================================= */
    window.mcpOpenAddConnector = function() {
        const form = document.getElementById('mcp-connector-form');
        if (form) form.reset();
        $('#mcp-field-id').val('');
        $('#mcp-field-config').val('{}');
        $('#mcp-field-status').val('active');
        $('#mcp-clear-key-wrap').hide();
        $('#mcp-key-vault-hint').text('(AES-256-CBC verschlüsselt gespeichert)');
        $('#mcp-connector-dialog-title').text('➕ Neuen MCP-Connector anlegen');
        mcpOpenDialog('mcp-connector-dialog');
    };
    window.mcpAddConnector = window.mcpOpenAddConnector;

    window.mcpEditConnector = function(id) {
        $.post(mcpConnector.ajaxUrl, {
            action: 'mcp_get_connector',
            nonce: mcpConnector.nonce,
            id: id
        }, function(resp) {
            if (!resp.success) {
                mcpToast('Connector konnte nicht geladen werden.', 'error');
                return;
            }
            const c = resp.data;
            $('#mcp-field-id').val(c.id);
            $('#mcp-field-name').val(c.name);
            $('#mcp-field-type').val(c.type);
            $('#mcp-field-transport').val(c.transport || 'streamable-http');
            $('#mcp-field-environment').val(c.environment || 'production');
            $('#mcp-field-endpoint').val(c.endpoint);
            $('#mcp-field-auth-type').val(c.auth_type || 'bearer');
            $('#mcp-field-auth-header').val(c.auth_header || 'Authorization');
            $('#mcp-field-api-key').val('');
            $('#mcp-field-clear-key').prop('checked', false);
            $('#mcp-field-status').val(c.status || 'inactive');
            $('#mcp-field-tags').val(c.tags || '');
            $('#mcp-field-timeout').val(c.timeout_sec || 15);
            $('#mcp-field-rpm').val(c.rate_limit_rpm || 60);
            $('#mcp-field-priority').val(c.priority || 10);
            $('#mcp-field-description').val(c.description || '');
            $('#mcp-field-config').val(JSON.stringify(c.config_decoded || {}, null, 2));
            $('#mcp-field-public').prop('checked', Number(c.is_public) === 1);

            if (c.has_api_key) {
                $('#mcp-key-vault-hint').text('(Gespeichert: ' + c.api_key_masked + ' — leer lassen zum Beibehalten)');
                $('#mcp-clear-key-wrap').show();
            } else {
                $('#mcp-key-vault-hint').text('(Kein Schlüssel hinterlegt)');
                $('#mcp-clear-key-wrap').hide();
            }

            $('#mcp-connector-dialog-title').text('✏️ MCP-Connector bearbeiten: ' + c.name);
            mcpOpenDialog('mcp-connector-dialog');
        });
    };

    window.mcpSubmitConnectorForm = function(e) {
        e.preventDefault();
        const cfgText = $('#mcp-field-config').val().trim() || '{}';
        try {
            JSON.parse(cfgText);
        } catch (err) {
            mcpToast('Ungültiges JSON im Config-Feld: ' + err.message, 'error');
            return;
        }
        const payload = {
            action: 'mcp_save_connector',
            nonce: mcpConnector.nonce,
            id: $('#mcp-field-id').val(),
            name: $('#mcp-field-name').val(),
            type: $('#mcp-field-type').val(),
            transport: $('#mcp-field-transport').val(),
            environment: $('#mcp-field-environment').val(),
            endpoint: $('#mcp-field-endpoint').val(),
            auth_type: $('#mcp-field-auth-type').val(),
            auth_header: $('#mcp-field-auth-header').val(),
            api_key: $('#mcp-field-api-key').val(),
            clear_api_key: $('#mcp-field-clear-key').is(':checked') ? 1 : 0,
            status: $('#mcp-field-status').val(),
            tags: $('#mcp-field-tags').val(),
            timeout_sec: $('#mcp-field-timeout').val(),
            rate_limit_rpm: $('#mcp-field-rpm').val(),
            priority: $('#mcp-field-priority').val(),
            description: $('#mcp-field-description').val(),
            config: cfgText,
            is_public: $('#mcp-field-public').is(':checked') ? 1 : 0
        };
        $.post(mcpConnector.ajaxUrl, payload, function(resp) {
            if (resp.success) {
                mcpCloseDialog('mcp-connector-dialog');
                mcpToast(resp.data.message, 'success');
                setTimeout(function() { location.reload(); }, 600);
            } else {
                mcpToast((resp.data && resp.data.message) || 'Speichern fehlgeschlagen.', 'error');
            }
        });
    };

    window.mcpDeleteConnector = function(id) {
        if (!confirm(mcpConnector.strings.confirmDelete)) return;
        $.post(mcpConnector.ajaxUrl, {
            action: 'mcp_delete_connector',
            nonce: mcpConnector.nonce,
            id: id
        }, function(resp) {
            if (resp.success) {
                mcpToast(resp.data.message, 'success');
                setTimeout(function() { location.reload(); }, 450);
            } else {
                mcpToast('Löschen fehlgeschlagen.', 'error');
            }
        });
    };

    window.mcpToggleStatus = function(id, currentStatus) {
        const next = currentStatus === 'active' ? 'inactive' : 'active';
        $.post(mcpConnector.ajaxUrl, {
            action: 'mcp_toggle_status',
            nonce: mcpConnector.nonce,
            id: id,
            status: next
        }, function(resp) {
            if (resp.success) {
                mcpToast('Status auf ' + next.toUpperCase() + ' gesetzt.', 'success');
                setTimeout(function() { location.reload(); }, 400);
            }
        });
    };

    /* --- Quick-Token 401 Authorization Header Assistant --- */
    window.mcpOpenQuickToken = function(id, name, authType, authHeader, endpoint, customHint) {
        $('#mcp-qt-id').val(id);
        $('#mcp-qt-title').text('🔑 Token setzen: ' + (name || 'MCP Connector'));
        $('#mcp-qt-auth-type').val(authType && authType !== 'none' ? authType : 'bearer');
        $('#mcp-qt-auth-header').val(authHeader || 'Authorization');
        $('#mcp-qt-token').val('');
        $('#mcp-qt-autoprobing').prop('checked', true);

        const ep = (endpoint || '').toLowerCase();
        let hint = customHint || '';
        if (!hint) {
            if (ep.includes('githubcopilot.com') || ep.includes('api.github.com')) {
                hint = '<strong>GitHub MCP (HTTP 401 Fix):</strong> GitHub benötigt einen <code>Authorization: Bearer &lt;GITHUB_PAT&gt;</code> Header. Erstelle unter <em>GitHub → Settings → Developer settings → Personal access tokens</em> einen Fine-Grained oder Classic PAT (<code>github_pat_…</code> oder <code>ghp_…</code>) und füge ihn unten ein.';
            } else if ((authType || 'bearer') === 'api_key_header') {
                hint = '<strong>Custom Header Auth:</strong> Dieser Server erwartet den Header <code>' + escapeHtml(authHeader || 'X-API-Key') + ': &lt;API_KEY&gt;</code>.';
            } else if (authType === 'basic') {
                hint = '<strong>Basic Auth:</strong> Gib die Zugangsdaten im Format <code>benutzer:passwort</code> (oder Consumer Key:Secret) ein.';
            } else {
                hint = '<strong>Bearer Auth:</strong> Dieser Server erwartet <code>Authorization: Bearer &lt;TOKEN&gt;</code>. Füge nur den reinen Token ein (ein versehentliches „Bearer “ wird automatisch entfernt).';
            }
        }
        $('#mcp-qt-hint-box').html(hint);
        mcpOpenDialog('mcp-quick-token-dialog');
        setTimeout(function() {
            const inp = document.getElementById('mcp-qt-token');
            if (inp) inp.focus();
        }, 50);
    };

    window.mcpSubmitQuickToken = function(e) {
        e.preventDefault();
        const btn = document.getElementById('mcp-qt-submit-btn');
        if (btn) {
            btn.disabled = true;
            btn.textContent = 'Speichere & teste…';
        }
        $.post(mcpConnector.ajaxUrl, {
            action: 'mcp_quick_set_token',
            nonce: mcpConnector.nonce,
            id: $('#mcp-qt-id').val(),
            api_key: $('#mcp-qt-token').val(),
            auth_type: $('#mcp-qt-auth-type').val(),
            auth_header: $('#mcp-qt-auth-header').val(),
            auto_probe: $('#mcp-qt-autoprobing').is(':checked') ? 1 : 0
        }, function(resp) {
            if (btn) {
                btn.disabled = false;
                btn.textContent = '🔐 Token speichern & testen';
            }
            if (resp.success) {
                mcpCloseDialog('mcp-quick-token-dialog');
                const probe = resp.data.probe;
                if (probe) {
                    mcpToast(probe.name + ': ' + probe.message, probe.ok ? 'success' : 'error');
                } else {
                    mcpToast(resp.data.message, 'success');
                }
                setTimeout(function() { location.reload(); }, 1000);
            } else {
                mcpToast((resp.data && resp.data.message) || 'Speichern fehlgeschlagen.', 'error');
            }
        });
    };

    window.mcpProbeConnector = function(id, btn) {
        const orig = btn ? btn.textContent : '';
        if (btn) {
            btn.disabled = true;
            btn.textContent = 'Probing…';
        }
        $.post(mcpConnector.ajaxUrl, {
            action: 'mcp_probe_connector',
            nonce: mcpConnector.nonce,
            id: id
        }, function(resp) {
            if (btn) {
                btn.disabled = false;
                btn.textContent = orig;
            }
            if (resp.success) {
                const d = resp.data;
                if (d.auth_required) {
                    mcpToast('🔑 ' + d.name + ': Authorization-Header / Token erforderlich (HTTP ' + d.http_status + ')', 'error');
                    // Fetch connector details to prefill Quick-Token modal immediately!
                    $.post(mcpConnector.ajaxUrl, {
                        action: 'mcp_get_connector',
                        nonce: mcpConnector.nonce,
                        id: id
                    }, function(cResp) {
                        const c = cResp && cResp.success ? cResp.data : {};
                        mcpOpenQuickToken(id, d.name, c.auth_type || 'bearer', c.auth_header || 'Authorization', c.endpoint || '', escapeHtml(d.message));
                    });
                    return;
                }
                mcpToast(d.name + ': ' + d.message, d.ok ? 'success' : 'error');
                setTimeout(function() { location.reload(); }, 1100);
            } else {
                mcpToast((resp.data && resp.data.message) || 'Probe fehlgeschlagen.', 'error');
            }
        });
    };

    /* --- Chunked Async Batch Probe (Supports up to 30,000 Connectors without PHP Timeout!) --- */
    let batchProbeAbort = false;
    window.mcpStopBatchProbe = function() {
        batchProbeAbort = true;
    };

    window.mcpTestAllConnectors = async function() {
        const bar = document.getElementById('mcp-batch-probe-bar');
        let ids = [];
        try {
            const idResp = await $.post(mcpConnector.ajaxUrl, {
                action: 'mcp_get_probe_ids',
                nonce: mcpConnector.nonce,
                status: 'active',
                limit: 500
            });
            if (idResp && idResp.success && idResp.data && Array.isArray(idResp.data.ids)) {
                ids = idResp.data.ids;
            }
        } catch (e) {}

        if (!ids.length) {
            const rows = Array.from(document.querySelectorAll('#mcp-connectors-list .mcp-connector-item, #mcp-dash-matrix-table .mcp-dash-row'));
            ids = rows.map(function(el) { return parseInt(el.dataset.id, 10); }).filter(Boolean);
        }

        if (!ids.length) {
            mcpToast('Keine aktiven Connectors zum Testen vorhanden.', 'info');
            return;
        }

        batchProbeAbort = false;
        let done = 0, okCnt = 0, authCnt = 0, errCnt = 0;
        const total = ids.length;
        const concurrency = 4;

        function renderProgress(finished) {
            if (!bar) return;
            bar.hidden = false;
            const pct = Math.round((done / total) * 100);
            bar.innerHTML =
                '<div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;">' +
                '<strong>🛰️ ' + (finished ? 'Batch-Probe abgeschlossen' : 'Chunked Batch-Probe läuft') + ': ' + done + ' / ' + total + ' (' + pct + '%)</strong>' +
                '<span>✅ ' + okCnt + ' OK · 🔑 ' + authCnt + ' Token fehlt (401) · ❌ ' + errCnt + ' Fehler</span>' +
                (finished ? '' : '<button type="button" class="mcp-pill mcp-pill-small mcp-pill-danger" onclick="mcpStopBatchProbe()">⏹ Stoppen</button>') +
                '</div>' +
                '<div class="mcp-progress-track"><div class="mcp-progress-fill" style="width:' + pct + '%"></div></div>';
        }

        renderProgress(false);
        let cursor = 0;

        async function worker() {
            while (cursor < ids.length && !batchProbeAbort) {
                const cid = ids[cursor++];
                try {
                    const resp = await $.post(mcpConnector.ajaxUrl, {
                        action: 'mcp_probe_connector',
                        nonce: mcpConnector.nonce,
                        id: cid
                    });
                    if (resp && resp.success && resp.data) {
                        if (resp.data.ok) okCnt++;
                        else if (resp.data.auth_required) authCnt++;
                        else errCnt++;
                    } else {
                        errCnt++;
                    }
                } catch (e) {
                    errCnt++;
                }
                done++;
                renderProgress(false);
            }
        }

        const workers = [];
        for (let i = 0; i < Math.min(concurrency, ids.length); i++) {
            workers.push(worker());
        }
        await Promise.all(workers);
        renderProgress(true);
        mcpToast('Batch-Probe fertig: ' + okCnt + ' OK, ' + authCnt + ' brauchen Auth-Token, ' + errCnt + ' Fehler.', errCnt === 0 ? 'success' : 'info');
    };

    /* --- Server-Side Paginated Fleet Manager (Handles 5,000+ Connectors in < 50ms) --- */
    let fleetPage = 1;
    let fleetDebounce = null;
    window.mcpDebouncedFleet = function() {
        clearTimeout(fleetDebounce);
        fleetDebounce = setTimeout(function() { mcpLoadFleet(1); }, 200);
    };

    window.mcpLoadFleet = function(page) {
        if (page) fleetPage = page;
        const listEl = document.getElementById('mcp-connectors-list');
        if (!listEl) return;
        const pageSize = parseInt($('#mcp-fleet-pagesize').val() || '25', 10);

        $.post(mcpConnector.ajaxUrl, {
            action: 'mcp_query_fleet',
            nonce: mcpConnector.nonce,
            search: $('#mcp-fleet-search').val() || '',
            transport: $('#mcp-fleet-transport').val() || 'all',
            status: $('#mcp-fleet-status').val() || 'all',
            auth_state: $('#mcp-fleet-auth').val() || 'all',
            page: fleetPage,
            per_page: pageSize
        }, function(resp) {
            if (!resp || !resp.success) return;
            const d = resp.data;
            $('#mcp-fleet-count').text(Number(d.total).toLocaleString('de-DE'));
            if (!d.items || !d.items.length) {
                listEl.innerHTML = '<div class="mcp-empty-state">Keine Connectors für diesen Filter gefunden.</div>';
            } else {
                listEl.innerHTML = d.items.map(renderFleetCard).join('');
            }
            renderPaginationBar('mcp-fleet-pagination', d.total, d.page, d.total_pages, d.per_page, 'mcpLoadFleet');
        });
    };
    window.mcpFilterFleet = window.mcpLoadFleet;

    function renderFleetCard(c) {
        const needsToken = c.auth_type !== 'none' && !c.has_api_key;
        const safeName = escapeHtml(c.name);
        const jsName = escapeJs(c.name);
        const jsAuthType = escapeJs(c.auth_type);
        const jsAuthHdr = escapeJs(c.auth_header || 'Authorization');
        const jsEp = escapeJs(c.endpoint);
        const pgUrl = mcpConnector.urls.playground + '&connector_id=' + c.id;

        return '<article class="mcp-connector-item ' + (needsToken ? 'mcp-needs-token' : '') + '" data-id="' + c.id + '">' +
            '<div class="mcp-connector-select"><input type="checkbox" class="mcp-bulk-checkbox" value="' + c.id + '" aria-label="Auswählen" /></div>' +
            '<div class="mcp-connector-info">' +
                '<div class="mcp-connector-title-row">' +
                    '<h4>' + safeName + '</h4>' +
                    '<span class="mcp-chip mcp-chip-mars">' + escapeHtml(c.type) + '</span>' +
                    '<span class="mcp-chip mcp-chip-navy">' + escapeHtml(c.transport) + '</span>' +
                    '<span class="mcp-chip mcp-chip-info">' + escapeHtml(c.environment) + '</span>' +
                    (needsToken ? '<button type="button" class="mcp-chip mcp-chip-warning mcp-token-cta" onclick="mcpOpenQuickToken(' + c.id + ',\'' + jsName + '\',\'' + jsAuthType + '\',\'' + jsAuthHdr + '\',\'' + jsEp + '\')">⚠️ Token fehlt (401) — jetzt setzen</button>' : '') +
                    (c.is_public ? '<span class="mcp-chip mcp-chip-ochre">Public</span>' : '') +
                '</div>' +
                '<div class="mcp-endpoint-line"><code>' + escapeHtml(c.endpoint) + '</code>' +
                    (c.has_api_key ? '<span class="mcp-key-pill">🔐 ' + escapeHtml(c.api_key_masked) + '</span>' : '') +
                '</div>' +
                (c.description ? '<p class="mcp-connector-desc">' + escapeHtml(c.description) + '</p>' : '') +
                '<div class="mcp-meta-line">' +
                    '<span>Health: <strong class="mcp-health-text-' + escapeHtml(c.health_status) + '">' + escapeHtml(c.health_status) + '</strong></span>' +
                    (c.last_latency_ms > 0 ? '<span>· Latenz: <strong>' + Math.round(c.last_latency_ms) + ' ms</strong></span>' : '') +
                    '<span>· Tools: <strong>' + c.tools_count + '</strong> · Res: <strong>' + c.resources_count + '</strong> · Prompts: <strong>' + c.prompts_count + '</strong></span>' +
                '</div>' +
            '</div>' +
            '<div class="mcp-connector-status"><span class="mcp-status-badge mcp-status-' + escapeHtml(c.status) + '">' + escapeHtml(c.status) + '</span></div>' +
            '<div class="mcp-connector-actions">' +
                (c.auth_type !== 'none' ? '<button type="button" class="mcp-pill mcp-pill-small ' + (needsToken ? 'mcp-pill-warning' : 'mcp-pill-ghost') + '" onclick="mcpOpenQuickToken(' + c.id + ',\'' + jsName + '\',\'' + jsAuthType + '\',\'' + jsAuthHdr + '\',\'' + jsEp + '\')">🔑 ' + (needsToken ? 'Token setzen' : 'Token ändern') + '</button>' : '') +
                '<button type="button" class="mcp-pill mcp-pill-small mcp-pill-ochre" onclick="mcpProbeConnector(' + c.id + ', this)">Probe &amp; Discover</button>' +
                '<a class="mcp-pill mcp-pill-small mcp-pill-info" href="' + pgUrl + '">Playground</a>' +
                '<button type="button" class="mcp-pill mcp-pill-small mcp-pill-' + (c.status === 'active' ? 'warning' : 'success') + '" onclick="mcpToggleStatus(' + c.id + ',\'' + escapeJs(c.status) + '\')">' + (c.status === 'active' ? 'Deaktivieren' : 'Aktivieren') + '</button>' +
                '<button type="button" class="mcp-pill mcp-pill-small mcp-pill-navy" onclick="mcpEditConnector(' + c.id + ')">Edit</button>' +
                '<button type="button" class="mcp-pill mcp-pill-small mcp-pill-danger" onclick="mcpDeleteConnector(' + c.id + ')">Delete</button>' +
            '</div>' +
        '</article>';
    }

    window.mcpToggleSelectAllVisible = function(checked) {
        document.querySelectorAll('#mcp-connectors-list .mcp-bulk-checkbox').forEach(function(cb) {
            cb.checked = checked;
        });
    };

    /* --- Server-Side Paginated Dashboard Mars-Excel Matrix (5,000+ Scale) --- */
    let dashPage = 1;
    let dashDebounce = null;
    window.mcpDebouncedDashMatrix = function() {
        clearTimeout(dashDebounce);
        dashDebounce = setTimeout(function() { mcpLoadDashMatrix(1); }, 200);
    };

    window.mcpLoadDashMatrix = function(page) {
        if (page) dashPage = page;
        const tbody = document.getElementById('mcp-dash-matrix-body');
        if (!tbody) return;
        const pageSize = parseInt($('#mcp-dash-pagesize').val() || '25', 10);

        $.post(mcpConnector.ajaxUrl, {
            action: 'mcp_query_fleet',
            nonce: mcpConnector.nonce,
            search: $('#mcp-dash-search').val() || '',
            page: dashPage,
            per_page: pageSize
        }, function(resp) {
            if (!resp || !resp.success) return;
            const d = resp.data;
            $('#mcp-dash-total-count').text(Number(d.total).toLocaleString('de-DE'));
            if (!d.items || !d.items.length) {
                tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;padding:24px;">Keine Treffer für diesen Suchbegriff.</td></tr>';
            } else {
                const startNum = (d.page - 1) * d.per_page;
                tbody.innerHTML = d.items.map(function(c, idx) {
                    const needsToken = c.auth_type !== 'none' && !c.has_api_key;
                    const jsArgs = c.id + ',\'' + escapeJs(c.name) + '\',\'' + escapeJs(c.auth_type) + '\',\'' + escapeJs(c.auth_header || 'Authorization') + '\',\'' + escapeJs(c.endpoint) + '\'';
                    const authChip = needsToken
                        ? '<button type="button" class="mcp-chip mcp-chip-warning mcp-token-cta" onclick="mcpOpenQuickToken(' + jsArgs + ')">🔑 Token fehlt</button>'
                        : (c.auth_type === 'none' ? '<span class="mcp-chip mcp-chip-success">No-Auth</span>' : '<span class="mcp-chip mcp-chip-success">🔐 Auth OK</span>');
                    return '<tr class="mcp-dash-row" data-id="' + c.id + '">' +
                        '<th scope="row" class="mcp-excel-rownum">' + (startNum + idx + 1) + '</th>' +
                        '<td><strong>' + escapeHtml(c.name) + '</strong><div class="mcp-mono-small">' + escapeHtml(c.endpoint) + '</div></td>' +
                        '<td><span class="mcp-chip mcp-chip-navy">' + escapeHtml(c.transport) + '</span> <span class="mcp-chip mcp-chip-ochre">' + escapeHtml(c.type) + '</span></td>' +
                        '<td><span class="mcp-chip mcp-chip-info">' + escapeHtml(c.environment) + '</span> ' + authChip + '</td>' +
                        '<td><span class="mcp-status-badge mcp-health-' + escapeHtml(c.health_status) + '">' + escapeHtml(c.health_status) + '</span>' + (c.last_latency_ms > 0 ? '<span class="mcp-latency-tag">' + Math.round(c.last_latency_ms) + ' ms</span>' : '') + '</td>' +
                        '<td><strong>' + c.tools_count + '</strong> Tools · <span class="mcp-status-badge mcp-status-' + escapeHtml(c.status) + '">' + escapeHtml(c.status) + '</span></td>' +
                        '<td><div class="mcp-btn-row">' +
                            (needsToken ? '<button type="button" class="mcp-pill mcp-pill-small mcp-pill-warning" onclick="mcpOpenQuickToken(' + jsArgs + ')">🔑 Token</button>' : '') +
                            '<button type="button" class="mcp-pill mcp-pill-small mcp-pill-ochre" onclick="mcpProbeConnector(' + c.id + ', this)">Probe</button>' +
                            '<button type="button" class="mcp-pill mcp-pill-small mcp-pill-navy" onclick="mcpEditConnector(' + c.id + ')">Edit</button>' +
                            '<a class="mcp-pill mcp-pill-small mcp-pill-mars" href="' + mcpConnector.urls.playground + '&connector_id=' + c.id + '">Run</a>' +
                        '</div></td></tr>';
                }).join('');
            }
            renderPaginationBar('mcp-dash-pagination', d.total, d.page, d.total_pages, d.per_page, 'mcpLoadDashMatrix');
        });
    };
    window.mcpRenderDashMatrix = window.mcpLoadDashMatrix;

    function renderPaginationBar(hostId, totalItems, currentPage, totalPages, pageSize, fnName) {
        const host = document.getElementById(hostId);
        if (!host) return;
        if (totalItems === 0) {
            host.innerHTML = '<span>0 Einträge gefunden</span>';
            return;
        }
        const from = (currentPage - 1) * pageSize + 1;
        const to = Math.min(totalItems, currentPage * pageSize);
        let btns = '<button type="button" class="mcp-page-btn" ' + (currentPage <= 1 ? 'disabled' : '') + ' onclick="' + fnName + '(1)">«</button>';
        btns += '<button type="button" class="mcp-page-btn" ' + (currentPage <= 1 ? 'disabled' : '') + ' onclick="' + fnName + '(' + (currentPage - 1) + ')">← Zurück</button>';
        const startP = Math.max(1, currentPage - 2);
        const endP = Math.min(totalPages, currentPage + 2);
        for (let p = startP; p <= endP; p++) {
            btns += '<button type="button" class="mcp-page-btn ' + (p === currentPage ? 'is-active' : '') + '" onclick="' + fnName + '(' + p + ')">' + p + '</button>';
        }
        btns += '<button type="button" class="mcp-page-btn" ' + (currentPage >= totalPages ? 'disabled' : '') + ' onclick="' + fnName + '(' + (currentPage + 1) + ')">Weiter →</button>';
        btns += '<button type="button" class="mcp-page-btn" ' + (currentPage >= totalPages ? 'disabled' : '') + ' onclick="' + fnName + '(' + totalPages + ')">»</button>';
        host.innerHTML = '<span>Zeige <strong>' + from.toLocaleString('de-DE') + '–' + to.toLocaleString('de-DE') + '</strong> von <strong>' + Number(totalItems).toLocaleString('de-DE') + '</strong> (Seite ' + currentPage + '/' + totalPages + ')</span><div class="mcp-page-btns">' + btns + '</div>';
    }

    window.mcpApplyBulkAction = function() {
        const act = $('#mcp-bulk-select').val();
        const ids = [];
        document.querySelectorAll('.mcp-bulk-checkbox:checked').forEach(function(cb) {
            ids.push(cb.value);
        });
        if (!act || ids.length === 0) {
            mcpToast('Bitte Bulk-Aktion und mindestens einen Connector wählen.', 'error');
            return;
        }
        if (act === 'delete' && !confirm(mcpConnector.strings.confirmBulkDel)) {
            return;
        }
        $.post(mcpConnector.ajaxUrl, {
            action: 'mcp_bulk_action',
            nonce: mcpConnector.nonce,
            bulk_action: act,
            ids: ids
        }, function(resp) {
            if (resp.success) {
                mcpToast(resp.data.message, 'success');
                mcpLoadFleet(fleetPage);
            }
        });
    };

    /* --- 30,000 CURATED MCP CONNECTORS & CLOUD PRODUCTIVITY SHARDED CATALOG ENGINE --- */
    let catalogCategory = 'all';
    let catalogPage = 1;
    let catalogDebounce = null;
    const selectedCatalogIds = new Set();

    function escapeHtml(str) {
        return String(str || '').replace(/[&<>"']/g, function(m) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[m];
        });
    }

    function escapeJs(str) {
        return String(str || '').replace(/\\/g, '\\\\').replace(/'/g, "\\'").replace(/"/g, '&quot;');
    }

    window.mcpDebouncedCatalog = function() {
        clearTimeout(catalogDebounce);
        catalogDebounce = setTimeout(function() { mcpQueryCatalog(1); }, 180);
    };

    window.mcpSelectCatalogCategory = function(cat, btn) {
        catalogCategory = cat || 'all';
        document.querySelectorAll('#mcp-catalog-cat-pills .mcp-cat-pill').forEach(function(b) {
            b.classList.remove('is-active');
        });
        if (btn) btn.classList.add('is-active');
        const catBtn = document.getElementById('mcp-cat-install-category-btn');
        if (catBtn) {
            catBtn.hidden = (catalogCategory === 'all');
            if (catalogCategory === 'cloud_productivity') {
                catBtn.textContent = '☁️ Alle 7 Cloud-Suites komplett installieren (7.000)';
            } else {
                catBtn.textContent = '📦 Shard „' + catalogCategory + '“ komplett installieren (1.000)';
            }
        }
        mcpQueryCatalog(1);
    };

    window.mcpToggleCatalogItemSelect = function(id, checked) {
        if (checked) selectedCatalogIds.add(id);
        else selectedCatalogIds.delete(id);
        const btn = document.getElementById('mcp-cat-install-selected-btn');
        const cnt = document.getElementById('mcp-cat-sel-count');
        if (cnt) cnt.textContent = String(selectedCatalogIds.size);
        if (btn) btn.hidden = selectedCatalogIds.size === 0;
    };

    window.mcpQueryCatalog = function(page) {
        if (page) catalogPage = page;
        const grid = document.getElementById('mcp-blueprint-grid');
        const statusLine = document.getElementById('mcp-catalog-status-line');
        if (!grid) return;

        const pageSize = parseInt($('#mcp-cat-pagesize').val() || '24', 10);
        if (statusLine) statusLine.textContent = 'Durchsuche 30.000-Connector Sharded Katalog…';

        $.post(mcpConnector.ajaxUrl, {
            action: 'mcp_query_catalog',
            nonce: mcpConnector.nonce,
            search: $('#mcp-cat-search').val() || '',
            category: catalogCategory,
            auth_filter: $('#mcp-cat-auth-filter').val() || 'all',
            transport: $('#mcp-cat-transport-filter').val() || 'all',
            page: catalogPage,
            per_page: pageSize
        }, function(resp) {
            if (!resp || !resp.success || !resp.data) {
                if (statusLine) statusLine.textContent = 'Katalog konnte nicht geladen werden.';
                return;
            }
            const d = resp.data;
            if (statusLine) {
                statusLine.innerHTML = '<strong>' + Number(d.total).toLocaleString('de-DE') + '</strong> von <strong>' + Number(d.catalog_max).toLocaleString('de-DE') + '</strong> MCP-Connectors &amp; Cloud-Integrationen passen zur Auswahl.';
            }
            if (!d.items || !d.items.length) {
                grid.innerHTML = '<div class="mcp-empty-state">Keine Treffer für diesen Filter.</div>';
            } else {
                grid.innerHTML = d.items.map(function(bp) {
                    const isNoAuth = bp.auth_type === 'none';
                    const checked = selectedCatalogIds.has(bp.id) ? 'checked' : '';
                    return '<div class="mcp-blueprint-card">' +
                        '<div class="mcp-bp-top">' +
                            '<label class="mcp-bp-select-wrap"><input type="checkbox" ' + checked + ' onchange="mcpToggleCatalogItemSelect(\'' + escapeJs(bp.id) + '\', this.checked)" /> Auswählen</label>' +
                            '<span class="mcp-chip mcp-chip-navy">' + escapeHtml(bp.transport) + '</span>' +
                            '<span class="mcp-chip ' + (isNoAuth ? 'mcp-chip-success' : 'mcp-chip-ochre') + '">' + (isNoAuth ? 'No-Auth' : ('🔑 ' + escapeHtml(bp.auth_type))) + '</span>' +
                        '</div>' +
                        '<h3>' + escapeHtml(bp.name) + '</h3>' +
                        '<p>' + escapeHtml(bp.description) + '</p>' +
                        '<code class="mcp-bp-endpoint" title="' + escapeHtml(bp.endpoint) + '">' + escapeHtml(bp.endpoint) + '</code>' +
                        '<div class="mcp-bp-footer">' +
                            '<span class="mcp-muted">' + escapeHtml(bp.category) + '</span>' +
                            '<button type="button" class="mcp-pill mcp-pill-small mcp-pill-mars" onclick="mcpInstallBlueprint(\'' + escapeJs(bp.id) + '\', this)">+ Installieren</button>' +
                        '</div>' +
                    '</div>';
                }).join('');
            }
            renderPaginationBar('mcp-catalog-pagination', d.total, d.page, d.total_pages, d.per_page, 'mcpQueryCatalog');
        });
    };
    window.mcpRenderCatalog = window.mcpQueryCatalog;

    window.mcpInstallBlueprint = function(bpId, btn) {
        if (btn) btn.disabled = true;
        $.post(mcpConnector.ajaxUrl, {
            action: 'mcp_install_blueprint',
            nonce: mcpConnector.nonce,
            blueprint_id: bpId
        }, function(resp) {
            if (btn) btn.disabled = false;
            if (resp.success) {
                mcpToast(resp.data.message, 'success');
                mcpLoadFleet(1);
                mcpRefreshStats(false);
            } else {
                mcpToast('Installation fehlgeschlagen.', 'error');
            }
        });
    };

    /* --- High-Speed Chunked Bulk SQL Installer (Installs up to 30,000 in 1,000-row sharded chunks with Live Bar!) --- */
    window.mcpInstallBatch = async function(mode, category, btn) {
        if ((mode === 'all_30000' || mode === 'all_5000') && !confirm('Alle 30.000 MCP-Connectors & Cloud-Integrationen per High-Speed Sharded Bulk-SQL (30 × 1.000 Chunks) installieren? (Bereits vorhandene werden per MD5 automatisch übersprungen.)')) {
            return;
        }
        if (mode === 'cloud_productivity' && !confirm('Alle 7.000 Flagship Cloud-Productivity Connectors (AWS, Microsoft, Google, Slack, Atlassian, Claude.ai, ChatGPT) in 7 Chunks installieren?')) {
            return;
        }
        const orig = btn ? btn.textContent : '';
        if (btn) {
            btn.disabled = true;
            btn.textContent = 'Installiere…';
        }
        const progBar = document.getElementById('mcp-install-progress-bar');
        let offset = 0;
        const limit = 1000;
        let totalInstalled = 0;
        let totalSkipped = 0;
        let hasMore = true;

        try {
            while (hasMore) {
                const resp = await $.post(mcpConnector.ajaxUrl, {
                    action: 'mcp_install_blueprint_batch',
                    nonce: mcpConnector.nonce,
                    mode: mode,
                    category: category || '',
                    ids: mode === 'ids' ? Array.from(selectedCatalogIds) : [],
                    offset: offset,
                    limit: limit
                });
                if (!resp || !resp.success || !resp.data) {
                    throw new Error((resp && resp.data && resp.data.message) || 'Batch-Installation fehlgeschlagen.');
                }
                const d = resp.data;
                totalInstalled += Number(d.installed || 0);
                totalSkipped += Number(d.skipped || 0);
                hasMore = Boolean(d.has_more);
                offset = Number(d.next_offset || 0);
                const pct = d.total > 0 ? Math.min(100, Math.round((d.processed / d.total) * 100)) : 100;
                if (progBar) {
                    progBar.hidden = false;
                    progBar.innerHTML =
                        '<div style="display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;">' +
                        '<strong>🚀 Sharded Bulk-SQL Installation: ' + Number(d.processed).toLocaleString('de-DE') + ' / ' + Number(d.total).toLocaleString('de-DE') + ' (' + pct + '%)</strong>' +
                        '<span>✅ ' + totalInstalled.toLocaleString('de-DE') + ' neu · ⏭ ' + totalSkipped.toLocaleString('de-DE') + ' übersprungen</span>' +
                        '</div>' +
                        '<div class="mcp-progress-track"><div class="mcp-progress-fill" style="width:' + pct + '%"></div></div>';
                }
            }
            mcpToast('Fertig! ' + totalInstalled.toLocaleString('de-DE') + ' MCP-Connectors installiert (' + totalSkipped.toLocaleString('de-DE') + ' bereits vorhanden).', 'success');
            mcpRefreshStats(false);
            if (document.getElementById('mcp-connectors-list')) mcpLoadFleet(1);
            if (document.getElementById('mcp-dash-matrix-body')) mcpLoadDashMatrix(1);
        } catch (err) {
            mcpToast(err.message || 'Fehler bei der Batch-Installation.', 'error');
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.textContent = orig;
            }
        }
    };

    window.mcpInstallCurrentCategory = function(btn) {
        if (catalogCategory === 'cloud_productivity') {
            mcpInstallBatch('cloud_productivity', '', btn);
        } else if (catalogCategory && catalogCategory !== 'all') {
            mcpInstallBatch('category', catalogCategory, btn);
        }
    };

    window.mcpInstallSelectedCatalog = function(btn) {
        if (selectedCatalogIds.size > 0) {
            mcpInstallBatch('ids', '', btn);
        }
    };

    window.mcpToggleImportBox = function() {
        const box = document.getElementById('mcp-import-box');
        if (box) box.hidden = !box.hidden;
    };

    window.mcpExportBundle = function() {
        $.post(mcpConnector.ajaxUrl, {
            action: 'mcp_export_bundle',
            nonce: mcpConnector.nonce
        }, function(resp) {
            if (resp.success) {
                const json = JSON.stringify(resp.data, null, 2);
                triggerDownload('affronter-mcp-connectors-bundle.json', json, 'application/json');
                mcpToast('Connector-Bundle exportiert (Secrets geschützt).', 'success');
            }
        });
    };

    window.mcpRunImportBundle = function() {
        const raw = $('#mcp-import-textarea').val();
        $.post(mcpConnector.ajaxUrl, {
            action: 'mcp_import_bundle',
            nonce: mcpConnector.nonce,
            json: raw
        }, function(resp) {
            if (resp.success) {
                mcpToast(resp.data.message, 'success');
                setTimeout(function() { location.reload(); }, 700);
            } else {
                mcpToast((resp.data && resp.data.message) || 'Import fehlgeschlagen.', 'error');
            }
        });
    };

    /* =========================================================================
     * 6. JSON-RPC 2.0 PLAYGROUND
     * ========================================================================= */
    window.mcpPlaygroundPreset = function(method) {
        $('#mcp-pg-method').val(method);
        if (method === 'initialize') {
            $('#mcp-pg-params').val(JSON.stringify({
                protocolVersion: '2025-03-26',
                capabilities: {},
                clientInfo: { name: 'Affronter-Playground', version: '2.0.0' }
            }, null, 2));
        } else if (method === 'tools/call') {
            $('#mcp-pg-params').val(JSON.stringify({
                name: 'wp_site_health_info',
                arguments: {}
            }, null, 2));
        } else {
            $('#mcp-pg-params').val('{}');
        }
    };

    window.mcpPlaygroundConnectorChanged = function() {
        const sel = document.getElementById('mcp-pg-connector');
        const box = document.getElementById('mcp-pg-discovered-tools');
        if (!sel || !box) return;
        const opt = sel.options[sel.selectedIndex];
        let tools = [];
        if (sel.value === '0') {
            tools = [
                { name: 'wp_site_health_info' },
                { name: 'wp_list_posts' },
                { name: 'wp_list_connectors' },
                { name: 'wp_list_categories_tags' },
                { name: 'wp_create_draft' }
            ];
        } else {
            try { tools = JSON.parse(opt.dataset.tools || '[]'); } catch (e) { tools = []; }
        }
        if (!tools.length) {
            box.innerHTML = '<span class="mcp-muted">Tipp: Führe <code>tools/list</code> aus, um Tools dieses Servers anzuzeigen.</span>';
            return;
        }
        box.innerHTML = '<span class="mcp-muted" style="width:100%;">Klicke ein Tool zum Ausfüllen:</span>' +
            tools.map(function(t) {
                return '<button type="button" class="mcp-tool-pill" onclick="mcpFillToolCall(\'' +
                    String(t.name).replace(/'/g, '') + '\')">' + t.name + '</button>';
            }).join('');
    };

    window.mcpFillToolCall = function(toolName) {
        $('#mcp-pg-method').val('tools/call');
        const sampleArgs = toolName === 'wp_list_posts' ? { post_type: 'post', limit: 5 }
            : (toolName === 'wp_create_draft' ? { title: 'Mars Sol Draft', content: '<p>Draft created via Affronter MCP.</p>' } : {});
        $('#mcp-pg-params').val(JSON.stringify({ name: toolName, arguments: sampleArgs }, null, 2));
        mcpToast('Tool "' + toolName + '" geladen.', 'info');
    };

    window.mcpRunPlayground = function() {
        const btn = document.getElementById('mcp-pg-run-btn');
        if (btn) btn.disabled = true;
        $('#mcp-pg-http-badge').text('Sende…');

        $.post(mcpConnector.ajaxUrl, {
            action: 'mcp_playground_call',
            nonce: mcpConnector.nonce,
            connector_id: $('#mcp-pg-connector').val(),
            method: $('#mcp-pg-method').val(),
            params: $('#mcp-pg-params').val()
        }, function(resp) {
            if (btn) btn.disabled = false;
            if (resp.success) {
                const d = resp.data;
                $('#mcp-pg-http-badge')
                    .removeClass('mcp-chip-navy mcp-chip-success mcp-chip-danger')
                    .addClass(d.ok ? 'mcp-chip-success' : 'mcp-chip-danger')
                    .text((d.ok ? 'OK · ' : 'ERR · ') + 'HTTP ' + d.http_status);
                $('#mcp-pg-latency-badge').text(d.latency_ms + ' ms');
                const pretty = d.data ? JSON.stringify(d.data, null, 2) : (d.raw_body || d.error || 'Empty response');
                $('#mcp-pg-output').val(pretty);
                $('#mcp-pg-curl').val(d.curl || '');
                mcpToast(d.ok ? 'JSON-RPC Call erfolgreich (' + d.latency_ms + ' ms)' : ('Fehler: ' + d.error), d.ok ? 'success' : 'error');
            } else {
                mcpToast((resp.data && resp.data.message) || 'Call fehlgeschlagen.', 'error');
            }
        });
    };

    window.mcpFormatJsonField = function(id) {
        const el = document.getElementById(id);
        if (!el) return;
        try {
            el.value = JSON.stringify(JSON.parse(el.value), null, 2);
        } catch (err) {
            mcpToast('JSON-Syntaxfehler: ' + err.message, 'error');
        }
    };

    /* =========================================================================
     * 7. CLIENT CONFIG GENERATOR & SCOPED SERVER TOKEN VAULT
     * ========================================================================= */
    const TARGET_FILENAMES = {
        claude: 'claude_desktop_config.json',
        cursor: '.cursor/mcp.json',
        vscode: '.vscode/mcp.json',
        antigravity: 'mcp_config.json',
        windsurf: 'mcp_servers.json',
        'docker-env': '.env.mcp'
    };

    window.mcpSelectConfigTarget = function(target, btn) {
        currentConfigTarget = target;
        document.querySelectorAll('.mcp-config-targets .mcp-cat-pill').forEach(function(b) {
            b.classList.remove('is-active');
        });
        if (btn) btn.classList.add('is-active');
        $('#mcp-cfg-filename-label').text(TARGET_FILENAMES[target] || 'mcp.json');
        mcpRefreshGeneratedConfig();
    };

    window.mcpRefreshGeneratedConfig = function() {
        $.post(mcpConnector.ajaxUrl, {
            action: 'mcp_generate_config',
            nonce: mcpConnector.nonce,
            target: currentConfigTarget,
            only_active: $('#mcp-cfg-only-active').is(':checked') ? 1 : 0,
            include_wp_self: $('#mcp-cfg-include-wp').is(':checked') ? 1 : 0,
            mask_secrets: $('#mcp-cfg-mask-secrets').is(':checked') ? 1 : 0
        }, function(resp) {
            if (resp.success) {
                $('#mcp-cfg-output').val(resp.data.config);
            }
        });
    };

    window.mcpDownloadGeneratedConfig = function() {
        const name = (TARGET_FILENAMES[currentConfigTarget] || 'mcp.json').split('/').pop();
        triggerDownload(name, $('#mcp-cfg-output').val(), 'text/plain');
    };

    window.mcpCreateServerToken = function() {
        $.post(mcpConnector.ajaxUrl, {
            action: 'mcp_create_server_token',
            nonce: mcpConnector.nonce,
            label: $('#mcp-token-label').val(),
            scope: $('#mcp-token-scope').val(),
            expires_days: $('#mcp-token-days').val()
        }, function(resp) {
            if (resp.success) {
                $('#mcp-new-token-value').text(resp.data.token);
                const banner = document.getElementById('mcp-new-token-banner');
                if (banner) banner.hidden = false;
                mcpToast('Scoped Bearer Token erzeugt! Bitte sofort kopieren.', 'success');
            } else {
                mcpToast('Token-Erstellung fehlgeschlagen.', 'error');
            }
        });
    };

    window.mcpRevokeServerToken = function(id) {
        if (!confirm('Dieses MCP Server Token wirklich widerrufen?')) return;
        $.post(mcpConnector.ajaxUrl, {
            action: 'mcp_revoke_server_token',
            nonce: mcpConnector.nonce,
            id: id
        }, function(resp) {
            if (resp.success) {
                mcpToast(resp.data.message, 'success');
                setTimeout(function() { location.reload(); }, 450);
            }
        });
    };

    /* =========================================================================
     * 8. LIVE TELEMETRY, INTERACTIVE SVG CHART & AUDIT LOGS
     * ========================================================================= */
    window.mcpRefreshStats = function(showNotice) {
        $.post(mcpConnector.ajaxUrl, {
            action: 'mcp_get_stats',
            nonce: mcpConnector.nonce,
            days: 7
        }, function(resp) {
            if (!resp.success) return;
            const s = resp.data;
            $('#mcp-today-requests, #stats-total-requests').text(s.total_requests);
            $('#stats-success-count').text(s.total_success);
            $('#stats-error-count').text(s.total_errors);
            $('#stats-avg-response').text(s.avg_response_time + ' ms');
            $('#mcp-avg-latency').text(s.avg_response_time + ' ms Avg');
            $('#mcp-success-rate').text(s.success_rate + '%');
            $('#mcp-active-connectors').text(s.active_connectors + ' / ' + s.total_connectors);
            $('#mcp-discovered-tools').text(s.discovered_tools);

            const chip = $('#mcp-status-chip');
            if (chip.length) {
                chip.removeClass('mcp-chip-success mcp-chip-warning mcp-chip-danger');
                if (s.success_rate >= 95) {
                    chip.addClass('mcp-chip-success').text('Healthy');
                } else if (s.success_rate >= 80) {
                    chip.addClass('mcp-chip-warning').text('Warning');
                } else {
                    chip.addClass('mcp-chip-danger').text('Critical');
                }
            }
            if (showNotice) mcpToast('Live-Telemetrie aktualisiert.', 'success');
        });
    };

    window.mcpLoadTelemetryChart = function(days) {
        $.post(mcpConnector.ajaxUrl, {
            action: 'mcp_get_stats',
            nonce: mcpConnector.nonce,
            days: days || 14
        }, function(resp) {
            if (resp.success) {
                renderSvgTelemetryChart(resp.data.last_7_days || []);
            }
        });
    };

    function renderSvgTelemetryChart(series) {
        const host = document.getElementById('mcp-telemetry-chart-container');
        if (!host) return;
        if (!series || !series.length) {
            host.innerHTML = '<p class="mcp-muted">Keine Zeitreihendaten vorhanden.</p>';
            return;
        }
        const W = Math.max(680, series.length * 52);
        const H = 220;
        const padL = 42, padR = 24, padT = 20, padB = 38;
        const plotW = W - padL - padR;
        const plotH = H - padT - padB;

        const maxReq = Math.max(5, Math.max.apply(null, series.map(function(d) { return d.requests; })));
        const maxLat = Math.max(100, Math.max.apply(null, series.map(function(d) { return d.latency; })));
        const barSlot = plotW / series.length;
        const barW = Math.min(28, barSlot * 0.56);

        let bars = '';
        let latPoints = [];
        let labels = '';

        series.forEach(function(d, i) {
            const cx = padL + i * barSlot + barSlot / 2;
            const okH = (d.success / maxReq) * plotH;
            const errH = (d.errors / maxReq) * plotH;
            const okY = padT + plotH - okH;
            const errY = okY - errH;

            bars += '<rect x="' + (cx - barW / 2).toFixed(1) + '" y="' + okY.toFixed(1) + '" width="' + barW.toFixed(1) + '" height="' + okH.toFixed(1) + '" rx="4" fill="#059669"><title>' + d.date + ': ' + d.success + ' OK</title></rect>';
            if (d.errors > 0) {
                bars += '<rect x="' + (cx - barW / 2).toFixed(1) + '" y="' + errY.toFixed(1) + '" width="' + barW.toFixed(1) + '" height="' + errH.toFixed(1) + '" rx="3" fill="#c1272d"><title>' + d.date + ': ' + d.errors + ' Errors</title></rect>';
            }

            const ly = padT + plotH - (d.latency / maxLat) * plotH;
            latPoints.push(cx.toFixed(1) + ',' + ly.toFixed(1));
            labels += '<text x="' + cx.toFixed(1) + '" y="' + (H - 12) + '" text-anchor="middle" font-size="10" fill="#64748b">' + d.date.slice(5) + '</text>';
        });

        const gridLines = [0, 0.5, 1].map(function(f) {
            const y = padT + plotH - f * plotH;
            return '<line x1="' + padL + '" y1="' + y + '" x2="' + (W - padR) + '" y2="' + y + '" stroke="#cbd5e1" stroke-dasharray="3 4" stroke-width="1"/>' +
                   '<text x="' + (padL - 8) + '" y="' + (y + 4) + '" text-anchor="end" font-size="10" fill="#64748b">' + Math.round(maxReq * f) + '</text>';
        }).join('');

        host.innerHTML = '<svg viewBox="0 0 ' + W + ' ' + H + '" width="100%" height="220" role="img" aria-label="MCP Request Telemetry Chart">' +
            gridLines + bars +
            '<polyline fill="none" stroke="#d97706" stroke-width="2.5" points="' + latPoints.join(' ') + '"/>' +
            labels + '</svg>';
    }

    window.mcpExportStatsCsv = function() {
        const days = $('#mcp-stats-days').val() || 30;
        $.post(mcpConnector.ajaxUrl, {
            action: 'mcp_export_csv',
            nonce: mcpConnector.nonce,
            days: days
        }, function(resp) {
            if (resp.success) {
                triggerDownload(resp.data.filename, resp.data.csv, 'text/csv');
                mcpToast('Telemetrie als CSV exportiert.', 'success');
            }
        });
    };

    window.mcpClearLogs = function() {
        if (!confirm(mcpConnector.strings.confirmClearLog)) return;
        $.post(mcpConnector.ajaxUrl, {
            action: 'mcp_clear_logs',
            nonce: mcpConnector.nonce
        }, function(resp) {
            if (resp.success) {
                mcpToast(resp.data.message, 'success');
                setTimeout(function() { location.reload(); }, 450);
            }
        });
    };

    /* =========================================================================
     * 9. SETTINGS, LANGUAGE, THEME & CLIPBOARD UTILITIES
     * ========================================================================= */
    window.mcpSaveGeneralSettings = function(e) {
        e.preventDefault();
        const f = $(e.target);
        $.post(mcpConnector.ajaxUrl, {
            action: 'mcp_save_settings',
            nonce: mcpConnector.nonce,
            refresh_interval: f.find('[name="refresh_interval"]').val(),
            request_timeout: f.find('[name="request_timeout"]').val(),
            circuit_breaker_threshold: f.find('[name="circuit_breaker_threshold"]').val(),
            circuit_cooldown_min: f.find('[name="circuit_cooldown_min"]').val(),
            max_log_rows: f.find('[name="max_log_rows"]').val(),
            default_language: f.find('[name="default_language"]').val(),
            theme_mode: f.find('[name="theme_mode"]').val(),
            cron_watchdog_interval: f.find('[name="cron_watchdog_interval"]').val(),
            alert_webhook_url: f.find('[name="alert_webhook_url"]').val(),
            alert_email: f.find('[name="alert_email"]').val(),
            wp_mcp_server_name: f.find('[name="wp_mcp_server_name"]').val(),
            enable_logging: f.find('[name="enable_logging"]').is(':checked') ? 1 : 0,
            enable_wp_mcp_server: f.find('[name="enable_wp_mcp_server"]').is(':checked') ? 1 : 0,
            cron_watchdog_enabled: f.find('[name="cron_watchdog_enabled"]').is(':checked') ? 1 : 0,
            allow_local_endpoints: f.find('[name="allow_local_endpoints"]').is(':checked') ? 1 : 0
        }, function(resp) {
            if (resp.success) {
                mcpToast(resp.data.message, 'success');
            } else {
                mcpToast('Einstellungen konnten nicht gespeichert werden.', 'error');
            }
        });
    };

    window.mcpSwitchLanguage = function(lang) {
        $.post(mcpConnector.ajaxUrl, {
            action: 'mcp_set_user_pref',
            nonce: mcpConnector.nonce,
            lang: lang
        }, function() {
            location.reload();
        });
    };

    window.mcpToggleTheme = function() {
        const wrap = document.querySelector('.mcp-connector-wrap');
        const next = (wrap && wrap.dataset.mcpTheme === 'mars-night') ? 'mars-light' : 'mars-night';
        if (wrap) wrap.dataset.mcpTheme = next;
        $.post(mcpConnector.ajaxUrl, {
            action: 'mcp_set_user_pref',
            nonce: mcpConnector.nonce,
            theme: next
        });
        mcpToast('Theme gewechselt: ' + (next === 'mars-night' ? 'Mars Night' : 'Mars Light'), 'info');
    };

    window.mcpCopyText = function(elId) {
        const el = document.getElementById(elId);
        if (!el) return;
        mcpCopyRaw(el.value || el.textContent || '');
    };

    window.mcpCopyElementText = function(elId) {
        const el = document.getElementById(elId);
        if (!el) return;
        mcpCopyRaw(el.textContent || '');
    };

    window.mcpCopyRaw = function(text) {
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(function() {
                mcpToast(mcpConnector.strings.copied, 'success');
            });
        } else {
            const ta = document.createElement('textarea');
            ta.value = text;
            document.body.appendChild(ta);
            ta.select();
            document.execCommand('copy');
            ta.remove();
            mcpToast(mcpConnector.strings.copied, 'success');
        }
    };

    function triggerDownload(filename, content, mime) {
        const blob = new Blob([content], { type: mime || 'text/plain' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = filename;
        document.body.appendChild(a);
        a.click();
        a.remove();
        URL.revokeObjectURL(url);
    }

    /* =========================================================================
     * 10. GEEK COMMAND PALETTE (⌘K / Ctrl+K)
     * ========================================================================= */
    const COMMANDS = [
        { label: '🏠 Command Center Dashboard',                       key: 'dashboard home mars',                    run: function() { location.href = mcpConnector.urls.dashboard; } },
        { label: '🌌 30.000 MCP-Connectors & Sharded Katalog',        key: '30000 5000 catalog connectors shards',   run: function() { location.href = mcpConnector.urls.connectors + '#blueprints'; } },
        { label: '☁️ 7 Cloud-Suites installieren (7.000: AWS/MS/Google/Slack/Atlassian/Claude/ChatGPT)', key: 'cloud aws microsoft google slack atlassian claude chatgpt 7000', run: function() { mcpCloseDialog('mcp-cmd-dialog'); mcpInstallBatch('cloud_productivity', '', null); } },
        { label: '⚡ 6.000 Zero-Auth Connectors installieren',        key: 'zero auth free 6000 install',            run: function() { mcpCloseDialog('mcp-cmd-dialog'); mcpInstallBatch('zero_auth', '', null); } },
        { label: '🚀 Alle 30.000 MCP-Connectors installieren',        key: 'all 30000 install batch bulk',           run: function() { mcpCloseDialog('mcp-cmd-dialog'); mcpInstallBatch('all_30000', '', null); } },
        { label: '🧪 MCP JSON-RPC 2.0 Playground',                    key: 'playground jsonrpc run',                 run: function() { location.href = mcpConnector.urls.playground; } },
        { label: '⚡ Client Configs, Server & PowerShell Token',  key: 'config claude cursor powershell token', run: function() { location.href = mcpConnector.urls.configs; } },
        { label: '📊 Live-Telemetrie & Audit-Logs',               key: 'stats telemetry logs csv',         run: function() { location.href = mcpConnector.urls.stats; } },
        { label: '🪐 1400×650 Banner Studio & Settings',          key: 'banner settings studio',           run: function() { location.href = mcpConnector.urls.settings; } },
        { label: '➕ Neuen MCP-Connector anlegen',                key: 'add new connector',                run: function() { mcpCloseDialog('mcp-cmd-dialog'); mcpOpenAddConnector(); } },
        { label: '🖼️ 1400×650 Banner aus Mediathek wählen',       key: 'upload banner media',              run: function() { mcpCloseDialog('mcp-cmd-dialog'); mcpOpenBannerMediaPicker(); } },
        { label: '✨ Gemini Banner Prompt & Metadaten',           key: 'gemini prompt metadata',           run: function() { mcpCloseDialog('mcp-cmd-dialog'); mcpOpenGeminiModal(); } },
        { label: '⚡ Aktive MCP-Connectors testen (Chunked)',     key: 'probe test all batch',             run: function() { mcpCloseDialog('mcp-cmd-dialog'); mcpTestAllConnectors(); } },
        { label: '🌓 Mars Light / Mars Night umschalten',         key: 'theme dark light night',           run: function() { mcpCloseDialog('mcp-cmd-dialog'); mcpToggleTheme(); } }
    ];

    window.mcpOpenCommandPalette = function() {
        mcpOpenDialog('mcp-cmd-dialog');
        const inp = document.getElementById('mcp-cmd-input');
        if (inp) {
            inp.value = '';
            mcpFilterCommands('');
            inp.focus();
        }
    };

    window.mcpFilterCommands = function(q) {
        const list = document.getElementById('mcp-cmd-list');
        if (!list) return;
        const term = (q || '').toLowerCase();
        list.innerHTML = '';
        COMMANDS.filter(function(c) {
            return !term || c.label.toLowerCase().includes(term) || c.key.includes(term);
        }).forEach(function(cmd) {
            const li = document.createElement('li');
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.textContent = cmd.label;
            btn.addEventListener('click', cmd.run);
            li.appendChild(btn);
            list.appendChild(li);
        });
    };

    /* =========================================================================
     * 11. BOOTSTRAP ON DOM READY
     * ========================================================================= */
    $(document).ready(function() {
        initDialogLightDismissFallback();
        initBannerDropzone();
        updateMarsAndClocks();
        setInterval(updateMarsAndClocks, 1000);

        if (document.getElementById('mcp-blueprint-grid')) {
            mcpQueryCatalog(1);
        }
        const fleetPag = document.getElementById('mcp-fleet-pagination');
        if (fleetPag && fleetPag.dataset.total) {
            renderPaginationBar('mcp-fleet-pagination', parseInt(fleetPag.dataset.total, 10), 1, parseInt(fleetPag.dataset.pages || '1', 10), 25, 'mcpLoadFleet');
        }
        const dashPag = document.getElementById('mcp-dash-pagination');
        if (dashPag && dashPag.dataset.total) {
            renderPaginationBar('mcp-dash-pagination', parseInt(dashPag.dataset.total, 10), 1, parseInt(dashPag.dataset.pages || '1', 10), 25, 'mcpLoadDashMatrix');
        }
        if (document.getElementById('mcp-pg-connector')) {
            mcpPlaygroundConnectorChanged();
        }

        const chartHost = document.getElementById('mcp-telemetry-chart-container');
        if (chartHost && chartHost.dataset.initial) {
            try {
                renderSvgTelemetryChart(JSON.parse(chartHost.dataset.initial));
            } catch (e) {}
        }

        if (document.getElementById('mcp-today-requests') || document.getElementById('stats-total-requests')) {
            setInterval(function() { mcpRefreshStats(false); }, mcpConnector.refreshInterval || 30000);
        }

        // Global ⌘K / Ctrl+K shortcut for Command Palette
        document.addEventListener('keydown', function(e) {
            if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
                e.preventDefault();
                mcpOpenCommandPalette();
            }
        });
    });

})(jQuery);
