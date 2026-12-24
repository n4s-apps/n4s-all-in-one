<?php
/**
 * Datenschutz: Scanner. Ruft die Seiten der Website wie ein Besucher ab (nur die eigene Adresse, eine Seite je Schritt) und
 * sucht bekannte Dienste, unbekannte externe Adressen und Cookies, die der Server setzt.
 * Ablauf: n4s_consent_scan_start(), dann n4s_consent_scan_step() bis die Warteschlange leer ist (im Tab per Ajax, über die
 * KI-Anbindung mit n4s_consent_scan_work()). Laufender Scan: Option n4s_consent_scan_run, Ergebnis: n4s_consent_scan.
 * Nicht sichtbar für den Scanner: was erst JavaScript im Browser nachlädt oder als Cookie setzt.
 */

defined( 'ABSPATH' ) || exit;

/** Ist der aktuelle Aufruf vom Scanner? Dann ohne Blocker und an der Wartungsseite vorbei ausliefern. */
function n4s_consent_scan_request() {
	if ( empty( $_SERVER['HTTP_X_N4S_SCAN'] ) ) {
		return false;
	}
	$token = sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_N4S_SCAN'] ) );
	$run   = get_option( 'n4s_consent_scan_run', array() );
	$read  = (string) get_transient( 'n4s_legal_read' ); // Rechtstexte lesen
	return ( is_array( $run ) && ! empty( $run['token'] ) && hash_equals( (string) $run['token'], $token ) ) || ( '' !== $read && hash_equals( $read, $token ) );
}

/** Alle öffentlichen Seiten und Beiträge: ID => array( title, type, url ). ID 0 = Startseite, wenn sie keine feste Seite ist. */
function n4s_consent_scan_pages() {
	$types = array_diff( get_post_types( array( 'public' => true ) ), array( 'attachment' ) );
	$out   = array();
	if ( 'page' !== get_option( 'show_on_front' ) || ! get_option( 'page_on_front' ) ) {
		$out[0] = array( 'title' => n4s_t( 'Startseite', 'Front page' ), 'type' => n4s_t( 'Startseite', 'Front page' ), 'url' => home_url( '/' ) );
	}
	$posts = get_posts(
		array(
			'post_type'        => array_values( $types ),
			'post_status'      => 'publish',
			'numberposts'      => 2000,
			'orderby'          => array( 'type' => 'ASC', 'title' => 'ASC' ),
			'suppress_filters' => true,
		)
	);
	foreach ( $posts as $p ) {
		$obj             = get_post_type_object( $p->post_type );
		$title           = trim( wp_strip_all_tags( $p->post_title ) );
		$out[ $p->ID ] = array( 'title' => '' !== $title ? $title : '#' . $p->ID, 'type' => $obj ? $obj->labels->name : $p->post_type, 'url' => (string) get_permalink( $p ) );
	}
	return $out;
}

/** Ausgeschlossene Seiten (IDs). */
function n4s_consent_scan_skip() {
	return array_map( 'intval', (array) get_option( 'n4s_consent_scan_skip', array() ) );
}

/** Letztes Ergebnis oder leer. */
function n4s_consent_scan_result() {
	$r = get_option( 'n4s_consent_scan', array() );
	return is_array( $r ) && ! empty( $r['time'] ) ? $r : array();
}

/** Scan vollständig, ohne Fehler und ohne unbekannte Skripte oder Einbettungen? Nur dann gilt „keine Dienste gefunden“. */
function n4s_consent_scan_clean() {
	$r = n4s_consent_scan_result();
	if ( ! $r || $r['errors'] || $r['skipped'] || ! $r['pages'] ) {
		return false;
	}
	foreach ( $r['hosts'] as $h ) {
		if ( array_intersect( array( 'script', 'iframe' ), $h['types'] ) ) {
			return false;
		}
	}
	return true;
}

/** Host ohne „www.“, klein geschrieben. */
function n4s_consent_scan_host( $url ) {
	if ( 0 === strpos( $url, '//' ) ) {
		$url = 'https:' . $url;
	}
	return (string) preg_replace( '/^www\./', '', strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) ) );
}

/** Scan vorbereiten. Rückgabe: Anzahl der Seiten. */
function n4s_consent_scan_start( array $skip ) {
	$pages = n4s_consent_scan_pages();
	$skip  = array_values( array_intersect( array_map( 'intval', $skip ), array_keys( $pages ) ) );
	update_option( 'n4s_consent_scan_skip', $skip, false );
	$queue = array_values( array_diff( array_keys( $pages ), $skip ) );
	update_option(
		'n4s_consent_scan_run',
		array(
			'token'    => wp_generate_password( 32, false ),
			'queue'    => $queue,
			'total'    => count( $queue ),
			'skipped'  => count( $skip ),
			'services' => array(),
			'hosts'    => array(),
			'cookies'  => array(),
			'errors'   => array(),
		),
		false
	);
	return count( $queue );
}

/** Eine Seite abrufen: array( html, cookies ) oder WP_Error. Folgt Weiterleitungen nur innerhalb der eigenen Adresse. */
function n4s_consent_scan_fetch( $url, $token ) {
	$home = n4s_consent_scan_host( home_url() );
	for ( $i = 0; $i < 4; $i++ ) {
		if ( n4s_consent_scan_host( $url ) !== $home ) {
			return new WP_Error( 'n4s_scan', n4s_t( 'Weiterleitung auf eine andere Adresse', 'Redirect to another address' ) );
		}
		if ( false !== strpos( $url, 'wp-login.php' ) ) {
			return new WP_Error( 'n4s_scan', n4s_t( 'nur nach Anmeldung erreichbar', 'only accessible after login' ) );
		}
		$r = wp_remote_get(
			add_query_arg( 'n4s_scan', time(), $url ),
			array(
				'timeout'             => 20,
				'redirection'         => 0,
				'sslverify'           => apply_filters( 'https_local_ssl_verify', false ),
				'headers'             => array( 'X-N4S-Scan' => $token, 'Accept' => 'text/html' ),
				'user-agent'          => 'n4s-scan',
				'limit_response_size' => 5 * MB_IN_BYTES,
			)
		);
		if ( is_wp_error( $r ) ) {
			return $r;
		}
		$code = (int) wp_remote_retrieve_response_code( $r );
		$loc  = wp_remote_retrieve_header( $r, 'location' );
		if ( $code >= 300 && $code < 400 && $loc ) {
			$url = remove_query_arg( 'n4s_scan', WP_Http::make_absolute_url( is_array( $loc ) ? end( $loc ) : $loc, $url ) );
			continue;
		}
		if ( 200 !== $code ) {
			return new WP_Error( 'n4s_scan', 'HTTP ' . $code );
		}
		return array( wp_remote_retrieve_body( $r ), wp_remote_retrieve_cookies( $r ) );
	}
	return new WP_Error( 'n4s_scan', n4s_t( 'zu viele Weiterleitungen', 'too many redirects' ) );
}

/** Quelltext auswerten: array( Schlüssel der Dienste, externe Hosts => Arten ). */
function n4s_consent_scan_analyze( $html ) {
	$hits     = array();
	$services = n4s_consent_services();
	$home     = n4s_consent_scan_host( home_url() );
	n4s_consent_rewrite( $html, $hits );
	// Kommt die Seite aus einem Cache, hat der Blocker sie schon umgeschrieben.
	if ( preg_match_all( '/\sdata-n4s-name="([^"]*)"/', $html, $m ) ) {
		foreach ( $services as $k => $s ) {
			if ( in_array( esc_attr( $s['name'] ), $m[1], true ) ) {
				$hits[ $k ] = true;
			}
		}
	}
	$hosts = array();
	$add   = function ( $url, $type ) use ( &$hosts, $home, $services ) {
		$url  = html_entity_decode( trim( $url ), ENT_QUOTES );
		$host = preg_match( '#^(https?:)?//#i', $url ) ? n4s_consent_scan_host( $url ) : '';
		if ( '' !== $host && $host !== $home && '' === n4s_consent_match( $services, $url, true ) ) {
			$hosts[ $host ][ $type ] = true;
		}
	};
	if ( preg_match_all( '#(?:@import\s+(?:url\()?|url\()\s*["\']?((?:https?:)?//[^"\')\s;]+)#i', $html, $m ) ) {
		foreach ( $m[1] as $u ) {
			$add( $u, 'style' );
		}
	}
	// Nur echte Tags betrachten, keine Texte in Skripten, Stilen, Kommentaren und Textfeldern.
	$tags = (string) preg_replace( '#<!--.*?-->|(<(script|style|textarea)\b[^>]*+>)(?:[^<]++|<(?!/\2\b))*+</\2\s*>#is', '$1', $html );
	if ( preg_match_all( '#<(script|iframe|img|link|video|audio|source|embed|object)\b((?:[^>"\']++|"[^"]*+"|\'[^\']*+\')*+)>#i', $tags, $m, PREG_SET_ORDER ) ) {
		foreach ( $m as $t ) {
			$tag = strtolower( $t[1] );
			if ( false !== strpos( $t[2], 'data-n4s-cat' ) ) {
				continue;
			}
			if ( 'link' === $tag ) {
				$rel = preg_match( '/\srel\s*=\s*["\']?([^"\'>]+)/i', $t[2], $r ) ? strtolower( $r[1] ) : '';
				if ( preg_match( '/\shref\s*=\s*["\']?([^"\'\s>]+)/i', $t[2], $h ) && preg_match( '/stylesheet|preload|preconnect|dns-prefetch|icon/', $rel ) ) {
					$add( $h[1], false !== strpos( $rel, 'stylesheet' ) ? 'style' : ( preg_match( '/preconnect|dns-prefetch/', $rel ) ? 'connect' : 'file' ) );
				}
				continue;
			}
			$type = array( 'script' => 'script', 'iframe' => 'iframe', 'embed' => 'iframe', 'object' => 'iframe', 'img' => 'image' );
			$a    = n4s_consent_attrs( $t[2] );
			if ( 'object' === $tag && preg_match( '/\sdata\s*=\s*["\']?([^"\'\s>]+)/i', $t[2], $h ) ) {
				$a[2][] = $h[1];
			}
			foreach ( $a[2] as $u ) {
				$add( $u, isset( $type[ $tag ] ) ? $type[ $tag ] : 'file' );
			}
		}
	}
	return array( array_keys( $hits ), array_map( 'array_keys', $hosts ) );
}

/** Nächste Seite prüfen. Rückgabe: array( left, total, url ) oder null, wenn kein Scan läuft. */
function n4s_consent_scan_step() {
	$run = get_option( 'n4s_consent_scan_run', array() );
	if ( ! is_array( $run ) || empty( $run['token'] ) ) {
		return null;
	}
	$url = '';
	if ( $run['queue'] ) {
		$id  = (int) array_shift( $run['queue'] );
		$url = $id ? (string) get_permalink( $id ) : home_url( '/' );
		$r   = n4s_consent_scan_fetch( $url, $run['token'] );
		if ( is_wp_error( $r ) ) {
			$run['errors'][] = array( 'url' => $url, 'text' => $r->get_error_message() );
		} else {
			list( $keys, $hosts ) = n4s_consent_scan_analyze( $r[0] );
			foreach ( $keys as $k ) {
				$old                   = isset( $run['services'][ $k ] ) ? $run['services'][ $k ] : array( 'n' => 0, 'url' => $url );
				$old['n']++;
				$run['services'][ $k ] = $old;
			}
			foreach ( $hosts as $h => $types ) {
				$old                = isset( $run['hosts'][ $h ] ) ? $run['hosts'][ $h ] : array( 'types' => array(), 'n' => 0, 'url' => $url );
				$old['types']       = array_values( array_unique( array_merge( $old['types'], $types ) ) );
				$old['n']++;
				$run['hosts'][ $h ] = $old;
			}
			foreach ( $r[1] as $c ) {
				$run['cookies'][ (string) $c->name ] = array( 'days' => $c->expires ? max( 0, (int) round( ( (int) $c->expires - time() ) / DAY_IN_SECONDS ) ) : 0, 'url' => $url );
			}
		}
		update_option( 'n4s_consent_scan_run', $run, false );
	}
	if ( ! $run['queue'] ) {
		ksort( $run['hosts'] );
		update_option(
			'n4s_consent_scan',
			array(
				'time'     => time(),
				'pages'    => (int) $run['total'] - count( $run['errors'] ),
				'skipped'  => (int) $run['skipped'],
				'services' => $run['services'],
				'hosts'    => $run['hosts'],
				'cookies'  => $run['cookies'],
				'errors'   => $run['errors'],
			),
			true
		);
		delete_option( 'n4s_consent_scan_run' );
		foreach ( $run['services'] as $k => $s ) {
			$by[ $s['url'] ][] = $k;
		}
		$ver = n4s_consent_opt()['ver'];
		foreach ( isset( $by ) ? $by : array() as $u => $keys ) {
			n4s_consent_note( $keys, $u );
		}
		$o = n4s_consent_opt();
		if ( $o['ver'] > $ver + 1 ) { // alle Funde eines Scans zählen als eine Änderung
			$o['ver'] = $ver + 1;
			update_option( 'n4s_consent', $o );
		}
	}
	return array( 'left' => count( $run['queue'] ), 'total' => (int) $run['total'], 'url' => $url );
}

/** Mehrere Seiten nacheinander, höchstens $seconds lang (für die KI-Anbindung). */
function n4s_consent_scan_work( $seconds ) {
	$end = time() + $seconds;
	do {
		$r = n4s_consent_scan_step();
	} while ( $r && $r['left'] && time() < $end );
	return $r;
}

add_action(
	'wp_ajax_n4s_consent_scan',
	function () {
		check_ajax_referer( 'n4s_consent_scan' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( null, 403 );
		}
		$op = isset( $_POST['op'] ) ? sanitize_key( wp_unslash( $_POST['op'] ) ) : '';
		if ( 'start' === $op ) {
			$skip  = isset( $_POST['skip'] ) ? sanitize_text_field( wp_unslash( $_POST['skip'] ) ) : '';
			$total = n4s_consent_scan_start( array_map( 'intval', array_filter( explode( ',', $skip ), 'strlen' ) ) );
			if ( ! $total ) {
				delete_option( 'n4s_consent_scan_run' );
				wp_send_json_error( n4s_t( 'Keine Seite ausgewählt.', 'No page selected.' ) );
			}
			wp_send_json_success( array( 'left' => $total, 'total' => $total ) );
		}
		if ( 'cancel' === $op ) {
			delete_option( 'n4s_consent_scan_run' );
			wp_send_json_success();
		}
		$r = n4s_consent_scan_step();
		if ( ! $r ) {
			wp_send_json_error( n4s_t( 'Es läuft kein Scan mehr.', 'No scan is running any more.' ) );
		}
		wp_send_json_success( $r );
	}
);
