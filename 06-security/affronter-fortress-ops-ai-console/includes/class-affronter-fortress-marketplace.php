<?php
/**
 * Affronter Fortress v3.0.0 — Dedicated Standalone Extension Marketplace Page (Pills, Chips & 3px Hover-Lift Magiccards).
 *
 * Accessible via:
 *  - Fortress Ops & AI -> Marketplace (admin.php?page=affronter-fortress-marketplace)
 *  - Einstellungen (Settings) -> Fortress Marketplace (options-general.php?page=affronter-fortress-marketplace-settings)
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Affronter_Fortress_Marketplace {
	const PAGE_SLUG          = 'affronter-fortress-marketplace';
	const SETTINGS_PAGE_SLUG = 'affronter-fortress-marketplace-settings';

	public static function render_page() {
		if ( ! Affronter_Fortress_Security::user_may_access() ) {
			wp_die( esc_html__( 'Zugriff verweigert.', 'affronter-fortress-ops' ) );
		}
		Affronter_Fortress_Modules::ensure_defaults();
		$console_url = admin_url( 'admin.php?page=' . Affronter_Fortress_Ops::SLUG );
		$posture     = Affronter_Fortress_Extensions::security_posture();
		$webhook     = Affronter_Fortress_Extensions::public_webhook();
		$packs       = class_exists( 'Affronter_Fortress_Extensions_Pack' ) ? Affronter_Fortress_Extensions_Pack::power_packs() : array();
		?>
<div class="wrap aff-wrap aff-mp-wrap" id="aff-mp-root" data-page="marketplace">

  <!-- Mars Sol Hero Header -->
  <header class="aff-head aff-mp-hero">
    <div>
      <div class="aff-mp-brand-pills">
        <span class="aff-pill aff-pill--mars">🪐 Affronter Cloud AI-Ecosystem</span>
        <span class="aff-pill aff-pill--new">🔥 50 EXTENSIONS · +15 NEU v3.2</span>
        <span class="aff-pill aff-pill--blue">🟠 Claude.ai + 12.000-Connector Ready</span>
      </div>
      <h1>🛒 Affronter Fortress Extension Marketplace <small>v<?php echo esc_html( AFFRONTER_FORTRESS_VERSION ); ?></small></h1>
      <p>Eigenständiger Plugin-Marktplatz mit <strong>Pills, Chips &amp; 3px Hover-Lift Magiccards</strong> — <strong>50 produktive Extensions</strong> (Claude.ai, Zapier-Killer Automation, Slack-Killer Collab, XDR Security, Growth &amp; Mars Cosmetics, DevOps &amp; Sovereign EU Cloud).</p>
    </div>
    <div class="aff-lock">
      <a class="aff-pill aff-pill--ghost" href="<?php echo esc_url( $console_url ); ?>">← Fortress Console</a>
      <button type="button" class="aff-pill aff-pill--ghost" id="aff-cmd-open" title="Befehlspalette öffnen (Strg+K / ⌘K)">⌘K Befehle</button>
      <button type="button" class="aff-pill aff-pill--ghost" id="aff-theme-toggle" aria-pressed="false">🌙 Mars Night</button>
      <span class="aff-mars-badge" id="aff-mars-sol-chip">🔴 Sol --</span>
      <span id="aff-lock-state"></span>
      <button type="button" class="button" id="aff-unlock">Step-up</button>
      <button type="button" class="button" id="aff-lock">Sperren</button>
    </div>
  </header>

  <!-- 5 Marketplace KPI Magiccards -->
  <section class="aff-mp-kpi-grid" aria-label="Marketplace Kennzahlen">
    <article class="aff-magic-card aff-mc--red">
      <span class="aff-mc-cat">Katalog</span>
      <div class="aff-mc-val" id="aff-mp-kpi-total"><?php echo (int) $posture['total_extensions']; ?></div>
      <div class="aff-mc-title">Verfügbare Extensions</div>
      <div class="aff-mc-sub">15 v3.2 · 25 v3.1 · 6 v3.0 · 4 Core</div>
    </article>
    <article class="aff-magic-card aff-mc--blue">
      <span class="aff-mc-cat">Laufzeit</span>
      <div class="aff-mc-val" id="aff-mp-kpi-active"><?php echo (int) $posture['active_extensions']; ?></div>
      <div class="aff-mc-title">Aktive Extensions</div>
      <div class="aff-mc-sub">Live in WordPress eingehängt</div>
    </article>
    <article class="aff-magic-card aff-mc--ochre">
      <span class="aff-mc-cat">Release 3.2</span>
      <div class="aff-mc-val" id="aff-mp-kpi-new"><?php echo (int) ( $posture['new_v32_count'] ?? 15 ); ?></div>
      <div class="aff-mc-title">Neu in v3.2 (50 Gesamt)</div>
      <div class="aff-mc-sub">Claude.ai · DMARC · PQC · Vector · DR</div>
    </article>
    <article class="aff-magic-card aff-mc--red">
      <span class="aff-mc-cat">Zero-Trust</span>
      <div class="aff-mc-val" id="aff-mp-kpi-grade"><?php echo esc_html( $posture['grade'] ); ?> <small style="font-size:14px;opacity:.85;"><?php echo (int) $posture['score']; ?>/100</small></div>
      <div class="aff-mc-title">Security Posture Grade</div>
      <div class="aff-mc-sub">Live berechnet aus Core &amp; Extensions</div>
    </article>
    <article class="aff-magic-card aff-mc--blue">
      <span class="aff-mc-cat">SDK 1.0</span>
      <div class="aff-mc-val" id="aff-mp-kpi-custom"><?php echo (int) $posture['custom_count']; ?></div>
      <div class="aff-mc-title">Custom ZIP Extensions</div>
      <div class="aff-mc-sub">Deklarativ · 0 ausführbarer Code</div>
    </article>
  </section>

  <!-- 1-Click Ecosystem Power-Packs Strip -->
  <?php if ( ! empty( $packs ) ) : ?>
  <section class="aff-mp-packs-bar" aria-label="1-Klick Ecosystem Power-Packs">
    <span class="aff-pill aff-pill--mars">🚀 1-Klick Power-Packs:</span>
    <?php foreach ( $packs as $pk ) : ?>
      <button type="button" class="aff-pack-btn" data-pack="<?php echo esc_attr( $pk['id'] ); ?>">
        <?php echo esc_html( $pk['label'] ); ?> <span class="aff-chip"><?php echo count( $pk['ids'] ); ?>×</span>
      </button>
    <?php endforeach; ?>
  </section>
  <?php endif; ?>

  <!-- Filter Pills, Status Chips & Instant Search -->
  <section class="aff-mp-toolbar" aria-label="Marketplace Filter">
    <div class="aff-mp-pills" id="aff-mp-pills" role="tablist" aria-label="Kategorien">
      <button type="button" class="aff-filter-pill is-active" data-filter="all">✨ Alle (50)</button>
      <button type="button" class="aff-filter-pill aff-filter-pill--new" data-filter="v32">🔥 Neu in v3.2 (15)</button>
      <button type="button" class="aff-filter-pill" data-filter="v31">⚡ v3.1 Pack (25)</button>
      <button type="button" class="aff-filter-pill" data-filter="v30">🆕 v3.0 Suite (6)</button>
      <button type="button" class="aff-filter-pill" data-filter="automation">⚡ Automation (Zapier+)</button>
      <button type="button" class="aff-filter-pill" data-filter="collab">💬 Collab (Slack+)</button>
      <button type="button" class="aff-filter-pill" data-filter="security">🛡️ Security</button>
      <button type="button" class="aff-filter-pill" data-filter="zero-trust">🧬 Zero-Trust</button>
      <button type="button" class="aff-filter-pill" data-filter="mcp-ai">🌐 MCP &amp; AI</button>
      <button type="button" class="aff-filter-pill" data-filter="threat-intel">🚨 Threat Intel</button>
      <button type="button" class="aff-filter-pill" data-filter="compliance">⚖️ Compliance</button>
      <button type="button" class="aff-filter-pill" data-filter="growth">🚀 Commerce &amp; Growth</button>
      <button type="button" class="aff-filter-pill" data-filter="devops">🛠️ DevOps &amp; Infra</button>
      <button type="button" class="aff-filter-pill" data-filter="operations">⚙️ Operations</button>
      <button type="button" class="aff-filter-pill" data-filter="enabled">✅ Aktiv</button>
      <button type="button" class="aff-filter-pill" data-filter="disabled">⏸️ Inaktiv</button>
      <button type="button" class="aff-filter-pill" data-filter="declarative">📦 Custom ZIP</button>
    </div>
    <div class="aff-mp-search-row">
      <input type="search" id="aff-mp-search" placeholder="🔍 Extension, Chip, Capability oder Hook suchen (z. B. Claude, DMARC, PQC, Zapier, Slack, 12.000, PrestaShop) …" aria-label="Extensions durchsuchen">
      <span class="aff-pill aff-pill--cat" id="aff-mp-count-pill">50 Treffer</span>
      <select id="aff-mp-sort" aria-label="Sortierung">
        <option value="new">Sortieren: Neu in v3.2 zuerst</option>
        <option value="active">Sortieren: Aktive zuerst</option>
        <option value="name">Sortieren: Name (A–Z)</option>
        <option value="category">Sortieren: Kategorie</option>
      </select>
      <button type="button" class="button button-primary" id="aff-mp-refresh">🔄 Aktualisieren</button>
    </div>
  </section>

  <!-- Extension Magiccards Grid -->
  <section id="aff-mp-grid" class="aff-mp-grid" aria-live="polite"></section>

  <!-- Declarative Extension Studio + Encrypted Webhook Alerts -->
  <section class="aff-grid2 aff-mp-studio-band">
    <article class="aff-card aff-mp-studio-card">
      <div class="aff-mp-card-kicker"><span class="aff-pill aff-pill--blue">📦 Zero-Trust Importer</span> <span class="aff-chip">extension.json</span> <span class="aff-chip">max. 2 MB</span></div>
      <h3>Deklarative Extension (.zip) importieren</h3>
      <p class="aff-muted">Der Kern akzeptiert ausschließlich sichere Daten-ZIPs (<code>extension.json</code>, <code>.md</code>, <code>.txt</code>) ohne ausführbaren PHP/JS-Code. Nach dem Upload erscheint sie sofort als Magiccard oben.</p>
      <div class="aff-row">
        <input id="aff-mp-ext-file" type="file" accept=".zip">
        <button type="button" class="button button-primary" id="aff-mp-ext-import">⬆️ Extension-ZIP importieren</button>
      </div>
      <hr class="aff-sep" style="margin:14px 0;">
      <h4>⚡ 1-Klick Starter-Extension ZIP Generator</h4>
      <p class="aff-muted">Erzeuge eine sofort importierbare, SDK-1.0-konforme deklarative Extension-Vorlage:</p>
      <div class="aff-row">
        <button type="button" class="button" id="aff-mp-export-starter">📥 Starter-Extension ZIP herunterladen</button>
      </div>
    </article>

    <article class="aff-card aff-mp-studio-card">
      <div class="aff-mp-card-kicker"><span class="aff-pill aff-pill--mars">🔔 Encrypted Alerting</span> <span class="aff-chip">AES-256-GCM</span> <span class="aff-chip">SSRF-Safe</span></div>
      <h3>Security Webhook Alerts (Slack · Discord · Teams · HTTPS)</h3>
      <p class="aff-muted">Erhalte Echtzeit-Benachrichtigungen bei Integrity-Watchdog-Abweichungen oder Security-Events. Die Webhook-URL wird AES-256-GCM verschlüsselt gespeichert.</p>
      <div class="aff-grid3" style="margin-top:8px;">
        <select id="aff-wh-provider" aria-label="Webhook Provider">
          <option value="slack" <?php selected( $webhook['provider'], 'slack' ); ?>>Slack Webhook</option>
          <option value="discord" <?php selected( $webhook['provider'], 'discord' ); ?>>Discord Webhook</option>
          <option value="teams" <?php selected( $webhook['provider'], 'teams' ); ?>>Microsoft Teams</option>
          <option value="generic" <?php selected( $webhook['provider'], 'generic' ); ?>>Generic HTTPS JSON</option>
        </select>
        <input id="aff-wh-url" type="url" autocomplete="off" placeholder="<?php echo esc_attr( $webhook['configured'] ? 'Gespeichert (' . $webhook['host'] . ') — leer lassen zum Beibehalten' : 'https://hooks.slack.com/services/…' ); ?>">
        <label style="display:flex;align-items:center;gap:6px;font-weight:600;"><input type="checkbox" id="aff-wh-enabled" <?php checked( ! empty( $webhook['enabled'] ) ); ?>> Alerts aktiv</label>
      </div>
      <div class="aff-row">
        <button type="button" class="button button-primary" id="aff-wh-save">🔐 Webhook verschlüsselt speichern</button>
        <button type="button" class="button" id="aff-wh-test">📡 Test-Alarm senden</button>
        <span class="aff-muted" id="aff-wh-status" style="margin:0;"><?php echo $webhook['configured'] ? esc_html( 'Host: ' . $webhook['host'] ) : esc_html( 'Noch kein Webhook konfiguriert' ); ?></span>
      </div>
    </article>
  </section>

  <!-- Corporate Identity Footer -->
  <footer class="aff-mp-footer">
    <span><strong>Affronter II | AI-Development and Digital Services GmbH</strong> · Leopoldstraße 2–8, 32051 Herford, Deutschland</span>
    <span>Affronter Cloud AI-Ecosystem · Fortress Marketplace v<?php echo esc_html( AFFRONTER_FORTRESS_VERSION ); ?></span>
  </footer>

  <!-- Native <dialog> Extension Studio (Run Results + Configuration + SDK Inspector) -->
  <dialog id="aff-mp-dialog" class="aff-dialog aff-dialog--wide" closedby="any" aria-labelledby="aff-mp-dialog-title">
    <div class="aff-dialog-head">
      <div>
        <span class="aff-pill aff-pill--mars" id="aff-mp-dialog-badge">Extension Studio</span>
        <h2 id="aff-mp-dialog-title">Extension Details</h2>
      </div>
      <button type="button" class="button aff-dialog-close" data-close-dialog="aff-mp-dialog" aria-label="Dialog schließen">✕</button>
    </div>
    <div class="aff-dialog-body" id="aff-mp-dialog-body"></div>
    <div class="aff-dialog-foot" id="aff-mp-dialog-foot">
      <button type="button" class="button" data-close-dialog="aff-mp-dialog">Schließen</button>
    </div>
  </dialog>

  <!-- Native <dialog> Command Palette (Ctrl+K / Cmd+K) -->
  <dialog id="aff-cmd-dialog" class="aff-dialog" closedby="any" aria-labelledby="aff-cmd-title">
    <div class="aff-dialog-head">
      <h2 id="aff-cmd-title">⌘K Fortress Schnellbefehle</h2>
      <button type="button" class="button aff-dialog-close" data-close-dialog="aff-cmd-dialog" aria-label="Schließen">✕</button>
    </div>
    <div class="aff-dialog-body">
      <input type="search" id="aff-cmd-input" placeholder="Befehl, Extension oder Ziel eingeben …" style="width:100%;margin-bottom:10px;">
      <div id="aff-cmd-list" class="aff-cmd-list"></div>
    </div>
  </dialog>

  <!-- Native <dialog> Step-up Auth -->
  <dialog id="aff-stepup-dialog" class="aff-dialog" closedby="any" aria-labelledby="aff-stepup-title">
    <div class="aff-dialog-head">
      <h2 id="aff-stepup-title">🔐 Sichere Step-up-Freigabe</h2>
      <button type="button" class="button aff-dialog-close" id="aff-stepup-cancel-x" aria-label="Abbrechen">✕</button>
    </div>
    <div class="aff-dialog-body">
      <p>Bestätige die sensible Aktion mit deinem WordPress-Passwort. Die Eingabe ist maskiert, wird nicht gespeichert und sofort aus dem Feld entfernt.</p>
      <form id="aff-stepup-form">
        <label for="aff-stepup-password">WordPress-Passwort</label>
        <input id="aff-stepup-password" type="password" autocomplete="current-password" spellcheck="false" required>
        <div class="aff-row" style="margin-top:14px;">
          <button class="button button-primary" type="submit">Für 15 Minuten freigeben</button>
          <button class="button" type="button" id="aff-stepup-cancel">Abbrechen</button>
        </div>
      </form>
    </div>
  </dialog>

  <div id="aff-toast" role="status" aria-live="polite" hidden></div>
</div>
		<?php
	}
}
