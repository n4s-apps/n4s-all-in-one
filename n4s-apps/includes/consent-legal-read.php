<?php
/**
 * Datenschutz, Rechtstexte: Angaben aus einem vorhandenen Impressum und einer vorhandenen Datenschutzerklärung auslesen und
 * die Datenschutzerklärung mit den gefundenen Diensten abgleichen. Läuft nur auf dem eigenen Server, ändert keine Seite und
 * speichert keine Angaben: Der Dialog zeigt die Treffer als Vorschläge. Lieber nichts vorschlagen als etwas Falsches.
 */

defined( 'ABSPATH' ) || exit;

/** Veröffentlichte Seite mit Impressum (imprint) oder Datenschutzerklärung (privacy) finden: ID oder 0. */
function n4s_legal_find_page( $doc ) {
	$s = n4s_legal_state();
	$o = n4s_consent_opt();
	$c = array( (int) $s[ 'page_' . $doc ] );
	if ( 'privacy' === $doc ) {
		$c[] = '' !== $o['policy'] ? url_to_postid( $o['policy'] ) : 0;
		$c[] = (int) get_option( 'wp_page_for_privacy_policy' );
	} else {
		$c[] = '' !== $o['imprint'] ? url_to_postid( $o['imprint'] ) : 0;
	}
	foreach ( array_filter( $c ) as $id ) {
		if ( 'publish' === get_post_status( $id ) ) {
			return $id;
		}
	}
	$re = 'privacy' === $doc ? '/datenschutz|privacy/i' : '/impressum|imprint|legal[ -]notice/i';
	foreach ( get_pages( array( 'post_status' => 'publish' ) ) as $p ) {
		if ( preg_match( $re, $p->post_title . ' ' . $p->post_name ) ) {
			return (int) $p->ID;
		}
	}
	return 0;
}

/** Text und Linkziele aus HTML: array( Text mit einer Zeile je Absatz oder Umbruch, Links ). */
function n4s_legal_html_text( $html ) {
	$links = array();
	if ( ! class_exists( 'DOMDocument' ) ) {
		$html = preg_replace( '#<(script|style|noscript|nav|header|footer)\b.*?</\1>#is', '', $html );
		$text = wp_strip_all_tags( preg_replace( '#<br\s*/?>|</(p|div|li|h[1-6]|tr|td|section)>#i', "\n", $html ) );
		$text = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	} else {
		$dom = new DOMDocument();
		$old = libxml_use_internal_errors( true );
		$dom->loadHTML( '<?xml encoding="UTF-8">' . $html, LIBXML_NONET );
		libxml_clear_errors();
		libxml_use_internal_errors( $old );
		$xp = new DOMXPath( $dom );
		foreach ( iterator_to_array( $xp->query( '//script|//style|//noscript|//template|//nav|//form|//body/header|//body/footer|//*[@id="n4s-consent" or @id="main-header" or @id="main-footer" or @id="wpadminbar"]|//comment()' ) ) as $n ) {
			if ( $n->parentNode ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName
				$n->parentNode->removeChild( $n ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName
			}
		}
		foreach ( $xp->query( '//a[@href]' ) as $a ) {
			$h = $a->getAttribute( 'href' );
			if ( 0 === stripos( $h, 'mailto:' ) ) {
				$m = rawurldecode( strtok( substr( $h, 7 ), '?' ) );
				if ( is_email( $m ) ) {
					$a->textContent = $m; // phpcs:ignore WordPress.NamingConventions.ValidVariableName -- Adresse statt „E-Mail schreiben“ oder verschleierter Schreibweise.
				}
			} else {
				$links[] = $h;
			}
		}
		foreach ( $xp->query( '//br|//p|//div|//li|//h1|//h2|//h3|//h4|//h5|//h6|//tr|//td|//dt|//dd|//section|//article' ) as $n ) {
			$n->parentNode->insertBefore( $dom->createTextNode( "\n" ), $n ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName
			if ( 'br' !== $n->nodeName ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName
				$n->appendChild( $dom->createTextNode( "\n" ) );
			}
		}
		$root = $xp->query( '//main' )->item( 0 );
		$root = $root ? $root : $xp->query( '//*[@id="main-content" or @id="content"]' )->item( 0 );
		$text = $root ? $root->textContent : ( $dom->documentElement ? $dom->documentElement->textContent : '' ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName
	}
	return array( $text, $links );
}

/** Text vereinheitlichen: Leerzeichen, verschleierte E-Mail-Adressen, leere Zeilen. */
function n4s_legal_clean_text( $t ) {
	$t = str_replace( array( "\r", "\t" ), array( "\n", ' ' ), $t );
	$t = (string) preg_replace( '/[\x{200B}-\x{200D}\x{FEFF}\x{00AD}]/u', '', $t );
	$t = (string) preg_replace( '/[\x{00A0}\x{2007}\x{202F}\x{2009} ]+/u', ' ', $t );
	$t = (string) preg_replace( '/(?<=[\w.\-]) ?[\[({] ?(?:at|ät|æt) ?[\])}] ?(?=[\w\-])/iu', '@', $t );
	$t = (string) preg_replace( '/(@[\w.\-]*\w) ?[\[({] ?(?:dot|punkt|\.) ?[\])}] ?(?=[a-z])/iu', '$1.', $t );
	return implode( "\n", array_values( array_filter( array_map( 'trim', explode( "\n", $t ) ), 'strlen' ) ) );
}

/** Seite lesen, wie Besucher sie sehen (auch Page-Builder und Shortcodes), sonst den gespeicherten Inhalt: array( Text, Links ). */
function n4s_legal_page_text( $id ) {
	$post = get_post( $id );
	if ( ! $post || 'publish' !== $post->post_status ) {
		return array( '', array() );
	}
	$token = wp_generate_password( 32, false );
	set_transient( 'n4s_legal_read', $token, 2 * MINUTE_IN_SECONDS ); // lässt den Abruf an der Wartungsseite vorbei
	$r = n4s_consent_scan_fetch( (string) get_permalink( $post ), $token );
	delete_transient( 'n4s_legal_read' );
	$t = is_wp_error( $r ) ? array( '', array() ) : n4s_legal_html_text( $r[0] );
	if ( strlen( trim( $t[0] ) ) < 80 ) {
		$t = n4s_legal_html_text( (string) preg_replace( '/\[\/?[a-z][^\[\]]*\]/i', "\n", $post->post_content ) );
	}
	return array( n4s_legal_clean_text( $t[0] ), $t[1] );
}

/** Anschrift suchen: array( name, street, city ), fehlende Teile leer. */
function n4s_legal_read_address( $text ) {
	$plz   = '/^(?:(?:D|A|CH|DE|AT)[ \-–]+)?\d{4,5} +\p{Lu}[\p{L}.\-\/() ]{1,50}$/u';
	$lines = array();
	foreach ( explode( "\n", $text ) as $l ) { // einzeilige Anschriften an den Trennzeichen zerlegen
		if ( mb_strlen( $l ) < 200 && preg_match( '/\d{4,5} +\p{Lu}/u', $l ) ) {
			array_push( $lines, ...preg_split( '/ *[,|•·;] *| [–-] /u', $l ) );
		} else {
			$lines[] = $l;
		}
	}
	$street = '/^(?!.*(?:telefon|fax|https?:|@))\p{L}[\p{L}\d .\-\/\']* ?\d+ ?[a-z]?(?: ?[\-–\/+] ?\d+ ?[a-z]?)?$/iu';
	$head   = '/impressum|angaben|§|anschrift|adresse|verantwort|betreiber|anbieter|datenschutz|kontakt|herausgeber|:$|\.$(?<!e\.v\.|e\. v\.|e\.k\.|e\. k\.)/iu';
	foreach ( $lines as $i => $l ) {
		if ( $i < 1 || ! preg_match( $plz, $l ) || ! preg_match( $street, $lines[ $i - 1 ] ) ) {
			continue;
		}
		$name = array();
		for ( $j = $i - 2; $j >= 0 && $j > $i - 5; $j-- ) {
			$v = $lines[ $j ];
			if ( preg_match( $head, $v ) || mb_strlen( $v ) > 90 ) {
				break;
			}
			if ( ! preg_match( '/^c\/o\b/i', $v ) ) {
				array_unshift( $name, $v );
			}
		}
		$n = $name ? $name[0] : '';
		foreach ( $name as $v ) {
			if ( '' !== n4s_legal_read_form( $v ) ) {
				$n = $v;
				break;
			}
		}
		return array( trim( (string) preg_replace( '/^(?:Firma|Inhaber(?:in)?|Name):? +/iu', '', $n ) ), $lines[ $i - 1 ], trim( (string) preg_replace( '/^(?:D|DE)[ \-–]+/u', '', $l ) ) );
	}
	return array( '', '', '' );
}

/** Rechtsform aus einem Firmennamen (Schlüssel aus n4s_legal_forms() oder leer). */
function n4s_legal_read_form( $name ) {
	$re = array(
		'gmbhcokg' => 'GmbH *(?:&|und) *Co\.? *KG',
		'ug'       => 'UG\b|haftungsbeschränkt',
		'gmbh'     => 'g?GmbH\b',
		'gbr'      => 'GbR\b',
		'ohg'      => 'OHG\b',
		'kg'       => 'KG\b',
		'ag'       => 'AG\b',
		'verein'   => 'e\. ?V\.?(?!\p{L})',
		'ek'       => 'e\. ?K(?:fm|fr)?\.?(?!\p{L})',
	);
	foreach ( $re as $k => $r ) {
		if ( preg_match( '/(?<!\p{L})(?:' . $r . ')/u', $name ) ) {
			return $k;
		}
	}
	return '';
}

/** Personen- oder Firmenname, wie er hinter „Vertreten durch“ steht; sonst leer. */
function n4s_legal_read_person( $v ) {
	$v = trim( (string) preg_replace( '/^(?:(?:durch|den|die|der|das|dessen|deren|Herrn?|Frau|alleinigen?|einzelvertretungsberechtigten?|vertretungsberechtigten?|(?:Mitglieder des )?Vorstands?\w*|(?:geschäftsführende\w* )?Gesellschafter\w*|Geschäftsführ\w+|Inhaber\w*|1\.|Vorsitzende\w*)(?:\/-?in(?:nen)?)?[ :,]+)+/iu', '', trim( $v, " :\t" ) ) );
	$w = '(?:\p{Lu}[\p{L}\'’\-]*\.?|von|van|de|der|zu|&|und|GmbH|\([^)]{2,40}\))';
	return mb_strlen( $v ) < 160 && preg_match( '/^' . $w . '(?:,? ' . $w . ')+$/u', $v ) ? $v : '';
}

/** Wert hinter einer Beschriftung: Rest der Zeile, sonst die nächste Zeile. */
function n4s_legal_read_after( $text, $label, $max = 160 ) {
	if ( preg_match( '/^(?:' . $label . ')[ \/\-\p{L}()]*?(?:: *|\n| +(?=\S))([^\n]+)/imu', $text, $m ) ) {
		$v = trim( $m[1], ' :' );
		return mb_strlen( $v ) <= $max && ! preg_match( '/:$/', trim( $m[1] ) ) ? $v : '';
	}
	return '';
}

/** Angaben aus dem Text lesen. $doc: imprint oder privacy. Rückgabe: Feld => Wert (nur Treffer). */
function n4s_legal_parse( $text, $doc, array $links = array() ) {
	$o    = array();
	$area = $text;
	if ( 'privacy' === $doc ) { // Anschrift nur im Abschnitt des Verantwortlichen suchen, nicht beim Hoster oder bei Diensten
		$area = preg_match( '/^[^\n]*(?:verantwortliche(?:r|n)?\b|verantwortlich\b|controller)[^\n]*\n/imu', $text, $m, PREG_OFFSET_CAPTURE ) ? substr( $text, $m[0][1], 900 ) : '';
		$area = (string) preg_replace( '/\n[^\n]*datenschutzbeauftragt.*$/isu', '', function_exists( 'mb_scrub' ) ? mb_scrub( $area ) : $area );
	}
	list( $o['name'], $o['street'], $o['city'] ) = n4s_legal_read_address( $area );
	if ( preg_match( '/[\w.+\-]+@[\w\-]+(?:\.[\w\-]+)*\.[a-z]{2,}/iu', $area, $m ) ) {
		$o['mail'] = sanitize_email( $m[0] );
	}
	if ( preg_match( '/(?:Telefon(?:nummer)?|Tel|Phone|Fon|Mobil)\b\.? *:? *\n?((?:\+|\(?0)[\d ()\/.\-–]{5,24}\d)/iu', $area, $m ) ) {
		$o['phone'] = trim( $m[1] );
	}
	if ( 'imprint' === $doc ) {
		$o['form'] = n4s_legal_read_form( $o['name'] );
		if ( preg_match_all( '/^(?:gesetzlich )?(?:vertreten durch|vertretungsberechtigt\w*|vertretung|geschäftsführ\w+|vorstand|inhaber(?:in)?)\b([^\n]*)(?=((?:\n[^\n]+){0,4}))/imu', $text, $mm, PREG_SET_ORDER ) ) {
			foreach ( $mm as $m ) {
				$v = trim( $m[1], ' :' );
				if ( '' !== $v && ! preg_match( '/:$/', $m[1] ) ) {
					$v = n4s_legal_read_person( $v );
				} else { // Namen stehen in den nächsten Zeilen, je Zeile eine Person
					$p = array();
					foreach ( explode( "\n", trim( $m[2] ) ) as $l ) {
						$l = n4s_legal_read_person( $l );
						if ( '' === $l ) {
							break;
						}
						$p[] = $l;
					}
					$v = implode( ', ', $p );
				}
				if ( '' !== $v ) {
					$o['rep'] = $v;
					break;
				}
			}
		}
		if ( preg_match( '/\b(HR ?[AB]|VR|GnR|GsR|PR)(?:[ \-:.]|Nr\.?|Nummer)*(\d[\d ]{0,8}\d|\d)( ?[A-Z]{1,3}\b)?/u', $text, $n ) && preg_match( '/(?:Amtsgericht(?:s|es)?|Registergericht:?|AG)\s*:?\s*(?:Amtsgericht )?(\p{Lu}\p{L}+(?:[ \-](?:am|an der|im|bei|ob der|vor der|\(?\p{Lu}\p{Ll}+\)?|\(Oder\)))*)/u', $text, $c ) ) {
			$o['reg'] = 'Amtsgericht ' . trim( (string) preg_replace( '/ (?:Register|Handelsregister|Vereinsregister|Nummer|Registernummer).*$/u', '', $c[1] ) ) . ', ' . str_replace( ' ', '', $n[1] ) . ' ' . trim( $n[2] ) . ( isset( $n[3] ) ? ' ' . trim( $n[3] ) : '' );
		}
		if ( preg_match( '/\bDE ?\d(?:[ .]?\d){8}(?:-\d{5})?(?![ .]?\d)|\bATU ?\d{8}\b|\bCHE[ \-]?\d{3}\.?\d{3}\.?\d{3}(?: (?:MWST|TVA))?/u', $text, $m ) ) {
			$o['vat'] = preg_replace( '/[ .](?=\d)/', '', $m[0] );
		}
		$v              = n4s_legal_read_after( $text, '(?:Zuständige )?Aufsichtsbehörde' );
		$o['authority'] = preg_match( '/^\p{Lu}/u', $v ) && ! preg_match( '/datenschutz/iu', $v ) ? $v : '';
		$prof           = array();
		foreach ( array( 'Berufsbezeichnung' => '(?:Gesetzliche )?Berufsbezeichnung', 'Kammer' => '(?:Zuständige )?Kammer', 'Berufsrechtliche Regelungen' => 'Berufsrechtliche Regelungen|Es gelten folgende berufsrechtliche' ) as $l => $r ) {
			$v = n4s_legal_read_after( $text, $r, 400 );
			if ( '' !== $v ) {
				$prof[] = $l . ': ' . $v;
			}
		}
		$o['prof'] = implode( "\n", $prof );
		if ( preg_match( '/^[^\n]*§ ?(?:18|55)[^\n]*(?:MStV|RStV|Medienstaatsvertrag|Rundfunkstaatsvertrag)[^\n]*\n((?:[^\n]+\n?){1,4})/imu', $text, $m ) ) {
			$l = array();
			foreach ( explode( "\n", trim( $m[1] ) ) as $v ) {
				if ( mb_strlen( $v ) > 120 || preg_match( '/@|§|:$/u', $v ) ) {
					break;
				}
				$l[] = $v;
				if ( preg_match( '/\d{4,5} +\p{Lu}/u', $v ) ) {
					break;
				}
			}
			$v           = implode( ', ', $l );
			$o['editor'] = '' !== $v && preg_match( '/\d{4,5} +\p{Lu}/u', $v ) ? $v : ( $l ? n4s_legal_read_person( $l[0] ) : '' );
		}
		if ( preg_match( '/schlichtungsstelle/iu', $text ) && preg_match( '/(?:weder|nicht)\s[^.]{0,60}(?:bereit|verpflichtet|gewillt)|nehmen[^.]{0,120}nicht teil/iu', $text ) ) {
			$o['vsbg'] = 'nein';
		}
	} else {
		$form = 'GmbH *(?:&|und) *Co\. *KGa?A?|GmbH|AG|SE|KG|UG \(haftungsbeschränkt\)|Inc\.|LLC|Ltd\.?|Limited|S\.à r\.l\.|SAS';
		if ( preg_match( '/(?:hoster|hosting|hosten|gehostet|webhost)[^§]{0,700}?(?:Anbieter(?:in)? ist|gehostet (?:bei|von|durch)|Hoster(?: ist)?|Anbieter|Dienstleister(?:s)?|Unternehmens?|bei|von)\s*:?\s*(?:(?:der|die|dem|das|Firma|ist)\s+)*(\p{Lu}[\p{L}\d&+.\-]*(?: [\p{L}\d&+.\-]+){0,5}? (?:' . $form . '))(?!\p{L})([^\n]*(?:\n[^\n]{0,80}){0,3})/iu', $text, $m ) && preg_match( '/^\p{Lu}/u', $m[1] ) ) {
			$o['host'] = trim( $m[1] ) . ( preg_match( '/\d{4,5} +(\p{Lu}[\p{Ll}ß]+(?:[ \-](?:am|an der|\p{Lu}\p{Ll}+))*)/u', $m[2], $c ) ? ', ' . $c[1] : '' );
		}
		if ( preg_match( '/server-?\s?log|log-?files?|logdatei|server-?protokoll|zugriffsprotokoll/iu', $text, $m, PREG_OFFSET_CAPTURE ) ) {
			$num = array( 'einem' => 1, 'sieben' => 7, 'zehn' => 10, 'vierzehn' => 14, 'dreißig' => 30, 'zwei' => 2, 'drei' => 3, 'vier' => 4 );
			if ( preg_match( '/(?:nach|für|maximal|höchstens|bis zu|längstens|von|Dauer von)\s+(?:maximal |höchstens |spätestens |längstens )?(\d{1,3}|' . implode( '|', array_keys( $num ) ) . ')\s+(Tag|Woche)/iu', mb_strcut( $text, $m[0][1], 2500 ), $c ) ) {
				$n            = mb_strtolower( $c[1] );
				$o['logdays'] = (string) ( ( isset( $num[ $n ] ) ? $num[ $n ] : (int) $n ) * ( 'woche' === mb_strtolower( $c[2] ) ? 7 : 1 ) );
			}
		}
		if ( preg_match( '/^[^\n]{0,60}Datenschutzbeauftragte[^\n]{0,60}\n((?:[^\n]{2,90}\n){1,7})/imu', $text . "\n", $m ) && preg_match( '/^(.*?[\w.+\-]+@[\w.\-]+\.[a-z]{2,})/isu', $m[1], $c ) ) {
			$o['dpo'] = implode( ', ', preg_grep( '/^(?!.*\p{Ll}{3,}\.$)./u', explode( "\n", (string) preg_replace( '/,$/m', '', $c[1] ) ) ) ); // ohne ganze Sätze
		}
		$hit  = array();
		$all  = strtolower( $text . ' ' . implode( ' ', $links ) );
		$near = preg_match_all( '/(?:Landesbeauftragte|Landesamt für Datenschutz|Landeszentrum|Datenschutzzentrum|Beauftragte[rn]? für (?:den )?Datenschutz|Datenschutzbeauftragte[rn]?)[^\n]{0,120}/iu', $text, $mm ) ? implode( "\n", $mm[0] ) : '';
		foreach ( n4s_legal_authorities() as $k => $a ) {
			$name = 'st' === $k ? 'Sachsen-Anhalt' : ( 'sn' === $k ? '(?<!Nieder)Sachsen(?!-Anhalt)|Sächsische' : ( 'he' === $k ? 'Hessen|Hessische' : ( 'hh' === $k ? 'Hamburg' : ( 'be' === $k ? 'Berlin' : ( 'by' === $k ? 'Bayern|Bayerisches' : preg_quote( $a[0], '/' ) ) ) ) ) );
			if ( preg_match( '#(?<![\w.\-])(?:www\.)?' . preg_quote( preg_replace( '#^https://(www\.)?#', '', $a[2] ), '#' ) . '#', $all ) || preg_match( '/' . $name . '/u', $near ) ) {
				$hit[] = $k;
			}
		}
		if ( 1 === count( $hit ) ) { // bei mehreren Ländern (Liste aller Behörden) nichts vorschlagen
			$o['sa'] = $hit[0];
		}
		$o['f_contact']    = preg_match( '/Kontaktformular/iu', $text ) ? '1' : '';
		$o['f_newsletter'] = preg_match( '/^[^\n]{0,25}Newsletter[^\n]{0,25}$/imu', $text ) ? '1' : '';
	}
	return array_filter( array_map( 'strval', $o ), 'strlen' );
}

/** Schlüssel aller bekannten Dienste, die im Text genannt sind. */
function n4s_legal_mentioned( $text ) {
	$alias = array(
		'x-twitter'          => 'Twitter|X Corp|X Internet Unlimited',
		'google-ads'         => 'Google Ads|AdWords|AdSense|DoubleClick',
		'google-tag-manager' => 'Tag ?Manager',
		'microsoft-clarity'  => 'Clarity',
		'meta-pixel'         => '(?:Meta|Facebook)[ \-]?Pixel',
		'linkedin-insight'   => 'LinkedIn',
		'openstreetmap'      => 'Open ?Street ?Map',
		'matomo'             => 'Matomo|Piwik',
		'tiktok-pixel'       => 'TikTok',
		'google-maps'        => 'Google[ \-]?Maps',
	);
	$out   = array();
	foreach ( n4s_consent_services() as $k => $s ) {
		if ( preg_match( '/(?<!\p{L})(?:' . ( isset( $alias[ $k ] ) && ! $s['custom'] ? $alias[ $k ] : preg_quote( $s['name'], '/' ) ) . ')/iu', $text ) ) {
			$out[] = $k;
		}
	}
	return $out;
}

/** Datenschutzerklärung mit den Diensten abgleichen und das Ergebnis merken. Rückgabe: false, wenn die Seite keinen Text liefert. */
function n4s_legal_check( $id, $text = null ) {
	$text = null === $text ? n4s_legal_page_text( $id )[0] : $text;
	if ( strlen( $text ) < 80 ) {
		return false;
	}
	$s                 = n4s_legal_state();
	$s['page_privacy'] = (int) $id;
	$s['check']        = array( 'id' => (int) $id, 'time' => time(), 'keys' => n4s_legal_mentioned( $text ) );
	update_option( 'n4s_legal_state', $s, false );
	return true;
}

/** Gefundene Dienste, die laut letztem Abgleich in der Datenschutzerklärung fehlen. */
function n4s_legal_unmentioned() {
	$c = n4s_legal_state()['check'];
	return $c && 'publish' === get_post_status( $c['id'] ) ? array_diff_key( n4s_consent_active( true ), array_flip( $c['keys'] ) ) : array();
}

add_action(
	'wp_ajax_n4s_legal_read',
	function () {
		check_ajax_referer( 'n4s_legal_read' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( null, 403 );
		}
		$out  = array();
		$note = array();
		$read = 0;
		foreach ( array( 'imprint' => n4s_t( 'Impressum', 'Legal notice' ), 'privacy' => n4s_t( 'Datenschutzerklärung', 'Privacy policy' ) ) as $doc => $label ) {
			$id = isset( $_POST[ $doc ] ) ? absint( $_POST[ $doc ] ) : 0;
			if ( ! $id ) {
				continue;
			}
			list( $text, $links ) = n4s_legal_page_text( $id );
			if ( strlen( $text ) < 80 ) {
				$note[] = sprintf( n4s_t( '%s: Die Seite enthält keinen lesbaren Text.', '%s: The page contains no readable text.' ), $label );
				continue;
			}
			++$read;
			$hit = n4s_legal_parse( $text, $doc, $links );
			if ( isset( $out['city'] ) ) { // Anschrift nie aus zwei Seiten mischen
				unset( $hit['name'], $hit['street'], $hit['city'] );
			}
			$out                += $hit; // Treffer aus dem Impressum haben Vorrang
			$s                   = n4s_legal_state();
			$s[ 'page_' . $doc ] = $id;
			update_option( 'n4s_legal_state', $s, false );
			if ( 'privacy' === $doc && n4s_legal_check( $id, $text ) && n4s_legal_unmentioned() ) {
				$note[] = n4s_t( 'In der Datenschutzerklärung fehlen diese gefundenen Dienste: ', 'These services found are missing in the privacy policy: ' ) . implode( ', ', wp_list_pluck( n4s_legal_unmentioned(), 'name' ) ) . '.';
			}
		}
		if ( ! $read ) {
			wp_send_json_error( $note ? implode( ' ', $note ) : n4s_t( 'Bitte mindestens eine Seite auswählen.', 'Please select at least one page.' ) );
		}
		wp_send_json_success( array( 'fields' => (object) $out, 'note' => implode( ' ', $note ) ) );
	}
);
