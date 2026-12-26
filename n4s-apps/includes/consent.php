<?php
/**
 * Datenschutz (Funktion „Datenschutz“): Cookie-Banner, Blocker, Diensterkennung, Protokoll, Google Consent Mode v2.
 *  - Cookie-Banner (assets/consent.js, assets/consent.css): „Alle akzeptieren“ und „Alles ablehnen“ sind gleichwertig,
 *    nichts ist vorausgewählt. Wahl im Cookie n4s_consent (Bannerversion:Kategorien, 180 Tage).
 *  - Texte und Kategorien entstehen aus den Diensten, die auf der Website gefunden wurden (n4s_consent_active()).
 *  - Blocker: Skripte, iFrames und Bilder bekannter Dienste (und eigene Einträge) werden im Seitenquelltext durch inaktive
 *    Platzhalter ersetzt und erst nach Einwilligung im Browser geladen. Das geschieht unabhängig vom Cookie und ist damit
 *    mit Seiten-Caches verträglich.
 *  - Diensterkennung: beim Ausliefern einer Seite (n4s_consent_note()) und über den Scanner (consent-scan.php).
 *    Kommt ein Dienst neu dazu, steigt die Bannerversion und alle Besucher werden erneut gefragt.
 *  - Protokoll: Zeit, Bannerversion, Auswahl, täglich wechselnde Kurzkennung (keine IP), Aufbewahrungsfrist, CSV-Export.
 *  - Google Consent Mode v2: Standard „verweigert“, Update beim Klick.
 * Kompatibilität: Ist ein anderes Consent-Plugin aktiv (Complianz, Borlabs, Real Cookie Banner, CookieYes, Cookiebot u. a.),
 * zeigt n4s kein Banner und blockiert nichts; der Tab zeigt einen Hinweis.
 * Optionen: n4s_consent (Einstellungen), n4s_consent_found (gefundene Dienste), n4s_consent_scan (letztes Scan-Ergebnis).
 * Hilfsmittel, keine Rechtsberatung.
 */

defined( 'ABSPATH' ) || exit;

define( 'N4S_CONSENT_DB', 1 );

require_once N4S_APPS_DIR . 'includes/colors.php';

/** Kategorien (außer „notwendig“, die immer an ist): Schlüssel => array( Name, Erklärung, Zweck im Satz „Die Verarbeitung erfolgt zur …“ ). */
function n4s_consent_cats() {
	return array(
		'media'      => array( n4s_t( 'Externe Inhalte', 'External content' ), n4s_t( 'Videos, Karten und Beiträge anderer Anbieter. Beim Laden wird Ihre IP-Adresse an diese übertragen.', 'Videos, maps and posts from other providers. Loading them transmits your IP address to these providers.' ), n4s_t( 'Einbindung externer Inhalte', 'the integration of external content' ) ),
		'statistics' => array( n4s_t( 'Statistik und Reichweitenmessung', 'Statistics and reach measurement' ), n4s_t( 'Helfen uns zu verstehen, wie die Website genutzt wird.', 'Help us understand how the website is used.' ), n4s_t( 'statistischen Analyse und Reichweitenmessung', 'statistical analysis and reach measurement' ) ),
		'marketing'  => array( n4s_t( 'Marketing', 'Marketing' ), n4s_t( 'Für Werbung und Auswertung über mehrere Websites hinweg.', 'For advertising and analysis across several websites.' ), n4s_t( 'Anzeige und Auswertung von Werbung', 'the display and analysis of advertising' ) ),
		'functional' => array( n4s_t( 'Komfortfunktionen', 'Convenience features' ), n4s_t( 'Zusätzliche Funktionen, zum Beispiel Chat oder gespeicherte Einstellungen.', 'Additional features, for example chat or saved settings.' ), n4s_t( 'Bereitstellung von Komfortfunktionen', 'the provision of convenience features' ) ),
	);
}

function n4s_consent_opt() {
	$o = get_option( 'n4s_consent', array() );
	$o = is_array( $o ) ? $o : array();
	return array(
		'active'       => ! empty( $o['active'] ) ? 1 : 0,
		'title'        => isset( $o['title'] ) ? (string) $o['title'] : '',
		'text'         => isset( $o['text'] ) ? (string) $o['text'] : '',
		'policy'       => isset( $o['policy'] ) ? (string) $o['policy'] : '',
		'imprint'      => isset( $o['imprint'] ) ? (string) $o['imprint'] : '',
		'consent_mode' => ! empty( $o['consent_mode'] ) ? 1 : 0,
		'log'          => isset( $o['log'] ) ? (int) ! empty( $o['log'] ) : 1,
		'log_days'     => isset( $o['log_days'] ) ? max( 1, min( 3650, (int) $o['log_days'] ) ) : 365,
		'ver'          => isset( $o['ver'] ) ? max( 1, (int) $o['ver'] ) : 1,
		'custom'       => isset( $o['custom'] ) && is_array( $o['custom'] ) ? $o['custom'] : array(),
		'fab'          => isset( $o['fab'] ) ? (int) ! empty( $o['fab'] ) : 1,
		'fab_icon'     => ! empty( $o['fab_icon'] ) ? 1 : 0,
		'autotext'     => ! empty( $o['autotext'] ) ? 1 : 0,
		'always'       => ! empty( $o['always'] ) ? 1 : 0,
		'logo'         => isset( $o['logo'] ) ? (int) $o['logo'] : 0,
		'color'        => isset( $o['color'] ) ? (string) $o['color'] : '',
		'pos'          => isset( $o['pos'] ) && 'bottom' === $o['pos'] ? 'bottom' : 'center',
		'cat'          => isset( $o['cat'] ) && is_array( $o['cat'] ) ? $o['cat'] : array(),
		'third'        => isset( $o['third'] ) && is_array( $o['third'] ) ? $o['third'] : array(),
	);
}

/** Aktives anderes Consent-Plugin (Ordnername) oder ''. */
function n4s_consent_other_plugin() {
	$slugs = array( 'complianz-gdpr', 'complianz-gdpr-premium', 'borlabs-cookie', 'real-cookie-banner', 'real-cookie-banner-pro', 'cookie-law-info', 'cookie-notice', 'cookiebot', 'gdpr-cookie-compliance', 'cookies-and-content-security-policy', 'usercentrics-cmp' );
	$act   = (array) get_option( 'active_plugins', array() );
	if ( is_multisite() ) {
		$act = array_merge( $act, array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
	}
	foreach ( $act as $p ) {
		$dir = strtok( (string) $p, '/' );
		if ( in_array( $dir, $slugs, true ) ) {
			return $dir;
		}
	}
	return '';
}

/** Vorschau für Administratoren (Link im Tab): Banner auch bei ausgeschalteter Funktion zeigen, ohne die Wahl zu speichern. */
function n4s_consent_preview() {
	return isset( $_GET['n4s_consent_preview'] ) && current_user_can( 'manage_options' ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['n4s_consent_preview'] ) ), 'n4s_consent_preview' );
}

/** Soll das Cookie-Banner mit Blocker jetzt ausgeliefert werden? */
function n4s_consent_live() {
	static $r = null;
	if ( null !== $r ) {
		return $r;
	}
	$o = n4s_consent_opt();
	$r = '' === n4s_consent_other_plugin() && ( $o['active'] || n4s_consent_preview() );
	if ( $r && ( is_admin() || wp_doing_ajax() || is_feed() || is_embed() || is_customize_preview() || n4s_consent_scan_request() || isset( $_GET['et_fb'] ) || isset( $_GET['et_pb_preview'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$r = false;
	}
	return $r;
}

/* ------------------------------------------------------------------ Dienste */

/**
 * Bekannte Dienste: Name, Kategorie, Fundstellen in der Adresse (src), Fundstellen im Skripttext (inline), Anbieter
 * (leer = kein Dritter, z. B. auf dem eigenen Server), Drittland (1 = Daten können außerhalb der EU verarbeitet werden).
 * Die erste passende Zeile gilt. Erweiterbar mit dem Filter n4s_consent_templates.
 */
function n4s_consent_templates() {
	$t = array(
		array( 'YouTube', 'media', array( 'youtube.com/embed', 'youtube-nocookie.com', 'youtube.com/iframe_api' ), array( 'youtube.com/iframe_api' ), 'Google', 1 ),
		array( 'Vimeo', 'media', array( 'player.vimeo.com', 'vimeo.com/api/player' ), array(), 'Vimeo', 1 ),
		array( 'Google Maps', 'media', array( 'google.com/maps', 'google.de/maps', 'maps.googleapis.com', 'maps.google.' ), array( 'maps.googleapis.com' ), 'Google', 1 ),
		array( 'OpenStreetMap', 'media', array( 'openstreetmap.org' ), array(), 'OpenStreetMap Foundation', 1 ),
		array( 'Spotify', 'media', array( 'open.spotify.com' ), array(), 'Spotify', 1 ),
		array( 'SoundCloud', 'media', array( 'w.soundcloud.com' ), array(), 'SoundCloud', 0 ),
		array( 'Instagram', 'media', array( 'instagram.com/embed', 'instagram.com/p/', 'platform.instagram.com' ), array(), 'Meta', 1 ),
		array( 'TikTok', 'media', array( 'tiktok.com/embed', 'tiktok.com/player' ), array(), 'TikTok', 1 ),
		array( 'X (Twitter)', 'media', array( 'platform.twitter.com', 'platform.x.com' ), array(), 'X', 1 ),
		array( 'Google Ads', 'marketing', array( 'googletagmanager.com/gtag/js?id=AW-', 'googleadservices.com', 'googlesyndication.com', 'doubleclick.net' ), array( 'googleadservices.com' ), 'Google', 1 ),
		array( 'Google Analytics', 'statistics', array( 'googletagmanager.com/gtag/', 'google-analytics.com', 'analytics.google.com' ), array( 'google-analytics.com', "gtag('config'", 'gtag("config"' ), 'Google', 1 ),
		array( 'Google Tag Manager', 'statistics', array( 'googletagmanager.com' ), array( 'googletagmanager.com' ), 'Google', 1 ),
		array( 'Matomo', 'statistics', array( 'matomo.js', 'matomo.php', 'piwik.js' ), array( '_paq.push' ), '', 0 ),
		array( 'Hotjar', 'statistics', array( 'static.hotjar.com' ), array( 'static.hotjar.com' ), 'Hotjar', 1 ),
		array( 'Microsoft Clarity', 'statistics', array( 'clarity.ms' ), array( 'clarity.ms' ), 'Microsoft', 1 ),
		array( 'Meta Pixel', 'marketing', array( 'connect.facebook.net', 'facebook.com/tr' ), array( 'connect.facebook.net', 'fbq(' ), 'Meta', 1 ),
		array( 'LinkedIn Insight', 'marketing', array( 'snap.licdn.com', 'px.ads.linkedin.com' ), array( 'snap.licdn.com' ), 'LinkedIn', 1 ),
		array( 'TikTok Pixel', 'marketing', array( 'analytics.tiktok.com' ), array( 'analytics.tiktok.com' ), 'TikTok', 1 ),
		array( 'Pinterest', 'marketing', array( 'assets.pinterest.com', 's.pinimg.com', 'ct.pinterest.com' ), array( 's.pinimg.com' ), 'Pinterest', 1 ),
	);
	$t = apply_filters( 'n4s_consent_templates', $t );
	return is_array( $t ) ? $t : array();
}

/**
 * Alle Dienste (eigene zuerst, dann bekannte) mit den Anpassungen aus dem Tab:
 * Schlüssel => array( name, cat, src, inline, provider, third, custom ). Kategorie „necessary“ = immer laden.
 * Mit $defaults ohne die Anpassungen.
 */
function n4s_consent_services( $defaults = false ) {
	$o    = n4s_consent_opt();
	if ( $defaults ) {
		$o['cat']   = array();
		$o['third'] = array();
	}
	$cats = n4s_consent_cats();
	$rows = array();
	foreach ( $o['custom'] as $c ) {
		$rows[] = array( $c['name'], $c['cat'], array( $c['needle'] ), array( $c['needle'] ), $c['name'], 1, true );
	}
	$out = array();
	foreach ( array_merge( $rows, n4s_consent_templates() ) as $t ) {
		if ( ! is_array( $t ) || count( $t ) < 4 || ! isset( $cats[ $t[1] ] ) ) {
			continue;
		}
		$key = sanitize_title( $t[0] );
		if ( '' === $key || isset( $out[ $key ] ) ) {
			continue;
		}
		$cat         = isset( $o['cat'][ $key ] ) && ( 'necessary' === $o['cat'][ $key ] || isset( $cats[ $o['cat'][ $key ] ] ) ) ? $o['cat'][ $key ] : $t[1];
		$out[ $key ] = array(
			'name'     => (string) $t[0],
			'cat'      => $cat,
			'src'      => (array) $t[2],
			'inline'   => (array) $t[3],
			'provider' => isset( $t[4] ) ? (string) $t[4] : (string) $t[0],
			'third'    => isset( $o['third'][ $key ] ) ? (int) $o['third'][ $key ] : ( isset( $t[5] ) ? (int) $t[5] : 1 ),
			'custom'   => ! empty( $t[6] ),
		);
	}
	return $out;
}

/** Gefundene Dienste: Schlüssel => array( first, last, url ). */
function n4s_consent_found() {
	$f = get_option( 'n4s_consent_found', array() );
	return is_array( $f ) ? $f : array();
}

/** Dienste, die auf der Website vorkommen (gefunden oder selbst eingetragen), ohne die als „notwendig“ eingestuften, wenn $all falsch ist. */
function n4s_consent_active( $all = false ) {
	$f   = n4s_consent_found();
	$out = array();
	foreach ( n4s_consent_services() as $k => $s ) {
		if ( ( isset( $f[ $k ] ) || $s['custom'] ) && ( $all || 'necessary' !== $s['cat'] ) ) {
			$out[ $k ] = $s;
		}
	}
	return $out;
}

/**
 * Funde merken (höchstens einmal täglich je Dienst schreiben). Ein neuer einwilligungspflichtiger Dienst erhöht die
 * Bannerversion. Rückgabe: true, wenn ein Dienst neu ist.
 */
function n4s_consent_note( array $keys, $url ) {
	$f     = n4s_consent_found();
	$all   = n4s_consent_services();
	$today = gmdate( 'Y-m-d' );
	$new   = false;
	$ask   = false;
	$write = false;
	foreach ( $keys as $k ) {
		if ( ! isset( $all[ $k ] ) ) {
			continue;
		}
		if ( ! isset( $f[ $k ] ) ) {
			$f[ $k ] = array( 'first' => $today, 'last' => $today, 'url' => esc_url_raw( $url ) );
			$new     = true;
			$write   = true;
			$ask     = $ask || ( 'necessary' !== $all[ $k ]['cat'] && ! $all[ $k ]['custom'] );
		} elseif ( $f[ $k ]['last'] !== $today ) {
			$f[ $k ]['last'] = $today;
			$write           = true;
		}
	}
	if ( $write ) {
		update_option( 'n4s_consent_found', $f, true );
	}
	if ( $ask ) {
		$o = n4s_consent_opt();
		++$o['ver'];
		update_option( 'n4s_consent', $o );
	}
	return $new;
}

/**
 * Was das Banner zeigt: 'services' = nach den gefundenen Diensten, 'generic' = noch kein vollständiger Scan, deshalb
 * vorsichtshalber alle Kategorien, 'none' = Scan ohne Fund, kein Banner nötig.
 */
function n4s_consent_mode_of_banner() {
	if ( n4s_consent_active() ) {
		return 'services';
	}
	return n4s_consent_opt()['always'] || ! n4s_consent_scan_clean() ? 'generic' : 'none';
}

/* ------------------------------------------------------------------ Texte */

/** Aufzählung: „a, b und c“. */
function n4s_consent_join( array $a, $and ) {
	$last = array_pop( $a );
	return $a ? implode( ', ', $a ) . ' ' . $and . ' ' . $last : (string) $last;
}

/** Automatische Überschrift und Absätze. [[…]] wird im Banner zum Link auf die erweiterten Einstellungen. */
function n4s_consent_default_texts() {
	$cats  = n4s_consent_cats();
	$act   = n4s_consent_active();
	$gen   = ! $act;
	$has   = $gen ? array_fill_keys( array_keys( $cats ), true ) : array();
	$prov  = array();
	$third = $gen;
	foreach ( $act as $s ) {
		$has[ $s['cat'] ] = true;
		if ( '' !== $s['provider'] ) {
			$prov[ strtolower( $s['provider'] ) ] = true;
			$third = $third || $s['third'];
		}
	}
	$p     = array();
	$track = ! empty( $has['statistics'] ) || ! empty( $has['marketing'] );
	$p[]   = n4s_t( 'Mit der Auswahl „Alle akzeptieren“ stimmen Sie der Nutzung von Cookies und ähnlichen Technologien auf dieser Website zu.', 'By selecting "Accept all" you agree to the use of cookies and similar technologies on this website.' )
		. ( $track ? ' ' . n4s_t( 'Dadurch können wir Ihre Aktivitäten anhand von Geräte- und Browsereinstellungen nachvollziehen.', 'This allows us to track your activities based on device and browser settings.' ) : '' );
	if ( ! empty( $has['marketing'] ) ) {
		$p[] = n4s_t( 'Dies ermöglicht es uns, für Sie interessante Werbeanzeigen bereitzustellen sowie die Funktionalitäten unserer Website sicherzustellen und stetig zu verbessern.', 'This enables us to provide advertisements of interest to you and to ensure and continuously improve the functionality of our website.' );
	} elseif ( $track || ! empty( $has['functional'] ) ) {
		$p[] = n4s_t( 'Dies ermöglicht es uns, die Funktionalitäten unserer Website sicherzustellen und stetig zu verbessern.', 'This enables us to ensure and continuously improve the functionality of our website.' );
	}
	$z = array();
	foreach ( $cats as $k => $c ) {
		if ( ! empty( $has[ $k ] ) ) {
			$z[] = $c[2];
		}
	}
	$p[] = sprintf( n4s_t( 'Die Verarbeitung erfolgt zur %s.', 'Processing takes place for %s.' ), n4s_consent_join( $z, n4s_t( 'und zur', 'and' ) ) );
	$n   = count( $prov );
	$eu  = $third ? n4s_t( ', auch außerhalb der Europäischen Union,', ', including outside the European Union,' ) : '';
	if ( $gen ) {
		$p[] = sprintf( n4s_t( 'Dabei können Daten an Dritte%s weitergegeben und dort verarbeitet werden.', 'Data may be passed on to third parties%s and processed there.' ), $eu );
	} elseif ( 1 === $n ) {
		$p[] = sprintf( n4s_t( 'Dabei werden Daten an einen Dritten%s weitergegeben und dort verarbeitet.', 'Data is passed on to one third party%s and processed there.' ), $eu );
	} elseif ( $n ) {
		$p[] = sprintf( n4s_t( 'Dabei werden Daten an %1$d Dritte%2$s weitergegeben und dort verarbeitet.', 'Data is passed on to %1$d third parties%2$s and processed there.' ), $n, $eu );
	}
	$p[] = n4s_t( 'Unter [[Erweiterte Einstellungen]] können Sie Ihre Einwilligung auch für einzelne Zwecke erteilen und sie über „Cookie-Einstellungen“ auf der Website jederzeit für die Zukunft widerrufen.', 'Under [[Advanced settings]] you can also give your consent for individual purposes and revoke it at any time for the future via "Cookie settings" on the website.' );
	return array( 'title' => n4s_t( 'Einwilligung zu Cookies & Datenverarbeitung', 'Consent to cookies & data processing' ), 'text' => implode( "\n", $p ) );
}

/**
 * Hauptfarbe des Cookie-Banners und Schrift darauf: eigene Farbe, sonst Farbschema der Seite (Customize), sonst Theme.
 * Hintergrund, Text, Überschrift, Flächen und Links liest assets/consent.js von der angezeigten Seite, damit sie bei jedem Theme passen.
 */
function n4s_consent_colors() {
	$ac = n4s_login_hex( n4s_consent_opt()['color'] );
	$on = '';
	$n  = ! $ac && function_exists( 'n4s_theme_scheme_now' ) ? n4s_theme_scheme_now() : 0;
	if ( $n ) {
		$s  = n4s_theme_opt()['schemes'][ $n ]['colors'];
		$ac = n4s_login_hex( isset( $s['accent'] ) ? $s['accent'] : '' );
		$on = n4s_login_hex( isset( $s['btntext'] ) ? $s['btntext'] : '' );
	}
	if ( ! $ac ) {
		$ac = n4s_login_colors()['primary'];
		$on = '';
	}
	if ( ! $on || n4s_login_contrast( $on, $ac ) < 4.5 ) {
		$on = n4s_login_on( $ac );
	}
	return array( $ac, $on );
}

/** Adresse des Impressums: eigene Angabe, sonst die gefundene Seite. */
function n4s_consent_imprint_url() {
	$o = n4s_consent_opt();
	if ( '' !== $o['imprint'] ) {
		return $o['imprint'];
	}
	$id = get_transient( 'n4s_imprint_page' );
	if ( false === $id || ( $id && 'publish' !== get_post_status( (int) $id ) ) ) {
		$id = n4s_legal_find_page( 'imprint' );
		set_transient( 'n4s_imprint_page', $id, DAY_IN_SECONDS );
	}
	return $id ? (string) get_permalink( (int) $id ) : '';
}
add_action(
	'save_post_page',
	function () {
		delete_transient( 'n4s_imprint_page' );
	}
);

/** Einstellungen für assets/consent.js. */
function n4s_consent_config() {
	$o    = n4s_consent_opt();
	$def  = n4s_consent_default_texts();
	$mode = n4s_consent_mode_of_banner();
	$pol  = '' !== $o['policy'] ? $o['policy'] : (string) get_privacy_policy_url();
	$imp  = n4s_consent_imprint_url();
	$list = array();
	$nec  = array( n4s_t( 'Cookie „n4s_consent“: speichert Ihre Auswahl für 180 Tage', 'Cookie "n4s_consent": stores your choice for 180 days' ) );
	foreach ( n4s_consent_active( true ) as $s ) {
		$txt = $s['name'];
		if ( '' !== $s['provider'] ) {
			$inf = array_filter( array( $s['provider'] !== $s['name'] ? n4s_t( 'Anbieter: ', 'provider: ' ) . $s['provider'] : '', $s['third'] ? n4s_t( 'Verarbeitung auch außerhalb der EU möglich', 'processing outside the EU possible' ) : '' ) );
			$txt .= $inf ? ' (' . implode( ', ', $inf ) . ')' : '';
		}
		if ( 'necessary' === $s['cat'] ) {
			$nec[] = $txt;
		} else {
			$list[ $s['cat'] ][] = $txt;
		}
	}
	$cats = array();
	foreach ( n4s_consent_cats() as $k => $c ) {
		if ( ! $list || isset( $list[ $k ] ) ) {
			$cats[] = array( 'k' => $k, 'l' => $c[0], 'd' => $c[1], 's' => isset( $list[ $k ] ) ? $list[ $k ] : array() );
		}
	}
	$text = '' !== $o['text'] ? $o['text'] : $def['text'];
	return array(
		'v'       => (int) $o['ver'],
		'show'    => 'none' !== $mode || n4s_consent_preview() ? 1 : 0,
		'preview' => n4s_consent_preview() ? 1 : 0,
		'cm'      => (int) $o['consent_mode'],
		'fab'     => $o['fab'] ? ( $o['fab_icon'] ? 2 : 1 ) : 0, // 2 = nur Symbol
		'pos'     => $o['pos'],
		'color'   => n4s_consent_colors(),
		'logo'    => $o['logo'] > 0 ? (string) wp_get_attachment_image_url( $o['logo'], 'medium' ) : ( $o['logo'] < 0 ? n4s_login_logo() : '' ),
		'site'    => $o['logo'] < 0 ? home_url( '/' ) : '', // Logo der Website: consent.js nimmt zuerst das im Kopf der Seite angezeigte
		'log'     => $o['log'] ? admin_url( 'admin-ajax.php' ) : '',
		'title'   => '' !== $o['title'] ? $o['title'] : $def['title'],
		'text'    => array_values( array_filter( array_map( 'trim', explode( "\n", $text ) ), 'strlen' ) ),
		'nec'     => array( 'l' => n4s_t( 'Essentielle Funktionen', 'Essential functions' ), 'd' => n4s_t( 'Für Betrieb und Sicherheit der Website nötig, immer aktiv.', 'Needed for operation and security of the website, always active.' ), 's' => $nec ),
		'cats'    => $cats,
		'links'   => array_values( array_filter( array(
			$pol ? array( n4s_t( 'Datenschutzerklärung', 'Privacy policy' ), $pol ) : null,
			$imp ? array( n4s_t( 'Impressum', 'Legal notice' ), $imp ) : null,
		) ) ),
		't'       => array(
			'all'   => n4s_t( 'Alle akzeptieren', 'Accept all' ),
			'none'  => n4s_t( 'Alles ablehnen', 'Reject all' ),
			'save'  => n4s_t( 'Auswahl speichern', 'Save selection' ),
			'more'  => n4s_t( 'Erweiterte Einstellungen', 'Advanced settings' ),
			'back'  => n4s_t( 'Zurück', 'Back' ),
			'close' => n4s_t( 'Schließen', 'Close' ),
			'fab'   => n4s_t( 'Cookie-Einstellungen', 'Cookie settings' ),
			'load'  => n4s_t( 'Inhalt laden', 'Load content' ),
			'ph'    => n4s_t( '%s ist blockiert. Beim Laden werden Daten an den Anbieter übertragen.', '%s is blocked. Loading it transmits data to the provider.' ),
		),
	);
}

/* ------------------------------------------------------------------ Blocker */

/** Erster passender Dienst (Schlüssel) für eine Adresse oder einen Skripttext, sonst ''. */
function n4s_consent_match( array $services, $subject, $is_src ) {
	foreach ( $services as $k => $s ) {
		foreach ( $s[ $is_src ? 'src' : 'inline' ] as $needle ) {
			if ( '' !== $needle && false !== stripos( $subject, $needle ) ) {
				return $k;
			}
		}
	}
	return '';
}

/** Attribute zerlegen: array( übrige Attribute, type, Adressen aus src, data-src, data-lazy-src … ). */
function n4s_consent_attrs( $attrs ) {
	$type = '';
	$urls = array();
	$rest = preg_replace_callback(
		'/\s((?:data-(?:[\w-]+-)?)?src|srcdoc|(?:data-(?:[\w-]+-)?)?srcset|type)\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'>]+))/i',
		function ( $m ) use ( &$type, &$urls ) {
			$v = isset( $m[4] ) ? $m[4] : ( isset( $m[3] ) && '' !== $m[3] ? $m[3] : $m[2] );
			$n = strtolower( $m[1] );
			if ( 'type' === $n ) {
				$type = strtolower( trim( $v ) );
			} elseif ( 'src' === substr( $n, -3 ) ) {
				$urls[] = trim( $v );
			}
			return '';
		},
		' ' . $attrs
	);
	return array( rtrim( (string) $rest, " \t\r\n/" ), $type, $urls );
}

/**
 * Seitenquelltext: Skripte, iFrames und Bilder bekannter Dienste durch inaktive Platzhalter ersetzen. $hits nimmt die
 * Schlüssel aller gefundenen Dienste auf. Kommentare, Stile und Textfelder sowie der Inhalt anderer Skripte bleiben unberührt.
 */
function n4s_consent_rewrite( $html, array &$hits ) {
	$services = n4s_consent_services();
	$at       = '((?:[^>"\']++|"[^"]*+"|\'[^\']*+\')*+)';
	$out      = preg_replace_callback(
		'#<!--.*?-->|<(script|style|textarea)\b' . $at . '>((?:[^<]++|<(?!/\1\b))*+)</\1\s*>|<(iframe)\b' . $at . '>(?:(?:[^<]++|<(?!/?iframe\b))*+</iframe\s*>)?|<(img)\b' . $at . '>#is',
		function ( $m ) use ( $services, &$hits ) {
			$tag = strtolower( ! empty( $m[1] ) ? $m[1] : ( ! empty( $m[4] ) ? $m[4] : ( ! empty( $m[6] ) ? $m[6] : '' ) ) );
			if ( ! in_array( $tag, array( 'script', 'iframe', 'img' ), true ) ) {
				return $m[0];
			}
			$attrs = 'script' === $tag ? $m[2] : ( 'iframe' === $tag ? $m[5] : $m[7] );
			if ( false !== strpos( $attrs, 'data-n4s-' ) || false !== strpos( $attrs, 'n4s-consent' ) ) {
				return $m[0];
			}
			list( $rest, $type, $urls ) = n4s_consent_attrs( $attrs );
			if ( 'script' === $tag && '' !== $type && ! preg_match( '#^(text|application)/(x-)?(javascript|ecmascript)$|^module$#', $type ) ) {
				return $m[0]; // JSON-LD, Vorlagen und Ähnliches
			}
			$hit = '';
			$url = '';
			foreach ( $urls as $u ) {
				$hit = n4s_consent_match( $services, $u, true );
				if ( '' !== $hit ) {
					$url = $u;
					break;
				}
			}
			if ( '' === $hit && 'script' === $tag && ! $urls ) {
				$hit = n4s_consent_match( $services, $m[3], false );
			}
			if ( '' === $hit ) {
				return $m[0];
			}
			$hits[ $hit ] = true;
			$s            = $services[ $hit ];
			if ( 'necessary' === $s['cat'] ) {
				return $m[0];
			}
			$data = ' data-n4s-cat="' . esc_attr( $s['cat'] ) . '" data-n4s-name="' . esc_attr( $s['name'] ) . '"' . ( '' !== $url ? ' data-n4s-src="' . str_replace( '"', '&quot;', $url ) . '"' : '' );
			if ( 'script' === $tag ) {
				return '<script type="text/plain"' . $data . ( 'module' === $type ? ' data-n4s-type="module"' : '' ) . $rest . '>' . ( '' !== $url ? '' : $m[3] ) . '</script>';
			}
			return '<' . $tag . $data . ' hidden' . $rest . '>' . ( 'iframe' === $tag ? '</iframe>' : '' );
		},
		$html
	);
	return null === $out ? $html : $out;
}

/** Ausgabepuffer: Seite umschreiben, Funde merken; ist ein Dienst neu, gleich die Angaben des Banners auf dieser Seite erneuern. */
function n4s_consent_filter( $html ) {
	if ( ! is_string( $html ) || false === stripos( $html, '<html' ) ) {
		return $html;
	}
	$hits = array();
	$html = n4s_consent_rewrite( $html, $hits );
	if ( $hits && 200 === http_response_code() && n4s_consent_note( array_keys( $hits ), home_url( isset( $_SERVER['REQUEST_URI'] ) ? strtok( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), '?' ) : '/' ) ) && ! empty( $GLOBALS['n4s_consent_cfg'] ) ) {
		$html = str_replace( $GLOBALS['n4s_consent_cfg'], n4s_consent_json(), $html );
	}
	return $html;
}

function n4s_consent_json() {
	return (string) wp_json_encode( n4s_consent_config(), JSON_HEX_TAG | JSON_UNESCAPED_UNICODE );
}

add_action(
	'template_redirect',
	function () {
		if ( n4s_consent_live() ) {
			ob_start( 'n4s_consent_filter' );
		}
	},
	0
);

/** Google Consent Mode v2: Standardwerte verweigert, gespeicherte Wahl sofort anwenden. */
add_action(
	'wp_head',
	function () {
		$o = n4s_consent_opt();
		if ( ! n4s_consent_live() || ! $o['consent_mode'] ) {
			return;
		}
		echo '<script id="n4s-consent-mode">window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}gtag("consent","default",{ad_storage:"denied",ad_user_data:"denied",ad_personalization:"denied",analytics_storage:"denied",functionality_storage:"denied",personalization_storage:"denied",security_storage:"granted",wait_for_update:500});(function(){var m=document.cookie.match(/(?:^|; )n4s_consent=([^;]*)/);if(!m)return;var p=decodeURIComponent(m[1]).split(":");if(+p[0]<' . (int) $o['ver'] . ')return;var a=p[1]?p[1].split(","):[],g=function(x){return a.indexOf(x)>-1?"granted":"denied"};gtag("consent","update",{analytics_storage:g("statistics"),ad_storage:g("marketing"),ad_user_data:g("marketing"),ad_personalization:g("marketing"),functionality_storage:g("functional"),personalization_storage:g("functional")})})();</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- feste Zeichenfolge, nur die Version ist eine Zahl.
	},
	0
);

/** Cookie-Banner: Stil und Skript laden, Angaben im Footer ausgeben (vor dem Skript). */
add_action(
	'wp_enqueue_scripts',
	function () {
		if ( n4s_consent_live() ) {
			wp_enqueue_style( 'n4s-consent', N4S_APPS_URL . 'assets/consent.css', array(), N4S_APPS_VERSION );
			wp_enqueue_script( 'n4s-consent', N4S_APPS_URL . 'assets/consent.js', array(), N4S_APPS_VERSION, true );
		}
	}
);
add_action(
	'wp_footer',
	function () {
		if ( n4s_consent_live() ) {
			$GLOBALS['n4s_consent_cfg'] = n4s_consent_json();
			echo '<script id="n4s-consent-cfg">window.n4sConsentCfg=' . $GLOBALS['n4s_consent_cfg'] . ';</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- JSON mit JSON_HEX_TAG.
		}
	},
	5
);

/** Shortcode [n4s_consent_settings text="Cookie-Einstellungen"]: Link, der die Einstellungen wieder öffnet (für Fußzeile oder Datenschutzerklärung). */
add_shortcode(
	'n4s_consent_settings',
	function ( $atts ) {
		$a = shortcode_atts( array( 'text' => n4s_t( 'Cookie-Einstellungen', 'Cookie settings' ) ), $atts );
		return '<a href="#n4s-consent" class="n4s-consent-open">' . esc_html( $a['text'] ) . '</a>';
	}
);

/* ------------------------------------------------------------------ Protokoll */

function n4s_consent_table() {
	global $wpdb;
	return $wpdb->prefix . 'n4s_consent_log';
}

function n4s_consent_install() {
	if ( (int) get_option( 'n4s_consent_db', 0 ) >= N4S_CONSENT_DB ) {
		return;
	}
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$t = n4s_consent_table();
	dbDelta( "CREATE TABLE {$t} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  created datetime NOT NULL,
  ver int(11) NOT NULL DEFAULT 1,
  cats varchar(120) NOT NULL DEFAULT '',
  who varchar(32) NOT NULL DEFAULT '',
  PRIMARY KEY  (id),
  KEY created (created)
) " . $wpdb->get_charset_collate() . ';' );
	update_option( 'n4s_consent_db', N4S_CONSENT_DB, false );
}

add_action( 'admin_init', 'n4s_consent_install' );
add_action(
	'admin_init',
	function () {
		if ( ! wp_next_scheduled( 'n4s_consent_cleanup' ) ) {
			wp_schedule_event( time() + 3600, 'daily', 'n4s_consent_cleanup' );
		}
	}
);
add_action(
	'n4s_consent_cleanup',
	function () {
		global $wpdb;
		$o = n4s_consent_opt();
		$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . n4s_consent_table() . ' WHERE created < %s', gmdate( 'Y-m-d H:i:s', time() - $o['log_days'] * DAY_IN_SECONDS ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Tabellenname ist fest.
	}
);

/** Wahl protokollieren (öffentlich, ohne Nonce, weil Seiten gecacht sind; Kurzkennung aus IP und Browser wechselt täglich, die IP wird nicht gespeichert). */
function n4s_consent_ajax_log() {
	$o = n4s_consent_opt();
	if ( ! $o['active'] || ! $o['log'] ) {
		wp_die( '', '', array( 'response' => 204 ) );
	}
	n4s_consent_install();
	$ver  = isset( $_POST['v'] ) ? absint( wp_unslash( $_POST['v'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
	$c    = isset( $_POST['c'] ) ? sanitize_text_field( wp_unslash( $_POST['c'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$c    = array_values( array_intersect( array_keys( n4s_consent_cats() ), array_filter( explode( ',', $c ) ) ) );
	$ip   = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$ua   = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
	$who  = substr( hash_hmac( 'sha256', $ip . '|' . $ua . '|' . gmdate( 'Y-m-d' ), wp_salt( 'auth' ) ), 0, 16 );
	$key  = 'n4s_cl_' . $who;
	$cats = implode( ',', $c );
	if ( $ver < 1 || $ver > $o['ver'] || get_transient( $key ) === $cats ) {
		wp_die( '', '', array( 'response' => 204 ) );
	}
	set_transient( $key, $cats, 60 );
	global $wpdb;
	$wpdb->insert( n4s_consent_table(), array( 'created' => gmdate( 'Y-m-d H:i:s' ), 'ver' => $ver, 'cats' => $cats, 'who' => $who ), array( '%s', '%d', '%s', '%s' ) );
	wp_die( '', '', array( 'response' => 204 ) );
}
add_action( 'wp_ajax_nopriv_n4s_consent_log', 'n4s_consent_ajax_log' );
add_action( 'wp_ajax_n4s_consent_log', 'n4s_consent_ajax_log' );

function n4s_consent_log_count() {
	global $wpdb;
	if ( (int) get_option( 'n4s_consent_db', 0 ) < N4S_CONSENT_DB ) {
		return 0;
	}
	return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . n4s_consent_table() ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Tabellenname ist fest.
}

add_action(
	'admin_post_n4s_consent_export',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			n4s_apps_deny();
		}
		n4s_apps_verify( 'n4s_consent_export' );
		global $wpdb;
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="n4s-consent-protokoll-' . gmdate( 'Y-m-d' ) . '.csv"' );
		$f = fopen( 'php://output', 'w' );
		fputcsv( $f, array( 'zeit_utc', 'bannerversion', 'auswahl', 'kennung' ) );
		if ( (int) get_option( 'n4s_consent_db', 0 ) >= N4S_CONSENT_DB ) {
			$rows = $wpdb->get_results( 'SELECT created, ver, cats, who FROM ' . n4s_consent_table() . ' ORDER BY id DESC LIMIT 50000', ARRAY_N ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			foreach ( (array) $rows as $r ) {
				fputcsv( $f, $r );
			}
		}
		fclose( $f ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		exit;
	}
);

require_once __DIR__ . '/consent-scan.php';
require_once __DIR__ . '/consent-admin.php';
require_once N4S_APPS_DIR . 'includes/consent-legal.php';
require_once N4S_APPS_DIR . 'includes/consent-legal-read.php';
