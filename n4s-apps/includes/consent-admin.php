<?php
/**
 * Datenschutz: Einstellungen speichern und Tab „Datenschutz“ (Cookie-Banner, Dienste mit Scanner, Blocker, Consent Mode, Protokoll).
 */

defined( 'ABSPATH' ) || exit;

/** Eigene Dienste aus Text: je Zeile „Fundstelle | Kategorie | Name“. */
function n4s_consent_parse_custom( $text ) {
	$out  = array();
	$cats = n4s_consent_cats();
	foreach ( preg_split( '/\r\n|\r|\n/', (string) $text ) as $line ) {
		$p = array_map( 'trim', explode( '|', $line ) );
		if ( count( $p ) < 2 ) {
			continue;
		}
		$needle = sanitize_text_field( $p[0] );
		$cat    = strtolower( sanitize_text_field( $p[1] ) );
		if ( strlen( $needle ) < 4 || strlen( $needle ) > 100 || ! isset( $cats[ $cat ] ) ) {
			continue;
		}
		$out[] = array( 'needle' => $needle, 'cat' => $cat, 'name' => isset( $p[2] ) && '' !== $p[2] ? sanitize_text_field( $p[2] ) : $needle );
		if ( count( $out ) >= 50 ) {
			break;
		}
	}
	return $out;
}

/**
 * Einstellungen speichern: nur die übergebenen Schlüssel ändern sich. Gemeinsam für den Tab und das KI-Werkzeug.
 * Zusätzlich zu den Schlüsseln aus n4s_consent_opt(): cat und third (Schlüssel des Dienstes => Wert), adopt (Host =>
 * Kategorie: unbekannte Adresse als eigenen Dienst übernehmen), forget (Schlüssel gefundener Dienste), reask.
 */
function n4s_consent_apply( array $in ) {
	$o    = n4s_consent_opt();
	$old  = $o;
	$cats = n4s_consent_cats();
	foreach ( array( 'active', 'consent_mode', 'log', 'fab', 'fab_icon', 'autotext', 'always' ) as $k ) {
		if ( isset( $in[ $k ] ) ) {
			$o[ $k ] = filter_var( $in[ $k ], FILTER_VALIDATE_BOOLEAN ) ? 1 : 0;
		}
	}
	if ( isset( $in['title'] ) ) {
		$o['title'] = sanitize_text_field( (string) $in['title'] );
	}
	if ( isset( $in['text'] ) ) {
		$o['text'] = str_replace( "\r", '', sanitize_textarea_field( (string) $in['text'] ) );
	}
	foreach ( array( 'policy', 'imprint' ) as $k ) {
		if ( isset( $in[ $k ] ) ) {
			$o[ $k ] = esc_url_raw( trim( (string) $in[ $k ] ) );
		}
	}
	if ( isset( $in['log_days'] ) ) {
		$o['log_days'] = max( 1, min( 3650, (int) $in['log_days'] ) );
	}
	if ( isset( $in['logo'] ) ) {
		$o['logo'] = (int) $in['logo'] < 0 ? -1 : ( wp_attachment_is_image( (int) $in['logo'] ) ? (int) $in['logo'] : 0 ); // -1 = Logo der Website
	}
	if ( isset( $in['color'] ) ) {
		$o['color'] = n4s_login_hex( (string) $in['color'] );
	}
	if ( isset( $in['pos'] ) ) {
		$o['pos'] = 'bottom' === $in['pos'] ? 'bottom' : 'center';
	}
	if ( isset( $in['custom'] ) ) {
		$o['custom'] = n4s_consent_parse_custom( $in['custom'] );
	}
	foreach ( isset( $in['adopt'] ) && is_array( $in['adopt'] ) ? $in['adopt'] : array() as $host => $cat ) {
		$host = strtolower( sanitize_text_field( (string) $host ) );
		if ( is_string( $cat ) && isset( $cats[ $cat ] ) && preg_match( '/^[a-z0-9.-]{4,100}$/', $host ) && ! in_array( $host, array_column( $o['custom'], 'needle' ), true ) && count( $o['custom'] ) < 50 ) {
			$o['custom'][] = array( 'needle' => $host, 'cat' => $cat, 'name' => $host );
		}
	}
	// Anpassungen je Dienst: nur Abweichungen von der Vorgabe speichern.
	$std = n4s_consent_services( true );
	foreach ( isset( $in['cat'] ) && is_array( $in['cat'] ) ? $in['cat'] : array() as $k => $cat ) {
		if ( isset( $std[ $k ] ) && is_string( $cat ) && ( 'necessary' === $cat || isset( $cats[ $cat ] ) ) ) {
			unset( $o['cat'][ $k ] );
			if ( $cat !== $std[ $k ]['cat'] ) {
				$o['cat'][ $k ] = $cat;
			}
		}
	}
	foreach ( isset( $in['third'] ) && is_array( $in['third'] ) ? $in['third'] : array() as $k => $v ) {
		if ( isset( $std[ $k ] ) ) {
			$v = filter_var( $v, FILTER_VALIDATE_BOOLEAN ) ? 1 : 0;
			unset( $o['third'][ $k ] );
			if ( $v !== $std[ $k ]['third'] ) {
				$o['third'][ $k ] = $v;
			}
		}
	}
	if ( ! empty( $in['forget'] ) && is_array( $in['forget'] ) ) {
		update_option( 'n4s_consent_found', array_diff_key( n4s_consent_found(), array_flip( array_filter( $in['forget'], 'is_string' ) ) ), true );
	}
	ksort( $o['cat'] );
	ksort( $o['third'] );
	foreach ( array( 'title', 'text', 'custom', 'cat', 'third' ) as $k ) {
		if ( $o[ $k ] != $old[ $k ] ) { // phpcs:ignore Universal.Operators.StrictComparisons -- Reihenfolge der Schlüssel ist egal.
			$in['reask'] = true;
		}
	}
	if ( ! empty( $in['reask'] ) ) {
		$o['ver'] = $old['ver'] + 1; // Texte oder Dienste geändert: alle Besucher werden erneut gefragt.
	}
	update_option( 'n4s_consent', $o );
	return $o;
}

add_action(
	'admin_post_n4s_consent_save',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			n4s_apps_deny();
		}
		n4s_apps_verify( 'n4s_consent_save' );
		$p  = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- wird in n4s_consent_apply bereinigt.
		$in = array( 'reask' => ! empty( $p['reask'] ) );
		foreach ( array( 'active', 'consent_mode', 'log', 'fab', 'fab_icon', 'autotext', 'always' ) as $k ) {
			$in[ $k ] = ! empty( $p[ $k ] );
		}
		foreach ( array( 'title', 'text', 'policy', 'imprint', 'custom', 'log_days', 'logo', 'color', 'pos' ) as $k ) {
			if ( isset( $p[ $k ] ) && is_string( $p[ $k ] ) ) {
				$in[ $k ] = $p[ $k ];
			}
		}
		if ( empty( $p['color_own'] ) ) {
			$in['color'] = '';
		}
		foreach ( array( 'cat', 'third', 'adopt', 'forget' ) as $k ) {
			if ( isset( $p[ $k ] ) && is_array( $p[ $k ] ) ) {
				$in[ $k ] = $p[ $k ];
			}
		}
		n4s_consent_apply( $in );
		n4s_apps_notice( 'success', n4s_t( 'Datenschutz-Einstellungen gespeichert.', 'Privacy settings saved.' ) );
		n4s_apps_back( false, 'n4s-consent' );
	}
);

if ( is_admin() ) {
	add_filter(
		'n4s_apps_tabs',
		function ( $t ) {
			$t['consent'] = array( 'page' => 'n4s-consent', 'label' => n4s_t( 'Datenschutz', 'Privacy' ), 'render' => 'n4s_consent_card' );
			return $t;
		}
	);
}

/** Hinweise zu bekannten Adressen, die besser lokal eingebunden oder abgeschaltet werden. */
function n4s_consent_host_hint( $host ) {
	if ( in_array( $host, array( 'fonts.googleapis.com', 'fonts.gstatic.com' ), true ) ) {
		return n4s_t( 'Google Fonts: Schriften auf dem eigenen Server ablegen. Schon das Laden überträgt die IP-Adresse an Google.', 'Google Fonts: host the fonts on your own server. Loading them already transmits the IP address to Google.' );
	}
	if ( 'gravatar.com' === $host || '.gravatar.com' === substr( $host, -13 ) ) {
		return n4s_t( 'Gravatar: abschaltbar unter Einstellungen, Diskussion, Avatare.', 'Gravatar: can be switched off under Settings, Discussion, Avatars.' );
	}
	return '';
}

/** Auswahlfeld für eine Kategorie. */
function n4s_consent_select( $name, $val, array $first ) {
	$h = '<select name="' . esc_attr( $name ) . '">';
	foreach ( $first + array_map( 'current', n4s_consent_cats() ) as $k => $l ) {
		$h .= '<option value="' . esc_attr( $k ) . '"' . selected( $val, $k, false ) . '>' . esc_html( $l ) . '</option>';
	}
	return $h . '</select>';
}

/** Karte: Scanner mit Seitenauswahl. */
function n4s_consent_scan_card() {
	$pages = n4s_consent_scan_pages();
	$skip  = n4s_consent_scan_skip();
	$res   = n4s_consent_scan_result();
	$by    = array();
	foreach ( $pages as $id => $p ) {
		$by[ $p['type'] ][ $id ] = $p;
	}
	echo '<div class="n4s-card" id="n4s-cscan" data-nonce="' . esc_attr( wp_create_nonce( 'n4s_consent_scan' ) ) . '" data-run="' . esc_attr( n4s_t( 'Seite %1 von %2 wird geprüft …', 'Checking page %1 of %2 …' ) ) . '" data-fail="' . esc_attr( n4s_t( 'Der Scan wurde unterbrochen: ', 'The scan was interrupted: ' ) ) . '" data-net="' . esc_attr( n4s_t( 'keine Antwort vom Server', 'no response from the server' ) ) . '" data-sel="' . esc_attr( n4s_t( '%1 von %2 Seiten ausgewählt', '%1 of %2 pages selected' ) ) . '"><h3>' . esc_html( n4s_t( 'Scanner', 'Scanner' ) ) . '</h3>';
	if ( $res ) {
		$txt = sprintf( n4s_t( 'Letzter Scan: %1$s, %2$d Seiten geprüft, %3$d ausgelassen, %4$d nicht erreichbar.', 'Last scan: %1$s, %2$d pages checked, %3$d left out, %4$d not reachable.' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $res['time'] ), $res['pages'], $res['skipped'], count( $res['errors'] ) );
	} else {
		$txt = n4s_t( 'Noch kein Scan. Bis dahin nennt das Cookie-Banner vorsichtshalber alle Kategorien.', 'No scan yet. Until then the cookie banner lists all categories as a precaution.' );
	}
	n4s_apps_ui_row(
		n4s_t( 'Website nach Diensten durchsuchen', 'Search the website for services' ),
		n4s_t( 'Ruft die Seiten nacheinander wie ein Besucher ab und übernimmt bekannte Dienste automatisch. ', 'Opens the pages one after another like a visitor and adopts known services automatically. ' ) . $txt,
		'<button type="button" class="button button-primary n4s-cscan-go">' . esc_html( n4s_t( 'Scan starten', 'Start scan' ) ) . '</button><button type="button" class="button n4s-cscan-stop" style="display:none">' . esc_html( n4s_t( 'Abbrechen', 'Cancel' ) ) . '</button>',
		'<div class="n4s-cscan-stat" style="display:none;margin-top:8px"><progress max="100" value="0" style="width:100%;max-width:520px"></progress><div role="status"></div></div>'
	);
	echo '<details><summary>' . esc_html( n4s_t( 'Seiten auswählen', 'Select pages' ) ) . ' (<span class="n4s-cscan-n"></span>)</summary><p>' . esc_html( n4s_t( 'Alle Seiten sind ausgewählt. Schalten Sie Seiten aus, die der Scanner auslassen soll. Die Auswahl wird beim Start gespeichert.', 'All pages are selected. Switch off pages that the scanner should leave out. The selection is saved on start.' ) ) . '</p><p><button type="button" class="button n4s-cscan-all" data-on="1">' . esc_html( n4s_t( 'Alle', 'All' ) ) . '</button> <button type="button" class="button n4s-cscan-all" data-on="">' . esc_html( n4s_t( 'Keine', 'None' ) ) . '</button></p><div class="n4s-cscan-list">';
	foreach ( $by as $type => $list ) {
		echo '<h4>' . esc_html( $type ) . '</h4>';
		foreach ( $list as $id => $p ) {
			echo '<label title="' . esc_attr( $p['url'] ) . '"><input type="checkbox" class="n4s-cscan-p" value="' . esc_attr( $id ) . '"' . checked( ! in_array( $id, $skip, true ), true, false ) . '> ' . esc_html( $p['title'] ) . '</label>';
		}
	}
	echo '</div></details>';
	if ( $res && $res['errors'] ) {
		echo '<details><summary>' . esc_html( sprintf( n4s_t( 'Nicht erreichbare Seiten (%d)', 'Pages not reachable (%d)' ), count( $res['errors'] ) ) ) . '</summary><ul style="list-style:disc;margin:6px 0 0 18px">';
		foreach ( $res['errors'] as $e ) {
			echo '<li><a href="' . esc_url( $e['url'] ) . '" target="_blank" rel="noopener">' . esc_html( $e['url'] ) . '</a>: ' . esc_html( $e['text'] ) . '</li>';
		}
		echo '</ul></details>';
	}
	if ( $res && $res['cookies'] ) {
		echo '<details><summary>' . esc_html( sprintf( n4s_t( 'Cookies, die der Server beim ersten Aufruf setzt (%d)', 'Cookies set by the server on the first request (%d)' ), count( $res['cookies'] ) ) ) . '</summary><ul style="list-style:disc;margin:6px 0 0 18px">';
		foreach ( $res['cookies'] as $name => $c ) {
			echo '<li><code>' . esc_html( $name ) . '</code> ' . esc_html( $c['days'] ? sprintf( n4s_t( '%d Tage', '%d days' ), $c['days'] ) : n4s_t( 'bis zum Schließen des Browsers', 'until the browser is closed' ) ) . '</li>';
		}
		echo '</ul><p>' . esc_html( n4s_t( 'Solche Cookies setzt der Server selbst, der Blocker verhindert sie nicht. Sind sie nicht unbedingt nötig, schalten Sie sie im zuständigen Plugin ab.', 'These cookies are set by the server itself, the blocker does not prevent them. If they are not strictly necessary, switch them off in the responsible plugin.' ) ) . '</p></details>';
	}
	n4s_apps_ui_row(
		n4s_t( 'Was der Scanner nicht sieht', 'What the scanner does not see' ),
		n4s_t( 'Inhalte und Cookies, die erst JavaScript im Browser nachlädt. Prüfen Sie wichtige Seiten zusätzlich mit den Entwicklerwerkzeugen des Browsers (Netzwerk und Cookies) und tragen Sie Fehlendes unter „Eigene Dienste“ ein.', 'Content and cookies that are only loaded by JavaScript in the browser. Check important pages with the browser developer tools as well (network and cookies) and enter anything missing under "Own services".' ),
		''
	);
	echo '</div>';
	echo '<script>(function(){var b=document.getElementById("n4s-cscan");if(!b)return;var q=function(s){return b.querySelector(s)},ps=[].slice.call(b.querySelectorAll(".n4s-cscan-p")),go=q(".n4s-cscan-go"),stop=q(".n4s-cscan-stop"),st=q(".n4s-cscan-stat"),bar=q("progress"),msg=q("[role=status]"),off=false;'
		. 'function f(t,x,y){return t.replace("%1",x).replace("%2",y)}function n(){q(".n4s-cscan-n").textContent=f(b.dataset.sel,ps.filter(function(p){return p.checked}).length,ps.length)}n();b.addEventListener("change",n);'
		. '[].forEach.call(b.querySelectorAll(".n4s-cscan-all"),function(x){x.addEventListener("click",function(){ps.forEach(function(p){p.checked=!!x.dataset.on});n()})});'
		. 'function call(op,skip){var d=new FormData();d.append("action","n4s_consent_scan");d.append("_ajax_nonce",b.dataset.nonce);d.append("op",op);if(skip)d.append("skip",skip);return fetch(ajaxurl,{method:"POST",body:d,credentials:"same-origin"}).then(function(r){return r.json()}).catch(function(){return{success:false,data:b.dataset.net}})}'
		. 'function end(t){go.disabled=false;stop.style.display="none";msg.textContent=t}'
		. 'function next(r){if(off){call("cancel");st.style.display="none";end("");return}if(!r||!r.success){end(b.dataset.fail+(r&&r.data||b.dataset.net));return}var d=r.data;bar.value=100*(d.total-d.left)/d.total;if(!d.left){location.reload();return}msg.textContent=f(b.dataset.run,d.total-d.left+1,d.total);call("step").then(next)}'
		. 'go.addEventListener("click",function(){off=false;go.disabled=true;stop.style.display="";st.style.display="";bar.value=0;call("start",ps.filter(function(p){return!p.checked}).map(function(p){return p.value}).join(",")).then(next)});stop.addEventListener("click",function(){off=true})})();</script>';
}

/** Tabellen im Formular: gefundene Dienste und unbekannte externe Adressen. */
function n4s_consent_found_card() {
	$found = n4s_consent_found();
	$act   = n4s_consent_active( true );
	$cats  = n4s_consent_cats();
	$res   = n4s_consent_scan_result();
	echo '<div class="n4s-card"><h3>' . esc_html( n4s_t( 'Dienste auf dieser Website', 'Services on this website' ) ) . '</h3>';
	if ( $act ) {
		echo '<p>' . esc_html( n4s_t( 'Aus dieser Liste entstehen Text und Kategorien des Cookie-Banners. „Essentiell“ lädt den Dienst immer ohne Einwilligung; wählen Sie das nur, wenn er unbedingt nötig ist.', 'The text and categories of the cookie banner are created from this list. "Essential" always loads the service without consent; only choose this if it is strictly necessary.' ) ) . '</p>';
		echo '<div class="n4s-pv-tbl"><table class="n4s-tbl"><thead><tr><th>' . esc_html( n4s_t( 'Dienst', 'Service' ) ) . '</th><th>' . esc_html( n4s_t( 'Kategorie', 'Category' ) ) . '</th><th>' . esc_html( n4s_t( 'Daten auch außerhalb der EU', 'Data also outside the EU' ) ) . '</th><th>' . esc_html( n4s_t( 'Fund', 'Found' ) ) . '</th><th>' . esc_html( n4s_t( 'Entfernen', 'Remove' ) ) . '</th></tr></thead><tbody>';
		foreach ( $act as $k => $s ) {
			if ( isset( $res['services'][ $k ] ) ) {
				$info = sprintf( n4s_t( 'im letzten Scan auf %d Seite(n), zum Beispiel', 'on %d page(s) in the last scan, for example' ), $res['services'][ $k ]['n'] );
				$url  = $res['services'][ $k ]['url'];
			} elseif ( isset( $found[ $k ] ) ) {
				$info = sprintf( n4s_t( 'zuletzt gesehen am %s', 'last seen on %s' ), wp_date( get_option( 'date_format' ), strtotime( $found[ $k ]['last'] ) ) );
				$url  = $found[ $k ]['url'];
			} else {
				$info = n4s_t( 'eigener Eintrag', 'own entry' );
				$url  = '';
			}
			$path = $url ? (string) preg_replace( '#^https?://[^/]+#', '', $url ) : '';
			echo '<tr><td><b>' . esc_html( $s['name'] ) . '</b>' . ( '' !== $s['provider'] && $s['provider'] !== $s['name'] ? '<br><small>' . esc_html( $s['provider'] ) . '</small>' : '' ) . '</td><td>';
			echo $s['custom'] ? esc_html( $cats[ $s['cat'] ][0] ) : n4s_consent_select( 'cat[' . $k . ']', $s['cat'], array( 'necessary' => n4s_t( 'Essentiell (immer laden)', 'Essential (always load)' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput
			echo '</td><td>' . ( '' !== $s['provider'] ? '<input type="hidden" name="third[' . esc_attr( $k ) . ']" value="0"><input type="checkbox" name="third[' . esc_attr( $k ) . ']" value="1" aria-label="' . esc_attr( $s['name'] . ': ' . n4s_t( 'Daten auch außerhalb der EU', 'Data also outside the EU' ) ) . '"' . checked( $s['third'], 1, false ) . '>' : '—' ) . '</td>';
			echo '<td>' . esc_html( $info ) . ( $url ? ' <a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( '' !== $path ? $path : '/' ) . '</a>' : '' ) . '</td>';
			echo '<td>' . ( $s['custom'] ? '—' : '<input type="checkbox" name="forget[]" value="' . esc_attr( $k ) . '" aria-label="' . esc_attr( $s['name'] . ': ' . n4s_t( 'Entfernen', 'Remove' ) ) . '">' ) . '</td></tr>';
		}
		echo '</tbody></table></div><p class="description">' . esc_html( n4s_t( 'Die Angabe zur EU ist eine Vorgabe von n4s nach bestem Wissen und nicht juristisch geprüft. Entfernte Dienste erscheinen wieder, sobald sie auf einer Seite vorkommen.', 'The information about the EU is a default by n4s to the best of our knowledge and has not been legally reviewed. Removed services reappear as soon as they occur on a page.' ) ) . '</p>';
	} else {
		echo '<p>' . esc_html( n4s_consent_scan_clean() ? n4s_t( 'Der Scan hat keine einwilligungspflichtigen Dienste gefunden. Das Cookie-Banner erscheint deshalb nicht.', 'The scan found no services requiring consent. The cookie banner is therefore not shown.' ) : n4s_t( 'Noch keine Dienste gefunden.', 'No services found yet.' ) ) . '</p>';
	}
	$hosts = array();
	foreach ( $res ? $res['hosts'] : array() as $h => $d ) {
		if ( '' === n4s_consent_match( n4s_consent_services(), $h, true ) ) {
			$hosts[ $h ] = $d;
		}
	}
	if ( $hosts ) {
		$types = array( 'script' => n4s_t( 'Skript', 'Script' ), 'iframe' => n4s_t( 'Einbettung', 'Embed' ), 'image' => n4s_t( 'Bild', 'Image' ), 'style' => n4s_t( 'Stylesheet', 'Stylesheet' ), 'connect' => n4s_t( 'Verbindungsaufbau', 'Connection' ), 'file' => n4s_t( 'Datei', 'File' ) );
		echo '<h3 style="margin-top:20px">' . esc_html( n4s_t( 'Unbekannte externe Adressen', 'Unknown external addresses' ) ) . '</h3><p>' . esc_html( n4s_t( 'Diese Adressen lädt Ihre Website ohne Einwilligung. Wählen Sie eine Kategorie, um die Adresse als eigenen Dienst zu übernehmen und zu blockieren. Der erste Aufruf danach zeigt, ob die Seite noch wie gewünscht funktioniert.', 'Your website loads these addresses without consent. Choose a category to adopt the address as your own service and block it. The first visit afterwards shows whether the page still works as desired.' ) ) . '</p>';
		echo '<div class="n4s-pv-tbl"><table class="n4s-tbl"><thead><tr><th>' . esc_html( n4s_t( 'Adresse', 'Address' ) ) . '</th><th>' . esc_html( n4s_t( 'Art', 'Type' ) ) . '</th><th>' . esc_html( n4s_t( 'Seiten', 'Pages' ) ) . '</th><th>' . esc_html( n4s_t( 'Übernehmen als', 'Adopt as' ) ) . '</th></tr></thead><tbody>';
		foreach ( $hosts as $h => $d ) {
			$hint = n4s_consent_host_hint( $h );
			$can  = array_intersect( array( 'script', 'iframe', 'image' ), $d['types'] );
			echo '<tr><td><b>' . esc_html( $h ) . '</b>' . ( '' !== $hint ? '<br><small>' . esc_html( $hint ) . '</small>' : '' ) . '</td><td>' . esc_html( implode( ', ', array_intersect_key( $types, array_flip( $d['types'] ) ) ) ) . '</td><td><a href="' . esc_url( $d['url'] ) . '" target="_blank" rel="noopener">' . esc_html( $d['n'] ) . '</a></td><td>';
			echo $can ? n4s_consent_select( 'adopt[' . $h . ']', '', array( '' => n4s_t( '— nicht übernehmen —', '— do not adopt —' ) ) ) : esc_html( n4s_t( 'nicht blockierbar, lokal einbinden oder entfernen', 'cannot be blocked, host locally or remove' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
			echo '</td></tr>';
		}
		echo '</tbody></table></div>';
	}
	$lines = array();
	foreach ( n4s_consent_opt()['custom'] as $c ) {
		$lines[] = $c['needle'] . ' | ' . $c['cat'] . ' | ' . $c['name'];
	}
	n4s_apps_ui_row(
		n4s_t( 'Eigene Dienste', 'Own services' ),
		n4s_t( 'Eine Zeile je Dienst: Teil der Adresse oder des Skripts, Kategorie (functional, statistics, marketing, media), Name. Beispiel: static.beispiel.de | statistics | Beispiel-Statistik', 'One line per service: part of the address or script, category (functional, statistics, marketing, media), name. Example: static.example.com | statistics | Example statistics' ),
		'',
		'<div class="n4s-pv-in"><textarea name="custom" rows="3" class="code" placeholder="static.beispiel.de | statistics | Beispiel">' . esc_textarea( implode( "\n", $lines ) ) . '</textarea></div>'
	);
	$names = array();
	foreach ( n4s_consent_services() as $s ) {
		if ( ! $s['custom'] ) {
			$names[] = $s['name'];
		}
	}
	echo '<details><summary>' . esc_html( n4s_t( 'Dienste, die n4s automatisch erkennt', 'Services that n4s recognises automatically' ) ) . '</summary><p>' . esc_html( implode( ', ', $names ) ) . '.</p></details></div>';
}

function n4s_consent_card() {
	$o     = n4s_consent_opt();
	$other = n4s_consent_other_plugin();
	$auto  = n4s_consent_default_texts();
	$plain = str_replace( array( '[[', ']]' ), array( '„', '“' ), $auto['text'] );
	$mode  = n4s_consent_mode_of_banner();
	$name  = n4s_t( 'Cookie-Banner', 'Cookie banner' );
	echo '<h2>' . esc_html( n4s_t( 'Datenschutz', 'Privacy' ) ) . '</h2>';
	echo '<style>.n4s-ui .n4s-pv-in{margin-top:8px}.n4s-ui .n4s-pv-in input[type=text],.n4s-ui .n4s-pv-in input[type=url],.n4s-ui .n4s-pv-in textarea{width:100%;max-width:640px}.n4s-ui .n4s-pv-auto{margin:8px 0 0;padding:10px 12px;max-width:640px;background:#f6f7f9;border-radius:8px;font-size:13px;line-height:1.55;white-space:pre-line}.n4s-ui .n4s-pv-in input[type=url]{border:1px solid #d0d5dd;border-radius:8px;padding:4px 10px;min-height:36px;box-shadow:none}.n4s-ui .n4s-pv-tbl{overflow-x:auto;margin-bottom:10px}.n4s-ui .n4s-cscan-list{max-height:320px;overflow:auto;border:1px solid #e3e6ee;border-radius:8px;padding:4px 12px 10px}.n4s-ui .n4s-cscan-list h4{margin:12px 0 4px}.n4s-ui .n4s-cscan-list label{display:flex!important;margin:6px 0}.n4s-ui .n4s-card details{margin:8px 0}.n4s-ui input[type=color]{width:52px;height:32px;padding:2px;border-radius:8px}</style>';
	if ( '' !== $other ) {
		echo '<div class="n4s-card"><p style="margin:0"><b>' . esc_html( n4s_t( 'Anderes Consent-Plugin aktiv', 'Another consent plugin is active' ) ) . '</b> (' . esc_html( $other ) . '). ' . esc_html( n4s_t( 'n4s zeigt deshalb kein Cookie-Banner und blockiert nichts, damit nichts doppelt erscheint. Die Einstellungen bleiben gespeichert, der Scanner funktioniert trotzdem.', 'n4s therefore shows no cookie banner and blocks nothing, so nothing appears twice. The settings stay saved, the scanner still works.' ) ) . '</p></div>';
	}
	n4s_apps_form_head( 'n4s_consent_save', false, 'display:block', 'data-n4s-warn' );

	if ( '' !== $other || ! $o['active'] ) {
		$state = array( 'x', n4s_t( 'Aus', 'Off' ), n4s_t( 'Die Website zeigt kein Cookie-Banner und blockiert nichts. Erst scannen und die Vorschau ansehen, dann einschalten.', 'The website shows no cookie banner and blocks nothing. Scan first and look at the preview, then switch on.' ) );
	} elseif ( 'none' === $mode ) {
		$state = array( 'g', n4s_t( 'Bereit', 'Ready' ), n4s_t( 'Der Blocker läuft. Das Cookie-Banner erscheint erst, wenn ein einwilligungspflichtiger Dienst gefunden wird.', 'The blocker is running. The cookie banner only appears once a service requiring consent is found.' ) );
	} else {
		$state = array( 'g', n4s_t( 'Aktiv', 'Active' ), n4s_t( 'Besucher sehen das Cookie-Banner, blockierte Inhalte laden erst nach Einwilligung.', 'Visitors see the cookie banner, blocked content only loads after consent.' ) );
	}
	echo '<div class="n4s-card"><h3>' . esc_html( $name ) . ' <span class="n4s-pill ' . esc_attr( $state[0] ) . '">' . esc_html( $state[1] ) . '</span></h3>';
	n4s_apps_ui_row( n4s_t( 'Cookie-Banner und Blocker einschalten', 'Switch on cookie banner and blocker' ), $state[2], n4s_apps_ui_switch( 'active', $o['active'], $name ) );
	n4s_apps_ui_row(
		n4s_t( 'Vorschau', 'Preview' ),
		n4s_t( 'Öffnet die Startseite mit dem Cookie-Banner in der gespeicherten Fassung, auch wenn es ausgeschaltet ist. Ihre Auswahl dort wird nicht gespeichert.', 'Opens the front page with the cookie banner as saved, even if it is switched off. Your choice there is not stored.' ),
		'<a class="button" target="_blank" rel="noopener" href="' . esc_url( add_query_arg( 'n4s_consent_preview', wp_create_nonce( 'n4s_consent_preview' ), home_url( '/' ) ) ) . '">' . esc_html( n4s_t( 'Vorschau öffnen', 'Open preview' ) ) . '</a>'
	);
	n4s_apps_ui_row(
		n4s_t( 'Überschrift', 'Heading' ),
		'',
		'',
		'<div class="n4s-pv-in"><input type="text" name="title" value="' . esc_attr( $o['title'] ) . '" placeholder="' . esc_attr( $auto['title'] ) . '"></div>'
	);
	n4s_apps_ui_row(
		n4s_t( 'Text', 'Text' ),
		n4s_t( 'Leer = automatischer Text aus den gefundenen Diensten (unten). Ein eigener Text passt sich nicht mehr an. Neue Zeile = neuer Absatz.', 'Empty = automatic text from the services found (below). Your own text no longer adapts. New line = new paragraph.' ),
		'',
		'<div class="n4s-pv-in"><textarea name="text" rows="4">' . esc_textarea( $o['text'] ) . '</textarea></div><div class="n4s-pv-auto"><b>' . esc_html( n4s_t( 'Automatischer Text', 'Automatic text' ) ) . "</b>\n" . esc_html( $plain ) . '</div>'
	);
	n4s_apps_ui_row(
		n4s_t( 'Link zur Datenschutzerklärung', 'Link to privacy policy' ),
		n4s_t( 'Leer = die in WordPress festgelegte Datenschutzseite (Einstellungen, Datenschutz).', 'Empty = the privacy page set in WordPress (Settings, Privacy).' ),
		'',
		'<div class="n4s-pv-in"><input type="url" name="policy" value="' . esc_attr( $o['policy'] ) . '" placeholder="' . esc_attr( (string) get_privacy_policy_url() ) . '"></div>'
	);
	n4s_apps_ui_row(
		n4s_t( 'Link zum Impressum', 'Link to legal notice' ),
		n4s_t( 'Leer = n4s sucht die Seite nach Titel, Adresse und Inhalt. Auf diesen beiden Seiten öffnet sich das Cookie-Banner nicht von selbst, damit sie lesbar bleiben.', 'Empty = n4s looks for the page by title, address and content. The cookie banner does not open by itself on these two pages so that they remain readable.' ),
		'',
		'<div class="n4s-pv-in"><input type="url" name="imprint" value="' . esc_attr( $o['imprint'] ) . '" placeholder="' . esc_attr( '' === $o['imprint'] && '' !== n4s_consent_imprint_url() ? n4s_consent_imprint_url() : 'https://' ) . '"></div>'
	);
	n4s_apps_ui_row(
		n4s_t( 'Position', 'Position' ),
		n4s_t( 'Auf dem Handy erscheint das Cookie-Banner immer unten, mit etwas Abstand zum Rand.', 'On mobile phones the cookie banner always appears at the bottom, with some distance to the edge.' ),
		'<select name="pos"><option value="center"' . selected( $o['pos'], 'center', false ) . '>' . esc_html( n4s_t( 'Mitte, etwas höher', 'Centre, slightly higher' ) ) . '</option><option value="bottom"' . selected( $o['pos'], 'bottom', false ) . '>' . esc_html( n4s_t( 'Unten mit Abstand', 'Bottom with distance' ) ) . '</option></select>'
	);
	$col = n4s_consent_colors();
	n4s_apps_ui_row(
		n4s_t( 'Eigene Farbe für Buttons und Schalter', 'Own colour for buttons and switches' ),
		n4s_t( 'Ausgeschaltet: Hauptfarbe des Themes oder des Farbschemas der Seite. Hintergrund und Text kommen immer vom Theme.', 'Switched off: main colour of the theme or of the page\'s color scheme. Background and text always come from the theme.' ),
		'<input type="color" name="color" value="' . esc_attr( $col[0] ) . '" aria-label="' . esc_attr( n4s_t( 'Farbe', 'Colour' ) ) . '"> ' . n4s_apps_ui_switch( 'color_own', '' !== $o['color'], n4s_t( 'Eigene Farbe', 'Own colour' ) )
	);
	n4s_apps_ui_row(
		n4s_t( 'Logo (freiwillig)', 'Logo (optional)' ),
		n4s_t( 'Erscheint neben der Überschrift. „Logo der Website“ zeigt das Logo aus dem Kopf der Seite und ändert sich mit ihm.', 'Appears next to the heading. "Website logo" shows the logo from the header of the page and changes with it.' ),
		'',
		'<div class="n4s-pv-in">' . n4s_consent_logo_picker( $o['logo'] ) . '</div>'
	);
	n4s_apps_ui_row(
		n4s_t( 'Knopf „Cookie-Einstellungen“ unten links', 'Button "Cookie settings" at the bottom left' ),
		n4s_t( 'Besucher müssen ihre Wahl jederzeit ändern können. Ohne diesen Knopf brauchen Sie den Shortcode [n4s_consent_settings] oder einen Link auf #n4s-consent, zum Beispiel in der Fußzeile.', 'Visitors must be able to change their choice at any time. Without this button you need the shortcode [n4s_consent_settings] or a link to #n4s-consent, for example in the footer.' ),
		n4s_apps_ui_switch( 'fab', $o['fab'], n4s_t( 'Cookie-Einstellungen', 'Cookie settings' ) )
	);
	n4s_apps_ui_row(
		n4s_t( 'Knopf nur als Icon', 'Button as icon only' ),
		n4s_t( 'Zeigt nur das Cookie-Symbol ohne Text. Beim Überfahren mit der Maus und für Screenreader bleibt „Cookie-Einstellungen“ erhalten. Auf dem Handy erscheint immer nur das Symbol.', 'Shows only the cookie icon without text. On mouse hover and for screen readers, "Cookie settings" is retained. On mobile phones only the icon is always shown.' ),
		n4s_apps_ui_switch( 'fab_icon', $o['fab_icon'], n4s_t( 'Nur Icon', 'Icon only' ) )
	);
	n4s_apps_ui_row(
		n4s_t( 'Cookie-Banner auch ohne gefundene Dienste zeigen', 'Show the cookie banner even without services found' ),
		n4s_t( 'Nur nötig, wenn Ihre Website Dienste nutzt, die der Scanner nicht sieht.', 'Only needed if your website uses services that the scanner does not see.' ),
		n4s_apps_ui_switch( 'always', $o['always'], n4s_t( 'Immer zeigen', 'Always show' ) )
	);
	n4s_apps_ui_row(
		n4s_t( 'Alle erneut fragen', 'Ask everyone again' ),
		sprintf( n4s_t( 'Bannerversion jetzt: %d. Sie steigt von selbst, wenn sich Text oder Dienste ändern; das Cookie-Banner erscheint dann bei allen Besuchern wieder.', 'Banner version now: %d. It increases by itself when the text or services change; the cookie banner then appears again for all visitors.' ), $o['ver'] ),
		n4s_apps_ui_switch( 'reask', 0, n4s_t( 'Beim Speichern erneut fragen', 'Ask again on save' ) )
	);
	echo '</div>';

	n4s_consent_scan_card(); // im Formular, aber ohne eigene Feldnamen: der Scanner speichert selbst
	n4s_consent_found_card();

	n4s_legal_card();
	echo '<div class="n4s-card"><h3>Google Consent Mode v2</h3>';
	n4s_apps_ui_row(
		n4s_t( 'Consent Mode ausgeben', 'Output consent mode' ),
		n4s_t( 'Setzt für Google-Dienste (Analytics, Ads, Tag Manager) alles auf „verweigert“, bis eine Wahl getroffen ist, und meldet die Wahl danach an Google. Nur nötig, wenn Sie Google-Dienste nutzen.', 'Sets everything to "denied" for Google services (Analytics, Ads, Tag Manager) until a choice is made and reports the choice to Google afterwards. Only needed if you use Google services.' ),
		n4s_apps_ui_switch( 'consent_mode', $o['consent_mode'], 'Consent Mode' )
	);
	echo '</div>';
	echo '<div class="n4s-card"><h3>' . esc_html( n4s_t( 'Protokoll', 'Log' ) ) . '</h3>';
	n4s_apps_ui_row(
		n4s_t( 'Einwilligungen protokollieren', 'Log consents' ),
		n4s_t( 'Speichert Zeit, Bannerversion und Auswahl als Nachweis, dazu eine Kurzkennung aus IP-Adresse und Browser, die täglich wechselt. Die IP-Adresse selbst wird nicht gespeichert. Erwähnen Sie das in der Datenschutzerklärung.', 'Stores time, banner version and choice as proof, plus a short ID derived from IP address and browser that changes daily. The IP address itself is not stored. Mention this in the privacy policy.' ),
		n4s_apps_ui_switch( 'log', $o['log'], n4s_t( 'Protokoll', 'Log' ) )
	);
	n4s_apps_ui_row(
		n4s_t( 'Aufbewahrung in Tagen', 'Retention in days' ),
		n4s_t( 'Ältere Einträge werden täglich gelöscht.', 'Older entries are deleted daily.' ),
		'<input type="number" name="log_days" min="1" max="3650" value="' . esc_attr( $o['log_days'] ) . '" class="small-text" aria-label="' . esc_attr( n4s_t( 'Aufbewahrung in Tagen', 'Retention in days' ) ) . '">'
	);
	n4s_apps_ui_row(
		n4s_t( 'Protokolleinträge', 'Log entries' ),
		sprintf( n4s_t( '%d Einträge gespeichert.', '%d entries stored.' ), n4s_consent_log_count() ),
		'<button type="submit" class="button" form="n4s-consent-export">' . esc_html( n4s_t( 'CSV exportieren', 'Export CSV' ) ) . '</button>'
	);
	echo '</div><div class="n4s-save">';
	submit_button( n4s_t( 'Speichern', 'Save' ), 'primary', 'submit', false );
	echo '</div></form>';
	n4s_legal_dialog();
	n4s_apps_form_head( 'n4s_consent_export', false, 'display:none', 'id="n4s-consent-export"' ); // eigenes Formular, der Button steht in der Karte „Protokoll“
	echo '</form>';
	echo '<p class="description" style="margin-top:14px">' . esc_html( n4s_t( 'Das ist ein Hilfsmittel, keine Rechtsberatung: Datenschutzerklärung und Einstellungen müssen zu den tatsächlich genutzten Diensten passen.', 'This is a tool, not legal advice: the privacy policy and settings must match the services actually used.' ) ) . '</p>';
}

/** Auswahl des Logos: Logo der Website (-1), Bild aus der Mediathek (ID) oder keins (0). */
function n4s_consent_logo_picker( $id ) {
	wp_enqueue_media();
	$site = n4s_login_logo();
	$url  = $id > 0 ? (string) wp_get_attachment_image_url( $id, 'medium' ) : ( $id < 0 ? $site : '' );
	$btn  = function ( $a, $label, $class = 'button', $show = true ) {
		return '<button type="button" class="' . esc_attr( $class ) . '" data-a="' . esc_attr( $a ) . '"' . ( $show ? '' : ' style="display:none"' ) . '>' . esc_html( $label ) . '</button>';
	};
	return '<span id="n4s-clogo" style="display:flex;align-items:center;gap:10px;flex-wrap:wrap" data-site="' . esc_url( $site ) . '" data-title="' . esc_attr( n4s_t( 'Logo auswählen', 'Choose logo' ) ) . '" data-button="' . esc_attr( n4s_t( 'Dieses Bild verwenden', 'Use this image' ) ) . '">'
		. '<img src="' . esc_url( $url ) . '" alt="" style="max-width:130px;max-height:48px;' . ( $url ? '' : 'display:none' ) . '"><b data-a="name"' . ( $id < 0 ? '' : ' style="display:none"' ) . '>' . esc_html( n4s_t( 'Logo der Website', 'Website logo' ) ) . '</b><input type="hidden" name="logo" value="' . esc_attr( $id ) . '">'
		. $btn( 'site', n4s_t( 'Logo der Website verwenden', 'Use website logo' ), 'button', $id >= 0 ) . $btn( 'pick', n4s_t( 'Bild auswählen', 'Choose image' ) ) . $btn( 'clear', n4s_t( 'Entfernen', 'Remove' ), 'button-link', 0 !== $id ) . '</span>'
		. '<script>(function(){var b=document.getElementById("n4s-clogo"),i=b.querySelector("img"),v=b.querySelector("input");function q(a){return b.querySelector("[data-a="+a+"]")}function vis(e,on){e.style.display=on?"":"none"}function set(id,u){v.value=id;v.dispatchEvent(new Event("change",{bubbles:true}));i.src=u;vis(i,u);vis(q("clear"),id);vis(q("name"),id<0);vis(q("site"),id>=0)}q("clear").addEventListener("click",function(){set(0,"")});q("site").addEventListener("click",function(){set(-1,b.dataset.site)});q("pick").addEventListener("click",function(){if(!window.wp||!wp.media)return;var f=wp.media({title:b.dataset.title,button:{text:b.dataset.button},library:{type:"image"},multiple:false});f.on("select",function(){var a=f.state().get("selection").first().toJSON();set(a.id,a.sizes&&a.sizes.medium?a.sizes.medium.url:a.url)});f.open()})})();</script>';
}
