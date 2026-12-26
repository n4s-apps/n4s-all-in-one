<?php
/**
 * n4s Apps / Verwaltungsbereich (Menüpunkt in der Admin-Sidebar), zweisprachig DE/EN.
 * Funktionen: App hinzufügen, App aktualisieren (mit Abgleich + Bestätigung), löschen (nur deaktiviert),
 * (de)aktivieren, Plugin per ZIP aktualisieren (nur neuere Version), Update-Quelle GitHub anzeigen/prüfen.
 */

defined( 'ABSPATH' ) || exit;

require_once N4S_APPS_DIR . 'includes/adminui.php';

/** n4s-Schriftzug als SVG. $dark = true: weiße Buchstaben (dunkler Hintergrund), sonst fast schwarze. */
function n4s_apps_logo( $dark = false, $size = '' ) {
	$ink = $dark ? '#fff' : '#0C0E10';
	$d   = array(
		'M-58.5185546875 -39.8056640625C-58.5185546875 -48.9111328125 -54.8681640625 -54.2021484375 -49.6181640625 -54.2021484375C-44.4501953125 -54.2021484375 -41.3330078125 -49.095703125 -41.3330078125 -40.5439453125V0.0H-29.0283203125V-43.7431640625C-29.0283203125 -59.8623046875 -35.2626953125 -69.64453125 -44.7783203125 -69.64453125C-51.8330078125 -69.64453125 -56.4677734375 -64.1689453125 -59.0517578125 -54.5712890625L-59.2158203125 -68.783203125H-70.8232421875V0.0H-58.5185546875Z',
		'M-21.6357421875 -16.3037109375H7.6083984375V0.0H19.6259765625V-16.3037109375H27.2548828125V-31.4384765625H19.6259765625V-91.669921875H3.9169921875L-21.6357421875 -31.130859375ZM7.8544921875 -31.4384765625H-9.0029296875V-32.1767578125L7.3623046875 -70.998046875H7.8544921875Z',
		'M52.4892578125 1.353515625C64.5068359375 1.353515625 72.9970703125 -7.6904296875 72.9970703125 -21.2255859375C72.9970703125 -31.0078125 68.7314453125 -37.0986328125 59.8720703125 -39.8056640625L51.6279296875 -42.2666015625C47.2802734375 -43.6201171875 45.7216796875 -46.01953125 45.7216796875 -49.46484375C45.7216796875 -53.5869140625 48.8388671875 -56.4169921875 52.8583984375 -56.4169921875C57.3291015625 -56.4169921875 59.9130859375 -53.0947265625 60.8974609375 -48.4189453125L71.8076171875 -51.310546875C70.0849609375 -62.5078125 63.5634765625 -69.64453125 52.6943359375 -69.64453125C41.0869140625 -69.64453125 33.4169921875 -61.5234375 33.4169921875 -48.2958984375C33.4169921875 -38.021484375 37.7646484375 -31.5 46.6240234375 -28.79296875L54.5400390625 -26.33203125C58.5595703125 -25.1015625 60.4462890625 -22.88671875 60.4462890625 -19.2568359375C60.4462890625 -15.134765625 57.5341796875 -12.181640625 52.8583984375 -12.181640625C47.8134765625 -12.181640625 44.8603515625 -15.3193359375 43.6708984375 -21.779296875L32.2275390625 -18.826171875C33.8271484375 -6.029296875 41.4150390625 1.353515625 52.4892578125 1.353515625Z',
	);
	return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="-74 -49 150 98"' . $size . '><g transform="translate(0,45.2)">'
		. '<path d="' . $d[0] . '" fill="' . $ink . '"/>'
		. '<path d="' . $d[1] . '" fill="#00CCFF"/>'
		. '<path d="' . $d[2] . '" fill="' . $ink . '"/></g></svg>';
}

/** Menü-Icon (Seitenleiste ist dunkel): n4s-Schriftzug, weiß mit cyanfarbener 4. Per CSS, damit WordPress es nicht einfarbig umfärbt. */
function n4s_apps_icon_css() {
	// Bewusst nicht base64: Das Skript svg-painter.js von WordPress färbt nur base64-Bilder im Menü um (auf die Menüfarbe, das Logo wurde
	// nach dem Laden einfarbig weiß). Prozent-codiert bleibt die cyanfarbene 4 erhalten.
	$uri = 'data:image/svg+xml,' . rawurlencode( n4s_apps_logo( true ) );
	return '#adminmenu #toplevel_page_n4s div.wp-menu-image{background:url(' . $uri . ') center center/22px auto no-repeat;}#adminmenu #toplevel_page_n4s div.wp-menu-image:before{display:none;}';
}

/** Menü-Icon „n4s Module“: vier Quadrate, drei weiß, eines in n4s-Blau (wie der Schriftzug per CSS, prozent-codiert). $slug = Seite des Menüs. */
function n4s_apps_menu_icon_css( $slug ) {
	$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" width="20" height="20"><g fill="#fff"><rect x="2" y="2" width="7" height="7" rx="1"/><rect x="2" y="11" width="7" height="7" rx="1"/><rect x="11" y="11" width="7" height="7" rx="1"/></g><rect x="11" y="2" width="7" height="7" rx="1" fill="#00CCFF"/></svg>';
	$sel = '#adminmenu #toplevel_page_' . sanitize_key( $slug ) . ' div.wp-menu-image';
	return $sel . '{background:url(data:image/svg+xml,' . rawurlencode( $svg ) . ') center center/20px auto no-repeat;}' . $sel . ':before{display:none;}';
}

/** Seite, unter der das Menü „n4s Module“ hängt (erster App-Tab), '' ohne Apps mit Tab. */
function n4s_apps_menu_slug() {
	$apps  = n4s_apps_tabs_list( current_user_can( 'manage_options' ), true, 'apps' );
	$first = reset( $apps );
	return $first ? $first[0] : '';
}

add_action(
	'admin_head',
	function () {
		$slug = n4s_apps_menu_slug();
		echo '<style>' . n4s_apps_icon_css() . ( $slug ? n4s_apps_menu_icon_css( $slug ) : '' ) . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
);

/** App-Verwaltung (Upload, Löschen, (De-)Aktivieren, Automatik, Katalog): Administratoren und Redakteure. */
function n4s_apps_can_files() {
	return ( current_user_can( 'install_plugins' ) || current_user_can( 'edit_pages' ) ) && ! ( defined( 'DISALLOW_FILE_MODS' ) && DISALLOW_FILE_MODS );
}

/** Einsehen: Administratoren und Redakteure. */
function n4s_apps_can_view() {
	return current_user_can( 'manage_options' ) || current_user_can( 'edit_pages' );
}

/** Katalog: Updates prüfen, laden, installieren, aktualisieren (wie App-Verwaltung). */
function n4s_apps_can_catalog() {
	return n4s_apps_can_files();
}

function n4s_apps_notice( $type, $text, $log = true ) {
	set_transient( 'n4s_apps_notice_' . get_current_user_id(), array( $type, $text ), 120 );
	if ( 'success' === $type && $log ) {
		n4s_apps_activity( $text );
	}
}

function n4s_apps_back( $review = false, $page = '' ) {
	if ( '' === $page ) {
		$page = n4s_feature_on( 'apps' ) ? 'n4s-apps' : 'n4s';
	}
	wp_safe_redirect( admin_url( 'admin.php?page=' . $page . ( $review ? '&review=1' : '' ) ) );
	exit;
}

function n4s_apps_deny() {
	wp_die( esc_html( n4s_t( 'Keine Berechtigung.', 'Permission denied.' ) ), 403 );
}

/** Nonce prüfen. Bei Fehler Hinweis auf der Verwaltungsseite statt WordPress-Fehlerseite. */
function n4s_apps_verify( $action ) {
	$nonce = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, $action ) ) {
		n4s_apps_notice( 'error', n4s_t( 'Die Sicherheitsprüfung ist abgelaufen oder fehlgeschlagen. Bitte die Seite neu laden und die Aktion erneut ausführen.', 'The security check expired or failed. Please reload the page and try again.' ) );
		n4s_apps_back();
	}
}

function n4s_apps_read_upload( $key, $max_bytes ) {
	if ( empty( $_FILES[ $key ]['tmp_name'] ) ) {
		return n4s_t( 'Bitte eine Datei auswählen.', 'Please choose a file.' );
	}
	$f = $_FILES[ $key ];
	if ( UPLOAD_ERR_OK !== (int) $f['error'] ) {
		return n4s_t( 'Upload fehlgeschlagen (Code ', 'Upload failed (code ' ) . (int) $f['error'] . ').';
	}
	if ( ! is_uploaded_file( $f['tmp_name'] ) ) {
		return n4s_t( 'Ungültiger Upload.', 'Invalid upload.' );
	}
	if ( (int) $f['size'] > $max_bytes ) {
		return n4s_t( 'Die Datei ist zu groß (maximal ', 'The file is too large (maximum ' ) . round( $max_bytes / 1024 ) . ' KB).';
	}
	return $f;
}

/** Geprüfte Schlüssel-Angabe "bundled:x.php" / "user:x.php" aus POST. */
function n4s_apps_post_key() {
	$key = sanitize_text_field( wp_unslash( isset( $_POST['key'] ) ? $_POST['key'] : '' ) );
	if ( ! preg_match( '/^(bundled|user):([a-z0-9_-]+\.php)$/', $key, $m ) || ! n4s_apps_valid_name( $m[2] ) ) {
		n4s_apps_notice( 'error', n4s_t( 'Ungültiges Modul.', 'Invalid module.' ) );
		n4s_apps_back();
	}
	return array( $key, $m[1], $m[2] );
}

function n4s_apps_pending_key() {
	return 'n4s_apps_pending_' . get_current_user_id();
}

/* ------------------------------------------------------------------ Menü */

add_action(
	'admin_menu',
	function () {
		add_menu_page( n4s_apps_brand(), n4s_apps_menu_label(), 'edit_pages', 'n4s', '', 'none', 58 ); // Seite liefert der erste Unterpunkt (Übersicht)
		foreach ( n4s_apps_tabs_list( current_user_can( 'manage_options' ), true ) as $k => $t ) {
			add_submenu_page( 'n4s', n4s_apps_brand() . ' – ' . $t[1], $t[1], $t[2], $t[0], function () use ( $k ) { n4s_apps_shell( $k ); } );
		}
		// Apps (Katalog- und eigene Apps mit Tab) haben ein eigenes Menü „n4s Module“, nicht mehr das Menü „All in One“.
		$apps = n4s_apps_tabs_list( current_user_can( 'manage_options' ), true, 'apps' );
		if ( $apps ) {
			$first = reset( $apps );
			add_menu_page( n4s_apps_modules_label(), n4s_apps_modules_label(), $first[2], $first[0], '', 'none', 59 ); // Reihenfolge: Filter menu_order unten
			foreach ( $apps as $k => $t ) {
				add_submenu_page( $first[0], n4s_apps_modules_label() . ' – ' . $t[1], $t[1], $t[2], $t[0], function () use ( $k ) { n4s_apps_shell( $k ); } );
			}
		}
	}
);

/**
 * „n4s Module“ steht immer direkt unter „All in One“. Die Position allein reicht nicht: Platz 59 belegt der Trenner von WordPress,
 * und andere Plugins können sich dazwischenschieben. Deshalb zuletzt über die Menü-Reihenfolge.
 */
add_filter( 'custom_menu_order', '__return_true', PHP_INT_MAX );
add_filter(
	'menu_order',
	function ( $order ) {
		$slug = n4s_apps_menu_slug();
		if ( ! is_array( $order ) || '' === $slug || ! in_array( 'n4s', $order, true ) || ! in_array( $slug, $order, true ) ) {
			return $order;
		}
		$order = array_values( array_diff( $order, array( $slug ) ) );
		array_splice( $order, array_search( 'n4s', $order, true ) + 1, 0, array( $slug ) );
		return $order;
	},
	PHP_INT_MAX
);

/** Schlüssel der festen Tabs des Menüs „All in One“ (alles andere aus dem Filter n4s_apps_tabs sind Apps). */
function n4s_apps_core_tab_keys() {
	return array( 'overview', 'features', 'apps', 'security', 'snippets', 'theme', 'backup', 'consent', 'ki', 'maintenance', 'seo', 'admin' );
}

/** Alle Tabs: Schlüssel => [ Seite, Beschriftung, Recht ]. Reihenfolge wie in der Navigation. $menu = für das WordPress-Menü (alle Recht-Stufen). */
function n4s_apps_tabs_list( $admin, $menu = false, $group = 'plugin' ) {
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
	if ( $admin || $menu ) {
		$t['theme'] = array( 'n4s-theme', 'Customize', 'manage_options' );
	}
	$apps = array();
	if ( $admin || $menu ) {
		foreach ( n4s_apps_extra_tabs() as $k => $x ) {
			if ( 'apps' === $x['group'] ) {
				$apps[ $k ] = array( $x['page'], $x['label'], 'manage_options' );
			} else {
				$t[ $k ] = array( $x['page'], $x['label'], 'manage_options' );
			}
		}
	}
	return 'apps' === $group ? $apps : $t;
}

/**
 * Zusätzliche Tabs, die Apps oder Erweiterungen einhängen (Filter n4s_apps_tabs):
 * add_filter( 'n4s_apps_tabs', function ( $t ) { $t['admin'] = array( 'page' => 'n4s-admin', 'label' => 'Admin', 'render' => 'meine_funktion' ); return $t; } );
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

/* -------------------------------------------------------------- Aktionen */

/** Upload einer App: neu = sofort speichern; Update = Abgleich, dann Bestätigungsseite. */
add_action(
	'admin_post_n4s_app_save',
	function () {
		if ( ! n4s_apps_can_files() ) {
			n4s_apps_deny();
		}
		n4s_apps_verify( 'n4s_app_save' );

		$mode = ( isset( $_POST['mode'] ) && 'update' === $_POST['mode'] ) ? 'update' : 'new';
		$f    = n4s_apps_read_upload( 'n4s_app_file', 2097152 );
		if ( ! is_array( $f ) ) {
			n4s_apps_notice( 'error', $f );
			n4s_apps_back();
		}
		$code = (string) file_get_contents( $f['tmp_name'] );
		$ok   = n4s_apps_validate_code( $code );
		if ( true !== $ok ) {
			n4s_apps_notice( 'error', $ok );
			n4s_apps_back();
		}
		$upload_name = strtolower( sanitize_file_name( $f['name'] ) );
		// Versionssuffix im Dateinamen (z. B. waermepumpen_V2_1_2.php) entfernen: installiert wird unter dem Namen ohne Version.
		$upload_name = preg_replace( '/_v\d+(?:_\d+)*(?=\.php$)/', '', $upload_name );
		$name        = ( 'update' === $mode )
			? sanitize_file_name( wp_unslash( isset( $_POST['target'] ) ? $_POST['target'] : '' ) )
			: $upload_name;
		if ( ! n4s_apps_valid_name( $name ) ) {
			n4s_apps_notice( 'error', n4s_t( 'Ungültiger Dateiname. Erlaubt: Kleinbuchstaben, Ziffern, - und _ mit Endung .php (index.php ist reserviert).', 'Invalid file name. Allowed: lowercase letters, digits, - and _ with .php extension (index.php is reserved).' ) );
			n4s_apps_back();
		}
		$path = N4S_APPS_USER_DIR . $name;

		if ( 'new' === $mode ) {
			if ( file_exists( $path ) || file_exists( N4S_APPS_DIR . 'apps/' . $name ) ) {
				n4s_apps_notice( 'error', n4s_t( 'Die Datei ' . $name . ' existiert bereits. Zum Ersetzen bitte „Update" in der Liste nutzen oder die Datei umbenennen.', 'The file ' . $name . ' already exists. Use "Update" in the list to replace it, or rename the file.' ) );
				n4s_apps_back();
			}
			// Kein App-Name (Slug), der schon in einer anderen Datei registriert ist.
			$taken = n4s_apps_installed_slugs();
			foreach ( n4s_apps_meta( $code )['slugs'] as $s ) {
				if ( isset( $taken[ $s ] ) ) {
					n4s_apps_notice( 'error', n4s_t( 'Der Modulname „' . $s . '" ist bereits vergeben (' . substr( $taken[ $s ], strpos( $taken[ $s ], ':' ) + 1 ) . '). Bitte einen anderen Namen wählen oder das vorhandene Modul per „Update" ersetzen.', 'The module name "' . $s . '" is already in use (' . substr( $taken[ $s ], strpos( $taken[ $s ], ':' ) + 1 ) . '). Choose another name or replace the existing module via "Update".' ) );
					n4s_apps_back();
				}
			}
			if ( ! n4s_apps_prepare_dir() ) {
				n4s_apps_notice( 'error', n4s_t( 'Der Ordner für eigene Module konnte nicht angelegt werden.', 'The folder for custom modules could not be created.' ) );
				n4s_apps_back();
			}
			if ( false === file_put_contents( $path, $code, LOCK_EX ) ) {
				n4s_apps_notice( 'error', n4s_t( 'Die Datei konnte nicht gespeichert werden.', 'The file could not be saved.' ) );
				n4s_apps_back();
			}
			n4s_apps_notice( 'success', n4s_t( 'Modul hinzugefügt: ', 'Module added: ' ) . $name );
			n4s_apps_back();
		}

		// Update: erst vergleichen, dann bestätigen lassen. Es wird noch nichts geschrieben.
		if ( ! file_exists( $path ) ) {
			n4s_apps_notice( 'error', n4s_t( 'Modul-Datei ' . $name . ' nicht gefunden.', 'Module file ' . $name . ' not found.' ) );
			n4s_apps_back();
		}
		$old_code = (string) file_get_contents( $path );
		$cmp      = n4s_apps_compare( $old_code, $code, $name, $upload_name );
		if ( $cmp['error'] ) {
			n4s_apps_notice( 'error', $cmp['error'] );
			n4s_apps_back();
		}
		set_transient(
			n4s_apps_pending_key(),
			array(
				'name'     => $name,
				'code'     => $code,
				'old_hash' => md5( $old_code ),
				'token'    => wp_generate_password( 20, false ),
				'cmp'      => $cmp,
				'upload'   => $upload_name,
			),
			900
		);
		n4s_apps_back( true );
	}
);

/** Update bestätigen: speichert die zwischengespeicherte Datei. */
add_action(
	'admin_post_n4s_app_confirm',
	function () {
		if ( ! n4s_apps_can_files() ) {
			n4s_apps_deny();
		}
		n4s_apps_verify( 'n4s_app_confirm' );
		$p     = get_transient( n4s_apps_pending_key() );
		$token = sanitize_text_field( wp_unslash( isset( $_POST['token'] ) ? $_POST['token'] : '' ) );
		if ( ! $p || ! hash_equals( $p['token'], $token ) ) {
			n4s_apps_notice( 'error', n4s_t( 'Das Update ist abgelaufen oder ungültig. Bitte die Datei erneut hochladen.', 'The update expired or is invalid. Please upload the file again.' ) );
			n4s_apps_back();
		}
		delete_transient( n4s_apps_pending_key() );

		$name = $p['name'];
		$path = N4S_APPS_USER_DIR . $name;
		$ok   = n4s_apps_valid_name( $name ) ? n4s_apps_validate_code( $p['code'] ) : false;
		if ( true !== $ok || ! file_exists( $path ) ) {
			n4s_apps_notice( 'error', n4s_t( 'Das Update konnte nicht übernommen werden.', 'The update could not be applied.' ) );
			n4s_apps_back();
		}
		if ( md5( (string) file_get_contents( $path ) ) !== $p['old_hash'] ) {
			n4s_apps_notice( 'error', n4s_t( 'Das installierte Modul wurde zwischenzeitlich geändert. Bitte das Update erneut hochladen.', 'The installed module changed in the meantime. Please upload the update again.' ) );
			n4s_apps_back();
		}
		if ( $p['cmp']['warnings'] && empty( $_POST['ack'] ) ) {
			n4s_apps_notice( 'error', n4s_t( 'Bitte die Warnungen bestätigen.', 'Please acknowledge the warnings.' ) );
			n4s_apps_back();
		}
		copy( $path, $path . '.bak' ); // Vorherige Version bleibt als .bak erhalten.
		if ( false === file_put_contents( $path, $p['code'], LOCK_EX ) ) {
			n4s_apps_notice( 'error', n4s_t( 'Die Datei konnte nicht gespeichert werden.', 'The file could not be saved.' ) );
			n4s_apps_back();
		}
		$v = $p['cmp']['new']['version'];
		n4s_apps_notice( 'success', n4s_t( 'Modul aktualisiert: ', 'Module updated: ' ) . $name . ( $v ? ' (' . $v . ')' : '' ) );
		n4s_apps_back();
	}
);

/** Update abbrechen. */
add_action(
	'admin_post_n4s_app_cancel',
	function () {
		if ( ! n4s_apps_can_files() ) {
			n4s_apps_deny();
		}
		n4s_apps_verify( 'n4s_app_cancel' );
		delete_transient( n4s_apps_pending_key() );
		n4s_apps_notice( 'success', n4s_t( 'Update abgebrochen. Nichts wurde verändert.', 'Update cancelled. Nothing was changed.' ), false );
		n4s_apps_back();
	}
);

/** Optionspräfixe, unter denen eine App ihre Daten ablegt: Dateikopf „Data Prefix:“, sonst n4s_<slug>_ (ohne Präfixe des Plugins selbst). */
function n4s_apps_data_prefixes( $meta ) {
	if ( ! empty( $meta['data_prefix'] ) ) {
		return array( $meta['data_prefix'] );
	}
	$reserved = array( 'apps', 'app', 'backup', 'bk', 'cf7', 'features', 'lla', 'maint', 'mcp', 'snippets', 'snippet', 'theme', 'sec', 'login', 'catalog', 'adm' );
	$out      = array();
	foreach ( (array) $meta['slugs'] as $slug ) {
		$n = preg_replace( '/^n4s_/', '', str_replace( '-', '_', strtolower( $slug ) ) );
		$p = 'n4s_' . $n . '_';
		if ( preg_match( '/^n4s_[a-z0-9]+(_[a-z0-9]+)*_$/', $p ) && strlen( $p ) >= 8 && ! in_array( explode( '_', $n )[0], $reserved, true ) ) {
			$out[] = $p;
		}
	}
	return array_values( array_unique( $out ) );
}

/** Namen der Optionen (und Transients) mit diesen Präfixen. */
function n4s_apps_data_options( $prefixes ) {
	global $wpdb;
	$names = array();
	foreach ( (array) $prefixes as $prefix ) {
		if ( ! preg_match( '/^n4s_[a-z0-9_]+_$/', $prefix ) || strlen( $prefix ) < 8 ) {
			continue;
		}
		foreach ( array( '', '_transient_', '_transient_timeout_' ) as $pre ) {
			$rows  = $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( $pre . $prefix ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$names = array_merge( $names, (array) $rows );
		}
	}
	return array_values( array_unique( $names ) );
}

/** Löschen-Schaltfläche mit Abfrage (Dialog): nur die App löschen (Daten bleiben) oder App und alle Daten. */
function n4s_apps_delete_dialog( $key, $name, $meta ) {
	static $n = 0;
	++$n;
	$id    = 'n4s-del-' . $n;
	$names = n4s_apps_data_options( n4s_apps_data_prefixes( $meta ) );
	if ( function_exists( 'n4s_apps_ui_dialog_script' ) ) {
		n4s_apps_ui_dialog_script();
	}
	echo '<button type="button" class="button button-link-delete" data-n4s-dlg="' . esc_attr( $id ) . '" aria-haspopup="dialog">' . esc_html( n4s_t( 'Löschen', 'Delete' ) ) . '</button>';
	echo '<dialog id="' . esc_attr( $id ) . '" style="border:1px solid #c3c4c7;border-radius:12px;padding:20px;max-width:480px;width:calc(100% - 32px);text-align:left;box-shadow:0 10px 40px rgba(0,0,0,.25)">';
	echo '<h3 style="margin:0 0 8px">' . esc_html( n4s_t( 'Modul löschen: ', 'Delete module: ' ) . $name ) . '</h3>';
	if ( $names ) {
		$shown = array_slice( $names, 0, 6 );
		echo '<p style="margin:0 0 8px">' . esc_html( sprintf( n4s_t( 'Das Modul hat %d Einstellungen/Daten in der Datenbank (z. B. Kataloge, eigene Einträge, Design). Was soll gelöscht werden?', 'The module has %d settings/data entries in the database (e.g. catalogs, own entries, design). What should be deleted?' ), count( $names ) ) ) . '</p>';
		echo '<p class="description" style="margin:0 0 12px;word-break:break-all"><code>' . implode( '</code> <code>', array_map( 'esc_html', $shown ) ) . '</code>' . ( count( $names ) > 6 ? ' …' : '' ) . '</p>';
	} else {
		echo '<p style="margin:0 0 12px">' . esc_html( n4s_t( 'Das Modul wird gelöscht. Es wurden keine Einstellungen oder Daten des Moduls in der Datenbank gefunden.', 'The module will be deleted. No settings or data of the module were found in the database.' ) ) . '</p>';
	}
	n4s_apps_form_head( 'n4s_app_delete', false, 'display:block' );
	echo '<input type="hidden" name="key" value="' . esc_attr( $key ) . '"><div style="display:flex;gap:8px;justify-content:flex-end;flex-wrap:wrap">';
	echo '<button type="button" class="button" data-n4s-dlg-close>' . esc_html( n4s_t( 'Abbrechen', 'Cancel' ) ) . '</button>';
	echo '<button type="submit" class="button" name="n4s_data" value="0">' . esc_html( $names ? n4s_t( 'Nur Modul löschen (Daten behalten)', 'Delete module only (keep data)' ) : n4s_t( 'Modul löschen', 'Delete module' ) ) . '</button>';
	if ( $names ) {
		echo '<button type="submit" class="button button-primary" style="background:#b32d2e;border-color:#b32d2e" name="n4s_data" value="1">' . esc_html( n4s_t( 'Modul und alle Daten löschen', 'Delete module and all data' ) ) . '</button>';
	}
	echo '</div></form></dialog>';
}

/** App löschen. Nur möglich, wenn sie zuvor deaktiviert wurde. */
add_action(
	'admin_post_n4s_app_delete',
	function () {
		if ( ! n4s_apps_can_files() ) {
			n4s_apps_deny();
		}
		n4s_apps_verify( 'n4s_app_delete' );
		list( $key, $src, $file ) = n4s_apps_post_key();

		$list = (array) get_option( 'n4s_apps_disabled', array() );
		if ( ! n4s_apps_replaced( $key ) && ! in_array( $key, $list, true ) ) {
			n4s_apps_notice( 'error', n4s_t( 'Das Modul muss zuerst deaktiviert werden, bevor es gelöscht werden kann.', 'The module must be deactivated before it can be deleted.' ) );
			n4s_apps_back();
		}
		$path = ( 'bundled' === $src ? N4S_APPS_DIR . 'apps/' : N4S_APPS_USER_DIR ) . $file;
		if ( ! file_exists( $path ) ) {
			n4s_apps_notice( 'error', n4s_t( 'Modul-Datei nicht gefunden.', 'Module file not found.' ) );
			n4s_apps_back();
		}
		$data = array();
		if ( ! empty( $_POST['n4s_data'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- siehe n4s_apps_verify.
			$data = n4s_apps_data_options( n4s_apps_data_prefixes( n4s_apps_meta( (string) file_get_contents( $path ) ) ) );
		}
		unlink( $path );
		if ( file_exists( $path . '.bak' ) ) {
			unlink( $path . '.bak' );
		}
		if ( ! empty( $_POST['n4s_data'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- siehe n4s_apps_verify.
			foreach ( $data as $o ) {
				delete_option( $o );
			}
			n4s_apps_notice( 'success', n4s_t( 'Modul gelöscht: ', 'Module deleted: ' ) . $file . ' – ' . sprintf( n4s_t( '%d Einstellungen/Daten entfernt.', '%d settings/data entries removed.' ), count( $data ) ) );
			if ( 'user' === $src ) {
				update_option( 'n4s_apps_disabled', array_values( array_diff( $list, array( $key ) ) ) );
			}
			n4s_apps_back();
		}
		if ( 'user' === $src ) {
			update_option( 'n4s_apps_disabled', array_values( array_diff( $list, array( $key ) ) ) );
			n4s_apps_notice( 'success', n4s_t( 'Modul gelöscht: ', 'Module deleted: ' ) . $file );
		} else {
			n4s_apps_notice( 'success', n4s_t( 'Mitgeliefertes Modul gelöscht: ' . $file . '. Ein Plugin-Update bringt sie deaktiviert zurück.', 'Bundled module deleted: ' . $file . '. A plugin update restores it as deactivated.' ) );
		}
		n4s_apps_back();
	}
);

/** App aktivieren oder deaktivieren (auch mitgelieferte). */
add_action(
	'admin_post_n4s_app_toggle',
	function () {
		if ( ! n4s_apps_can_files() ) {
			n4s_apps_deny();
		}
		n4s_apps_verify( 'n4s_app_toggle' );
		list( $key, , $file ) = n4s_apps_post_key();
		$list = (array) get_option( 'n4s_apps_disabled', array() );
		if ( in_array( $key, $list, true ) ) {
			$list = array_diff( $list, array( $key ) );
			n4s_apps_notice( 'success', n4s_t( 'Modul aktiviert: ', 'Module activated: ' ) . $file );
		} else {
			$list[] = $key;
			n4s_apps_notice( 'success', n4s_t( 'Modul deaktiviert: ', 'Module deactivated: ' ) . $file );
		}
		update_option( 'n4s_apps_disabled', array_values( array_unique( $list ) ) );
		n4s_apps_back();
	}
);

/** Funktionen ein-/ausschalten (Tab Funktionen). */
add_action(
	'admin_post_n4s_features_save',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			n4s_apps_deny();
		}
		n4s_apps_verify( 'n4s_features_save' );
		$old_f = n4s_features();
		$all   = array_keys( n4s_apps_feature_rows() );
		$keys  = isset( $_POST['n4s_keys'] ) ? array_intersect( $all, array_map( 'sanitize_key', explode( ',', sanitize_text_field( wp_unslash( $_POST['n4s_keys'] ) ) ) ) ) : $all; // phpcs:ignore WordPress.Security.NonceVerification -- siehe n4s_apps_verify.
		$cur   = $old_f;
		foreach ( $keys as $k ) {
			$cur[ $k ] = empty( $_POST[ $k ] ) ? 0 : 1; // phpcs:ignore WordPress.Security.NonceVerification
		}
		// Theme-Funktionen von WP-Customize ohne eigene Einstellungen (Schlüssel mod_<modul>).
		if ( isset( $_POST['n4s_keys'] ) && function_exists( 'n4s_theme_opt' ) && function_exists( 'n4s_theme_simple_mods' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$posted = array_map( 'sanitize_key', explode( ',', sanitize_text_field( wp_unslash( $_POST['n4s_keys'] ) ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
			$raw    = get_option( 'n4s_theme', array() );
			$raw    = is_array( $raw ) ? $raw : array();
			$on     = n4s_theme_opt()['on'];
			foreach ( n4s_theme_simple_mods() as $m ) {
				if ( in_array( 'mod_' . $m, $posted, true ) ) {
					$on[ $m ] = empty( $_POST[ 'mod_' . $m ] ) ? 0 : 1; // phpcs:ignore WordPress.Security.NonceVerification
				}
			}
			$raw['on'] = $on;
			update_option( 'n4s_theme', $raw, false );
			n4s_theme_opt( true );
		}
		$cur['mcp'] = isset( $cur['mcp'] ) ? (int) $cur['mcp'] : 0;
		update_option( 'n4s_features', $cur );
		$names = array(
			'apps'         => n4s_t( 'Module', 'Modules' ),
			'security'     => n4s_t( 'Anmeldeschutz', 'Login protection' ),
			'dup'          => n4s_t( 'Seite duplizieren', 'Duplicate page' ),
			'mediareplace' => n4s_t( 'Mediendatei ersetzen', 'Replace media file' ),
			'login'        => n4s_t( 'Eigenes Login-Design', 'Custom login design' ),
			'admincolor'   => n4s_t( 'Dashboard-Farben', 'Dashboard colors' ),
			'theme'        => 'WP-Customize',
			'mcp'          => n4s_t( 'KI-Anbindung', 'AI connection' ),
			'barmenu'      => n4s_t( 'n4s Admin-Dropdown', 'n4s admin dropdown' ),
			'pageaccess'   => n4s_t( 'Seitenzugriff je Rolle', 'Page access by role' ),
			'snippets'     => 'Snippets',
			'maintenance'  => n4s_t( 'Wartungsmodus', 'Maintenance mode' ),
			'backup'       => 'Backup',
			'seo'          => 'SEO',
			'consent'      => n4s_t( 'Datenschutz', 'Privacy' ),
		);
		$new_f = n4s_features();
		foreach ( $names as $k => $label ) {
			if ( ! empty( $old_f[ $k ] ) !== ! empty( $new_f[ $k ] ) ) {
				n4s_apps_activity( ( ! empty( $new_f[ $k ] ) ? n4s_t( 'Funktion eingeschaltet: ', 'Feature switched on: ' ) : n4s_t( 'Funktion ausgeschaltet: ', 'Feature switched off: ' ) ) . $label );
			}
		}
		n4s_apps_notice( 'success', n4s_t( 'Funktionen gespeichert.', 'Features saved.' ), false );
		$back = isset( $_POST['n4s_back'] ) ? sanitize_key( wp_unslash( $_POST['n4s_back'] ) ) : 'n4s-features'; // phpcs:ignore WordPress.Security.NonceVerification
		n4s_apps_back( false, in_array( $back, array( 'n4s-features', 'n4s-theme' ), true ) ? $back : 'n4s-features' );
	}
);

/* ---------------------------------------------------------------- App-Katalog */

/** Zugangsschlüssel des Katalogs speichern. */
add_action(
	'admin_post_n4s_catalog_save',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			n4s_apps_deny();
		}
		n4s_apps_verify( 'n4s_catalog_save' );
		$old = get_option( 'n4s_apps_catalog', array() );
		$src = isset( $old['source'] ) ? (string) $old['source'] : ''; // Die Quelle ist nicht mehr einstellbar (Standard https://n4s.one, per Konstante änderbar).
		$key = isset( $old['key'] ) ? $old['key'] : '';
		if ( ! empty( $_POST['key_clear'] ) ) {
			$key = '';
		}
		$new = isset( $_POST['key'] ) ? preg_replace( '/[^A-Za-z0-9_.-]/', '', wp_unslash( $_POST['key'] ) ) : '';
		if ( '' !== $new ) {
			$key = $new;
		}
		update_option( 'n4s_apps_catalog', array( 'source' => $src, 'key' => $key ), false );
		delete_transient( 'n4s_apps_updates' );
		delete_transient( 'n4s_apps_cat_' . get_current_user_id() );
		n4s_apps_notice( 'success', n4s_t( 'Katalog-Zugang gespeichert.', 'Catalog access saved.' ) );
		n4s_apps_back( false, 'n4s-apps' );
	}
);

/** Updates für Apps mit Update-Quelle jetzt prüfen. */
add_action(
	'admin_post_n4s_catalog_check',
	function () {
		if ( ! n4s_apps_can_catalog() ) {
			n4s_apps_deny();
		}
		n4s_apps_verify( 'n4s_catalog_check' );
		$back = ( isset( $_POST['back'] ) && 'n4s' === $_POST['back'] ) ? 'n4s' : 'n4s-apps'; // phpcs:ignore WordPress.Security -- feste Auswahl, Nonce geprüft.
		if ( ! n4s_apps_update_sources() ) {
			n4s_apps_notice( 'error', n4s_t( 'Kein Modul hat eine Update-Quelle (Dateikopf „Update URI:“).', 'No module has an update source ("Update URI:" in the file header).' ) );
			n4s_apps_back( false, $back );
		}
		$r = n4s_apps_updates( true );
		if ( $r['errors'] ) {
			n4s_apps_notice( 'error', n4s_t( 'Update-Prüfung fehlgeschlagen: ', 'Update check failed: ' ) . implode( ' · ', $r['errors'] ) );
		} else {
			$n = count( n4s_apps_pending_updates( false, true ) );
			n4s_apps_notice( 'success', $n ? sprintf( n4s_t( '%d Modul-Update(s) verfügbar.', '%d module update(s) available.' ), $n ) : n4s_t( 'Alle Module mit Update-Quelle sind aktuell.', 'All modules with an update source are up to date.' ), false );
		}
		n4s_apps_back( false, $back );
	}
);

/** Katalog der Quelle laden (nur auf Klick). */
add_action(
	'admin_post_n4s_catalog_list',
	function () {
		if ( ! n4s_apps_can_catalog() ) {
			n4s_apps_deny();
		}
		n4s_apps_verify( 'n4s_catalog_list' );
		$l = n4s_apps_catalog_list();
		if ( is_wp_error( $l ) ) {
			n4s_apps_notice( 'error', n4s_t( 'Katalog konnte nicht geladen werden: ', 'Could not load the catalog: ' ) . $l->get_error_message() );
		} else {
			set_transient( 'n4s_apps_cat_' . get_current_user_id(), $l, 600 );
		}
		n4s_apps_back( false, 'n4s-apps' );
	}
);

/** Neue App aus dem geladenen Katalog installieren. */
add_action(
	'admin_post_n4s_catalog_install',
	function () {
		if ( ! n4s_apps_can_catalog() ) {
			n4s_apps_deny();
		}
		n4s_apps_verify( 'n4s_catalog_install' );
		$slug = isset( $_POST['slug'] ) ? sanitize_key( wp_unslash( $_POST['slug'] ) ) : '';
		$list = (array) get_transient( 'n4s_apps_cat_' . get_current_user_id() );
		$hit  = null;
		foreach ( $list as $e ) {
			if ( is_array( $e ) && isset( $e['slug'] ) && $e['slug'] === $slug ) {
				$hit = $e;
			}
		}
		if ( ! $hit ) {
			n4s_apps_notice( 'error', n4s_t( 'Die Katalog-Liste ist abgelaufen. Bitte „Katalog laden“ erneut ausführen.', 'The catalog list expired. Please run "Load catalog" again.' ) );
			n4s_apps_back( false, 'n4s-apps' );
		}
		$r = n4s_apps_catalog_apply( $hit, 'new' );
		n4s_apps_notice( is_wp_error( $r ) ? 'error' : 'success', is_wp_error( $r ) ? $r->get_error_message() : n4s_t( 'Modul installiert: ', 'Module installed: ' ) . $r['name'] . ' (' . $r['version'] . ')' );
		n4s_apps_back( false, 'n4s-apps' );
	}
);

/** Verfügbares Update einer App installieren. */
add_action(
	'admin_post_n4s_app_catalog_update',
	function () {
		if ( ! n4s_apps_can_catalog() ) {
			n4s_apps_deny();
		}
		n4s_apps_verify( 'n4s_app_catalog_update' );
		$back = ( isset( $_POST['back'] ) && 'n4s' === $_POST['back'] ) ? 'n4s' : ''; // phpcs:ignore WordPress.Security -- nur feste Auswahl, Nonce in n4s_apps_verify geprüft.
		$slug    = isset( $_POST['slug'] ) ? sanitize_key( wp_unslash( $_POST['slug'] ) ) : '';
		$pending = n4s_apps_pending_updates( false, true );
		if ( ! isset( $pending[ $slug ] ) ) {
			n4s_apps_notice( 'error', n4s_t( 'Kein Update bekannt. Bitte „Updates jetzt prüfen“ ausführen.', 'No update known. Please run "Check for updates".' ) );
			n4s_apps_back( false, $back );
		}
		$r = n4s_apps_catalog_apply( $pending[ $slug ], 'update' );
		n4s_apps_notice( is_wp_error( $r ) ? 'error' : 'success', is_wp_error( $r ) ? $r->get_error_message() : n4s_t( 'Modul aktualisiert: ', 'Module updated: ' ) . $r['name'] . ' (' . $r['version'] . ')' );
		n4s_apps_back( false, $back );
	}
);

/** Alle verfügbaren App-Updates installieren. */
add_action(
	'admin_post_n4s_app_catalog_update_all',
	function () {
		if ( ! n4s_apps_can_catalog() ) {
			n4s_apps_deny();
		}
		n4s_apps_verify( 'n4s_app_catalog_update_all' );
		$back = ( isset( $_POST['back'] ) && 'n4s' === $_POST['back'] ) ? 'n4s' : ''; // phpcs:ignore WordPress.Security -- nur feste Auswahl, Nonce in n4s_apps_verify geprüft.
		if ( ! n4s_apps_pending_updates( false, true ) ) {
			n4s_apps_notice( 'error', n4s_t( 'Kein Update bekannt. Bitte „Updates jetzt prüfen“ ausführen.', 'No update known. Please run "Check for updates".' ) );
			n4s_apps_back( false, $back );
		}
		$r    = n4s_apps_update_all();
		$done = array();
		foreach ( $r['ok'] as $slug => $v ) {
			$done[] = $slug . ' (' . $v . ')';
		}
		$bad = array();
		foreach ( $r['fail'] as $slug => $m ) {
			$bad[] = $slug . ': ' . $m;
		}
		if ( $bad ) {
			n4s_apps_notice( 'error', ( $done ? n4s_t( 'Aktualisiert: ', 'Updated: ' ) . implode( ', ', $done ) . ' · ' : '' ) . n4s_t( 'Fehlgeschlagen: ', 'Failed: ' ) . implode( ' · ', $bad ) );
		} else {
			n4s_apps_notice( 'success', sprintf( n4s_t( '%d Module aktualisiert: ', '%d modules updated: ' ), count( $done ) ) . implode( ', ', $done ) );
		}
		n4s_apps_back( false, $back );
	}
);

/** Automatische Updates einer App ein-/ausschalten. */
add_action(
	'admin_post_n4s_app_autoupdate',
	function () {
		if ( ! n4s_apps_can_files() ) {
			n4s_apps_deny();
		}
		n4s_apps_verify( 'n4s_app_autoupdate' );
		$slug = isset( $_POST['slug'] ) ? sanitize_key( wp_unslash( $_POST['slug'] ) ) : '';
		if ( ! isset( n4s_apps_update_sources()[ $slug ] ) ) {
			n4s_apps_back();
		}
		$list = (array) get_option( 'n4s_apps_autoupdate', array() );
		if ( in_array( $slug, $list, true ) ) {
			$list = array_diff( $list, array( $slug ) );
			n4s_apps_notice( 'success', n4s_t( 'Automatische Updates ausgeschaltet: ', 'Automatic updates switched off: ' ) . $slug );
		} else {
			$list[] = $slug;
			n4s_apps_notice( 'success', n4s_t( 'Automatische Updates eingeschaltet: ', 'Automatic updates switched on: ' ) . $slug );
		}
		update_option( 'n4s_apps_autoupdate', array_values( array_unique( $list ) ), false );
		n4s_apps_back();
	}
);

/** Update-Quelle GitHub: sofort prüfen (Cache leeren, WordPress-Update-Prüfung anstoßen). */
add_action(
	'admin_post_n4s_gh_check',
	function () {
		if ( ! current_user_can( 'update_plugins' ) ) {
			n4s_apps_deny();
		}
		n4s_apps_verify( 'n4s_gh_check' );
		$r = n4s_apps_gh_release( true );
		delete_site_transient( 'update_plugins' );
		wp_update_plugins();
		if ( ! empty( $r['error'] ) ) {
			n4s_apps_notice( 'error', n4s_t( 'Update-Prüfung fehlgeschlagen: ', 'Update check failed: ' ) . $r['error'] );
		} elseif ( version_compare( $r['version'], N4S_APPS_VERSION, '>' ) ) {
			n4s_apps_notice( 'success', n4s_t( 'Neue Version ' . $r['version'] . ' verfügbar. Aktualisieren unter Plugins oder Dashboard → Aktualisierungen.', 'New version ' . $r['version'] . ' available. Update under Plugins or Dashboard → Updates.' ), false );
		} else {
			n4s_apps_notice( 'success', n4s_t( 'n4s All in One ist aktuell (' . N4S_APPS_VERSION . ').', 'n4s All in One is up to date (' . N4S_APPS_VERSION . ').' ), false );
		}
		n4s_apps_back( false, 'n4s' );
	}
);

/* ----------------------------------------------------------------- Seite */

function n4s_apps_form_head( $action, $multipart = false, $style = 'display:inline', $attrs = '' ) {
	if ( false !== strpos( $attrs, 'data-n4s-warn' ) ) {
		n4s_apps_unsaved_script();
	}
	echo '<form method="post"' . ( $multipart ? ' enctype="multipart/form-data"' : '' ) . ( $attrs ? ' ' . $attrs : '' ) . ' action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="' . esc_attr( $style ) . '">';
	echo '<input type="hidden" name="action" value="' . esc_attr( $action ) . '">';
	echo '<input type="hidden" name="_wpnonce" value="' . esc_attr( wp_create_nonce( $action ) ) . '">';
}

function n4s_apps_post_form( $action, $fields, $label, $class = 'button', $confirm = '', $disabled = false, $title = '' ) {
	n4s_apps_form_head( $action );
	foreach ( $fields as $k => $v ) {
		echo '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '">';
	}
	echo '<button type="submit" class="' . esc_attr( $class ) . '"'
		. ( $disabled ? ' disabled aria-disabled="true"' : '' )
		. ( $title ? ' title="' . esc_attr( $title ) . '"' : '' )
		. ( $confirm && ! $disabled ? ' onclick="return confirm(\'' . esc_js( $confirm ) . '\')"' : '' )
		. '>' . esc_html( $label ) . '</button></form>';
}

/** Upload-Formular. Der Button erscheint erst, wenn eine Datei ausgewählt wurde. */
function n4s_apps_upload_form( $action, $fields, $input, $accept, $label ) {
	n4s_apps_form_head( $action, true, 'display:inline-flex;gap:6px;align-items:center;flex-wrap:wrap' );
	foreach ( $fields as $k => $v ) {
		echo '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '">';
	}
	echo '<input type="file" name="' . esc_attr( $input ) . '" accept="' . esc_attr( $accept ) . '" required onchange="var b=this.form.querySelector(\'.n4s-rev\');if(b){b.style.display=this.files.length?\'inline-block\':\'none\';}">';
	echo '<button type="submit" class="button n4s-rev" style="display:none">' . esc_html( $label ) . '</button></form>';
}

/** Bestätigungsseite für ein Update: Vergleich installiert ↔ Update. */
function n4s_apps_render_review( $p ) {
	$c   = $p['cmp'];
	$old = $c['old'];
	$new = $c['new'];
	$dash = function ( $v ) { return '' === $v ? '–' : $v; };

	echo '<div class="notice notice-' . ( $c['warnings'] ? 'warning' : 'info' ) . '" style="padding:12px 16px"><h2 style="margin-top:0">' . esc_html( n4s_t( 'Update prüfen und bestätigen', 'Review and confirm update' ) ) . '</h2>';
	echo '<table class="widefat striped" style="max-width:640px"><thead><tr><th></th><th>' . esc_html( n4s_t( 'Installiert', 'Installed' ) ) . '</th><th>' . esc_html( n4s_t( 'Update', 'Update' ) ) . '</th></tr></thead><tbody>';
	$rows = array(
		array( n4s_t( 'Datei', 'File' ), $p['name'], $p['upload'] ),
		array( n4s_t( 'Modulname (Slug)', 'Module slug' ), implode( ', ', $old['slugs'] ), implode( ', ', $new['slugs'] ) ),
		array( n4s_t( 'Anzeigename', 'Display name' ), $dash( $old['name'] ), $dash( $new['name'] ) ),
		array( n4s_t( 'Version', 'Version' ), $dash( $old['version'] ), $dash( $new['version'] ) ),
	);
	foreach ( $rows as $r ) {
		echo '<tr><td><strong>' . esc_html( $r[0] ) . '</strong></td><td><code>' . esc_html( $r[1] ) . '</code></td><td><code>' . esc_html( $r[2] ) . '</code></td></tr>';
	}
	echo '</tbody></table>';

	if ( $c['warnings'] ) {
		echo '<ul style="list-style:disc;margin-left:20px;color:#b32d2e">';
		foreach ( $c['warnings'] as $w ) {
			echo '<li>' . esc_html( $w ) . '</li>';
		}
		echo '</ul>';
	}
	foreach ( $c['notes'] as $n ) {
		echo '<p class="description" style="font-size:13px">' . esc_html( $n ) . '</p>';
	}
	if ( ! $c['warnings'] && ! $c['notes'] ) {
		echo '<p>' . esc_html( n4s_t( 'Name stimmt überein, die Version ist neuer.', 'Name matches, the version is newer.' ) ) . '</p>';
	}
	echo '<p>' . esc_html( n4s_t( 'Die installierte Datei wird ersetzt, die bisherige Version bleibt als .bak erhalten.', 'The installed file will be replaced; the previous version is kept as .bak.' ) ) . '</p>';

	n4s_apps_form_head( 'n4s_app_confirm' );
	echo '<input type="hidden" name="token" value="' . esc_attr( $p['token'] ) . '">';
	if ( $c['warnings'] ) {
		echo '<label><input type="checkbox" name="ack" value="1" required> ' . esc_html( n4s_t( 'Ich habe die Warnungen gelesen und möchte trotzdem aktualisieren.', 'I have read the warnings and want to update anyway.' ) ) . '</label> ';
	}
	echo '<button type="submit" class="button button-primary">' . esc_html( n4s_t( 'Update durchführen', 'Apply update' ) ) . '</button></form> ';
	n4s_apps_post_form( 'n4s_app_cancel', array(), n4s_t( 'Abbrechen', 'Cancel' ) );
	echo '</div>';
}

/**
 * Version der App, die einen Tab liefert (Dateikopf „Version:“ der Datei, in der die Anzeigefunktion steht).
 * Gilt für alle Apps mit Tab (Katalog, mitgelieferte und eigene), die Tabs des Plugins selbst zeigen nichts (Version steht oben).
 */
function n4s_apps_tab_version( $render ) {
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
	if ( ! is_string( $file ) || '' === $file ) {
		return '';
	}
	$file = wp_normalize_path( $file );
	if ( 0 === strpos( $file, wp_normalize_path( N4S_APPS_DIR . 'includes/' ) ) || wp_normalize_path( N4S_APPS_FILE ) === $file ) {
		return '';
	}
	$h = get_file_data( $file, array( 'v' => 'Version' ) );
	return isset( $h['v'] ) ? trim( (string) $h['v'] ) : '';
}

/** Rahmen aller Tabs: Kopfzeile (Logo, Version), Navigation links, Inhalt rechts. */
function n4s_apps_shell( $tab ) {
	if ( ! n4s_apps_can_view() ) {
		return;
	}
	$admin = current_user_can( 'manage_options' );
	$extra = $admin ? n4s_apps_extra_tabs() : array(); // Erweiterungs-Tabs (z. B. Admin) nur für Administratoren
	$group = ( isset( $extra[ $tab ] ) && 'apps' === $extra[ $tab ]['group'] ) ? 'apps' : 'plugin';
	$tabs  = n4s_apps_tabs_list( $admin, false, $group );

	echo '<div class="wrap n4s-ui"><h1 class="screen-reader-text">n4s</h1>';
	echo '<style>' . n4s_apps_ui_css() . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput -- feste Stilvorlage.
	echo '<div class="n4s-top"><span class="n4s-logo">' . n4s_apps_logo( false, ' height="26"' ) . '</span><span class="n4s-for">' . esc_html( n4s_apps_menu_label() ) . '</span><span class="n4s-ver">' . n4s_apps_byline( N4S_APPS_VERSION ) . '</span></div>'; // phpcs:ignore WordPress.Security.EscapeOutput

	$nkey = 'n4s_apps_notice_' . get_current_user_id();
	$note = get_transient( $nkey );
	if ( $note ) {
		delete_transient( $nkey );
		echo '<div class="notice notice-' . ( 'success' === $note[0] ? 'success' : 'error' ) . ' is-dismissible"><p>' . esc_html( $note[1] ) . '</p></div>';
	}

	echo '<div class="n4s-layout"><nav class="n4s-side">';
	foreach ( $tabs as $k => $t ) {
		echo '<a class="' . ( $k === $tab ? 'act' : '' ) . '" href="' . esc_url( admin_url( 'admin.php?page=' . $t[0] ) ) . '">' . esc_html( $t[1] ) . ( 'overview' === $k ? n4s_apps_badge_html( 'plugin' ) : ( 'apps' === $k ? n4s_apps_badge_html( 'apps' ) : '' ) ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput -- Hinweis-HTML aus festen Teilen.
	}
	echo '</nav><main class="n4s-main n4s-t-' . esc_attr( $tab ) . '">';

	if ( ! isset( $tabs[ $tab ] ) ) {
		$tab = 'overview';
	}
	if ( ! $admin && ! in_array( $tab, array( 'apps', 'overview' ), true ) ) {
		echo '<div class="notice notice-info inline"><p>' . esc_html( n4s_t( 'Du kannst hier alles einsehen. Ändern können nur Administratoren; die Modulverwaltung im Tab Module steht auch Redakteuren offen.', 'You can view everything here. Only administrators can change it; the module management in the Modules tab is also open to editors.' ) ) . '</p></div>';
	}
	if ( 'overview' !== $tab ) { // Titel und Untertitel einheitlich; die erste Überschrift des Tab-Inhalts entfällt dann
		$leads = array(
			'features' => n4s_t( 'Bereiche von n4s All in One einzeln ein- und ausschalten', 'Switch the areas of n4s All in One on and off' ),
			'apps'     => n4s_t( 'Mitgelieferte und eigene Module', 'Bundled and custom modules' ),
			'security' => n4s_t( 'Anmeldeschutz und Härtung', 'Login protection and hardening' ),
			'snippets' => n4s_t( 'Shortcodes für Anmeldung, Links und Buttons', 'Shortcodes for login, links and buttons' ),
			'maintenance' => n4s_t( 'Wartungsmodus mit Wartungsseiten, Zeitplan und Freigabelinks', 'Maintenance mode with maintenance pages, schedule and access links' ),
			'seo'      => n4s_t( 'Titel, Beschreibung, Vorschaubild, noindex, Vorschau beim Teilen, strukturierte Daten und Weiterleitungen', 'Title, description, preview image, noindex, sharing preview, structured data and redirects' ),
			'consent'  => n4s_t( 'Cookie-Banner, Scanner für Dienste, Blocker, Protokoll und Entwürfe für Rechtstexte', 'Cookie banner, service scanner, blocker, log and drafts for legal texts' ),
			'backup'   => n4s_t( 'Sichern und Wiederherstellen von Datenbank und Dateien', 'Back up and restore database and files' ),
			'theme'    => n4s_t( 'Weitere Funktionen, Menüs, Farbschemata und Seitengestaltung', 'More features, menus, color schemes and page design' ),
			'ki'       => n4s_t( 'Anbindung an Royal MCP für KI-Assistenten', 'Connection to Royal MCP for AI assistants' ),
			'admin'    => n4s_t( 'Katalog-Verwaltung', 'Catalog administration' ),
		);
		$appver = isset( $extra[ $tab ] ) ? n4s_apps_tab_version( $extra[ $tab ]['render'] ) : '';
		echo '<h2 class="n4s-title">' . esc_html( $tabs[ $tab ][1] ) . ( '' !== $appver ? ' <small class="n4s-appver">' . esc_html( 'Version ' . $appver ) . '</small>' : '' ) . '</h2>';
		if ( isset( $leads[ $tab ] ) ) {
			echo '<p class="n4s-lead">' . esc_html( $leads[ $tab ] ) . '</p>';
		}
		ob_start();
	}
	if ( 'apps' === $tab ) {
		n4s_apps_tab_apps();
	} elseif ( 'overview' === $tab ) {
		n4s_apps_tab_overview();
	} else {
		// Für Redakteure schreibgeschützt (deaktivierte Felder); die Aktionen prüfen das Recht zusätzlich auf dem Server.
		echo $admin ? '' : '<fieldset disabled style="border:0;margin:0;padding:0;min-width:0">'; // phpcs:ignore WordPress.Security.EscapeOutput
		if ( 'security' === $tab && function_exists( 'n4s_sec_render' ) ) {
			n4s_sec_render();
		} elseif ( 'snippets' === $tab ) {
			n4s_snippets_tab();
		} elseif ( 'theme' === $tab ) {
			n4s_apps_tab_customize();
		} elseif ( isset( $extra[ $tab ] ) ) {
			call_user_func( $extra[ $tab ]['render'] );
		} else {
			n4s_apps_tab_features();
		}
		echo $admin ? '' : '</fieldset>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
	if ( 'overview' !== $tab ) {
		$body = (string) ob_get_clean();
		echo preg_replace( '#^\s*<h2[^>]*>.*?</h2>#s', '', $body, 1 ); // phpcs:ignore WordPress.Security.EscapeOutput -- Inhalt wurde beim Erzeugen escaped.
	}

	echo '</main></div></div>';
}

/**
 * Schalter speichern sofort (Tab Funktionen und Tab Customize): Antwort auf die Änderung eines Schalters.
 * kind = feature (Funktion) oder module (Theme-Funktion von WP-Customize), key, on = 0 oder 1. Antwort als JSON.
 */
add_action(
	'wp_ajax_n4s_toggle',
	function () {
		if ( ! current_user_can( 'manage_options' ) || ! wp_verify_nonce( isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '', 'n4s_toggle' ) ) {
			wp_send_json_error( array( 'message' => n4s_t( 'Keine Berechtigung.', 'Permission denied.' ) ), 403 );
		}
		$kind = isset( $_POST['kind'] ) ? sanitize_key( wp_unslash( $_POST['kind'] ) ) : '';
		$key  = isset( $_POST['key'] ) ? sanitize_key( wp_unslash( $_POST['key'] ) ) : '';
		$on   = empty( $_POST['on'] ) ? 0 : 1;
		if ( 'feature' === $kind ) {
			$rows = n4s_apps_feature_rows();
			if ( ! isset( $rows[ $key ] ) ) {
				wp_send_json_error( array( 'message' => 'unknown feature' ), 400 );
			}
			$cur         = n4s_features();
			$was         = ! empty( $cur[ $key ] );
			$cur[ $key ] = $on;
			update_option( 'n4s_features', $cur );
			if ( $was !== (bool) $on ) {
				n4s_apps_activity( ( $on ? n4s_t( 'Funktion eingeschaltet: ', 'Feature switched on: ' ) : n4s_t( 'Funktion ausgeschaltet: ', 'Feature switched off: ' ) ) . $rows[ $key ][0] );
			}
			wp_send_json_success();
		}
		if ( 'module' === $kind && function_exists( 'n4s_theme_defaults' ) && function_exists( 'n4s_theme_opt' ) && function_exists( 'n4s_theme_mods' ) ) {
			$defs = n4s_theme_defaults()['on'];
			if ( ! isset( $defs[ $key ] ) ) {
				wp_send_json_error( array( 'message' => 'unknown module' ), 400 );
			}
			$raw       = get_option( 'n4s_theme', array() );
			$raw       = is_array( $raw ) ? $raw : array();
			$onm       = n4s_theme_opt()['on'];
			$was       = ! empty( $onm[ $key ] );
			$onm[ $key ] = $on;
			$raw['on'] = $onm;
			update_option( 'n4s_theme', $raw, false );
			n4s_theme_opt( true );
			if ( $was !== (bool) $on ) {
				$mods = n4s_theme_mods();
				n4s_apps_activity( ( $on ? n4s_t( 'Theme-Funktion eingeschaltet: ', 'Theme feature switched on: ' ) : n4s_t( 'Theme-Funktion ausgeschaltet: ', 'Theme feature switched off: ' ) ) . ( isset( $mods[ $key ] ) ? $mods[ $key ][0] : $key ) );
			}
			wp_send_json_success();
		}
		if ( 'snippet' === $kind && function_exists( 'n4s_snippets_defs' ) ) {
			$defs = n4s_snippets_defs();
			if ( ! isset( $defs[ $key ] ) ) {
				wp_send_json_error( array( 'message' => 'unknown snippet' ), 400 );
			}
			$cur = get_option( 'n4s_snippets', array() );
			$cur = is_array( $cur ) ? $cur : array();
			$new = array();
			foreach ( array_keys( $defs ) as $k ) {
				$new[ $k ] = isset( $cur[ $k ] ) ? ( empty( $cur[ $k ] ) ? 0 : 1 ) : ( function_exists( 'n4s_snippet_on' ) && n4s_snippet_on( $k ) ? 1 : 0 );
			}
			$new[ $key ] = $on;
			update_option( 'n4s_snippets', $new, false );
			wp_send_json_success();
		}
		if ( 'mcp' === $kind && function_exists( 'n4s_mcp_groups' ) && function_exists( 'n4s_mcp_opt' ) ) {
			$o      = n4s_mcp_opt();
			$groups = array();
			foreach ( array_keys( n4s_mcp_groups() ) as $g ) {
				$groups[ $g ] = empty( $o['groups'][ $g ] ) ? 0 : 1;
			}
			$main = empty( $o['on'] ) ? 0 : 1;
			$cf7m = empty( $o['cf7_mail'] ) ? 0 : 1;
			if ( 'on' === $key ) {
				$main = $on;
			} elseif ( 'cf7_mail' === $key ) {
				$cf7m = $on;
			} elseif ( isset( $groups[ $key ] ) ) {
				$groups[ $key ] = $on;
			} else {
				wp_send_json_error( array( 'message' => 'unknown switch' ), 400 );
			}
			update_option( 'n4s_mcp', array( 'on' => $main, 'cf7_mail' => $cf7m, 'groups' => $groups ), false );
			wp_send_json_success();
		}
		wp_send_json_error( array( 'message' => 'bad request' ), 400 );
	}
);

/** Skript für die Schalter, die sofort speichern (einmal je Seite). Umschließende Elemente tragen die Klasse n4s-auto. */
function n4s_apps_autosave_script() {
	static $done = false;
	if ( $done ) {
		return;
	}
	$done = true;
	$t    = array(
		'saved' => n4s_t( 'Gespeichert', 'Saved' ),
		'fail'  => n4s_t( 'Speichern fehlgeschlagen. Bitte die Seite neu laden.', 'Saving failed. Please reload the page.' ),
		'hint'  => n4s_t( 'Gespeichert. Die zugehörigen Einstellungen erscheinen nach dem Speichern oder Neuladen der Seite.', 'Saved. The related settings appear after saving or reloading the page.' ),
	);
	echo '<style>.n4s-js .n4s-auto .n4s-save{display:none}.n4s-toast{position:fixed;right:20px;bottom:20px;z-index:100000;background:#1a7f37;color:#fff;padding:12px 18px;border-radius:8px;font-size:14px;font-weight:600;box-shadow:0 4px 14px rgba(0,0,0,.25);max-width:420px}.n4s-toast.err{background:#b32d2e}</style>';
	echo '<script>(function(){document.documentElement.classList.add("n4s-js");var T=' . wp_json_encode( $t ) . ',N=' . wp_json_encode( wp_create_nonce( 'n4s_toggle' ) ) . ',U=' . wp_json_encode( admin_url( 'admin-ajax.php' ) ) . ',el=null,tm=0,dirty=new WeakSet();'
		. 'function show(m,err,ms){if(el)el.remove();el=document.createElement("div");document.body.appendChild(el);el.className="n4s-toast"+(err?" err":"");el.setAttribute("role",err?"alert":"status");el.textContent=m;clearTimeout(tm);tm=setTimeout(function(){if(el){el.remove();el=null}},ms)}'
		. 'function toast(m,err,keep){var ms=err?9000:5000;if(keep){try{sessionStorage.setItem("n4sToast",JSON.stringify({m:m,err:!!err,until:Date.now()+ms}))}catch(x){}}else{show(m,err,ms)}}'
		. 'try{var q=JSON.parse(sessionStorage.getItem("n4sToast")||"null");sessionStorage.removeItem("n4sToast");if(q&&q.until>Date.now())show(q.m,q.err,q.until-Date.now())}catch(x){}'
		. 'document.addEventListener("input",function(e){var f=e.target.closest&&e.target.closest("form");if(f&&!e.target.closest(".n4s-auto"))dirty.add(f)});'
		. 'document.addEventListener("change",function(e){var i=e.target;if(!i.matches||!i.matches(".n4s-auto input[type=checkbox][name]"))return;var box=i.closest(".n4s-auto"),dk=box.getAttribute("data-kind");if(dk==="snippet"&&i.name.indexOf("snip[")!==0)return;if(dk==="mcp"&&i.name!=="on"&&i.name!=="cf7_mail"&&i.name.indexOf("groups[")!==0)return;var dk2=dk,kind="feature",key=i.name,m=/^on\[(.+)\]$/.exec(i.name),g=/^(?:groups|snip)\[(.+)\]$/.exec(i.name);'
		. 'if(dk==="snippet"||dk==="mcp"){kind=dk;if(g)key=g[1]}else if(m){kind="module";key=m[1]}else if(i.name.indexOf("mod_")===0){kind="module";key=i.name.slice(4)}'
		. 'var f=i.closest("form"),keep=f&&dirty.has(f)&&kind==="module",fd=new FormData();fd.append("action","n4s_toggle");fd.append("nonce",N);fd.append("kind",kind);fd.append("key",key);fd.append("on",i.checked?1:0);i.disabled=true;'
		. 'fetch(U,{method:"POST",credentials:"same-origin",body:fd}).then(function(r){return r.json()}).then(function(j){if(!j||!j.success)throw 0;i.disabled=false;if(keep){toast(T.hint)}else{toast(T.saved,false,true);setTimeout(function(){location.reload()},250)}})'
		. '.catch(function(){i.checked=!i.checked;i.disabled=false;toast(T.fail,true)})})})();</script>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Skript aus festen Texten, Werte per wp_json_encode.
}

/** Warnung bei ungespeicherten Änderungen und beim Verlassen der Seite. Formulare tragen das Attribut data-n4s-warn. */
function n4s_apps_unsaved_script() {
	static $done = false;
	if ( $done ) {
		return;
	}
	$done = true;
	$msg  = n4s_t( 'Es gibt nicht gespeicherte Änderungen. Seite wirklich verlassen?', 'There are unsaved changes. Really leave this page?' );
	$hint = n4s_t( 'Nicht gespeicherte Änderungen – bitte unten „Speichern“ wählen.', 'Unsaved changes – please click "Save" below.' );
	echo '<style>.n4s-unsaved{display:none;position:sticky;top:40px;z-index:99990;margin:8px 0;padding:8px 12px;background:#fcf3cf;border:1px solid #dba617;border-left-width:4px;border-radius:3px;max-width:900px}.n4s-unsaved.on{display:block}</style>';
	// Nur Felder mit Namen zählen (andere werden nicht gespeichert). Je Formular gemerkt: Wer ein anderes Formular der Seite abschickt, wird ebenfalls gewarnt.
	echo '<script>(function(){var M=' . wp_json_encode( $msg ) . ',H=' . wp_json_encode( $hint ) . ',d=new Set(),b=null,u=false;'
		. 'function mark(e){var t=e.target,f=t&&t.form;if(!f||!t.name||!f.matches("form[data-n4s-warn]")||t.matches(".n4s-auto input[type=checkbox]"))return;d.add(f);if(f.closest("dialog"))return;if(!b){b=document.createElement("div");b.className="n4s-unsaved on";b.setAttribute("role","status");b.textContent=H;f.parentNode.insertBefore(b,f)}b.classList.add("on")}'
		. '["pointerdown","keydown"].forEach(function(k){document.addEventListener(k,function(){u=true},true)});'
		. 'document.addEventListener("input",mark);document.addEventListener("change",mark);if(window.jQuery)jQuery(document).on("change irischange",function(e){if(u)mark(e)});' // Farbwähler von WordPress melden sich nur über jQuery
		. 'document.addEventListener("submit",function(e){if(!e.defaultPrevented)d.delete(e.target)});'
		. 'window.addEventListener("beforeunload",function(e){if(!d.size)return;e.preventDefault();e.returnValue=M;return M})})();</script>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Skript aus festen Texten, Werte per wp_json_encode.
}

/** Alle Funktionen: Schlüssel => [ Titel, Beschreibung ]. */
function n4s_apps_feature_rows() {
	return array(
		'maintenance' => array(
			n4s_t( 'Wartungsmodus', 'Maintenance mode' ),
			n4s_t( 'Neuer Tab „Wartung“: Schalter in der Admin-Leiste, eigene Wartungsseiten (Wartung, Update läuft, Bald verfügbar) im Seitenbaukasten, Zeitplan ab/bis mit Höchstdauer, Vorankündigung und Countdown, Ausnahmen (Rollen, IP, URL, Modul-Schnittstellen), Freigabelinks für Kunden sowie Mail und Eintrag in den Aktivitäten bei Start, Ende und Auto-Ende. Ausgeschaltet: keine Wirkung; Einstellungen bleiben gespeichert.', 'New tab "Maintenance": switch in the admin bar, own maintenance pages (maintenance, update in progress, coming soon) in the page builder, schedule from/until with maximum duration, advance notice and countdown, exceptions (roles, IP, URL, module interfaces), access links for customers, plus e-mail and activity entry on start, end and automatic end. Switched off: no effect; settings stay saved.' ),
		),
		'snippets' => array(
			'Snippets',
			n4s_t( 'Tab „Snippets“ mit Shortcodes für Anmeldung, Link, Button und Menü, einzeln aktivierbar. Ausgeschaltet: Tab und Menüeintrag verschwinden und die Shortcodes bleiben leer.', 'Tab "Snippets" with shortcodes for login, link, button and menu, each can be activated individually. Switched off: the tab and menu entry disappear and the shortcodes stay empty.' ),
		),
		'backup'   => array(
			'Backup',
			n4s_t( 'Neuer Tab „Backup“: Datenbank und Dateien (Plugins, Themes, Uploads, weitere Dateien) sichern, auch zeitgesteuert (alle 2 Stunden bis monatlich, Dateien und Datenbank getrennt), Aufbewahrung nach Anzahl und Alter, Speicherziele (FTP/FTPS, WebDAV, S3-kompatibel, E-Mail), Verschlüsselung der Datenbank, Sicherung vor Updates, Bericht per E-Mail sowie Wiederherstellung einzelner Teile mit Anpassung der Adressen (Umzug), Import, Download und Prüfsummen. Ausgeschaltet: Tab und Zeitpläne ruhen; vorhandene Sicherungen bleiben im Ordner.', 'New tab "Backup": back up the database and files (plugins, themes, uploads, other files), also on a schedule (every 2 hours to monthly, files and database separately), retention by count and age, storage targets (FTP/FTPS, WebDAV, S3-compatible, e-mail), database encryption, backup before updates, e-mail report, and restore of single parts with address adjustment (migration), import, download and checksums. Switched off: the tab and schedules rest; existing backups stay in the folder.' ),
		),
		'apps'     => array(
			n4s_t( 'Module', 'Modules' ),
			n4s_t( 'Eigene PHP-Module verwalten und per Shortcode [n4s_app] einbinden. Ausgeschaltet: Tab und Menü verschwinden, kein Modul wird geladen und die Shortcodes bleiben leer.', 'Manage custom PHP modules and embed them with the [n4s_app] shortcode. Switched off: tab and menu disappear, no module is loaded and the shortcodes stay empty.' ),
		),
		'security' => array(
			n4s_t( 'Sicherheit', 'Security' ),
			n4s_t( 'Anmeldeschutz (Sperren nach Fehlversuchen, Protokoll, Mail-Zusammenfassung) und Härtung. Ausgeschaltet: Tab und Menü verschwinden und der Schutz ist inaktiv; Einstellungen und Protokoll bleiben gespeichert.', 'Login protection (lockouts after failed attempts, log, email summary) and hardening. Switched off: tab and menu disappear and the protection is inactive; settings and log stay saved.' ),
		),
		'dup'          => array(
			n4s_t( 'Seite duplizieren', 'Duplicate page' ),
			n4s_t( 'Zeilenaktion „Duplizieren“ in der Seitenliste: legt eine Kopie als Entwurf an (Inhalt, Vorlage, Elternseite, Taxonomien und alle Metafelder, auch von Elementor oder Divi).', 'Row action "Duplicate" in the pages list: creates a copy as a draft (content, template, parent, taxonomies and all custom fields, including Elementor or Divi).' ),
		),
		'mediareplace' => array(
			n4s_t( 'Mediendatei ersetzen', 'Replace media file' ),
			n4s_t( 'Aktion „Datei ersetzen“ in der Mediathek: Datei tauschen und dabei Name und Adresse behalten, oder mit neuem Dateinamen ersetzen (Verweise in Seiteninhalten werden angepasst).', 'Action "Replace file" in the media library: swap the file and keep name and address, or replace it with a new filename (references in page content are updated).' ),
		),
		'pageaccess'   => array(
			n4s_t( 'Seitenzugriff je Rolle', 'Page access by role' ),
			n4s_t( 'Feld „n4s – Zugriff“ im Seiteneditor und Spalte in der Seitenliste: eine Seite auf bestimmte Rollen beschränken. Andere Benutzer und Besucher können sie nicht aufrufen (Besucher gehen zur Anmeldung, Angemeldete sehen 404), sie fehlt in Menüs, Listen und Suche und lässt sich nicht bearbeiten. Administratoren haben immer Zugriff. Ausgeschaltet: alle Beschränkungen sind aufgehoben (die Angaben bleiben gespeichert).', 'Field "n4s – Access" in the page editor and a column in the page list: restrict a page to certain roles. Other users and visitors cannot open it (visitors are sent to the login, logged-in users see 404), it is missing from menus, lists and search and cannot be edited. Administrators always have access. Switched off: all restrictions are lifted (the settings stay saved).' ),
		),
		'seo'          => array(
			'SEO',
			n4s_t( 'Eigener Tab „SEO“ und Feld „n4s – SEO“ im Seiteneditor: je Seite Titel und Beschreibung für Google, Vorschaubild, noindex (Seite nicht in Suchmaschinen und nicht in der Sitemap) und nofollow. Für die ganze Website: Vorschau beim Teilen (Open Graph, X), Standardbild aus der Mediathek, strukturierte Daten und Weiterleitungen. Ist Yoast SEO oder Rank Math aktiv, fügt n4s nichts doppelt ein und liest und setzt noindex im Feld des SEO-Plugins. Ausgeschaltet: keine Wirkung; die Angaben bleiben gespeichert.', 'Own tab "SEO" and field "n4s – SEO" in the page editor: per page title and description for Google, preview image, noindex (page not in search engines and not in the sitemap) and nofollow. For the whole site: preview when sharing (Open Graph, X), default image from the media library, structured data and redirects. If Yoast SEO or Rank Math is active, n4s adds nothing twice and reads and sets noindex in the SEO plugin field. Switched off: no effect; the settings stay saved.' ),
		),
		'consent'      => array(
			n4s_t( 'Datenschutz', 'Privacy' ),
			n4s_t( 'Eigener Tab „Datenschutz“: Cookie-Banner (Ablehnen ist so einfach wie Zustimmen), dessen Text und Kategorien aus den Diensten Ihrer Website entstehen, Scanner für alle Seiten, Blocker für Skripte und eingebettete Inhalte bekannter Dienste (YouTube, Google Maps, Analytics, Meta Pixel und weitere, eigene Einträge möglich), Protokoll der Einwilligungen mit Export und Google Consent Mode v2. Ist ein anderes Consent-Plugin aktiv, zeigt n4s kein Cookie-Banner. Hilfsmittel, keine Rechtsberatung. Ausgeschaltet: Cookie-Banner und Blocker verschwinden; die Einstellungen bleiben gespeichert.', 'Own tab "Privacy": cookie banner (declining is as easy as accepting) whose text and categories are created from the services on your website, scanner for all pages, blocker for scripts and embedded content of known services (YouTube, Google Maps, Analytics, Meta Pixel and more, own entries possible), consent log with export and Google Consent Mode v2. If another consent plugin is active, n4s shows no banner. A tool, not legal advice. Switched off: banner and blocker disappear; the settings stay saved.' ),
		),
		'barmenu'      => array(
			n4s_t( 'n4s Admin-Dropdown', 'n4s admin dropdown' ),
			n4s_t( 'Eintrag „n4s All in One“ mit Untermenü (Übersicht, Funktionen, Module, Sicherheit, Snippets, Customize) im Dropdown des Seitennamens in der Admin-Leiste oben, im Admin-Bereich und auf der Website. Ausgeschaltet: der Eintrag verschwindet; das „Dashboard Dropdown Menü“ der WP-Customize bleibt davon unberührt.', 'Entry "n4s All in One" with sub-menu (overview, features, modules, security, snippets, theme) in the site name dropdown of the admin bar at the top, in the admin area and on the website. Switched off: the entry disappears; the "Dashboard dropdown menu" of WP-Customize is not affected.' ),
		),
		'theme'        => array(
			'WP-Customize',
			n4s_t( 'Tab „Customize“: Menü je Anmeldestatus und Rolle, Headermenü und Footermenü, Dashboard Dropdown Menü, Zusatzmenü-Widget und Shortcode sowie bis zu drei Farbschemen; dazu Sichtbarkeit je Menüpunkt, Anmelden/Abmelden als Menüpunkt, Neuer Tab je Menüpunkt und Seitengestaltung je Seite. Ausgeschaltet: alle diese Funktionen sind inaktiv; Einstellungen bleiben gespeichert.', 'Tab "Customize": menu by login status and role, header and footer menu, dashboard dropdown menu, additional menu widget and shortcode and up to three color schemes; plus visibility per menu item, log in/out as menu item, new tab per menu item and page design per page. Switched off: all these features are inactive; settings stay saved.' ),
		),
		'mcp'          => array(
			n4s_t( 'KI-Anbindung (Royal MCP)', 'AI connection (Royal MCP)' ),
			n4s_t( 'Neuer Tab „KI“: eigene Werkzeuge von n4s All in One für KI-Assistenten über das Plugin Royal MCP (Status, Theme, Snippets, Sicherheit lesen; Änderungen nur nach Freigabe im Tab, standardmäßig aus). Royal MCP wird separat installiert und eingerichtet.', 'New tab "AI": n4s All in One tools for AI assistants via the Royal MCP plugin (read status, theme, snippets, security; changes only after approval in the tab, off by default). Royal MCP is installed and set up separately.' ),
		),
		'admincolor'   => array(
			n4s_t( 'Dashboard-Farben', 'Dashboard colors' ),
			n4s_t( 'Färbt den Adminbereich (Menü links, Admin-Leiste oben, Buttons und Links) mit der Hauptfarbe des aktiven Themes. Nur Farben, keine Layoutänderung; ausgeschaltet gilt wieder das WordPress-Standarddesign.', 'Colors the admin area (left menu, top admin bar, buttons and links) with the main color of the active theme. Colors only, no layout change; when off, the WordPress default look returns.' ),
		),
		'login'        => array(
			n4s_t( 'Eigenes Login-Design', 'Custom login design' ),
			n4s_t( 'Ersetzt das Aussehen der WordPress-Anmeldung: Logo der Website statt WordPress-Logo, Farben des aktiven Themes (Hintergrund, Text, Buttons und Links), Logo verlinkt auf die Startseite. Anmeldung, Passwort vergessen und Anmeldeschutz funktionieren unverändert.', 'Replaces the look of the WordPress login: the website logo instead of the WordPress logo, colours of the active theme (background, text, buttons and links), logo links to the home page. Login, lost password and login protection work as before.' ),
		),
	);
}

/** Formular mit Schaltern für die genannten Funktionen; speichert nur diese und kehrt zur Seite $back zurück. */
function n4s_apps_features_form( $keys, $back ) {
	$f    = n4s_features();
	$rows = n4s_apps_feature_rows();
	n4s_apps_autosave_script();
	echo '<div class="n4s-auto" data-kind="feature">';
	n4s_apps_form_head( 'n4s_features_save', false, 'display:block' );
	echo '<input type="hidden" name="n4s_keys" value="' . esc_attr( implode( ',', $keys ) ) . '"><input type="hidden" name="n4s_back" value="' . esc_attr( $back ) . '">';
	echo '<div class="n4s-card">';
	foreach ( $keys as $k ) {
		if ( 0 === strpos( $k, 'mod_' ) && function_exists( 'n4s_theme_mods' ) ) { // Theme-Funktion von WP-Customize
			$m = n4s_theme_mods();
			$m = isset( $m[ substr( $k, 4 ) ] ) ? $m[ substr( $k, 4 ) ] : null;
			if ( $m ) {
				n4s_apps_ui_toggle( $k, ! empty( n4s_theme_opt()['on'][ substr( $k, 4 ) ] ), $m[0], $m[1] );
			}
		} elseif ( isset( $rows[ $k ] ) ) {
			n4s_apps_ui_toggle( $k, ! empty( $f[ $k ] ), $rows[ $k ][0], $rows[ $k ][1] );
		}
	}
	echo '</div><div class="n4s-save">';
	submit_button( n4s_t( 'Speichern', 'Save' ), 'primary', 'submit', true );
	echo '</div></form></div>';
}

/** Tab Funktionen: Apps, Sicherheit, Snippets, WP-Customize und KI-Anbindung ein-/ausschalten, Plugin-Update. */
function n4s_apps_tab_features() {
	echo '<h2>' . esc_html( n4s_t( 'Funktionen', 'Features' ) ) . '</h2>';
	n4s_apps_features_form( array( 'apps', 'security', 'snippets', 'maintenance', 'backup', 'seo', 'consent', 'theme', 'mcp' ), 'n4s-features' );
}

/** Tab Customize: oben „Funktionen“ (ohne eigene Einstellungen), darunter WP-Customize mit Einstellungen. */
function n4s_apps_tab_customize() {
	echo '<h2>Customize</h2>';
	echo '<h3>' . esc_html( n4s_t( 'Funktionen', 'Features' ) ) . '</h3>';
	$keys = array( 'dup', 'mediareplace', 'login', 'admincolor', 'barmenu', 'pageaccess' );
	if ( n4s_feature_on( 'theme' ) && function_exists( 'n4s_theme_simple_mods' ) ) {
		foreach ( n4s_theme_simple_mods() as $m ) {
			$keys[] = 'mod_' . $m;
		}
	}
	n4s_apps_features_form( $keys, 'n4s-theme' );
	echo '<h3 style="margin-top:28px">WP-Customize</h3>';
	if ( n4s_feature_on( 'theme' ) && function_exists( 'n4s_theme_render' ) ) {
		n4s_theme_render();
	} else {
		echo '<p class="description">' . esc_html( n4s_t( 'WP-Customize ist ausgeschaltet (Tab Funktionen). Eingeschaltet erscheinen hier Menüs, Farbschemen und Seitengestaltung.', 'WP-Customize is switched off (Features tab). When switched on, menus, color schemes and page design appear here.' ) ) . '</p>';
	}
}

/** Abschnitt „App-Katalog“ im Apps-Tab: Zugang, Update-Prüfung, Katalog laden und Apps installieren. */
/** Karte „Katalog“ (Katalog laden, letzte automatische Updates) – steht im Tab Apps direkt nach der App-Liste. */
function n4s_apps_catalog_card( $can, $sigok ) {
	echo '<div class="n4s-card"><h3>' . esc_html( n4s_t( 'Katalog', 'Catalog' ) ) . '</h3>';
	if ( $can ) {
		echo '<p style="display:flex;gap:6px;flex-wrap:wrap">';
		n4s_apps_post_form( 'n4s_catalog_list', array(), n4s_t( 'Katalog laden', 'Load catalog' ) );
		echo '</p>';
	}
	$autolog = get_option( 'n4s_apps_autolog', array() );
	if ( ! empty( $autolog['log'] ) ) {
		$parts = array();
		foreach ( $autolog['log'] as $s => $m ) {
			$parts[] = $s . ': ' . $m;
		}
		echo '<p class="description">' . esc_html( n4s_t( 'Letzte automatische Updates (', 'Last automatic updates (' ) . wp_date( 'd.m.Y H:i', (int) $autolog['time'] ) . '): ' . implode( ' · ', $parts ) ) . '</p>';
	}
	$list = get_transient( 'n4s_apps_cat_' . get_current_user_id() );
	if ( is_array( $list ) ) {
		$have = n4s_apps_installed_slugs();
		echo '<table class="widefat striped" style="margin-top:8px"><thead><tr><th>' . esc_html( n4s_t( 'Modul', 'Module' ) ) . '</th><th>' . esc_html( n4s_t( 'Version', 'Version' ) ) . '</th><th>' . esc_html( n4s_t( 'Zugang', 'Access' ) ) . '</th><th>' . esc_html( n4s_t( 'Beschreibung', 'Description' ) ) . '</th><th></th></tr></thead><tbody>';
		if ( ! $list ) {
			echo '<tr><td colspan="5">' . esc_html( n4s_t( 'Der Katalog enthält keine Module (für diesen Zugang).', 'The catalog contains no modules (for this access).' ) ) . '</td></tr>';
		}
		foreach ( $list as $e ) {
			echo '<tr><td><strong>' . esc_html( $e['name'] ) . '</strong><br><code>' . esc_html( $e['slug'] ) . '</code></td><td>' . esc_html( $e['version'] ) . '</td><td>' . esc_html( 'private' === $e['access'] ? n4s_t( 'privat', 'private' ) : n4s_t( 'öffentlich', 'public' ) ) . '</td><td>' . esc_html( $e['description'] . ( $e['license'] ? ' (' . $e['license'] . ')' : '' ) ) . '</td><td>';
			if ( isset( $have[ $e['slug'] ] ) ) {
				echo '<span class="description">' . esc_html( n4s_t( 'installiert', 'installed' ) ) . '</span>';
			} elseif ( $can ) {
				n4s_apps_post_form( 'n4s_catalog_install', array( 'slug' => $e['slug'] ), n4s_t( 'Installieren', 'Install' ), 'button button-primary', '', ! $sigok, $sigok ? '' : n4s_t( 'Kein Signaturschlüssel hinterlegt.', 'No signing key configured.' ) );
			}
			echo '</td></tr>';
		}
		echo '</tbody></table>';
	}
	echo '</div>';
}

/** Karte „Zugang und Sicherheit“ (Zugangsschlüssel, Signatur) – steht im Tab Apps ganz unten. */
function n4s_apps_access_card( $can, $sigok ) {
	$cfg = n4s_apps_catalog_cfg();
	$cur = get_option( 'n4s_apps_catalog', array() );
	$has = ! empty( $cur['key'] );
	echo '<div class="n4s-card"><h3>' . esc_html( n4s_t( 'Zugang und Sicherheit', 'Access and security' ) ) . '</h3>';
	echo '<p>' . esc_html( n4s_t(
		'Module mit dem Dateikopf „Update URI:“ werden stündlich beim Katalog auf neue Versionen geprüft (nur Name und Version des Moduls werden gesendet). Der Katalog wird nur auf Klick geladen. Dateien werden nur installiert, wenn ihre Signatur stimmt.',
		'Modules with the file header "Update URI:" are checked against the catalog for new versions every hour (only module name and version are sent). The catalog is only loaded on click. Files are only installed if their signature is valid.'
	) ) . '</p>';
	if ( ! $sigok ) {
		echo '<div class="notice notice-warning inline"><p>' . esc_html( n4s_t( 'Es ist kein Signaturschlüssel hinterlegt (includes/trust.php). Updates und Installationen aus dem Katalog sind deaktiviert.', 'No signing key is configured (includes/trust.php). Updates and installations from the catalog are disabled.' ) ) . '</p></div>';
	}
	if ( current_user_can( 'manage_options' ) ) {
		n4s_apps_form_head( 'n4s_catalog_save', false, 'display:block;margin-bottom:8px' );
		echo '<p><label>' . esc_html( n4s_t( 'Zugangsschlüssel (für private Module): ', 'Access key (for private modules): ' ) ) . '<input type="password" name="key" autocomplete="off" class="regular-text" placeholder="' . esc_attr( $has ? n4s_t( 'gespeichert, leer lassen zum Behalten', 'saved, leave empty to keep' ) : '' ) . '"></label> ';
		if ( $has ) {
			echo '<label><input type="checkbox" name="key_clear" value="1"> ' . esc_html( n4s_t( 'Schlüssel entfernen', 'Remove key' ) ) . '</label> ';
		}
		submit_button( n4s_t( 'Speichern', 'Save' ), 'secondary', 'submit', false );
		echo '</p></form>';
	}
	echo '</div>';
}

/** Tab Apps. */
function n4s_apps_tab_apps() {
	$can      = n4s_apps_can_files(); // App-Verwaltung (Administratoren und Redakteure)
	$cat      = $can;
	$disabled = (array) get_option( 'n4s_apps_disabled', array() );

	if ( ! $can ) {
		echo '<div class="notice notice-warning"><p>' . esc_html( n4s_t( 'Hochladen, Aktualisieren und Löschen sind nicht möglich: Dir fehlt das Recht (Administrator oder Redakteur nötig) oder Dateiänderungen sind gesperrt (DISALLOW_FILE_MODS).', 'Uploading, updating and deleting are not possible: you lack the permission (administrator or editor required) or file changes are disabled (DISALLOW_FILE_MODS).' ) ) . '</p></div>';
	}

	if ( $can && isset( $_GET['review'] ) ) {
		$p = get_transient( n4s_apps_pending_key() );
		if ( $p ) {
			n4s_apps_render_review( $p );
		}
	}

	/* Liste */
	echo '<h2>' . esc_html( n4s_t( 'Module', 'Modules' ) ) . '</h2>';
	n4s_apps_refresh_updates(); // bei jedem Aufruf prüfen (höchstens einmal je Minute)
	if ( $can && n4s_apps_update_sources() ) {
		$chk = n4s_apps_updates( false, true );
		echo '<p class="description" style="margin:0 0 10px">' . esc_html( ! empty( $chk['checked'] ) ? n4s_t( 'Updates zuletzt geprüft: ', 'Updates last checked: ' ) . wp_date( 'd.m.Y H:i', $chk['checked'] ) : n4s_t( 'Noch nicht geprüft.', 'Not checked yet.' ) ) . '</p>';
		if ( ! empty( $chk['errors'] ) ) {
			echo '<div class="notice notice-error inline"><p>' . esc_html( implode( ' · ', $chk['errors'] ) ) . '</p></div>';
		}
	}
	$all_pending = n4s_apps_update_sources() ? n4s_apps_pending_updates( false, true ) : array();
	if ( $all_pending && $cat ) {
		echo '<div style="margin:0 0 10px;padding:8px 12px;background:#f0fbff;border-left:3px solid #00ccff;display:flex;gap:12px;align-items:center;flex-wrap:wrap"><strong>' . esc_html( sprintf( n4s_t( '%d Modul-Update(s) verfügbar', '%d module update(s) available' ), count( $all_pending ) ) ) . '</strong>';
		n4s_apps_post_form( 'n4s_app_catalog_update_all', array(), n4s_t( 'Alle aktualisieren', 'Update all' ), 'button button-primary', n4s_t( 'Alle verfügbaren Modul-Updates jetzt installieren?', 'Install all available module updates now?' ), ! n4s_apps_trusted_keys(), n4s_apps_trusted_keys() ? '' : n4s_t( 'Kein Signaturschlüssel hinterlegt.', 'No signing key configured.' ) );
		echo '</div>';
	}
	echo '<table class="widefat n4s-apptbl"><thead><tr>';
	foreach ( array(
		n4s_t( 'Modul', 'Module' ), 'Shortcode', n4s_t( 'Version', 'Version' ), n4s_t( 'Quelle', 'Source' ),
		n4s_t( 'Zugriff', 'Access' ), n4s_t( 'Geändert', 'Modified' ), n4s_t( 'Aktiv', 'Active' ), n4s_t( 'Auto-Update / Löschen', 'Auto update / Delete' ),
	) as $h ) {
		echo '<th>' . esc_html( $h ) . '</th>';
	}
	echo '</tr></thead><tbody>';
	$files   = n4s_apps_files();
	$usrc    = n4s_apps_update_sources();
	$pending = $usrc ? n4s_apps_pending_updates( false, true ) : array();
	$auto    = (array) get_option( 'n4s_apps_autoupdate', array() );
	$sigok   = (bool) n4s_apps_trusted_keys();
	if ( ! $files ) {
		echo '<tr><td colspan="8">' . esc_html( n4s_t( 'Noch keine Module vorhanden.', 'No modules yet.' ) ) . '</td></tr>';
	}
	foreach ( $files as $f ) {
		$name  = basename( $f['file'] );
		$key   = $f['source'] . ':' . $name;
		$repl  = n4s_apps_replaced( $key );
		$off   = $repl || in_array( $key, $disabled, true );
		$meta  = n4s_apps_meta( (string) file_get_contents( $f['file'] ) );
		$slugs = $meta['slugs'];
		$s1    = ( 1 === count( $slugs ) ) ? $slugs[0] : '';
		$login = array();
		foreach ( $slugs as $s ) {
			if ( isset( $GLOBALS['n4s_apps'][ $s ] ) ) {
				$login[] = $GLOBALS['n4s_apps'][ $s ]['login'] ? n4s_t( 'nur angemeldet', 'logged-in only' ) : n4s_t( 'öffentlich', 'public' );
			}
		}
		$lstate = ( 'user' === $f['source'] ) ? n4s_apps_license_state_for( $meta ) : '';
		echo '<tr' . ( $off ? ' class="n4s-off"' : '' ) . '>';
		echo '<td><strong>' . esc_html( $meta['name'] ? $meta['name'] : ( $slugs ? implode( ', ', $slugs ) : '–' ) ) . '</strong>' . ( '' !== $lstate ? ' <span style="color:#b32d2e;font-weight:600">' . esc_html( n4s_t( 'Version abgelaufen', 'Version expired' ) ) . '</span>' : '' ) . '<br><span class="description">' . esc_html( $name ) . '</span>';
		if ( 'user' === $f['source'] && ( $can || $cat ) ) {
			if ( $s1 && isset( $pending[ $s1 ] ) ) {
				echo '<div class="n4s-upd"><strong>' . esc_html( n4s_t( 'Update verfügbar: ', 'Update available: ' ) . $pending[ $s1 ]['version'] ) . '</strong>';
				if ( $pending[ $s1 ]['changelog'] ) {
					echo '<br><span class="description">' . esc_html( $pending[ $s1 ]['changelog'] ) . '</span>';
				}
				echo '<br>';
				n4s_apps_post_form( 'n4s_app_catalog_update', array( 'slug' => $s1 ), n4s_t( 'Aktualisieren', 'Update now' ), 'button button-primary', '', ! $sigok, $sigok ? '' : n4s_t( 'Kein Signaturschlüssel hinterlegt.', 'No signing key configured.' ) );
				echo '</div>';
			}
			if ( $can ) {
				echo '<details><summary>' . esc_html( n4s_t( 'Datei aktualisieren', 'Update file' ) ) . '</summary>';
				n4s_apps_upload_form( 'n4s_app_save', array( 'mode' => 'update', 'target' => $name ), 'n4s_app_file', '.php', 'Update' );
				echo '</details>';
			}
		} elseif ( 'bundled' === $f['source'] ) {
			echo '<br><span class="description">' . esc_html( n4s_t( 'Update über Plugin-Update', 'Updated via plugin update' ) ) . '</span>';
		}
		echo '</td>';
		echo '<td>' . ( $slugs ? '<code>[n4s_app name="' . esc_html( $slugs[0] ) . '"]</code>' : '–' ) . '</td>';
		echo '<td>' . esc_html( $meta['version'] ? $meta['version'] : '–' ) . '</td>';
		// Quelle: mitgeliefert, n4s (Apps mit Update URI auf den n4s-Katalog) oder eigene.
		$uhost = $meta['update_uri'] ? strtolower( (string) wp_parse_url( n4s_apps_base( $meta['update_uri'] ), PHP_URL_HOST ) ) : '';
		if ( 'bundled' === $f['source'] ) {
			$origin = n4s_t( 'mitgeliefert', 'bundled' );
		} elseif ( 'n4s.one' === preg_replace( '/^www\./', '', $uhost ) ) {
			$origin = 'n4s';
		} else {
			$origin = n4s_t( 'eigene', 'custom' );
		}
		echo '<td>' . esc_html( $origin ) . '</td>';
		echo '<td>' . ( $login ? esc_html( implode( ', ', array_unique( $login ) ) ) : '–' ) . '</td>';
		echo '<td>' . esc_html( wp_date( 'd.m.Y H:i', filemtime( $f['file'] ) ) ) . '</td>';
		// Aktiv: Schalter (bei ersetzter Datei nur Hinweis)
		echo '<td>';
		if ( $repl ) {
			echo '<span style="color:#b32d2e">' . esc_html( n4s_t( 'ersetzt: Sicherheit steckt jetzt im Plugin, Datei kann gelöscht werden', 'replaced: security is now part of the plugin, file can be deleted' ) ) . '</span>';
		} else {
			echo n4s_apps_ui_switch_action( 'n4s_app_toggle', array( 'key' => $key ), ! $off, n4s_t( 'Aktiv', 'Active' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped.
		}
		echo '</td><td>';
		if ( $off ) { // Löschen gibt es nur bei deaktivierter App und steht dann anstelle des Auto-Updates
			if ( $can ) {
				n4s_apps_delete_dialog( $key, $name, $meta );
			} else {
				echo '–';
			}
		} elseif ( 'user' === $f['source'] && $s1 && isset( $usrc[ $s1 ] ) && ( $can || $cat ) ) {
			echo n4s_apps_ui_switch_action( 'n4s_app_autoupdate', array( 'slug' => $s1 ), in_array( $s1, $auto, true ), n4s_t( 'Auto-Update', 'Auto update' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped.
		} else {
			echo '–';
		}
		echo '</td></tr>';
	}
	echo '</tbody></table>';

	if ( $cat && n4s_apps_update_sources() ) { // Abgleich mit dem Katalog direkt unter der Liste
		echo '<p style="margin:12px 0 4px">';
		n4s_apps_post_form( 'n4s_catalog_check', array(), n4s_t( 'Jetzt abgleichen', 'Sync now' ), 'button button-primary' );
		echo ' <span class="description">' . esc_html( n4s_t( 'Prüft sofort, ob für die Module neue Versionen im Katalog liegen.', 'Checks right away whether the catalog has new versions of the modules.' ) ) . '</span></p>';
	}

	/* Reihenfolge: App-Katalog, Neue App hinzufügen, ganz unten Zugang und Sicherheit */
	echo '<h2>' . esc_html( n4s_t( 'Modul-Katalog', 'Module catalog' ) ) . '</h2>';
	n4s_apps_catalog_card( $cat, $sigok );
	if ( $can ) {
		echo '<div class="n4s-card" style="margin-top:14px"><h3>' . esc_html( n4s_t( 'Neues Modul hinzufügen', 'Add new module' ) ) . '</h3>';
		echo '<p>' . esc_html( n4s_t(
			'PHP-Datei mit n4s_register_app(), defined( \'ABSPATH\' )-Schutz und optional Dateikopf „App Name:" / „Version:" hochladen. Der Code wird vor dem Speichern auf Syntaxfehler geprüft, aber nicht ausgeführt. Dateiname: Kleinbuchstaben, Ziffern, - und _. Ein bereits vergebener Modulname wird abgelehnt.',
			'Upload a PHP file with n4s_register_app(), the defined( \'ABSPATH\' ) guard and optionally the header "App Name:" / "Version:". The code is syntax-checked but not executed. File name: lowercase letters, digits, - and _. A module name that is already in use is rejected.'
		) ) . '</p>';
		n4s_apps_upload_form( 'n4s_app_save', array( 'mode' => 'new' ), 'n4s_app_file', '.php', n4s_t( 'Modul hochladen', 'Upload module' ) );
		echo '</div>';
	}
	echo '<hr><p class="description">' . esc_html( n4s_t(
		'Eigene Module liegen in wp-content/n4s-apps-data/apps/ und überstehen Plugin-Updates. Ein Modul, das beim Laden einen schweren Fehler verursacht, wird automatisch deaktiviert. Löschen ist erst nach dem Deaktivieren möglich. Vor Änderungen ein Backup anlegen.',
		'Custom modules live in wp-content/n4s-apps-data/apps/ and survive plugin updates. A module that causes a fatal error on load is deactivated automatically. Deleting is only possible after deactivating. Create a backup before making changes.'
	) ) . '</p>';

	n4s_apps_access_card( $cat, $sigok );
}
