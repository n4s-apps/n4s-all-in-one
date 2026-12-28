<?php
/**
 * Oberfläche der n4s-Verwaltung: Stil (Navigation links, Karten, Schalter), Übersicht und Schalterzeilen.
 * Der Stil gilt nur innerhalb von .n4s-ui; WordPress-Seiten außerhalb bleiben unberührt.
 */

defined( 'ABSPATH' ) || exit;

/** Schalterzeile: Titel, Beschreibung, Schalter (Checkbox mit Name). */
function n4s_apps_ui_toggle( $name, $on, $title, $desc = '', $disabled = false ) {
	echo '<div class="n4s-set"><div><b>' . esc_html( $title ) . '</b>' . ( '' !== $desc ? '<small>' . esc_html( $desc ) . '</small>' : '' ) . '</div><label class="n4s-sw"><input type="checkbox" name="' . esc_attr( $name ) . '" value="1"' . checked( ! empty( $on ), true, false ) . ( $disabled ? ' disabled' : '' ) . '><span class="screen-reader-text">' . esc_html( $title ) . '</span></label></div>';
}

/**
 * Einstellungszeile: links Überschrift und Erklärung (optional weitere Bedienelemente darunter), rechts mittig das Bedienelement.
 * $control und $extra sind fertiges, schon escaptes HTML.
 */
function n4s_apps_ui_row( $title, $desc, $control, $extra = '' ) {
	echo '<div class="n4s-set"><div><b>' . esc_html( $title ) . '</b>' . ( '' !== $desc ? '<small>' . esc_html( $desc ) . '</small>' : '' ) . $extra . '</div><div class="n4s-ctl">' . $control . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- Bausteine sind escaped.
}

/** Schalter als HTML (Checkbox mit Name). */
function n4s_apps_ui_switch( $name, $on, $label ) {
	return '<label class="n4s-sw"><input type="checkbox" name="' . esc_attr( $name ) . '" value="1"' . checked( ! empty( $on ), true, false ) . '><span class="screen-reader-text">' . esc_html( $label ) . '</span></label>';
}

/** Schalter, der beim Umlegen sofort eine Aktion (admin-post) ausführt. */
function n4s_apps_ui_switch_action( $action, $fields, $on, $label ) {
	$h = '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="n4s-swform"><input type="hidden" name="action" value="' . esc_attr( $action ) . '"><input type="hidden" name="_wpnonce" value="' . esc_attr( wp_create_nonce( $action ) ) . '">';
	foreach ( $fields as $k => $v ) {
		$h .= '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '">';
	}
	return $h . '<label class="n4s-sw"><input type="checkbox" onchange="this.form.submit()"' . checked( ! empty( $on ), true, false ) . '><span class="screen-reader-text">' . esc_html( $label ) . '</span></label></form>';
}

/** Apps und Plugin bei jedem Aufruf der Übersicht und der Apps auf Updates prüfen (höchstens einmal je Minute, damit schnelles Neuladen den Katalog nicht belastet). */
function n4s_apps_refresh_updates() {
	static $done = false;
	if ( $done ) {
		return;
	}
	$done = true;
	if ( get_transient( 'n4s_apps_refresh' ) ) {
		return;
	}
	set_transient( 'n4s_apps_refresh', 1, 60 );
	if ( n4s_feature_on( 'apps' ) && function_exists( 'n4s_apps_update_sources' ) && n4s_apps_update_sources() ) {
		n4s_apps_updates( true );
	}
	if ( current_user_can( 'update_plugins' ) ) {
		n4s_apps_gh_release( true );
		delete_site_transient( 'update_plugins' );
		wp_update_plugins();
	}
}

/** Kennzahl-Kachel; mit $url als Link. */
function n4s_apps_ui_stat( $value, $label, $cls = '', $url = '' ) {
	$tag = '' !== $url ? 'a href="' . esc_url( $url ) . '"' : 'div';
	return '<' . $tag . ' class="n4s-stat ' . esc_attr( $cls ) . '"><b>' . esc_html( $value ) . '</b><span>' . esc_html( $label ) . '</span></' . ( '' !== $url ? 'a' : 'div' ) . '>';
}

/** Diagramm „Fehlversuche“ des Anmeldeschutzes: Säulen je Tag der letzten 30 Tage mit Kennzahlen (24 Stunden, 30 Tage). */
function n4s_apps_ui_failchart( array $s, $fails24 ) {
	$now  = time();
	$days = array();
	$sum  = 0;
	for ( $i = 29; $i >= 0; $i-- ) {
		$k          = wp_date( 'Y-m-d', $now - $i * DAY_IN_SECONDS );
		$days[ $k ] = isset( $s['days'][ $k ] ) ? (int) $s['days'][ $k ] : 0;
		$sum       += $days[ $k ];
	}
	$max = max( 1, max( $days ) );
	$bw  = 600 / 30;
	$out = '<div class="n4s-failchart" style="margin:0 0 14px"><div style="display:flex;justify-content:space-between;align-items:baseline;gap:12px;flex-wrap:wrap;margin-bottom:6px"><b>' . esc_html( n4s_t( 'Fehlversuche', 'Failed attempts' ) ) . '</b><span style="font-size:12px;color:#6b7385">' . esc_html( sprintf( n4s_t( '24 Stunden: %1$d · 30 Tage: %2$d', '24 hours: %1$d · 30 days: %2$d' ), (int) $fails24, $sum ) ) . '</span></div>';
	$out .= '<svg viewBox="0 0 600 110" width="100%" style="display:block;max-width:100%" role="img" aria-label="' . esc_attr( n4s_t( 'Fehlversuche pro Tag, letzte 30 Tage', 'Failed attempts per day, last 30 days' ) ) . '">';
	$out .= '<line x1="0" x2="600" y1="84.5" y2="84.5" stroke="#e3e6ee"/>';
	$i    = 0;
	foreach ( $days as $k => $v ) {
		$bh   = $v ? max( 2, $v / $max * 76 ) : 1.5;
		$lb   = wp_date( n4s_t( 'd.m.', 'm/d' ), strtotime( $k . ' 12:00:00' ) );
		$out .= '<rect x="' . esc_attr( round( $i * $bw + 2, 1 ) ) . '" y="' . esc_attr( round( 84 - $bh, 1 ) ) . '" width="' . esc_attr( round( $bw - 4, 1 ) ) . '" height="' . esc_attr( round( $bh, 1 ) ) . '" rx="2" fill="' . ( $v ? '#00ccff' : '#e3e6ee' ) . '"><title>' . esc_html( $lb . ': ' . $v ) . '</title></rect>';
		if ( 0 === $i || 14 === $i || 29 === $i ) {
			$out .= '<text x="' . esc_attr( round( $i * $bw + $bw / 2, 1 ) ) . '" y="102" font-size="10" text-anchor="' . ( 0 === $i ? 'start' : ( 29 === $i ? 'end' : 'middle' ) ) . '" fill="#6b7385">' . esc_html( $lb ) . '</text>';
		}
		++$i;
	}
	$out .= '<text x="0" y="10" font-size="10" fill="#6b7385">' . esc_html( sprintf( n4s_t( 'max. %d pro Tag', 'max. %d per day' ), $max ) ) . '</text></svg></div>';
	return '<a class="n4s-linkblock" href="' . esc_url( admin_url( 'admin.php?page=n4s-security' ) ) . '" title="' . esc_attr( n4s_t( 'Zum Anmeldeschutz', 'To the login protection' ) ) . '">' . $out . '</a>';
}

/** Status-Zeile (nur Anzeige) mit Link zum Tab. */
function n4s_apps_ui_status( $on, $title, $desc, $page ) {
	return '<a class="n4s-set n4s-linkrow" href="' . esc_url( admin_url( 'admin.php?page=' . $page ) ) . '"><div><b>' . esc_html( $title ) . '</b><small>' . esc_html( $desc ) . '</small></div><span class="n4s-pill ' . ( $on ? 'g' : 'x' ) . '">' . esc_html( $on ? n4s_t( 'an', 'on' ) : n4s_t( 'aus', 'off' ) ) . '</span></a>';
}

/** Dialog der Übersicht: verfügbare App-Updates einzeln oder alle installieren. */
function n4s_apps_ui_update_dialog() {
	$pend = (array) n4s_apps_pending_updates( false, true );
	$src  = n4s_apps_update_sources();
	if ( ! $pend ) {
		return;
	}
	$ok = (bool) n4s_apps_trusted_keys();
	echo '<dialog id="n4s-upd-dlg" class="n4s-dlg"><h3 style="margin:0 0 4px">' . esc_html( n4s_t( 'Modul-Updates', 'Module updates' ) ) . '</h3>';
	echo '<p class="description" style="margin:0 0 10px">' . esc_html( sprintf( n4s_t( '%d Update(s) verfügbar.', '%d update(s) available.' ), count( $pend ) ) ) . '</p>';
	if ( ! $ok ) {
		echo '<p style="color:#b32d2e;margin:0 0 10px">' . esc_html( n4s_t( 'Kein vertrauenswürdiger Schlüssel hinterlegt: Updates sind nicht möglich.', 'No trusted key stored: updates are not possible.' ) ) . '</p>';
	}
	foreach ( $pend as $slug => $u ) {
		$cur  = isset( $src[ $slug ]['version'] ) && $src[ $slug ]['version'] ? $src[ $slug ]['version'] : '–';
		$name = ! empty( $u['name'] ) ? $u['name'] : $slug;
		echo '<div class="n4s-set"><div><b>' . esc_html( $name ) . '</b><small>' . esc_html( $cur . ' → ' . $u['version'] ) . '</small></div><div class="n4s-ctl">';
		n4s_apps_post_form( 'n4s_app_catalog_update', array( 'slug' => $slug, 'back' => 'n4s' ), n4s_t( 'Aktualisieren', 'Update' ), 'button', '', ! $ok );
		echo '</div></div>';
	}
	echo '<div style="display:flex;gap:8px;justify-content:flex-end;margin-top:14px">';
	n4s_apps_post_form( 'n4s_app_catalog_update_all', array( 'back' => 'n4s' ), n4s_t( 'Alle aktualisieren', 'Update all' ), 'button button-primary', '', ! $ok );
	echo '<button type="button" class="button" data-n4s-dlg-close>' . esc_html( n4s_t( 'Abbrechen', 'Cancel' ) ) . '</button></div></dialog>';
	n4s_apps_ui_dialog_script();
}

/** Skript für die Dialoge der Übersicht (einmal): Kacheln mit data-n4s-dlg öffnen, Schaltflächen mit data-n4s-dlg-close und Klick daneben schließen. */
function n4s_apps_ui_dialog_script() {
	static $done = false;
	if ( $done ) {
		return;
	}
	$done = true;
	echo '<script>(function(){document.addEventListener("click",function(e){var o=e.target.closest&&e.target.closest("[data-n4s-dlg]");if(o){var d=document.getElementById(o.getAttribute("data-n4s-dlg"));if(d&&d.showModal)d.showModal();return}var c=e.target.closest&&e.target.closest("[data-n4s-dlg-close]");if(c){c.closest("dialog").close();return}if(e.target.tagName==="DIALOG")e.target.close()})})();</script>';
}

/** Dialog der Übersicht für das Plugin selbst: Update über WordPress (GitHub) oder Prüfung auf neue Version. */
function n4s_apps_ui_plugin_dialog( $newer ) {
	$base = plugin_basename( N4S_APPS_FILE );
	echo '<dialog id="n4s-plg-dlg" class="n4s-dlg"><h3 style="margin:0 0 4px">' . esc_html( n4s_apps_brand() ) . '</h3>';
	echo '<p class="description" style="margin:0 0 10px">' . esc_html( n4s_t( 'Installierte Version: ', 'Installed version: ' ) . N4S_APPS_VERSION ) . '</p>';
	if ( $newer ) {
		echo '<div class="n4s-set"><div><b>' . esc_html( n4s_t( 'Neue Version verfügbar', 'New version available' ) ) . '</b><small>' . esc_html( N4S_APPS_VERSION . ' → ' . $newer ) . '</small></div></div>';
		echo '<p class="description" style="margin:10px 0 0">' . esc_html( n4s_t( 'Das Update wird von WordPress installiert (Quelle: GitHub). Das ZIP wird vorher geprüft, das Plugin bleibt aktiv, eigene Module bleiben erhalten.', 'WordPress installs the update (source: GitHub). The ZIP is checked first, the plugin stays active and your own modules are kept.' ) ) . '</p>';
		echo '<div style="display:flex;gap:8px;justify-content:flex-end;margin-top:14px"><a class="button button-primary" href="' . esc_url( wp_nonce_url( self_admin_url( 'update.php?action=upgrade-plugin&n4s_ret=1&plugin=' . rawurlencode( $base ) ), 'upgrade-plugin_' . $base ) ) . '">' . esc_html( n4s_t( 'Jetzt aktualisieren', 'Update now' ) ) . '</a><button type="button" class="button" data-n4s-dlg-close>' . esc_html( n4s_t( 'Abbrechen', 'Cancel' ) ) . '</button></div></dialog>';
		return;
	}
}

/** Tab Übersicht. */
function n4s_apps_tab_overview() {
	n4s_apps_refresh_updates();
	$f      = n4s_features();
	$keys   = array( 'apps', 'security', 'snippets', 'maintenance', 'backup', 'seo', 'consent', 'theme', 'mcp' ); // wie im Tab Funktionen (die weiteren Funktionen stehen im Tab Customize)
	$active = 0;
	foreach ( $keys as $k ) {
		$active += empty( $f[ $k ] ) ? 0 : 1;
	}
	// Customize-Funktionen: die Funktionen ohne eigene Einstellungen (Tab Customize) und die Theme-Funktionen von WP-Customize.
	$ckeys   = array( 'dup', 'mediareplace', 'login', 'admincolor', 'barmenu', 'pageaccess' );
	$cmods   = array( 'menus', 'items', 'loginout', 'adminbar', 'widget', 'above', 'abovefooter', 'page', 'schemes' );
	$cactive = 0;
	foreach ( $ckeys as $k ) {
		$cactive += empty( $f[ $k ] ) ? 0 : 1;
	}
	if ( ! empty( $f['theme'] ) && function_exists( 'n4s_theme_opt' ) ) {
		$con = n4s_theme_opt()['on'];
		foreach ( $cmods as $k ) {
			$cactive += empty( $con[ $k ] ) ? 0 : 1;
		}
	}
	$ctotal   = count( $ckeys ) + count( $cmods );
	$disabled = (array) get_option( 'n4s_apps_disabled', array() );
	$apps     = 0;
	$apps_on  = 0;
	foreach ( n4s_apps_files() as $a ) {
		$key = $a['source'] . ':' . basename( $a['file'] );
		++$apps;
		if ( ! in_array( $key, $disabled, true ) && ! n4s_apps_replaced( $key ) ) {
			++$apps_on;
		}
	}
	$upd = ( ! empty( $f['apps'] ) && function_exists( 'n4s_apps_update_sources' ) && n4s_apps_update_sources() ) ? count( (array) n4s_apps_pending_updates( false, true ) ) : 0;
	$locks = 0;
	$fails = 0;
	$log   = array();
	if ( ! empty( $f['security'] ) && function_exists( 'n4s_sec_state' ) ) {
		$s = n4s_sec_state();
		foreach ( (array) $s['locks'] as $until ) {
			$locks += ( (int) $until > time() ) ? 1 : 0;
		}
		foreach ( (array) $s['fails'] as $c ) {
			$fails += (int) $c;
		}
		$log = array_slice( (array) $s['log'], 0, 6 );
	}
	$pu     = get_site_transient( 'update_plugins' );
	$self   = plugin_basename( N4S_APPS_FILE );
	$newer  = ( $pu && isset( $pu->response[ $self ] ) ) ? $pu->response[ $self ]->new_version : '';

	echo '<h2>' . esc_html( n4s_t( 'Übersicht', 'Overview' ) ) . '</h2><p class="n4s-lead">' . esc_html( n4s_t( 'Zustand von n4s All in One auf einen Blick', 'State of n4s All in One at a glance' ) ) . '</p>';
	$pg = function ( $page ) {
		return admin_url( 'admin.php?page=' . $page );
	};
	echo '<div class="n4s-stats">';
	if ( current_user_can( 'update_plugins' ) && $newer ) {
		echo '<button type="button" class="n4s-stat warn" data-n4s-dlg="n4s-plg-dlg" aria-haspopup="dialog"><b>' . esc_html( N4S_APPS_VERSION ) . '</b><span>' . esc_html( sprintf( n4s_t( 'Version (%s verfügbar)', 'Version (%s available)' ), $newer ) ) . '</span></button>';
		n4s_apps_ui_dialog_script();
		n4s_apps_ui_plugin_dialog( $newer );
	} elseif ( current_user_can( 'update_plugins' ) ) {
		n4s_apps_form_head( 'n4s_gh_check', false, 'display:contents' ); // Klick = Prüfung auf neue Version.
		echo '<button type="submit" class="n4s-stat" title="' . esc_attr( n4s_t( 'Klicken, um auf eine neue Version zu prüfen', 'Click to check for a new version' ) ) . '"><b>' . esc_html( N4S_APPS_VERSION ) . '</b><span>' . esc_html( n4s_t( 'Version', 'Version' ) ) . '</span></button></form>';
	} else {
		echo n4s_apps_ui_stat( N4S_APPS_VERSION, $newer ? sprintf( n4s_t( 'Version (%s verfügbar)', 'Version (%s available)' ), $newer ) : n4s_t( 'Version', 'Version' ), $newer ? 'warn' : '' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in n4s_apps_ui_stat escaped.
	}
	echo n4s_apps_ui_stat( $active . ' / ' . count( $keys ), n4s_t( 'Funktionen aktiv', 'Features active' ), 'ok', $pg( 'n4s-features' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
	echo n4s_apps_ui_stat( $cactive . ' / ' . $ctotal, n4s_t( 'Customize-Funktionen aktiv', 'Customize features active' ), 'ok', $pg( 'n4s-theme' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
	echo n4s_apps_ui_stat( $apps_on . ' / ' . $apps, n4s_t( 'Module aktiv', 'Modules active' ), '', $pg( 'n4s-apps' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
	if ( $upd ) {
		echo '<button type="button" class="n4s-stat warn" data-n4s-dlg="n4s-upd-dlg" aria-haspopup="dialog"><b>' . esc_html( (string) $upd ) . '</b><span>' . esc_html( n4s_t( 'Modul-Updates', 'Module updates' ) ) . '</span></button>';
		n4s_apps_ui_update_dialog();
	} else {
		if ( ! empty( $f['apps'] ) && function_exists( 'n4s_apps_can_catalog' ) && n4s_apps_can_catalog() && function_exists( 'n4s_apps_update_sources' ) && n4s_apps_update_sources() ) {
			n4s_apps_form_head( 'n4s_catalog_check', false, 'display:contents' ); // Klick = Abgleich mit dem Katalog.
			echo '<input type="hidden" name="back" value="n4s"><button type="submit" class="n4s-stat" title="' . esc_attr( n4s_t( 'Klicken, um jetzt abzugleichen', 'Click to sync now' ) ) . '"><b>0</b><span>' . esc_html( n4s_t( 'Modul-Updates', 'Module updates' ) ) . '</span></button></form>';
		} else {
			echo n4s_apps_ui_stat( '0', n4s_t( 'Modul-Updates', 'Module updates' ), '', $pg( 'n4s-apps' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
	}
	echo n4s_apps_ui_stat( ! empty( $f['security'] ) ? (string) $locks : '–', n4s_t( 'Aktive Sperren', 'Active locks' ), $locks ? 'warn' : '', $pg( ! empty( $f['security'] ) ? 'n4s-security' : 'n4s-features' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
	echo '</div>';

	$mcp = function_exists( 'n4s_mcp_opt' ) ? n4s_mcp_opt() : array( 'on' => 0 );
	$off = n4s_t( 'Funktion ausgeschaltet', 'Feature switched off' );
	echo '<div class="n4s-grid2"><section class="n4s-card"><h3>' . esc_html( n4s_t( 'Status', 'Status' ) ) . '</h3>';
	// Diagramm der Fehlversuche (Anmeldeschutz), zuerst
	if ( ! empty( $f['security'] ) && function_exists( 'n4s_sec_state' ) ) {
		echo n4s_apps_ui_failchart( n4s_sec_state(), $fails ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped.
	}
	// Eine Zeile je Funktion des Tabs Funktionen (so viele wie in der Kachel „Funktionen aktiv“), danach die weiteren Customize-Funktionen.
	echo n4s_apps_ui_status( ! empty( $f['apps'] ), n4s_t( 'Module', 'Modules' ), ! empty( $f['apps'] ) ? sprintf( n4s_t( '%1$d von %2$d Modulen aktiv', '%1$d of %2$d modules active' ), $apps_on, $apps ) : $off, ! empty( $f['apps'] ) ? 'n4s-apps' : 'n4s-features' ); // phpcs:ignore WordPress.Security.EscapeOutput
	echo n4s_apps_ui_status( ! empty( $f['security'] ), n4s_t( 'Anmeldeschutz', 'Login protection' ), ! empty( $f['security'] ) ? sprintf( n4s_t( '%d Fehlversuche in 24 Stunden', '%d failed attempts in 24 hours' ), $fails ) : $off, ! empty( $f['security'] ) ? 'n4s-security' : 'n4s-features' ); // phpcs:ignore WordPress.Security.EscapeOutput
	$sn_on  = 0;
	$sn_all = 0;
	if ( function_exists( 'n4s_snippets_defs' ) && function_exists( 'n4s_snippet_on' ) ) {
		foreach ( array_keys( n4s_snippets_defs() ) as $k ) {
			++$sn_all;
			$sn_on += n4s_snippet_on( $k ) ? 1 : 0;
		}
	}
	echo n4s_apps_ui_status( ! empty( $f['snippets'] ), 'Snippets', ! empty( $f['snippets'] ) ? sprintf( n4s_t( '%1$d von %2$d Snippets aktiv', '%1$d of %2$d snippets active' ), $sn_on, $sn_all ) : $off, ! empty( $f['snippets'] ) ? 'n4s-snippets' : 'n4s-features' ); // phpcs:ignore WordPress.Security.EscapeOutput
	if ( ! empty( $f['backup'] ) && function_exists( 'n4s_bk_sets' ) ) {
		$bs    = n4s_bk_sets();
		$bl    = $bs ? reset( $bs ) : null;
		$bjob  = n4s_bk_running();
		$btxt  = $bjob ? n4s_t( 'Auftrag läuft', 'Job running' ) : ( $bl ? n4s_t( 'Letzte Sicherung: ', 'Last backup: ' ) . wp_date( 'd.m.Y H:i', (int) $bl['time'] ) : n4s_t( 'Noch keine Sicherung', 'No backup yet' ) );
		echo n4s_apps_ui_status( (bool) $bl, 'Backup', $btxt, 'n4s-backup' ); // phpcs:ignore WordPress.Security.EscapeOutput
	} else {
		echo n4s_apps_ui_status( false, 'Backup', $off, 'n4s-features' ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
	if ( ! empty( $f['maintenance'] ) && function_exists( 'n4s_maint_state' ) ) {
		$ms   = n4s_maint_state();
		$mtxt = $ms['active'] ? n4s_t( 'Wartung läuft', 'Maintenance is on' ) : ( $ms['scheduled'] ? n4s_t( 'Wartung geplant', 'Maintenance scheduled' ) : n4s_t( 'Wartung aus', 'Maintenance is off' ) );
		echo n4s_apps_ui_status( true, n4s_t( 'Wartungsmodus', 'Maintenance mode' ), $mtxt, 'n4s-maintenance' ); // phpcs:ignore WordPress.Security.EscapeOutput
	} else {
		echo n4s_apps_ui_status( false, n4s_t( 'Wartungsmodus', 'Maintenance mode' ), $off, 'n4s-features' ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
	if ( ! empty( $f['seo'] ) && function_exists( 'n4s_seo_noindex_ids' ) ) {
		$se = n4s_seo_engine();
		echo n4s_apps_ui_status( true, 'SEO', ( $se ? ( 'yoast' === $se ? 'Yoast SEO' : 'Rank Math' ) . ' · ' : '' ) . sprintf( n4s_t( '%d Seiten mit noindex', '%d pages with noindex' ), count( n4s_seo_noindex_ids() ) ), 'n4s-seo' ); // phpcs:ignore WordPress.Security.EscapeOutput
	} else {
		echo n4s_apps_ui_status( false, 'SEO', $off, 'n4s-features' ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
	if ( ! empty( $f['consent'] ) && function_exists( 'n4s_consent_opt' ) ) {
		$co = n4s_consent_opt();
		echo n4s_apps_ui_status( true, n4s_t( 'Datenschutz', 'Privacy' ), ! $co['active'] ? n4s_t( 'Cookie-Banner noch aus', 'Cookie banner still off' ) : ( '' !== n4s_consent_other_plugin() ? n4s_t( 'Anderes Consent-Plugin aktiv', 'Other consent plugin active' ) : ( 'none' === n4s_consent_mode_of_banner() ? n4s_t( 'Keine Dienste gefunden', 'No services found' ) : n4s_t( 'Cookie-Banner aktiv', 'Cookie banner active' ) ) ), 'n4s-consent' ); // phpcs:ignore WordPress.Security.EscapeOutput
	} else {
		echo n4s_apps_ui_status( false, n4s_t( 'Datenschutz', 'Privacy' ), $off, 'n4s-features' ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
	$con = ( ! empty( $f['theme'] ) && function_exists( 'n4s_theme_opt' ) ) ? n4s_theme_opt()['on'] : array();
	$mon = 0;
	foreach ( $cmods as $k ) {
		$mon += empty( $con[ $k ] ) ? 0 : 1;
	}
	echo n4s_apps_ui_status( ! empty( $f['theme'] ), 'WP-Customize', ! empty( $f['theme'] ) ? sprintf( n4s_t( '%1$d von %2$d Theme-Funktionen an', '%1$d of %2$d theme features on' ), $mon, count( $cmods ) ) : $off, ! empty( $f['theme'] ) ? 'n4s-theme' : 'n4s-features' ); // phpcs:ignore WordPress.Security.EscapeOutput
	echo n4s_apps_ui_status( ! empty( $f['mcp'] ), n4s_t( 'KI-Anbindung', 'AI connection' ), ! empty( $f['mcp'] ) ? ( ! empty( $mcp['on'] ) ? n4s_t( 'Schreibzugriff erlaubt', 'Write access allowed' ) : n4s_t( 'Schreibzugriff aus', 'Write access off' ) ) : $off, ! empty( $f['mcp'] ) ? 'n4s-ki' : 'n4s-features' ); // phpcs:ignore WordPress.Security.EscapeOutput
	$cf_on = 0;
	foreach ( $ckeys as $k ) {
		$cf_on += empty( $f[ $k ] ) ? 0 : 1;
	}
	echo n4s_apps_ui_status( $cf_on > 0, n4s_t( 'Weitere Customize-Funktionen', 'More Customize features' ), sprintf( n4s_t( '%1$d von %2$d an (Seite duplizieren, Mediendatei ersetzen, Login-Design, Admin-Dropdown, Seitenzugriff)', '%1$d of %2$d on (duplicate page, replace media file, login design, admin dropdown, page access)' ), $cf_on, count( $ckeys ) ), 'n4s-theme' ); // phpcs:ignore WordPress.Security.EscapeOutput
	$sec_url = admin_url( 'admin.php?page=n4s-security' );
	echo '</section><section class="n4s-card n4s-col"><h3>' . ( ! empty( $f['security'] ) ? '<a class="n4s-linkblock" href="' . esc_url( $sec_url ) . '">' . esc_html( n4s_t( 'Sicherheit', 'Security' ) ) . '</a>' : esc_html( n4s_t( 'Sicherheit', 'Security' ) ) ) . '</h3>';
	if ( $log && function_exists( 'n4s_sec_dt' ) ) {
		echo '<a class="n4s-linkblock" href="' . esc_url( $sec_url ) . '" title="' . esc_attr( n4s_t( 'Zum Anmeldeschutz', 'To the login protection' ) ) . '"><table class="n4s-tbl"><tr><th>' . esc_html( n4s_t( 'Zeit', 'Time' ) ) . '</th><th>' . esc_html( n4s_t( 'Ereignis', 'Event' ) ) . '</th><th>IP</th></tr>';
		foreach ( $log as $l ) {
			echo '<tr><td>' . esc_html( n4s_sec_dt( $l[0] ) ) . '</td><td>' . esc_html( n4s_sec_event( $l[1] ) ) . '</td><td>' . esc_html( $l[2] ) . '</td></tr>';
		}
		echo '</table></a>';
	} else {
		echo '<p class="n4s-lead">' . esc_html( n4s_t( 'Keine Ereignisse im Anmeldeschutz.', 'No events in the login protection.' ) ) . '</p>';
	}
	$act = get_option( 'n4s_apps_activity', array() );
	echo '<h4 style="margin:16px 0 6px">' . esc_html( n4s_t( 'Aktivitäten', 'Activity' ) ) . '</h4>';
	if ( is_array( $act ) && $act ) {
		echo '<div class="n4s-actlog"><table class="n4s-tbl"><tr><th>' . esc_html( n4s_t( 'Zeit', 'Time' ) ) . '</th><th>' . esc_html( n4s_t( 'Aktivität', 'Activity' ) ) . '</th><th>' . esc_html( n4s_t( 'Von', 'By' ) ) . '</th></tr>';
		foreach ( $act as $a ) {
			echo '<tr><td style="white-space:nowrap">' . esc_html( wp_date( n4s_t( 'd.m.Y H:i', 'Y-m-d H:i' ), (int) $a[0] ) ) . '</td><td>' . esc_html( $a[1] ) . '</td><td>' . esc_html( '' !== $a[2] ? $a[2] : n4s_t( 'automatisch', 'automatic' ) ) . '</td></tr>';
		}
		echo '</table></div>';
	} else {
		echo '<p class="n4s-lead">' . esc_html( n4s_t( 'Noch keine Aktivitäten aufgezeichnet.', 'No activity recorded yet.' ) ) . '</p>';
	}
	echo '</section></div>';
}

/** Stil der Verwaltung. */
function n4s_apps_ui_css() {
	return <<<'N4SCSS'
.n4s-ui{margin:0 20px 0 2px;color:#1d2433}
.n4s-ui .n4s-top .n4s-for{align-self:flex-end;position:relative;top:3px;margin-left:-4px;font:700 24px/1 -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Helvetica,Arial,sans-serif;letter-spacing:-.01em;color:#0C0E10}.n4s-ui .n4s-top{display:flex;align-items:center;gap:12px;background:#fff;border:1px solid #e3e6ee;border-radius:12px;padding:12px 20px;margin:14px 0 14px}
.n4s-ui .n4s-logo{display:inline-flex;height:26px}.n4s-ui .n4s-ver{margin-left:auto;font-size:12px;color:#6b7385}
.n4s-ui .n4s-layout{display:flex;gap:18px;align-items:flex-start}
.n4s-ui .n4s-side{flex:0 0 190px;background:#fff;border:1px solid #e3e6ee;border-radius:12px;padding:10px;position:sticky;top:42px}
.n4s-ui .n4s-side a{display:block;padding:9px 12px;border-radius:8px;color:#3b4357;text-decoration:none;margin-bottom:2px}
.n4s-ui .n4s-side a:hover{background:#f3f4f8}.n4s-ui .n4s-side a.act{background:#e0f8ff;color:#00708c;font-weight:600}
.n4s-ui .n4s-main{flex:1;min-width:0;max-width:1240px}
.n4s-ui .n4s-main>h2:first-child,.n4s-ui .n4s-main>form>h2:first-child{font-size:22px;line-height:1.4;margin:0 0 4px;padding:6px 0 2px;overflow:visible}
.n4s-ui .n4s-main>.n4s-lead:nth-child(2){line-height:1.5;margin-top:0;overflow:visible;white-space:normal}
.n4s-ui .n4s-lead{color:#6b7385;margin:2px 0 16px}
.n4s-ui .n4s-main h2{font-size:17px;margin:22px 0 8px}.n4s-ui .n4s-main h3{font-size:15px}
.n4s-ui .n4s-card,.n4s-ui .n4s-main details{background:#fff;border:1px solid #e3e6ee;border-radius:12px;padding:16px 20px;margin-bottom:14px}
.n4s-ui .n4s-card>h3{margin:0 0 8px}
.n4s-ui .n4s-main details{padding:12px 18px}.n4s-ui .n4s-main details[open]{border-color:#00ccff}.n4s-ui .n4s-main details>summary{cursor:pointer;font-weight:600}
.n4s-ui .n4s-set{display:flex;align-items:center;gap:14px;padding:11px 0;border-top:1px solid #eef0f5;color:inherit;text-decoration:none}
.n4s-ui .n4s-card>.n4s-set:first-child,.n4s-ui .n4s-card>h3+.n4s-set{border-top:0}
.n4s-ui .n4s-set>div:first-child{flex:1;min-width:0}.n4s-ui .n4s-set small{display:block;color:#6b7385;font-size:12px;margin-top:1px}
.n4s-ui .n4s-set .n4s-ctl{flex:none;display:flex;align-items:center;gap:6px;margin-left:auto}
.n4s-ui .n4s-set .n4s-extra{margin-top:8px;display:flex;gap:8px;align-items:center;flex-wrap:wrap}
.n4s-ui .n4s-swform{margin:0;display:inline-flex}.n4s-ui a.n4s-linkblock{display:block;color:inherit;text-decoration:none;border-radius:8px}.n4s-ui a.n4s-linkblock:hover{box-shadow:0 0 0 2px rgba(0,204,255,.25)}.n4s-ui h3 a.n4s-linkblock{display:inline-block;box-shadow:none}.n4s-ui h3 a.n4s-linkblock:hover{color:#00708c;text-decoration:underline}
.n4s-ui button.n4s-stat{font:inherit;color:inherit;text-align:left;cursor:pointer;display:block}.n4s-ui button.n4s-stat:hover{border-color:#00ccff}.n4s-ui .n4s-dlg{border:1px solid #e3e6ee;border-radius:12px;padding:20px;width:min(520px,92vw);color:#1d2433}.n4s-ui .n4s-dlg::backdrop{background:rgba(20,24,40,.45)}.n4s-ui a.n4s-stat{color:inherit;text-decoration:none;display:block}.n4s-ui a.n4s-stat:hover{border-color:#00ccff;box-shadow:0 1px 4px rgba(0,204,255,.15)}
.n4s-ui .n4s-swtable{border:0!important;background:transparent!important;box-shadow:none!important}
.n4s-ui .n4s-swtable thead{display:none}
.n4s-ui .n4s-swtable tbody{display:block;background:#fff;border:1px solid #e3e6ee;border-radius:12px;padding:0 20px}
.n4s-ui .n4s-swtable tr{display:flex;flex-direction:row-reverse;align-items:center;gap:14px;background:transparent!important;border-top:1px solid #eef0f5}.n4s-ui .n4s-swtable tr:first-child{border-top:0}
.n4s-ui .n4s-swtable td{display:block;border:0!important;background:transparent!important;padding:12px 0}
.n4s-ui .n4s-swtable td:first-child{flex:none;width:80px;text-align:right}.n4s-ui .n4s-swtable td:nth-child(2){flex:1;min-width:0}
.n4s-ui .n4s-num{display:inline-flex;align-items:center;gap:8px;width:240px}.n4s-ui .n4s-num input{width:80px;flex:none}.n4s-ui .n4s-num span{color:#3b4357}
.n4s-ui .n4s-main label:has(>input[type=checkbox]){display:inline-flex;align-items:center;gap:6px}
.n4s-ui .n4s-swtable td strong{color:#1d2433;font-size:14px}
.n4s-ui .n4s-t-apps{max-width:1500px}
.n4s-ui .n4s-apptbl{border:0!important;background:transparent!important;box-shadow:none!important;border-collapse:separate;border-spacing:0 8px}
.n4s-ui .n4s-apptbl thead th{background:transparent!important;border:0!important;text-transform:uppercase;font-size:11px;letter-spacing:.04em;color:#6b7385;padding:2px 12px}
.n4s-ui .n4s-apptbl tbody td{background:#fff!important;border-top:1px solid #e3e6ee;border-bottom:1px solid #e3e6ee;padding:12px;vertical-align:middle}
.n4s-ui .n4s-apptbl tbody td:first-child{border-left:1px solid #e3e6ee;border-radius:12px 0 0 12px}.n4s-ui .n4s-apptbl tbody td:last-child{border-right:1px solid #e3e6ee;border-radius:0 12px 12px 0}
.n4s-ui .n4s-apptbl tbody tr.n4s-off td{opacity:.8}
.n4s-ui .n4s-apptbl .n4s-upd{margin-top:6px;padding:6px 8px;background:#eefbff;border-radius:8px}
.n4s-ui .n4s-apptbl details{border:0;padding:0;margin:6px 0 0;background:transparent}
.n4s-ui a.n4s-linkrow:hover{background:#fafbfd}
.n4s-ui .n4s-stats{display:flex;gap:12px;flex-wrap:wrap;margin-bottom:14px}
.n4s-ui .n4s-stat{flex:1;min-width:130px;background:#fff;border:1px solid #e3e6ee;border-radius:12px;padding:14px 16px}
.n4s-ui .n4s-stat b{display:block;font-size:24px;line-height:1.2}.n4s-ui .n4s-stat span{color:#6b7385;font-size:12px}
.n4s-ui .n4s-stat.ok b{color:#14833b}.n4s-ui .n4s-stat.warn b{color:#b45309}
.n4s-ui .n4s-grid2{display:grid;grid-template-columns:1fr 1fr;gap:14px}
.n4s-ui .n4s-card.n4s-col{display:flex;flex-direction:column;min-height:0}
.n4s-ui .n4s-col .n4s-actlog{flex:1 1 0;min-height:220px;overflow:auto;margin-bottom:36px}
.n4s-ui .n4s-actlog .n4s-tbl th{position:sticky;top:0;z-index:1;background:#fff;box-shadow:0 1px 0 #e3e6ee}
@media(max-width:1100px){.n4s-ui .n4s-grid2{grid-template-columns:1fr}.n4s-ui .n4s-col .n4s-actlog{flex:none;max-height:360px;margin-bottom:0}}
@media(max-width:782px){.n4s-ui .n4s-layout{flex-direction:column;align-items:stretch}.n4s-ui .n4s-side{flex:none;position:static;display:flex;flex-wrap:wrap;gap:4px}}
.n4s-ui .n4s-pill{padding:2px 10px;border-radius:10px;font-size:12px;font-weight:600}.n4s-ui .n4s-pill.g{background:#dcf5e3;color:#14833b}.n4s-ui .n4s-pill.x{background:#eceef3;color:#6b7385}
.n4s-ui .n4s-tbl{width:100%;border-collapse:collapse}.n4s-ui .n4s-tbl th{text-align:left;color:#6b7385;font-weight:500;font-size:12px;padding:5px 8px;border-bottom:1px solid #e3e6ee}.n4s-ui .n4s-tbl td{padding:8px;border-bottom:1px solid #f0f2f7}
.n4s-ui .n4s-steps{margin:4px 0 0 18px}.n4s-ui .n4s-steps li{margin-bottom:5px}
.n4s-ui .n4s-main .widefat{border:1px solid #e3e6ee;border-radius:10px;overflow:hidden;box-shadow:none}
.n4s-ui .n4s-main .widefat thead th{background:#f7f8fb;color:#6b7385;font-weight:500}
.n4s-ui .n4s-main .button{border-radius:8px;border-color:#cdd2de;color:#3b4357}
.n4s-ui .n4s-main .button-primary{background:#00ccff;border-color:#00ccff;color:#0c0e10;font-weight:600}.n4s-ui .n4s-main .button-primary:hover{background:#00708c;border-color:#00708c}.n4s-ui .n4s-main .button-primary:focus{background:#00b8e6;border-color:#00708c;color:#0c0e10;box-shadow:0 0 0 2px #fff,0 0 0 4px #00708c}.n4s-ui .n4s-main .button-primary:hover{color:#fff}.n4s-ui .n4s-main .button-primary[disabled],.n4s-ui .n4s-main .button-primary:disabled{background:#a6ebff!important;border-color:#a6ebff!important;color:#4a5568!important}
.n4s-ui .n4s-main input[type=text],.n4s-ui .n4s-main input[type=number],.n4s-ui .n4s-main input[type=password],.n4s-ui .n4s-main select,.n4s-ui .n4s-main textarea{border-radius:8px;border-color:#cdd2de}
.n4s-ui .n4s-main .notice{border-radius:8px}
.n4s-ui .n4s-main .form-table{background:#fff;border:1px solid #e3e6ee;border-radius:12px;padding:6px 18px;margin:8px 0 14px;width:100%;box-sizing:border-box}
.n4s-ui .n4s-main .form-table th{padding:14px 10px 14px 0}.n4s-ui .n4s-main .form-table td{padding:10px 0}
.n4s-ui .n4s-main .form-table tr+tr th,.n4s-ui .n4s-main .form-table tr+tr td{border-top:1px solid #eef0f5}
.n4s-ui .n4s-main{overflow-x:auto;padding:2px 6px 2px 6px;margin-left:-6px}.n4s-ui .n4s-main form>p:has(>.button-primary),.n4s-ui .n4s-main form>p.submit{padding:6px 0 6px 20px;margin:12px 0}
.n4s-ui .n4s-t-admin .n4s-cols{grid-template-columns:1em minmax(100px,1.2fr) minmax(90px,1fr) 70px minmax(80px,.8fr) 80px minmax(90px,1fr) minmax(190px,auto)!important}
.n4s-ui .n4s-title{font-size:22px;margin:0 0 2px;padding:0}.n4s-ui .n4s-appver{font-size:12px;font-weight:400;color:#8a92a3;margin-left:6px;letter-spacing:0}
.n4s-ui .n4s-titlerow{display:flex;flex-wrap:wrap;align-items:center;gap:4px 12px}.n4s-ui .n4s-modupd{display:inline-flex;align-items:center;gap:10px;padding:4px 6px 4px 10px;background:#eefbff;border-radius:8px;font-size:12px}.n4s-ui .n4s-modlog{flex-basis:100%;margin:0 0 10px;color:#6b7385}
.n4s-ui .n4s-main input[type=checkbox]{-webkit-appearance:none;appearance:none;position:relative;display:inline-block;vertical-align:middle;width:40px;height:22px;min-width:40px;margin:0 8px 0 0;border:0;border-radius:12px;background:#cdd2de;cursor:pointer;box-shadow:none;transition:background .15s}
.n4s-ui .n4s-main input[type=checkbox]::before{content:"";position:absolute;float:none;top:3px;left:3px;width:16px;height:16px;margin:0;border-radius:50%;background:#fff;box-shadow:none;transition:left .15s}
.n4s-ui .n4s-main input[type=checkbox]:checked{background:#00ccff}.n4s-ui .n4s-main input[type=checkbox]:checked::before{content:"";left:21px;background:#fff}
.n4s-ui .n4s-main input[type=checkbox]:focus{outline:2px solid #00ccff;outline-offset:2px;box-shadow:none}
.n4s-ui .n4s-main input[type=checkbox]:disabled{opacity:.55;cursor:default}
.n4s-ui .n4s-sw{display:inline-flex;flex:none}.n4s-ui .n4s-sw input{margin:0!important}
.n4s-ui .n4s-main div[style*="max-width"],.n4s-ui .n4s-main table[style*="max-width"],.n4s-ui .n4s-main form[style*="max-width"]{max-width:none!important}
.n4s-ui .n4s-main p{max-width:900px}.n4s-ui .n4s-main p.description{max-width:900px}
.n4s-ui .n4s-main .widefat th{white-space:nowrap}.n4s-ui .n4s-main .widefat td,.n4s-ui .n4s-main .widefat th{vertical-align:top}
.n4s-ui .n4s-main .widefat td code{white-space:normal;word-break:break-all}
.n4s-ui .n4s-main div[style*="dcdcde"],.n4s-ui .n4s-main svg[style*="dcdcde"]{border-color:#e3e6ee!important;border-radius:12px!important}
.n4s-ui .n4s-main .n4s-card .widefat{border:0}
.n4s-ui .n4s-main .n4s-card>.n4s-card,.n4s-ui .n4s-card .n4s-card{border:0;padding:0;margin:0}
.n4s-ui .n4s-main input[type=file]{max-width:100%}
.n4s-ui .n4s-main .widefat .button,.n4s-ui .n4s-main .widefat form{margin:0 4px 4px 0}
.n4s-ui .n4s-toolbar{display:flex;gap:10px;align-items:center;flex-wrap:wrap;background:#fff;border:1px solid #e3e6ee;border-radius:12px;padding:10px 16px;margin:0 0 14px}
.n4s-ui .n4s-toolbar .description{margin:0}
.n4s-ui .n4s-main .form-table td p.description{max-width:none}
.n4s-ui .n4s-main .form-table input.regular-text,.n4s-ui .n4s-main .form-table textarea{max-width:100%}
.n4s-ui .n4s-main hr{border:0;border-top:1px solid #e3e6ee}
N4SCSS;
}
