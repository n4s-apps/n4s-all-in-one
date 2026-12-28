<?php
/**
 * Plugin Name: n4s Apps
 * Description: Sicherheit, Backup, SEO, Datenschutz, Wartungsmodus, Menüs und Farben, Snippets, Medien-Werkzeuge und KI-Anbindung in einem Plugin. Jede Funktion ist einzeln schaltbar, dazu lassen sich Module aus einem Katalog ergänzen.
 * Version: 2.84.0
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * Author: n4s
 * Author URI: https://n4s.one
 * Update URI: https://github.com/n4s-apps/n4s-all-in-one
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: n4s-apps
 */

defined( 'ABSPATH' ) || exit;

define( 'N4S_APPS_VERSION', '2.84.0' );
define( 'N4S_APPS_FILE', __FILE__ );
define( 'N4S_APPS_DIR', plugin_dir_path( __FILE__ ) );
define( 'N4S_APPS_URL', plugin_dir_url( __FILE__ ) );
/** Eigene Apps liegen außerhalb des Plugin-Ordners und überstehen Plugin-Updates. */
define( 'N4S_APPS_USER_DIR', trailingslashit( WP_CONTENT_DIR ) . 'n4s-apps-data/apps/' );

/**
 * Zweisprachiger Text: Deutsch bei deutscher Sprache (Benutzer- bzw. Website-Sprache), sonst Englisch.
 * Auch in eigenen Apps nutzbar: n4s_t( 'Hallo', 'Hello' ).
 */
function n4s_t( $de, $en ) {
	return ( 0 === strpos( determine_locale(), 'de' ) ) ? $de : $en;
}

/** Sichtbarer Name des Plugins (bis 2.73 „n4s Apps“, 2.74 „n4s Module“). Interne Namen (n4s_apps_…, n4s-apps, [n4s_app]) bleiben. */
function n4s_apps_brand() {
	return 'n4s All in One';
}

/** Beschriftung neben dem n4s-Logo (Menü links, Kopfzeile der Verwaltung): Name des Plugins ohne „n4s“. */
function n4s_apps_menu_label() {
	return 'All in One';
}

/** Sichtbarer Name des Menüs der Module. */
function n4s_apps_modules_label() {
	return n4s_t( 'n4s Module', 'n4s Modules' );
}

/**
 * Plugin-Liste und Aktualisierungen zeigen den neuen Namen und die Beschreibung in der Sprache des Benutzers. Der Dateikopf
 * „Plugin Name“ bleibt „n4s Apps“: Installationen bis 2.73.1 prüfen ihn beim Update und lehnen ein ZIP mit anderem Namen ab.
 */
add_filter(
	'gettext_n4s-apps',
	function ( $translation, $text ) {
		if ( 'n4s Apps' === $text ) {
			return n4s_apps_brand();
		}
		$de = 'Sicherheit, Backup, SEO, Datenschutz, Wartungsmodus, Menüs und Farben, Snippets, Medien-Werkzeuge und KI-Anbindung in einem Plugin. Jede Funktion ist einzeln schaltbar, dazu lassen sich Module aus einem Katalog ergänzen.';
		return $de === $text ? n4s_t( $de, 'Security, backup, SEO, privacy, maintenance mode, menus and colors, snippets, media tools and AI connection in one plugin. Every feature can be switched on or off, and modules can be added from a catalog.' ) : $translation;
	},
	10,
	2
);

/**
 * Funktionen des Plugins (Tab Funktionen): 'apps', 'security', 'dup' (Seite duplizieren) und 'mediareplace' (Mediendatei ersetzen) und 'login' (eigenes Login-Design) und 'theme' (Theme-Engine) einzeln ein-/ausschaltbar.
 * Standard: Apps an. Sicherheit an, wenn die Einstellungen der früheren Security-App schon da sind
 * (Datei security.php aktiv oder Option n4s_lla_settings), sonst aus, damit ein Update nichts Neues aktiviert.
 */
function n4s_features() {
	$v = get_option( 'n4s_features', null );
	if ( ! is_array( $v ) ) {
		$old = ( file_exists( N4S_APPS_USER_DIR . 'security.php' ) && ! in_array( 'user:security.php', (array) get_option( 'n4s_apps_disabled', array() ), true ) )
			|| false !== get_option( 'n4s_lla_settings', false );
		$v   = array( 'apps' => 1, 'security' => $old ? 1 : 0 );
	}
	// Theme-Engine: war sie schon mit Modulen eingerichtet (Version 2.21.0), bleibt sie eingeschaltet.
	$theme_old = 0;
	if ( ! isset( $v['theme'] ) ) {
		$t = get_option( 'n4s_theme', array() );
		if ( is_array( $t ) && ! empty( $t ) ) { // schon eingerichtet (auch wenn alle Module aus sind)
			$theme_old = 1;
		}
	}
	return wp_parse_args( $v, array( 'apps' => 1, 'security' => 0, 'dup' => 0, 'mediareplace' => 0, 'login' => 0, 'admincolor' => 0, 'theme' => $theme_old, 'mcp' => 0, 'barmenu' => 1, 'pageaccess' => 0, 'snippets' => 1, 'maintenance' => 0, 'backup' => 0, 'seo' => 0, 'consent' => 0 ) );
}

function n4s_feature_on( $key ) {
	$f = n4s_features();
	return ! empty( $f[ $key ] );
}

/** Die frühere App-Datei security.php wird nicht mehr geladen (Funktion steckt jetzt im Plugin). */
function n4s_apps_replaced( $key ) {
	return 'user:security.php' === $key;
}

/** Versionszeile: Version: 1.2.0 by n4s (n4s unsichtbar verlinkt auf n4s.one). */
function n4s_apps_byline( $version ) {
	return esc_html( 'Version: ' . $version ) . ' by <a href="https://n4s.one" target="_blank" rel="noopener" style="color:inherit;text-decoration:none">n4s</a>';
}

/** Version einer App aus dem Dateikopf (Version:), ohne Ausführung. */
function n4s_apps_file_version( $slug ) {
	if ( empty( $GLOBALS['n4s_app_files'][ $slug ] ) ) {
		return '';
	}
	list( $source, $name ) = explode( ':', $GLOBALS['n4s_app_files'][ $slug ], 2 );
	$file = ( 'bundled' === $source ? N4S_APPS_DIR . 'apps/' : N4S_APPS_USER_DIR ) . $name;
	$head = is_readable( $file ) ? (string) file_get_contents( $file, false, null, 0, 8192 ) : '';
	return preg_match( '/^[ \t\/*#@]*Version:[ \t]*([^\r\n]+)/mi', $head, $m ) ? trim( $m[1], " \t*/" ) : '';
}

/** Registry: slug => [ 'render' => callable, 'login' => bool ] */
$GLOBALS['n4s_apps']      = array();
/** slug => Dateischlüssel ("bundled:name.php" oder "user:name.php") */
$GLOBALS['n4s_app_files'] = array();

/**
 * App registrieren (wird aus den Dateien in apps/ aufgerufen).
 *
 * @param string   $slug   Eindeutiger Name, genutzt im Shortcode.
 * @param callable $render Gibt das HTML der App zurück, Parameter: $atts.
 * @param bool     $login  true = nur für eingeloggte Benutzer.
 */
function n4s_register_app( $slug, $render, $login = false ) {
	$GLOBALS['n4s_apps'][ sanitize_key( $slug ) ] = array(
		'render' => $render,
		'login'  => (bool) $login,
	);
}

/** Alle App-Dateien: mitgelieferte (Plugin) und eigene (wp-content/n4s-apps-data/apps). */
function n4s_apps_files() {
	$out = array();
	$dirs = array(
		'bundled' => N4S_APPS_DIR . 'apps/',
		'user'    => N4S_APPS_USER_DIR,
	);
	foreach ( $dirs as $source => $dir ) {
		foreach ( glob( $dir . '*.php' ) ?: array() as $p ) {
			$name = basename( $p );
			// index.php ist nur der Verzeichnisschutz, keine App.
			if ( 'index.php' !== $name && preg_match( '/^[a-z0-9_-]+\.php$/', $name ) ) {
				$out[] = array( 'file' => $p, 'source' => $source );
			}
		}
	}
	return $out;
}

/**
 * Aktivitätsprotokoll (Übersicht → Zuletzt): Zeit, Text, Benutzer ('' = automatisch). Höchstens 100 Einträge, neueste zuerst.
 * Protokolliert werden Apps (Update automatisch/manuell, installiert, gelöscht, aktiviert/deaktiviert), Plugin-Update, Funktionen und Lizenz.
 */
function n4s_apps_activity( $text, $by = null ) {
	if ( null === $by ) {
		$u  = function_exists( 'wp_get_current_user' ) ? wp_get_current_user() : null;
		$by = ( $u && $u->ID ) ? $u->user_login : '';
	}
	$log = get_option( 'n4s_apps_activity', array() );
	$log = is_array( $log ) ? $log : array();
	array_unshift( $log, array( time(), mb_substr( wp_strip_all_tags( (string) $text ), 0, 300 ), (string) $by ) );
	update_option( 'n4s_apps_activity', array_slice( $log, 0, 100 ), false );
}

/** Schlüssel der festen Tabs des Menüs „All in One“ (alles andere aus dem Filter n4s_apps_tabs sind Apps). */
function n4s_apps_core_tab_keys() {
	return array( 'overview', 'features', 'apps', 'security', 'snippets', 'theme', 'backup', 'consent', 'ki', 'maintenance', 'seo', 'admin' );
}

/**
 * Zusätzliche Tabs, die Apps oder Erweiterungen einhängen (Filter n4s_apps_tabs):
 * add_filter( 'n4s_apps_tabs', function ( $t ) { $t['admin'] = array( 'page' => 'n4s-admin', 'label' => 'Admin', 'render' => 'meine_funktion' ); return $t; } );
 * Hier und nicht in admin.php, weil die Admin-Leiste auf der Website dieselben Tabs zeigt.
 */
function n4s_apps_extra_tabs() {
	$out = array();
	foreach ( (array) apply_filters( 'n4s_apps_tabs', array() ) as $k => $t ) {
		$k = sanitize_key( $k );
		if ( $k && ! in_array( $k, array( 'overview', 'features', 'apps', 'security', 'snippets' ), true ) && is_array( $t ) && ! empty( $t['page'] ) && ! empty( $t['label'] ) && ! empty( $t['render'] ) && is_callable( $t['render'] ) ) {
			// Gruppe: feste n4s-Tabs bleiben im Menü Plugin, Apps kommen ins Menü „n4s Module“ (überschreibbar mit 'menu' => 'plugin'|'apps').
			$grp = ( isset( $t['menu'] ) && in_array( $t['menu'], array( 'plugin', 'apps' ), true ) ) ? $t['menu'] : ( in_array( $k, n4s_apps_core_tab_keys(), true ) ? 'plugin' : 'apps' );
			$out[ $k ] = array(
				'page'   => sanitize_key( $t['page'] ),
				'label'  => (string) $t['label'],
				'render' => $t['render'],
				'group'  => $grp,
			);
		}
	}
	return $out;
}

/** Seiten des Untermenüs „n4s All in One“ in der Admin-Leiste. Auf der Website lädt admin.php nicht, dort werden die festen Tabs hier zusammengestellt. */
function n4s_apps_bar_tabs() {
	if ( function_exists( 'n4s_apps_tabs_list' ) ) {
		return n4s_apps_tabs_list( current_user_can( 'manage_options' ), true );
	}
	$t = array(
		'overview' => array( 'n4s', n4s_t( 'Übersicht', 'Overview' ), 'edit_pages' ),
		'features' => array( 'n4s-features', n4s_t( 'Funktionen', 'Features' ), 'edit_pages' ),
	);
	if ( n4s_feature_on( 'apps' ) ) {
		$t['apps'] = array( 'n4s-apps', n4s_t( 'Module', 'Modules' ), 'edit_pages' );
	}
	if ( n4s_feature_on( 'security' ) ) {
		$t['security'] = array( 'n4s-security', n4s_t( 'Sicherheit', 'Security' ), 'edit_pages' );
	}
	if ( n4s_feature_on( 'snippets' ) ) {
		$t['snippets'] = array( 'n4s-snippets', 'Snippets', 'edit_pages' );
	}
	if ( n4s_feature_on( 'maintenance' ) ) {
		$t['maintenance'] = array( 'n4s-maintenance', n4s_t( 'Wartung', 'Maintenance' ), 'manage_options' );
	}
	if ( n4s_feature_on( 'backup' ) ) {
		$t['backup'] = array( 'n4s-backup', 'Backup', 'manage_options' );
	}
	if ( n4s_feature_on( 'seo' ) ) {
		$t['seo'] = array( 'n4s-seo', 'SEO', 'manage_options' );
	}
	if ( n4s_feature_on( 'consent' ) ) {
		$t['consent'] = array( 'n4s-consent', n4s_t( 'Datenschutz', 'Privacy' ), 'manage_options' );
	}
	if ( n4s_feature_on( 'mcp' ) ) {
		$t['ki'] = array( 'n4s-ki', 'KI', 'manage_options' );
	}
	$t['theme'] = array( 'n4s-theme', 'Customize', 'manage_options' );
	return $t + n4s_apps_bar_extra_tabs( 'plugin' );
}

/** Eingehängte Tabs einer Gruppe ('plugin' oder 'apps') für die Admin-Leiste: Schlüssel => [ Seite, Beschriftung, Recht ]. */
function n4s_apps_bar_extra_tabs( $group ) {
	$out = array();
	foreach ( n4s_apps_extra_tabs() as $k => $x ) {
		if ( $group === $x['group'] ) {
			$out[ $k ] = array( $x['page'], $x['label'], 'manage_options' );
		}
	}
	return $out;
}

/** Datei, in der die Anzeigefunktion eines Tabs steht, '' wenn sie sich nicht bestimmen lässt. */
function n4s_apps_tab_file( $render ) {
	try {
		if ( $render instanceof Closure || ( is_string( $render ) && false === strpos( $render, '::' ) ) ) {
			$file = ( new ReflectionFunction( $render ) )->getFileName();
		} else {
			$m    = is_array( $render ) ? $render : explode( '::', (string) $render );
			$file = ( new ReflectionMethod( $m[0], $m[1] ) )->getFileName();
		}
	} catch ( Exception $e ) {
		return '';
	}
	return is_string( $file ) ? wp_normalize_path( $file ) : '';
}

/**
 * Hinweise in den n4s-Menüs: rot mit Zahl. Nur aus dem Zwischenspeicher (WordPress-Update-Daten, letzter Katalogabgleich),
 * es wird nichts abgefragt; die Liste der Modul-Updates wird 2 Minuten gemerkt.
 * plugin = Plugin-Update, apps = Zahl aller Modul-Updates, tabs = Tab-Schlüssel => Slug der Module mit eigenem Tab und Update,
 * modules = Zahl der Updates im Menü „n4s Module“ (die übrigen zählen am Eintrag „All in One“, jedes Update also nur einmal).
 */
function n4s_apps_badges() {
	static $b = null;
	if ( null !== $b ) {
		return $b;
	}
	$b = array( 'plugin' => false, 'apps' => 0, 'tabs' => array(), 'modules' => 0 );
	if ( ! is_user_logged_in() ) {
		return $b;
	}
	if ( current_user_can( 'update_plugins' ) ) {
		$pu          = get_site_transient( 'update_plugins' );
		$b['plugin'] = (bool) ( $pu && isset( $pu->response[ plugin_basename( N4S_APPS_FILE ) ] ) );
	}
	if ( n4s_feature_on( 'apps' ) && current_user_can( 'edit_pages' ) ) {
		$files = get_transient( 'n4s_apps_badge' ); // Dateiname => Slug der Module mit Update (bis 2.82.1 nur die Zahl)
		if ( ! is_array( $files ) ) {
			$files = array();
			$src   = n4s_apps_update_sources();
			foreach ( $src ? n4s_apps_pending_updates( false, true ) : array() as $slug => $e ) {
				$files[ $src[ $slug ]['file'] ] = $slug;
			}
			set_transient( 'n4s_apps_badge', $files, 2 * MINUTE_IN_SECONDS );
		}
		$b['apps'] = count( $files );
		if ( $files && current_user_can( 'manage_options' ) ) { // Tabs der Module sehen nur Administratoren
			$dir  = wp_normalize_path( (string) realpath( N4S_APPS_USER_DIR ) );
			$mods = array();
			foreach ( n4s_apps_extra_tabs() as $k => $t ) {
				$file = n4s_apps_tab_file( $t['render'] );
				if ( '' === $file || ! isset( $files[ basename( $file ) ] ) || wp_normalize_path( (string) realpath( dirname( $file ) ) ) !== $dir ) {
					continue;
				}
				$b['tabs'][ $k ] = $files[ basename( $file ) ];
				if ( 'apps' === $t['group'] ) {
					$mods[ $b['tabs'][ $k ] ] = 1;
				}
			}
			$b['modules'] = count( $mods );
		}
	}
	return $b;
}

/** Ein roter Hinweis mit Zahl, '' bei 0. */
function n4s_apps_badge_span( $n, $title ) {
	return $n < 1 ? '' : ' <span class="n4s-menubadge" title="' . esc_attr( $title ) . '">' . (int) $n . '</span>';
}

/**
 * HTML eines Hinweises: $which = plugin (1 bei Plugin-Update), apps (alle Modul-Updates, Tab „Module“),
 * menu (Eintrag „All in One“: Plugin-Update und Updates der Module ohne Eintrag in „n4s Module“) oder modules (Menü „n4s Module“).
 */
function n4s_apps_badge_html( $which = 'menu' ) {
	$b     = n4s_apps_badges();
	$pl    = ( $b['plugin'] && in_array( $which, array( 'plugin', 'menu' ), true ) ) ? 1 : 0;
	$count = array( 'apps' => $b['apps'], 'modules' => $b['modules'], 'menu' => $b['apps'] - $b['modules'] );
	$ap    = isset( $count[ $which ] ) ? (int) $count[ $which ] : 0;
	$parts = array();
	if ( $pl ) {
		$parts[] = n4s_t( 'Plugin-Update verfügbar', 'Plugin update available' );
	}
	if ( $ap ) {
		$parts[] = sprintf( n4s_t( '%d Modul-Update(s) verfügbar', '%d module update(s) available' ), $ap );
	}
	return n4s_apps_badge_span( $pl + $ap, implode( ', ', $parts ) );
}

/** Hinweis hinter einem Modul mit eigenem Tab ($key = Tab-Schlüssel), '' ohne Update. */
function n4s_apps_tab_badge_html( $key ) {
	return n4s_apps_badge_span( isset( n4s_apps_badges()['tabs'][ $key ] ) ? 1 : 0, n4s_t( 'Update verfügbar', 'Update available' ) );
}

/** Alle Stellen mit Hinweis für die Aktualisierung ohne Neuladen: CSS-Selektor => HTML ('' entfernt den Hinweis). */
function n4s_apps_badge_places() {
	$out = array(
		'#toplevel_page_n4s .wp-menu-name'     => n4s_apps_badge_html( 'menu' ),
		'#wp-admin-bar-n4s-menu>.ab-item'      => n4s_apps_badge_html( 'menu' ),
		'#wp-admin-bar-n4s-apps-menu>.ab-item' => n4s_apps_badge_html( 'modules' ),
		'.n4s-side a[href$="page=n4s"]'        => n4s_apps_badge_html( 'plugin' ),
		'.n4s-side a[href$="page=n4s-apps"]'   => n4s_apps_badge_html( 'apps' ),
	);
	if ( ! current_user_can( 'manage_options' ) ) {
		return $out;
	}
	$first = true;
	foreach ( n4s_apps_extra_tabs() as $k => $t ) {
		$mod = 'apps' === $t['group'];
		if ( $mod && $first ) {
			$out[ '#toplevel_page_' . $t['page'] . ' .wp-menu-name' ] = n4s_apps_badge_html( 'modules' );
			$first = false;
		}
		$html = n4s_apps_tab_badge_html( $k );
		$out[ '#adminmenu .wp-submenu a[href$="page=' . $t['page'] . '"]' ]                = $html;
		$out[ '.n4s-side a[href$="page=' . $t['page'] . '"]' ]                              = $html;
		$out[ '#wp-admin-bar-' . ( $mod ? 'n4s-apps-menu-' : 'n4s-menu-' ) . $k . '>.ab-item' ] = $html;
	}
	return $out;
}

function n4s_apps_badge_css() {
	echo '<style id="n4s-menubadge-css">.n4s-menubadge{display:inline-block!important;box-sizing:border-box!important;min-width:16px!important;height:16px!important;padding:0 4px!important;margin:-2px 0 0 6px!important;border-radius:8px!important;background:#d63638!important;color:#fff!important;font-size:10px!important;font-weight:600!important;line-height:16px!important;text-align:center!important;vertical-align:middle!important;opacity:.92}'
		. '#wpadminbar .n4s-menubadge,#adminmenu .n4s-menubadge{height:16px!important;line-height:16px!important}</style>';
}
add_action( 'admin_head', 'n4s_apps_badge_css' );
add_action( 'wp_head', function () {
	if ( is_admin_bar_showing() ) {
		n4s_apps_badge_css();
	}
} );

/** Beim Aufruf eines n4s-Tabs sofort auf Updates prüfen (höchstens einmal je Minute), damit die Hinweise schon in diesem Aufruf stimmen und nicht erst beim nächsten. */
add_action(
	'admin_menu',
	function () {
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- nur Anzeige.
		if ( 'n4s' === substr( $page, 0, 3 ) && function_exists( 'n4s_apps_refresh_updates' ) && current_user_can( 'edit_pages' ) ) {
			n4s_apps_refresh_updates();
		}
	},
	1
);

/**
 * Hinweise live aktualisieren: Wird der Browser-Tab mit WordPress wieder angezeigt (Tab-Wechsel, Fenster im Vordergrund),
 * prüft n4s Apps sofort auf Plugin- und App-Updates (höchstens einmal je Minute) und setzt die Hinweise ohne Neuladen.
 */
add_action(
	'wp_ajax_n4s_badges',
	function () {
		check_ajax_referer( 'n4s_badges', 'n' );
		if ( ! current_user_can( 'edit_pages' ) ) {
			wp_send_json_error( null, 403 );
		}
		if ( function_exists( 'n4s_apps_refresh_updates' ) ) {
			n4s_apps_refresh_updates();
		}
		wp_send_json_success( n4s_apps_badge_places() );
	}
);

function n4s_apps_badge_live_script() {
	if ( ! is_user_logged_in() || ! current_user_can( 'edit_pages' ) ) {
		return;
	}
	$cfg = wp_json_encode( array( 'url' => admin_url( 'admin-ajax.php' ), 'n' => wp_create_nonce( 'n4s_badges' ), 'init' => n4s_apps_badge_places() ) );
	echo '<script>(function(c){var last=Date.now(),busy=false;'
		. 'function put(sel,html){document.querySelectorAll(sel).forEach(function(t){t.querySelectorAll(".n4s-menubadge").forEach(function(b){b.remove();});if(html)t.insertAdjacentHTML("beforeend",html);});}'
		. 'function run(){if(busy||Date.now()-last<60000)return;busy=true;last=Date.now();'
		. 'fetch(c.url+"?action=n4s_badges&n="+encodeURIComponent(c.n),{credentials:"same-origin"}).then(function(r){return r.json();}).then(function(j){busy=false;if(!j||!j.success)return;var d=j.data,chg=JSON.stringify(d)!==JSON.stringify(c.init);c.init=d;'
		. 'Object.keys(d).forEach(function(s){put(s,d[s]);});'
		. 'var ae=document.activeElement;if(chg&&document.querySelector(".n4s-layout")&&!document.querySelector(".n4s-unsaved.on")&&!document.querySelector("dialog[open]")&&!(ae&&/^(INPUT|TEXTAREA|SELECT)$/.test(ae.tagName)))location.reload();}).catch(function(){busy=false;});}'
		. 'document.addEventListener("visibilitychange",function(){if(document.visibilityState==="visible")run();});window.addEventListener("focus",run);'
		. '})(' . $cfg . ');</script>'; // phpcs:ignore WordPress.Security.EscapeOutput -- feste Teile, JSON per wp_json_encode.
}
add_action( 'admin_footer', 'n4s_apps_badge_live_script' );
add_action( 'wp_footer', function () {
	if ( is_admin_bar_showing() ) {
		n4s_apps_badge_live_script();
	}
} );

/** Hinweise im WordPress-Menü: Summe an „All in One“ und an „n4s Module“, dazu einer hinter jedem Modul mit Update. */
add_action(
	'admin_menu',
	function () {
		global $menu, $submenu;
		$b = n4s_apps_badges();
		if ( ! $b['plugin'] && ! $b['apps'] ) {
			return;
		}
		$slug = n4s_apps_menu_slug();
		foreach ( (array) $menu as $k => $m ) {
			if ( isset( $m[2] ) && 'n4s' === $m[2] ) {
				$menu[ $k ][0] .= n4s_apps_badge_html( 'menu' ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
			} elseif ( isset( $m[2] ) && '' !== $slug && $slug === $m[2] ) {
				$menu[ $k ][0] .= n4s_apps_badge_html( 'modules' ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
			}
		}
		$tabs = n4s_apps_extra_tabs();
		foreach ( array_keys( $b['tabs'] ) as $key ) {
			$parent = 'apps' === $tabs[ $key ]['group'] ? $slug : 'n4s';
			foreach ( isset( $submenu[ $parent ] ) ? $submenu[ $parent ] : array() as $i => $s ) {
				if ( $tabs[ $key ]['page'] === $s[2] ) {
					$submenu[ $parent ][ $i ][0] .= n4s_apps_tab_badge_html( $key ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
				}
			}
		}
	},
	99
);

/** Admin-Leiste: Untermenü „n4s All in One“ im Dropdown des Seitennamens (Admin-Bereich und Website). */
add_action(
	'admin_bar_menu',
	function ( $bar ) {
		if ( ! n4s_feature_on( 'barmenu' ) || ! is_user_logged_in() || ! current_user_can( 'edit_pages' ) ) {
			return;
		}
		$bar->add_node(
			array(
				'id'     => 'n4s-menu',
				'parent' => 'site-name',
				'title'  => esc_html( n4s_apps_brand() ) . n4s_apps_badge_html( 'menu' ),
				'href'   => admin_url( 'admin.php?page=n4s' ),
			)
		);
		foreach ( n4s_apps_bar_tabs() as $k => $t ) {
			if ( ! current_user_can( $t[2] ) ) {
				continue;
			}
			$bar->add_node(
				array(
					'id'     => 'n4s-menu-' . sanitize_key( $k ),
					'parent' => 'n4s-menu',
					'title'  => esc_html( $t[1] ) . n4s_apps_tab_badge_html( $k ),
					'href'   => admin_url( 'admin.php?page=' . $t[0] ),
				)
			);
		}
		// Module mit Tab: eigener Eintrag „n4s Module“, im Admin-Bereich und auf der Website (nur Administratoren, wie die Tabs selbst).
		$apps = current_user_can( 'manage_options' ) ? n4s_apps_bar_extra_tabs( 'apps' ) : array();
		if ( $apps ) {
			$first = reset( $apps );
			$bar->add_node(
				array(
					'id'     => 'n4s-apps-menu',
					'parent' => 'site-name',
					'title'  => esc_html( n4s_apps_modules_label() ) . n4s_apps_badge_html( 'modules' ),
					'href'   => admin_url( 'admin.php?page=' . $first[0] ),
				)
			);
			foreach ( $apps as $k => $t ) {
				$bar->add_node(
					array(
						'id'     => 'n4s-apps-menu-' . sanitize_key( $k ),
						'parent' => 'n4s-apps-menu',
						'title'  => esc_html( $t[1] ) . n4s_apps_tab_badge_html( $k ),
						'href'   => admin_url( 'admin.php?page=' . $t[0] ),
					)
				);
			}
		}
	},
	80
);

/** Nach einem Update über WordPress: Link zur n4s-Übersicht (und Sprung dorthin, wenn das Update aus dem n4s-Menü kam). */
add_filter(
	'update_plugin_complete_actions',
	function ( $actions, $plugin ) {
		if ( plugin_basename( N4S_APPS_FILE ) !== $plugin || ! current_user_can( 'edit_pages' ) ) {
			return $actions;
		}
		$url = admin_url( 'admin.php?page=n4s' );
		$new = array( 'n4s_overview' => '<a href="' . esc_url( $url ) . '" target="_parent">' . esc_html( n4s_t( 'Zur n4s-Übersicht', 'Go to the n4s overview' ) ) . '</a>' );
		if ( ! empty( $_GET['n4s_ret'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- reiner Sprung nach dem Update.
			$new['n4s_jump'] = '<script>setTimeout(function(){window.location.href=' . wp_json_encode( $url ) . '},2500)</script>';
		}
		return $new + (array) $actions;
	},
	10,
	2
);

/** Hinweis mit Link zur Übersicht nach einem Plugin-Update, solange die n4s-Seiten noch nicht geöffnet wurden. */
add_action(
	'admin_notices',
	function () {
		if ( ! get_option( 'n4s_apps_updated_notice' ) || ! current_user_can( 'edit_pages' ) ) {
			return;
		}
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( 0 === strpos( $page, 'n4s' ) ) {
			delete_option( 'n4s_apps_updated_notice' );
			return;
		}
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( n4s_t( 'n4s All in One wurde aktualisiert auf Version ' . N4S_APPS_VERSION . '. ', 'n4s All in One was updated to version ' . N4S_APPS_VERSION . '. ' ) ) . '<a href="' . esc_url( admin_url( 'admin.php?page=n4s' ) ) . '">' . esc_html( n4s_t( 'Zur n4s-Übersicht', 'Go to the n4s overview' ) ) . '</a></p></div>';
	}
);

/** Plugin-Update erkennen (egal auf welchem Weg): Version mit der zuletzt gesehenen vergleichen. */
add_action(
	'init',
	function () {
		$seen = get_option( 'n4s_apps_seen_version', '' );
		if ( N4S_APPS_VERSION !== $seen ) {
			update_option( 'n4s_apps_seen_version', N4S_APPS_VERSION, false );
			if ( '' !== $seen ) {
				update_option( 'n4s_apps_updated_notice', 1, false );
				n4s_apps_activity( n4s_t( 'Plugin n4s All in One aktualisiert: ', 'Plugin n4s All in One updated: ' ) . $seen . ' → ' . N4S_APPS_VERSION, '' );
			}
		}
	},
	5
);

/** Datei in die Liste der deaktivierten Apps eintragen. */
function n4s_apps_disable_key( $key ) {
	$list   = (array) get_option( 'n4s_apps_disabled', array() );
	$list[] = $key;
	update_option( 'n4s_apps_disabled', array_values( array_unique( $list ) ) );
}

/**
 * Test vor der Freigabe (App n4s Admin auf n4s.one): Die App legt in der Option n4s_apps_test je Benutzer
 * { slug, until } ab. Solange der Test läuft, lädt die Seite die installierte Version dieser App nicht, wenn der
 * Testende selbst eine Test- (auch Einstellungsseite), REST-, Ajax- oder Formular-Anfrage stellt; so kann die Testversion dieselben
 * Funktionen nutzen. Alle anderen Besucher sehen unverändert die installierte Version.
 */
function n4s_apps_test_skip_slug() {
	static $r = false;
	if ( false !== $r ) {
		return $r;
	}
	$r = '';
	$o = get_option( 'n4s_apps_test', array() );
	if ( ! is_array( $o ) || ! $o || ! function_exists( 'wp_validate_auth_cookie' ) ) {
		return $r;
	}
	$uid = (int) wp_validate_auth_cookie( '', 'logged_in' ); // nicht wp_validate_logged_in_cookie(): das liefert im Admin-Bereich (auch admin-post, Ajax) immer false
	if ( $uid < 1 || empty( $o[ $uid ]['slug'] ) || (int) $o[ $uid ]['until'] < time() ) {
		return $r;
	}
	$uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$rest = false !== strpos( $uri, 'n4s-apps/v1/' ) || ( isset( $_GET['rest_route'] ) && false !== strpos( (string) wp_unslash( $_GET['rest_route'] ), 'n4s-apps/v1/' ) ); // phpcs:ignore WordPress.Security
	$page = isset( $_REQUEST['n4s_adm_test'] ); // phpcs:ignore WordPress.Security.NonceVerification -- Testseite und Einstellungsseiten der App im Admin-Bereich.
	$ajax = ( defined( 'DOING_AJAX' ) && DOING_AJAX ) || 'admin-post.php' === basename( (string) wp_parse_url( $uri, PHP_URL_PATH ) );
	if ( $rest || $page || $ajax ) {
		$r = sanitize_key( $o[ $uid ]['slug'] );
	}
	return $r;
}

/** Apps laden. Eine Datei mit Fehler wird automatisch deaktiviert, damit die Seite erreichbar bleibt. */
add_action(
	'plugins_loaded',
	function () {
		if ( ! n4s_feature_on( 'apps' ) ) {
			return;
		}
		register_shutdown_function(
			function () {
				$cur = isset( $GLOBALS['n4s_loading'] ) ? $GLOBALS['n4s_loading'] : null;
				$e   = error_get_last();
				if ( $cur && $e && in_array( $e['type'], array( E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR ), true ) ) {
					n4s_apps_disable_key( $cur );
				}
			}
		);

		$disabled = (array) get_option( 'n4s_apps_disabled', array() );
		$lic      = n4s_apps_license_all(); // gesperrte oder abgelaufene Lizenz eines Katalogs (meist leer)
		foreach ( n4s_apps_files() as $f ) {
			$key = $f['source'] . ':' . basename( $f['file'] );
			if ( in_array( $key, $disabled, true ) || n4s_apps_replaced( $key ) ) {
				continue;
			}
			if ( $lic && 'user' === $f['source'] ) { // Lizenz gesperrt oder abgelaufen: private Katalog-Apps nicht laden
				$lmeta = n4s_apps_meta( (string) file_get_contents( $f['file'] ) );
				$lst   = n4s_apps_license_state_for( $lmeta, $lic );
				if ( '' !== $lst ) {
					foreach ( $lmeta['slugs'] as $ls ) {
						$GLOBALS['n4s_apps_blocked'][ $ls ] = $lst;
					}
					continue;
				}
			}
			$test_slug = n4s_apps_test_skip_slug();
			if ( '' !== $test_slug && 'n4s-admin' !== $test_slug && in_array( $test_slug, n4s_apps_meta( (string) file_get_contents( $f['file'] ) )['slugs'], true ) ) {
				continue; // Testversion läuft statt der installierten Version (siehe n4s_apps_test_skip_slug).
			}
			$before                = array_keys( $GLOBALS['n4s_apps'] );
			$GLOBALS['n4s_loading'] = $key;
			try {
				require_once $f['file'];
			} catch ( \Throwable $e ) {
				n4s_apps_disable_key( $key );
				error_log( 'n4s All in One: ' . $key . ' deaktiviert: ' . $e->getMessage() );
			}
			$GLOBALS['n4s_loading'] = null;
			foreach ( array_diff( array_keys( $GLOBALS['n4s_apps'] ), $before ) as $slug ) {
				$GLOBALS['n4s_app_files'][ $slug ] = $key;
			}
		}
	}
);

/**
 * Inline-Skripte bei Block-Themes erst im Footer ausgeben: WordPress schickt dort die fertige Vorlage durch wptexturize()
 * und macht dabei in Skripten aus && ein &#038;&#038;, das Skript bricht ab. Klassische Themes bleiben unverändert.
 * Auch für Module, die ihre Oberfläche ohne Shortcode ausgeben (z. B. über the_content).
 */
function n4s_apps_inline_scripts( $html ) {
	static $seen = array();
	$html = (string) $html;
	if ( ! function_exists( 'wp_is_block_theme' ) || ! wp_is_block_theme() || is_admin() || is_feed() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || did_action( 'wp_footer' ) ) {
		return $html;
	}
	$out = preg_replace_callback(
		'#<script\b([^>]*)>.*?</script>#is',
		function ( $m ) use ( &$seen ) {
			// Nur ausführbare Inline-Skripte: keine Dateien (src) und keine Daten (z. B. application/json).
			if ( preg_match( '/\ssrc\s*=/i', $m[1] ) || ( preg_match( '/\stype\s*=\s*["\']?([^"\'\s>]+)/i', $m[1], $t ) && ! preg_match( '#^(module|(text|application)/(x-)?javascript)$#i', $t[1] ) ) ) {
				return $m[0];
			}
			$key = md5( $m[0] );
			if ( ! isset( $seen[ $key ] ) ) { // dieselbe Ausgabe kann mehrfach erzeugt werden (z. B. für einen Textauszug)
				$seen[ $key ] = true;
				add_action(
					'wp_footer',
					function () use ( $m ) {
						echo $m[0] . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Skript des Moduls, unverändert
					},
					15
				);
			}
			return '';
		},
		$html
	);
	return null === $out ? $html : $out;
}

/** Shortcode: [n4s_app name="hello"] */
add_shortcode(
	'n4s_app',
	function ( $atts ) {
		$atts = shortcode_atts( array( 'name' => '' ), $atts, 'n4s_app' );
		$slug = sanitize_key( $atts['name'] );
		$apps = $GLOBALS['n4s_apps'];

		if ( ! n4s_feature_on( 'apps' ) ) {
			return current_user_can( 'manage_options' )
				? '<p>n4s: ' . esc_html( n4s_t( 'Module sind unter n4s All in One → Funktionen ausgeschaltet.', 'Modules are switched off under n4s All in One → Features.' ) ) . '</p>'
				: '';
		}
		if ( isset( $GLOBALS['n4s_apps_blocked'][ $slug ] ) ) { // Lizenz gesperrt oder abgelaufen
			$why = n4s_t( 'Der Administrator muss auf eine neue Version aktualisieren oder upgraden.', 'The administrator must update or upgrade to a new version.' );
			return '<div class="n4s-license" style="padding:14px 16px;border:1px solid currentColor;border-radius:8px;opacity:.85"><strong>' . esc_html( n4s_t( 'Version abgelaufen', 'Version expired' ) ) . '</strong>'
				. ( current_user_can( 'manage_options' ) ? '<br><span style="font-size:.9em">' . esc_html( $why ) . '</span>' : '' )
				. '</div>';
		}
		if ( ! isset( $apps[ $slug ] ) ) {
			return current_user_can( 'manage_options' )
				? '<p>n4s All in One: ' . esc_html( n4s_t( 'Modul "' . $slug . '" nicht gefunden oder deaktiviert.', 'Module "' . $slug . '" not found or disabled.' ) ) . '</p>'
				: '';
		}
		if ( $apps[ $slug ]['login'] && ! is_user_logged_in() ) {
			return '<p>' . esc_html( n4s_t( 'Bitte melde dich an, um dieses Modul zu nutzen.', 'Please log in to use this module.' ) ) . '</p>';
		}
		$out = n4s_apps_inline_scripts( call_user_func( $apps[ $slug ]['render'], $atts ) );
		$ver = n4s_apps_file_version( $slug );
		// Versionsanzeige automatisch anhängen (nicht doppelt, wenn die App sie selbst liefert).
		if ( $ver && false === strpos( $out, 'n4s-app-ver' ) ) {
			$out .= '<div class="n4s-app-ver" style="text-align:right;font-size:11px;opacity:.6;margin-top:6px">' . n4s_apps_byline( $ver ) . '</div>';
		}
		return $out;
	}
);

/** Update über WordPress (Quelle GitHub); immer laden, damit Auto-Updates per Cron laufen. */
require_once N4S_APPS_DIR . 'includes/updater.php';

/** Hilfsfunktionen für App-Dateien und App-Katalog (Updates, Installation); immer geladen, damit Cron-Läufe funktionieren. */
require_once N4S_APPS_DIR . 'includes/appfiles.php';
require_once N4S_APPS_DIR . 'includes/catalog.php';

/** Sicherheit (Anmeldeschutz, Härtung): nur, wenn unter n4s → Funktionen eingeschaltet. */
if ( n4s_feature_on( 'security' ) ) {
	require_once N4S_APPS_DIR . 'includes/security.php';
}

/** Eigenes Login-Design (Logo und Farben des Themes auf der Anmeldeseite): nur, wenn eingeschaltet. */
if ( n4s_feature_on( 'login' ) ) {
	require_once N4S_APPS_DIR . 'includes/login.php';
}

/** Dashboard-Farben (Admin-Bereich in den Farben des Themes): nur, wenn eingeschaltet. */
if ( n4s_feature_on( 'admincolor' ) ) {
	require_once N4S_APPS_DIR . 'includes/admincolor.php';
}

/** Snippets (Shortcodes für Anmeldung, Link und Button nur für Angemeldete): immer geladen, einzeln im Tab Snippets aktivierbar. */
require_once N4S_APPS_DIR . 'includes/snippets.php';
/** Farben aus dem Theme lesen und Vorschläge: immer geladen, auch für Apps nutzbar. */
require_once N4S_APPS_DIR . 'includes/themecolors.php';
if ( n4s_feature_on( 'theme' ) ) {
	require_once N4S_APPS_DIR . 'includes/theme.php';
}
/** Seitenzugriff je Rolle: nur, wenn eingeschaltet. */
if ( n4s_feature_on( 'pageaccess' ) ) {
	require_once N4S_APPS_DIR . 'includes/access.php';
}
/** SEO (noindex je Seite, Twitter/X-Tags): nur, wenn eingeschaltet. */
if ( n4s_feature_on( 'seo' ) ) {
	require_once N4S_APPS_DIR . 'includes/seo.php';
}
/** Datenschutz (Banner, Blocker, Protokoll): nur, wenn eingeschaltet. */
if ( n4s_feature_on( 'consent' ) ) {
	require_once N4S_APPS_DIR . 'includes/consent.php';
}
/** Wartungsmodus: nur, wenn eingeschaltet. */
if ( n4s_feature_on( 'maintenance' ) ) {
	require_once N4S_APPS_DIR . 'includes/maintenance.php';
}

/** Backup und Wiederherstellung: nur, wenn eingeschaltet. */
if ( n4s_feature_on( 'backup' ) ) {
	require_once N4S_APPS_DIR . 'includes/backup.php';
}
/** KI-Anbindung (Werkzeuge für Royal MCP): nur, wenn eingeschaltet. */
if ( n4s_feature_on( 'mcp' ) ) {
	require_once N4S_APPS_DIR . 'includes/mcp.php';
}

if ( is_admin() ) {
	require_once N4S_APPS_DIR . 'includes/admin.php';
	if ( n4s_feature_on( 'dup' ) || n4s_feature_on( 'mediareplace' ) ) {
		require_once N4S_APPS_DIR . 'includes/tools.php';
	}
}
