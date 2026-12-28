<?php
/**
 * Datenschutz: Rechtstexte. Erstellt Entwürfe für Datenschutzerklärung und Impressum aus den gefundenen Diensten (Scanner,
 * Blocker), den Funktionen der Website und den Angaben aus dem Dialog (Option n4s_legal).
 * Regeln: Es entstehen immer neue Seiten im Status „Entwurf“, vorhandene Seiten werden nie geändert. Was fehlt oder geprüft
 * werden muss, steht als fetter Platzhalter in eckigen Klammern im Text. Die Texte sind deutsch (deutsches Recht).
 * Hilfsmittel, ersetzt keine Rechtsberatung.
 */

defined( 'ABSPATH' ) || exit;

/* ------------------------------------------------------------------ Angaben */

/** Rechtsformen: Schlüssel => array( Bezeichnung, braucht Vertretung, braucht Register ). */
function n4s_legal_forms() {
	return array(
		'einzel'   => array( n4s_t( 'Einzelunternehmen, Freiberuflich oder Privat', 'Sole proprietor, freelancer or private' ), 0, 0 ),
		'ek'       => array( 'e. K.', 0, 1 ),
		'gbr'      => array( 'GbR', 1, 0 ),
		'ohg'      => array( 'OHG', 1, 1 ),
		'kg'       => array( 'KG', 1, 1 ),
		'gmbhcokg' => array( 'GmbH & Co. KG', 1, 1 ),
		'gmbh'     => array( 'GmbH', 1, 1 ),
		'ug'       => array( 'UG (haftungsbeschränkt)', 1, 1 ),
		'ag'       => array( 'AG', 1, 1 ),
		'verein'   => array( 'e. V.', 1, 1 ),
		'andere'   => array( n4s_t( 'Andere', 'Other' ), 1, 0 ),
	);
}

/** Aufsichtsbehörden für Unternehmen je Bundesland: Name, Adresse der Website. */
function n4s_legal_authorities() {
	$l = array(
		'bw' => array( 'Baden-Württemberg', '', 'https://www.baden-wuerttemberg.datenschutz.de' ),
		'by' => array( 'Bayern', 'Bayerisches Landesamt für Datenschutzaufsicht', 'https://www.lda.bayern.de' ),
		'be' => array( 'Berlin', '', 'https://www.datenschutz-berlin.de' ),
		'bb' => array( 'Brandenburg', '', 'https://www.lda.brandenburg.de' ),
		'hb' => array( 'Bremen', '', 'https://www.datenschutz.bremen.de' ),
		'hh' => array( 'Hamburg', '', 'https://datenschutz-hamburg.de' ),
		'he' => array( 'Hessen', '', 'https://datenschutz.hessen.de' ),
		'mv' => array( 'Mecklenburg-Vorpommern', '', 'https://www.datenschutz-mv.de' ),
		'ni' => array( 'Niedersachsen', '', 'https://lfd.niedersachsen.de' ),
		'nw' => array( 'Nordrhein-Westfalen', '', 'https://www.ldi.nrw.de' ),
		'rp' => array( 'Rheinland-Pfalz', '', 'https://www.datenschutz.rlp.de' ),
		'sl' => array( 'Saarland', 'Unabhängiges Datenschutzzentrum Saarland', 'https://www.datenschutz.saarland.de' ),
		'sn' => array( 'Sachsen', '', 'https://www.datenschutz.sachsen.de' ),
		'st' => array( 'Sachsen-Anhalt', '', 'https://datenschutz.sachsen-anhalt.de' ),
		'sh' => array( 'Schleswig-Holstein', 'Unabhängiges Landeszentrum für Datenschutz Schleswig-Holstein', 'https://www.datenschutzzentrum.de' ),
		'th' => array( 'Thüringen', '', 'https://www.tlfdi.de' ),
	);
	foreach ( $l as $k => $v ) {
		$l[ $k ][1] = '' !== $v[1] ? $v[1] : 'Datenschutzaufsichtsbehörde des Landes ' . $v[0];
	}
	return $l;
}

/**
 * Fragen des Dialogs: Schritt => array( Titel, Felder ). Feld: Schlüssel => array( Bezeichnung, Hinweis, Art, Auswahl ).
 * Arten: text, email, area, check, select.
 */
function n4s_legal_steps() {
	$form = array( '' => n4s_t( 'Bitte wählen', 'Please choose' ) ) + array_map( 'current', n4s_legal_forms() );
	$sa   = array( '' => n4s_t( 'Bitte wählen', 'Please choose' ) ) + array_map( 'current', n4s_legal_authorities() ) + array( 'andere' => n4s_t( 'Andere (unten eintragen)', 'Other (enter below)' ) );
	return array(
		array(
			n4s_t( 'Wer betreibt die Website?', 'Who runs the website?' ),
			array(
				'form'    => array( n4s_t( 'Rechtsform', 'Legal form' ), '', 'select', $form ),
				'name'    => array( n4s_t( 'Name', 'Name' ), n4s_t( 'Firma mit Rechtsform oder Vor- und Nachname.', 'Company including legal form, or first and last name.' ), 'text' ),
				'rep'     => array( n4s_t( 'Vertreten durch', 'Represented by' ), n4s_t( 'Vor- und Nachname, zum Beispiel Geschäftsführung oder Vorstand. Bei Einzelunternehmen leer lassen.', 'First and last name, for example management or board. Leave empty for sole proprietors.' ), 'text' ),
				'street'  => array( n4s_t( 'Straße und Hausnummer', 'Street and number' ), n4s_t( 'Ein Postfach reicht nicht.', 'A PO box is not sufficient.' ), 'text' ),
				'city'    => array( n4s_t( 'PLZ und Ort', 'Postcode and city' ), '', 'text' ),
				'country' => array( n4s_t( 'Land', 'Country' ), '', 'text' ),
				'mail'    => array( n4s_t( 'E-Mail', 'Email' ), '', 'email' ),
				'phone'   => array( n4s_t( 'Telefon', 'Phone' ), n4s_t( 'Empfohlen, bei Verkauf an Verbraucher erforderlich.', 'Recommended, required when selling to consumers.' ), 'text' ),
			),
		),
		array(
			n4s_t( 'Register, Steuer und Beruf', 'Register, tax and profession' ),
			array(
				'reg'       => array( n4s_t( 'Registergericht und Nummer', 'Register court and number' ), n4s_t( 'Zum Beispiel: Amtsgericht Musterstadt, HRB 12345. Leer, wenn kein Eintrag besteht.', 'For example: Amtsgericht Musterstadt, HRB 12345. Empty if not registered.' ), 'text' ),
				'vat'       => array( n4s_t( 'USt-IdNr. oder Wirtschafts-IdNr.', 'VAT ID or business ID' ), n4s_t( 'Nur, wenn vorhanden. Die normale Steuernummer gehört nicht ins Impressum.', 'Only if available. The normal tax number does not belong in the legal notice.' ), 'text' ),
				'authority' => array( n4s_t( 'Zuständige Aufsichtsbehörde', 'Competent supervisory authority' ), n4s_t( 'Nur bei Tätigkeiten mit behördlicher Zulassung, zum Beispiel Makler oder Gastgewerbe.', 'Only for activities that require an official licence, for example brokers or hospitality.' ), 'text' ),
				'prof'      => array( n4s_t( 'Reglementierter Beruf', 'Regulated profession' ), n4s_t( 'Nur bei Berufen wie Arzt, Anwältin oder Architekt: Berufsbezeichnung und Staat der Verleihung, Kammer, berufsrechtliche Regelungen mit Fundstelle.', 'Only for professions such as doctor, lawyer or architect: title and awarding state, chamber, professional rules and where to find them.' ), 'area' ),
				'editor'    => array( n4s_t( 'Verantwortlich für redaktionelle Inhalte', 'Responsible for editorial content' ), n4s_t( 'Nur bei Blog, News oder Magazin: Vor- und Nachname und Anschrift (§ 18 Abs. 2 MStV).', 'Only for a blog, news or magazine: first and last name and address (§ 18 (2) MStV).' ), 'text' ),
				'no_editor' => array( n4s_t( 'Keine redaktionellen Inhalte', 'No editorial content' ), n4s_t( 'Wenn die Beiträge nur eigene Angebote oder Hinweise enthalten. Schaltet den Hinweis zur verantwortlichen Person aus.', 'If the posts only contain your own offers or notices. Turns off the note about the responsible person.' ), 'check' ),
				'vsbg'      => array(
					n4s_t( 'Verbraucherschlichtung', 'Consumer dispute resolution' ),
					n4s_t( 'Pflicht bei Verträgen mit Verbrauchern und mehr als zehn Beschäftigten.', 'Required for contracts with consumers and more than ten employees.' ),
					'select',
					array( '' => n4s_t( 'Kein Hinweis', 'No notice' ), 'nein' => n4s_t( 'Keine Teilnahme', 'No participation' ), 'ja' => n4s_t( 'Bereit zur Teilnahme', 'Willing to participate' ) ),
				),
			),
		),
		array(
			n4s_t( 'Hosting und Datenschutz', 'Hosting and privacy' ),
			array(
				'host'     => array( n4s_t( 'Hoster der Website', 'Hosting provider' ), n4s_t( 'Name und Ort, zum Beispiel aus der Rechnung.', 'Name and city, for example from the invoice.' ), 'text' ),
				'avv'      => array( n4s_t( 'Vertrag zur Auftragsverarbeitung mit dem Hoster abgeschlossen', 'Data processing agreement with the host concluded' ), n4s_t( 'Meist im Kundenbereich des Hosters. Pflicht, wenn der Hoster Daten in Ihrem Auftrag verarbeitet.', 'Usually in the customer area of the host. Mandatory if the host processes data on your behalf.' ), 'check' ),
				'logdays'  => array( n4s_t( 'Speicherdauer der Server-Protokolle in Tagen', 'Retention of server logs in days' ), n4s_t( 'Steht in den Einstellungen oder Hilfeseiten des Hosters.', 'See the settings or help pages of the host.' ), 'text' ),
				'dpo'      => array( n4s_t( 'Datenschutzbeauftragte Person', 'Data protection officer' ), n4s_t( 'Nur, wenn benannt: Name oder Funktion, Anschrift, E-Mail.', 'Only if appointed: name or function, address, email.' ), 'text' ),
				'sa'       => array( n4s_t( 'Bundesland des Unternehmenssitzes', 'Federal state of the registered office' ), n4s_t( 'Bestimmt die Aufsichtsbehörde für Beschwerden.', 'Determines the supervisory authority for complaints.' ), 'select', $sa ),
				'sa_other' => array( n4s_t( 'Andere Aufsichtsbehörde', 'Other supervisory authority' ), n4s_t( 'Nur außerhalb Deutschlands oder für Kirchen und Behörden.', 'Only outside Germany or for churches and public bodies.' ), 'text' ),
			),
		),
		array(
			n4s_t( 'Funktionen und weitere Dienste', 'Features and other services' ),
			array(
				'f_contact'    => array( n4s_t( 'Kontaktformular', 'Contact form' ), '', 'check' ),
				'f_comments'   => array( n4s_t( 'Kommentare', 'Comments' ), '', 'check' ),
				'f_register'   => array( n4s_t( 'Benutzerkonten für Besucher', 'User accounts for visitors' ), '', 'check' ),
				'f_shop'       => array( n4s_t( 'Shop', 'Shop' ), '', 'check' ),
				'f_newsletter' => array( n4s_t( 'Newsletter', 'Newsletter' ), '', 'check' ),
				'newsletter'   => array( n4s_t( 'Anbieter des Newsletters', 'Newsletter provider' ), n4s_t( 'Name und Land. Leer beim Versand über den eigenen Server.', 'Name and country. Empty if sent from your own server.' ), 'text' ),
				'extra'        => array( n4s_t( 'Weitere Dienste', 'Other services' ), n4s_t( 'Was der Scanner nicht sieht, zum Beispiel Terminbuchung, Zahlung oder Chat. Eine Zeile je Dienst: Name | Zweck | Anbieter und Land', 'What the scanner does not see, for example booking, payment or chat. One line per service: name | purpose | provider and country' ), 'area' ),
			),
		),
	);
}

/** Funktionen der Website erkennen (Vorauswahl im Dialog). */
function n4s_legal_detect() {
	global $wpdb;
	$dirs = array_map(
		function ( $p ) {
			return strtok( (string) $p, '/' );
		},
		(array) get_option( 'active_plugins', array() )
	);
	$has  = function ( array $slugs ) use ( $dirs ) {
		return (bool) array_intersect( $slugs, $dirs );
	};
	$form = $has( array( 'contact-form-7', 'wpforms-lite', 'wpforms', 'gravityforms', 'ninja-forms', 'formidable', 'forminator', 'fluentform' ) );
	if ( ! $form ) { // Kontaktformular von Divi steckt im Seiteninhalt
		$form = (bool) $wpdb->get_var( "SELECT 1 FROM {$wpdb->posts} WHERE post_status = 'publish' AND ( post_content LIKE '%[et\\_pb\\_contact\\_form%' OR post_content LIKE '%wp:divi/contact-form%' ) LIMIT 1" ); // phpcs:ignore WordPress.DB
	}
	return array(
		'f_contact'    => (int) $form,
		'f_comments'   => (int) (bool) $wpdb->get_var( "SELECT 1 FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type = 'post' AND comment_status = 'open' LIMIT 1" ), // phpcs:ignore WordPress.DB
		'f_register'   => (int) (bool) get_option( 'users_can_register' ),
		'f_shop'       => (int) class_exists( 'WooCommerce' ),
		'f_newsletter' => (int) $has( array( 'mailpoet', 'newsletter', 'mailchimp-for-wp', 'cleverreach-wp' ) ),
	);
}

/** Gespeicherte Angaben; vor dem ersten Speichern mit Vorschlägen. */
function n4s_legal_data() {
	$d = get_option( 'n4s_legal', array() );
	$d = is_array( $d ) ? $d : array();
	$o = array();
	foreach ( n4s_legal_steps() as $s ) {
		foreach ( $s[1] as $k => $f ) {
			$o[ $k ] = isset( $d[ $k ] ) ? $d[ $k ] : ( 'check' === $f[2] ? 0 : '' );
		}
	}
	if ( ! $d ) {
		$o = array_merge( $o, n4s_legal_detect(), array( 'country' => 'Deutschland' ) );
	}
	return $o;
}

/** Fehlende Pflichtangaben: Schlüssel => Bezeichnung. $doc: privacy, imprint oder leer (beide). */
function n4s_legal_missing( $doc = '' ) {
	$d    = n4s_legal_data();
	$form = n4s_legal_forms();
	$need = array( 'name', 'street', 'city', 'mail' );
	if ( 'privacy' !== $doc ) {
		$need[] = 'form';
		if ( isset( $form[ $d['form'] ] ) ) {
			if ( $form[ $d['form'] ][1] ) {
				$need[] = 'rep';
			}
			if ( $form[ $d['form'] ][2] ) {
				$need[] = 'reg';
			}
		}
	}
	if ( 'imprint' !== $doc ) {
		array_push( $need, 'host', 'logdays', 'sa' );
		if ( 'andere' === $d['sa'] ) {
			$need[] = 'sa_other';
		}
	}
	$out = array();
	foreach ( n4s_legal_steps() as $s ) {
		foreach ( $s[1] as $k => $f ) {
			if ( in_array( $k, $need, true ) && '' === (string) $d[ $k ] ) {
				$out[ $k ] = $f[0];
			}
		}
	}
	return $out;
}

/** Veröffentlichte Beiträge zählen, ohne geschützte und ohne den Beispielbeitrag von WordPress. */
function n4s_legal_posts() {
	global $wpdb;
	static $n = null;
	if ( null === $n ) {
		$n = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'post' AND post_status = 'publish' AND post_password = '' AND NOT ( ID = 1 AND post_name IN ( 'hallo-welt', 'hello-world' ) )" ); // phpcs:ignore WordPress.DB
	}
	return $n;
}

/** Kann eine verantwortliche Person nach § 18 Abs. 2 MStV nötig sein? Beiträge vorhanden und nicht als „nicht redaktionell“ vermerkt. */
function n4s_legal_editor_need() {
	return ! n4s_legal_data()['no_editor'] && n4s_legal_posts() > 0;
}

/** Zeile der Karte: Überprüfung zur verantwortlichen Person für redaktionelle Inhalte. */
function n4s_legal_editor_row() {
	$d    = n4s_legal_data();
	$n    = n4s_legal_posts();
	$open = '' === $d['editor'] && n4s_legal_editor_need();
	if ( '' !== $d['editor'] ) {
		$t = n4s_t( 'Hinterlegt: ', 'Entered: ' ) . $d['editor'];
	} elseif ( $open ) {
		$t = ( 1 === $n ? n4s_t( 'Ihre Website hat 1 veröffentlichten Beitrag.', 'Your website has 1 published post.' ) : sprintf( n4s_t( 'Ihre Website hat %s veröffentlichte Beiträge.', 'Your website has %s published posts.' ), number_format_i18n( $n ) ) )
			. ' ' . n4s_t( 'Bei redaktionellen Inhalten wie Blog, News oder Magazin gehört eine verantwortliche Person mit Name und Anschrift ins Impressum (§ 18 Abs. 2 MStV). Trifft das nicht zu, schalten Sie unter „Prüfen“ den Schalter „Keine redaktionellen Inhalte“ ein.', 'For editorial content such as a blog, news or magazine, the legal notice must name a responsible person with address (§ 18 (2) MStV). If this does not apply, switch on "No editorial content" under "Check".' );
	} elseif ( $d['no_editor'] ) {
		$t = n4s_t( 'Als „Keine redaktionellen Inhalte“ vermerkt.', 'Marked as "No editorial content".' );
	} else {
		$t = n4s_t( 'Keine veröffentlichten Beiträge gefunden, die Angabe ist in der Regel nicht nötig.', 'No published posts found, this detail is usually not required.' );
	}
	n4s_apps_ui_row(
		n4s_t( 'Verantwortlich für redaktionelle Inhalte', 'Responsible for editorial content' ),
		$t,
		$open ? '<button type="button" class="button n4s-legal-open" data-f="editor">' . esc_html( n4s_t( 'Prüfen', 'Check' ) ) . '</button>' : ''
	);
}

/** Zustand der Texte: zuletzt angelegte Entwürfe und die Dienste, die der Datenschutztext kennt. */
function n4s_legal_state() {
	$s = get_option( 'n4s_legal_state', array() );
	return array_merge( array( 'privacy' => 0, 'imprint' => 0, 'time' => 0, 'keys' => array(), 'page_privacy' => 0, 'page_imprint' => 0, 'check' => array(), 'check_imprint' => array() ), is_array( $s ) ? $s : array() );
}

/** Dienste, die nach dem Erstellen der Datenschutzerklärung dazugekommen sind. */
function n4s_legal_new_services() {
	$s = n4s_legal_state();
	return $s['time'] ? array_diff_key( n4s_consent_active( true ), array_flip( $s['keys'] ) ) : array();
}

/* ------------------------------------------------------------------ Textbausteine */

/** Bausteine für Seiteninhalt (Block-Editor; andere Editoren zeigen dasselbe HTML). Texte müssen fertiges HTML sein. */
function n4s_legal_h( $text, $level = 2 ) {
	return '<!-- wp:heading' . ( 2 === $level ? '' : ' {"level":' . $level . '}' ) . " -->\n<h" . $level . ' class="wp-block-heading">' . esc_html( $text ) . '</h' . $level . ">\n<!-- /wp:heading -->\n\n";
}
function n4s_legal_p( $html ) {
	if ( '' === trim( $html ) ) {
		return '';
	}
	return "<!-- wp:paragraph -->\n<p>" . $html . "</p>\n<!-- /wp:paragraph -->\n\n";
}
function n4s_legal_ul( array $items ) {
	$h = '';
	foreach ( $items as $i ) {
		$h .= "<!-- wp:list-item -->\n<li>" . $i . "</li>\n<!-- /wp:list-item -->\n";
	}
	return "<!-- wp:list -->\n<ul class=\"wp-block-list\">" . $h . "</ul>\n<!-- /wp:list -->\n\n";
}
/** Platzhalter für fehlende Angaben und Prüfpunkte; leer, wenn der Text direkt auf der Website erscheint (n4s_legal_auto). */
function n4s_legal_todo( $text ) {
	return ! empty( $GLOBALS['n4s_legal_public'] ) ? '' : '<strong>[' . esc_html( $text ) . ']</strong>';
}
/** Angabe oder Platzhalter. */
function n4s_legal_val( array $d, $key, $label ) {
	return '' !== (string) $d[ $key ] ? nl2br( esc_html( $d[ $key ] ), false ) : n4s_legal_todo( 'Bitte ergänzen: ' . $label );
}

/** Anschrift und Kontakt, gemeinsam für beide Texte. */
function n4s_legal_address( array $d ) {
	$l = array( n4s_legal_val( $d, 'name', 'Name' ), n4s_legal_val( $d, 'street', 'Straße und Hausnummer' ), n4s_legal_val( $d, 'city', 'PLZ und Ort' ) );
	if ( '' !== $d['country'] ) {
		$l[] = esc_html( $d['country'] );
	}
	return implode( '<br>', $l );
}
function n4s_legal_contact( array $d ) {
	$l = array( 'E-Mail: ' . ( is_email( $d['mail'] ) ? '<a href="mailto:' . esc_attr( $d['mail'] ) . '">' . esc_html( $d['mail'] ) . '</a>' : n4s_legal_todo( 'Bitte ergänzen: E-Mail' ) ) );
	if ( '' !== $d['phone'] ) {
		$l[] = 'Telefon: ' . esc_html( $d['phone'] );
	}
	return implode( '<br>', $l );
}

/** Anbieter der bekannten Dienste: Schlüssel => array( Firma und Land, Zweck, Datenschutzhinweise ). */
function n4s_legal_providers() {
	$google = 'Google Ireland Limited, Irland';
	$gp     = 'https://policies.google.com/privacy';
	$meta   = 'Meta Platforms Ireland Limited, Irland';
	return array(
		'youtube'            => array( $google, 'Wiedergabe von Videos', $gp ),
		'vimeo'              => array( 'Vimeo.com, Inc., USA', 'Wiedergabe von Videos', 'https://vimeo.com/privacy' ),
		'google-maps'        => array( $google, 'Anzeige von Karten und Anfahrt', $gp ),
		'openstreetmap'      => array( 'OpenStreetMap Foundation, Vereinigtes Königreich', 'Anzeige von Karten', 'https://osmfoundation.org/wiki/Privacy_Policy' ),
		'spotify'            => array( 'Spotify AB, Schweden', 'Wiedergabe von Musik und Podcasts', 'https://www.spotify.com/legal/privacy-policy/' ),
		'soundcloud'         => array( 'SoundCloud Global Limited & Co. KG, Deutschland', 'Wiedergabe von Musik und Podcasts', 'https://soundcloud.com/pages/privacy' ),
		'instagram'          => array( $meta, 'Anzeige von Beiträgen aus Instagram', 'https://privacycenter.instagram.com/policy' ),
		'tiktok'             => array( 'TikTok Technology Limited, Irland', 'Anzeige von Videos aus TikTok', 'https://www.tiktok.com/legal/privacy-policy-eea' ),
		'x-twitter'          => array( 'X Internet Unlimited Company, Irland', 'Anzeige von Beiträgen aus X', 'https://x.com/privacy' ),
		'google-ads'         => array( $google, 'Anzeige von Werbung und Messung ihres Erfolgs', $gp ),
		'google-analytics'   => array( $google, 'statistische Auswertung der Nutzung unserer Website', $gp ),
		'google-tag-manager' => array( $google, 'Verwaltung und Laden weiterer Dienste, zum Beispiel zur Statistik', $gp ),
		'matomo'             => array( '', 'statistische Auswertung der Nutzung unserer Website', '' ),
		'hotjar'             => array( '', 'Auswertung, wie Besucher einzelne Seiten bedienen', 'https://www.hotjar.com/legal/policies/privacy/' ),
		'microsoft-clarity'  => array( 'Microsoft Ireland Operations Limited, Irland', 'Auswertung, wie Besucher einzelne Seiten bedienen', 'https://privacy.microsoft.com/privacystatement' ),
		'meta-pixel'         => array( $meta, 'Messung und Ausrichtung von Werbung', 'https://www.facebook.com/privacy/policy' ),
		'linkedin-insight'   => array( 'LinkedIn Ireland Unlimited Company, Irland', 'Messung und Ausrichtung von Werbung', 'https://www.linkedin.com/legal/privacy-policy' ),
		'tiktok-pixel'       => array( 'TikTok Technology Limited, Irland', 'Messung und Ausrichtung von Werbung', 'https://www.tiktok.com/legal/privacy-policy-eea' ),
		'pinterest'          => array( 'Pinterest Europe Limited, Irland', 'Messung und Ausrichtung von Werbung und Anzeige von Pins', 'https://policy.pinterest.com/privacy-policy' ),
	);
}

/** Absatz zu einem Dienst. */
function n4s_legal_service( $key, array $s ) {
	$p    = n4s_legal_providers();
	$i    = isset( $p[ $key ] ) && ! $s['custom'] ? $p[ $key ] : null;
	$zw   = array( 'media' => 'Einbindung externer Inhalte', 'statistics' => 'statistische Auswertung der Nutzung unserer Website', 'marketing' => 'Anzeige und Auswertung von Werbung', 'functional' => 'Bereitstellung von Komfortfunktionen' );
	$data = array(
		'media'      => 'Beim Laden werden Ihre IP-Adresse, Angaben zu Browser und Gerät und die Adresse der besuchten Seite an den Anbieter übertragen. Er kann dabei Cookies setzen und die Daten mit einem bei ihm bestehenden Konto verknüpfen.',
		'statistics' => 'Verarbeitet werden zum Beispiel aufgerufene Seiten, Verweildauer, Herkunft, Angaben zu Browser und Gerät, die IP-Adresse und Kennungen in Cookies.',
		'marketing'  => 'Verarbeitet werden zum Beispiel aufgerufene Seiten, Klicks auf Anzeigen, Angaben zu Browser und Gerät, die IP-Adresse und Kennungen in Cookies. Der Anbieter kann Sie damit auf anderen Websites wiedererkennen.',
		'functional' => 'Beim Laden werden Ihre IP-Adresse und Angaben zu Browser und Gerät an den Anbieter übertragen.',
	);
	$cat  = isset( $data[ $s['cat'] ] ) ? $s['cat'] : 'functional';
	$h    = n4s_legal_h( $s['name'], 3 );
	if ( $i && '' !== $i[0] ) {
		$by = 'Anbieter: ' . esc_html( $i[0] ) . '.';
	} elseif ( 'matomo' === $key ) {
		$by = n4s_legal_todo( 'Bitte prüfen: Läuft Matomo auf dem eigenen Server oder bei einem Anbieter? Anbieter ergänzen.' );
	} else {
		$by = n4s_legal_todo( 'Bitte ergänzen: Firma und Land des Anbieters' );
	}
	$for = $i ? esc_html( $i[1] ) : ( 'necessary' === $s['cat'] ? n4s_legal_todo( 'Bitte ergänzen: Zweck' ) : esc_html( $zw[ $cat ] ) );
	$h  .= n4s_legal_p( trim( $by . ( '' !== $for ? ' Zweck: ' . $for . '. ' : ' ' ) . $data[ $cat ] ) );
	if ( 'necessary' === $s['cat'] ) {
		$h .= n4s_legal_p( 'Der Dienst wird ohne Einwilligung geladen, weil er für den Betrieb der Website unbedingt erforderlich ist. Rechtsgrundlagen: Art. 6 Abs. 1 Buchst. f DSGVO und § 25 Abs. 2 Nr. 2 TDDDG. ' . n4s_legal_todo( 'Bitte prüfen: Begründen Sie kurz, warum der Dienst unbedingt nötig ist. Sonst braucht er eine Einwilligung.' ) );
	} else {
		$h .= n4s_legal_p( 'Der Dienst wird erst geladen, wenn Sie einwilligen. Rechtsgrundlagen: Ihre Einwilligung nach Art. 6 Abs. 1 Buchst. a DSGVO und § 25 Abs. 1 TDDDG. Sie können sie jederzeit für die Zukunft widerrufen.' );
	}
	$more = $s['third'] ? 'Der Anbieter kann Daten auch außerhalb der Europäischen Union verarbeiten, siehe Abschnitt „Übermittlung in Drittländer“. ' : '';
	if ( $i && '' !== $i[2] ) {
		$more .= 'Einzelheiten und Speicherdauer: <a href="' . esc_url( $i[2] ) . '" rel="noopener nofollow">Datenschutzhinweise von ' . esc_html( $s['provider'] ) . '</a>.';
	} else {
		$more .= n4s_legal_todo( 'Bitte ergänzen: Speicherdauer und Link zu den Datenschutzhinweisen' );
	}
	return $h . n4s_legal_p( $more );
}

/** Absätze zum Cookie-Banner von n4s und zum Protokoll. */
function n4s_legal_banner_text() {
	$co = n4s_consent_opt();
	$h  = n4s_legal_p( 'Ihre Auswahl im Cookie-Banner speichert das Cookie „n4s_consent“ für 180 Tage. Sie können sie jederzeit ändern oder widerrufen: über „Cookie-Einstellungen“ auf dieser Website oder <a href="#n4s-consent">direkt hier</a>.' );
	if ( $co['log'] ) {
		$h .= n4s_legal_p( 'Um Einwilligungen nachweisen zu können (Art. 7 Abs. 1 DSGVO), speichern wir Zeitpunkt, Fassung des Cookie-Banners und Ihre Auswahl, dazu eine Kurzkennung aus IP-Adresse und Browser, die täglich wechselt. Die IP-Adresse selbst speichern wir dabei nicht. Rechtsgrundlage ist Art. 6 Abs. 1 Buchst. c DSGVO. Die Einträge löschen wir nach ' . (int) $co['log_days'] . ' Tagen.' );
	}
	return $h;
}

/** Abschnitt zu Drittländern. */
function n4s_legal_third_text() {
	return n4s_legal_h( 'Übermittlung in Drittländer' ) . n4s_legal_p( 'Einige Anbieter können Daten außerhalb der Europäischen Union verarbeiten, zum Beispiel in den USA. Besteht für das Land ein Angemessenheitsbeschluss der EU-Kommission, der den Anbieter erfasst, ist er die Grundlage der Übermittlung (Art. 45 DSGVO). Sonst stützen sich die Anbieter in der Regel auf Standardvertragsklauseln der EU-Kommission (Art. 46 DSGVO). Welche Grundlage gilt und wo Sie eine Kopie erhalten, steht in den verlinkten Datenschutzhinweisen. ' . n4s_legal_todo( 'Bitte prüfen: Grundlage je Anbieter' ) );
}

/** Datenschutzerklärung als Seiteninhalt. */
function n4s_legal_privacy() {
	$d     = n4s_legal_data();
	$co    = n4s_consent_opt();
	$other = n4s_consent_other_plugin();
	$act   = n4s_consent_active( true );
	$res   = n4s_consent_scan_result();
	$third = (bool) array_filter( wp_list_pluck( $act, 'third' ) );
	$ask   = (bool) n4s_consent_active();
	$f     = 'Art. 6 Abs. 1 Buchst. f DSGVO';
	$b     = 'Art. 6 Abs. 1 Buchst. b DSGVO';

	$h  = n4s_legal_p( n4s_legal_todo( 'Entwurf von n4s vom ' . wp_date( 'd.m.Y' ) . '. Er ersetzt keine Rechtsberatung. Bitte alle Stellen in eckigen Klammern bearbeiten, den Text fachkundig prüfen lassen und diesen Absatz vor dem Veröffentlichen löschen.' ) );
	$h .= n4s_legal_p( 'Hier erfahren Sie, welche personenbezogenen Daten wir verarbeiten, wenn Sie diese Website besuchen, und welche Rechte Sie haben.' );

	$h .= n4s_legal_h( 'Verantwortlich' ) . n4s_legal_p( n4s_legal_address( $d ) ) . n4s_legal_p( n4s_legal_contact( $d ) );
	if ( '' !== $d['dpo'] ) {
		$h .= n4s_legal_h( 'Datenschutzbeauftragte Person' ) . n4s_legal_p( esc_html( $d['dpo'] ) );
	}

	$h .= n4s_legal_h( 'Hosting und Server-Protokolle' );
	$h .= n4s_legal_p( 'Diese Website wird gehostet bei: ' . n4s_legal_val( $d, 'host', 'Name und Ort des Hosters' ) . '. Beim Aufruf jeder Seite verarbeitet der Server automatisch Ihre IP-Adresse, Datum und Uhrzeit, die aufgerufene Adresse, die übertragene Datenmenge, die zuvor besuchte Seite sowie Angaben zu Browser und Betriebssystem.' );
	$h .= n4s_legal_p( 'Das ist nötig, um die Website auszuliefern, Fehler zu finden und Angriffe abzuwehren. Darin liegt unser berechtigtes Interesse (' . $f . '). Die Protokolle werden ' . ( '' !== $d['logdays'] ? ( ctype_digit( $d['logdays'] ) ? 'nach ' . esc_html( $d['logdays'] ) . ( '1' === $d['logdays'] ? ' Tag' : ' Tagen' ) : esc_html( $d['logdays'] ) ) : n4s_legal_todo( 'Bitte ergänzen: Speicherdauer' ) ) . ' gelöscht.' );
	$h .= n4s_legal_p( $d['avv'] ? 'Mit dem Hoster besteht ein Vertrag zur Auftragsverarbeitung nach Art. 28 DSGVO.' : n4s_legal_todo( 'Bitte prüfen: Vertrag zur Auftragsverarbeitung mit dem Hoster abschließen und hier nennen.' ) );
	$h .= is_ssl() || 0 === strpos( home_url(), 'https://' ) ? n4s_legal_p( 'Die Übertragung zwischen Ihrem Browser und dieser Website ist verschlüsselt.' ) : n4s_legal_p( n4s_legal_todo( 'Bitte prüfen: Die Website läuft ohne HTTPS. Bitte Verschlüsselung einschalten.' ) );

	$h .= n4s_legal_h( 'Cookies und Einwilligung' );
	$h .= n4s_legal_p( 'Cookies sind kleine Dateien, die Ihr Browser speichert. Technisch unbedingt erforderliche Cookies setzen wir ohne Einwilligung ein (§ 25 Abs. 2 Nr. 2 TDDDG, ' . $f . ').' . ( $ask ? ' Alle anderen Cookies und Dienste nutzen wir nur, wenn Sie einwilligen (§ 25 Abs. 1 TDDDG, Art. 6 Abs. 1 Buchst. a DSGVO).' : '' ) );
	if ( '' !== $other ) {
		$h .= n4s_legal_p( n4s_legal_todo( 'Bitte ergänzen: Name, Cookies und Protokoll des verwendeten Einwilligungs-Plugins (' . $other . ')' ) );
	} elseif ( $co['active'] ) {
		$h .= n4s_legal_banner_text();
	} elseif ( $ask ) {
		$h .= n4s_legal_p( n4s_legal_todo( 'Bitte prüfen: Das Cookie-Banner war beim Erstellen ausgeschaltet. Die unten genannten Dienste laden dann ohne Einwilligung und dieser Text stimmt nicht. Bitte erst das Cookie-Banner einschalten und den Entwurf neu erstellen.' ) );
	}
	if ( $res && $res['cookies'] ) {
		$li = array();
		foreach ( $res['cookies'] as $name => $c ) {
			$li[] = esc_html( $name ) . ': ' . ( $c['days'] ? 'Speicherdauer ' . (int) $c['days'] . ( 1 === (int) $c['days'] ? ' Tag' : ' Tage' ) : 'bis zum Schließen des Browsers' ) . '. ' . n4s_legal_todo( 'Bitte ergänzen: Zweck' );
		}
		$h .= n4s_legal_p( 'Diese Cookies setzt die Website beim Aufruf:' ) . n4s_legal_ul( $li );
	}

	if ( n4s_feature_on( 'security' ) ) {
		$h .= n4s_legal_h( 'Schutz der Anmeldung' ) . n4s_legal_p( 'Bei Anmeldeversuchen im geschützten Bereich speichern wir IP-Adresse, Zeitpunkt und den eingegebenen Benutzernamen, um Angriffe zu erkennen und zu sperren. Darin liegt unser berechtigtes Interesse (' . $f . '). Die Einträge des Protokolls löschen wir nach 30 Tagen, von Hand gesperrte IP-Adressen erst, wenn die Sperre nicht mehr nötig ist.' );
	}

	$h .= n4s_legal_h( 'Kontakt' ) . n4s_legal_p( 'Wenn Sie uns ' . ( $d['f_contact'] ? 'über das Kontaktformular, ' : '' ) . 'per E-Mail oder Telefon erreichen, verarbeiten wir Ihre Angaben, um Ihre Anfrage zu beantworten. Rechtsgrundlage ist ' . $b . ', wenn es um einen Vertrag oder seine Vorbereitung geht, sonst unser berechtigtes Interesse an der Beantwortung (' . $f . '). Wir löschen die Daten, wenn die Anfrage erledigt ist und keine gesetzlichen Aufbewahrungspflichten bestehen.' );
	if ( $d['f_comments'] ) {
		$h .= n4s_legal_h( 'Kommentare' ) . n4s_legal_p( 'Wenn Sie einen Kommentar schreiben, speichern wir Ihren Text, den angegebenen Namen, Ihre E-Mail-Adresse, den Zeitpunkt und Ihre IP-Adresse. Name und Text werden veröffentlicht. Die übrigen Daten brauchen wir, um Missbrauch zu verhindern (' . $f . '). Die Daten bleiben gespeichert, bis der Kommentar gelöscht wird. ' . n4s_legal_todo( 'Bitte prüfen: Speicherdauer der IP-Adresse festlegen' ) );
		if ( get_option( 'show_avatars' ) ) {
			$h .= n4s_legal_p( n4s_legal_todo( 'Bitte prüfen: Avatare sind eingeschaltet. Dabei kann der Dienst Gravatar geladen werden (Anbieter: Automattic). Unter Einstellungen, Diskussion abschalten oder hier beschreiben.' ) );
		}
	}
	if ( $d['f_register'] ) {
		$h .= n4s_legal_h( 'Benutzerkonto' ) . n4s_legal_p( 'Für ein Benutzerkonto verarbeiten wir Benutzername, E-Mail-Adresse, Passwort (verschlüsselt) und Ihre weiteren Angaben, um das Konto bereitzustellen (' . $b . '). Beim Anmelden setzt die Website technisch erforderliche Cookies. Die Daten löschen wir, wenn Sie Ihr Konto löschen lassen und keine gesetzlichen Aufbewahrungspflichten bestehen.' );
	}
	if ( $d['f_shop'] ) {
		$h .= n4s_legal_h( 'Bestellungen' ) . n4s_legal_p( 'Bei einer Bestellung verarbeiten wir Name, Anschrift, E-Mail-Adresse, bestellte Waren und Angaben zur Zahlung, um den Vertrag zu erfüllen (' . $b . '). Dazu geben wir die nötigen Daten an Zahlungs- und Versanddienste weiter: ' . n4s_legal_todo( 'Bitte ergänzen: Zahlungs- und Versanddienste mit Firma und Land' ) . '. Rechnungen und Buchungsbelege bewahren wir so lange auf, wie es das Handels- und Steuerrecht verlangt (Art. 6 Abs. 1 Buchst. c DSGVO).' );
	}
	if ( $d['f_newsletter'] ) {
		$h .= n4s_legal_h( 'Newsletter' ) . n4s_legal_p( 'Für den Newsletter verarbeiten wir Ihre E-Mail-Adresse und den Nachweis Ihrer Anmeldung. Rechtsgrundlage ist Ihre Einwilligung (Art. 6 Abs. 1 Buchst. a DSGVO). Sie können sich jederzeit über den Link in jeder Ausgabe abmelden. Danach löschen wir Ihre Adresse aus dem Verteiler.' . ( '' !== $d['newsletter'] ? ' Den Versand übernimmt: ' . esc_html( $d['newsletter'] ) . '.' : '' ) . ' ' . n4s_legal_todo( 'Bitte prüfen: Erhalten neue Abonnenten eine Bestätigungsmail? Werden Öffnungen und Klicks gemessen?' ) );
	}

	$extra = array_filter( array_map( 'trim', explode( "\n", $d['extra'] ) ) );
	if ( $act || $extra || ! $res ) {
		$h .= n4s_legal_h( 'Dienste anderer Anbieter' );
		if ( ! $res ) {
			$h .= n4s_legal_p( n4s_legal_todo( 'Bitte prüfen: Vor diesem Entwurf wurde die Website nicht gescannt. Hier können Dienste fehlen.' ) );
		}
		foreach ( $act as $k => $s ) {
			$h .= n4s_legal_service( $k, $s );
		}
		foreach ( $extra as $line ) {
			$p  = array_map( 'trim', explode( '|', $line ) );
			$h .= n4s_legal_h( $p[0], 3 ) . n4s_legal_p( 'Anbieter: ' . ( isset( $p[2] ) && '' !== $p[2] ? esc_html( $p[2] ) : n4s_legal_todo( 'Bitte ergänzen: Firma und Land' ) ) . '. Zweck: ' . ( isset( $p[1] ) && '' !== $p[1] ? esc_html( $p[1] ) : n4s_legal_todo( 'Bitte ergänzen: Zweck' ) ) . '. ' . n4s_legal_todo( 'Bitte ergänzen: verarbeitete Daten, Rechtsgrundlage, Speicherdauer und Link zu den Datenschutzhinweisen' ) );
		}
	}
	$hosts = array();
	foreach ( $res ? array_keys( $res['hosts'] ) : array() as $host ) {
		if ( '' === n4s_consent_match( n4s_consent_services(), $host, true ) ) {
			$hosts[] = $host;
		}
	}
	if ( $hosts ) {
		$h .= n4s_legal_p( n4s_legal_todo( 'Bitte prüfen: Die Website lädt Inhalte von diesen Adressen ohne Einwilligung: ' . implode( ', ', $hosts ) . '. Im Tab Datenschutz als Dienst übernehmen, lokal einbinden oder entfernen und den Entwurf neu erstellen.' ) );
	}

	if ( $third || $extra ) {
		$h .= n4s_legal_third_text();
	}

	$h .= n4s_legal_h( 'Speicherdauer' ) . n4s_legal_p( 'Soweit oben keine Dauer genannt ist, löschen wir personenbezogene Daten, sobald der Zweck entfällt und keine gesetzlichen Aufbewahrungspflichten entgegenstehen.' );

	$h .= n4s_legal_h( 'Ihre Rechte' ) . n4s_legal_p( 'Sie haben uns gegenüber diese Rechte:' );
	$h .= n4s_legal_ul( array( 'Auskunft über Ihre Daten (Art. 15 DSGVO)', 'Berichtigung unrichtiger Daten (Art. 16 DSGVO)', 'Löschung (Art. 17 DSGVO)', 'Einschränkung der Verarbeitung (Art. 18 DSGVO)', 'Übertragung Ihrer Daten (Art. 20 DSGVO)', 'Widerruf einer Einwilligung für die Zukunft (Art. 7 Abs. 3 DSGVO)' ) );
	$h .= n4s_legal_h( 'Widerspruchsrecht', 3 ) . n4s_legal_p( '<strong>Verarbeiten wir Ihre Daten auf Grundlage eines berechtigten Interesses (' . $f . '), können Sie aus Gründen, die sich aus Ihrer besonderen Situation ergeben, jederzeit widersprechen (Art. 21 DSGVO). Gegen Direktwerbung können Sie jederzeit ohne Angabe von Gründen widersprechen.</strong>' ) . n4s_legal_p( 'Eine formlose Nachricht an die oben genannten Kontaktdaten genügt.' );
	$sa = n4s_legal_authorities();
	if ( isset( $sa[ $d['sa'] ] ) ) {
		$who = esc_html( $sa[ $d['sa'] ][1] ) . ', <a href="' . esc_url( $sa[ $d['sa'] ][2] ) . '" rel="noopener">' . esc_html( preg_replace( '#^https://(www\.)?#', '', $sa[ $d['sa'] ][2] ) ) . '</a>';
	} else {
		$who = n4s_legal_val( $d, 'sa_other', 'zuständige Aufsichtsbehörde' );
	}
	$h .= n4s_legal_h( 'Beschwerde', 3 ) . n4s_legal_p( 'Sie können sich bei einer Datenschutzaufsichtsbehörde beschweren (Art. 77 DSGVO). Für uns zuständig ist: ' . $who . '.' );

	$h .= n4s_legal_h( 'Pflicht zur Angabe und automatisierte Entscheidungen' ) . n4s_legal_p( 'Sie sind nicht verpflichtet, uns Daten zu geben. Ohne die technisch nötigen Daten können wir die Website aber nicht anzeigen, ohne Ihre Kontaktdaten keine Anfrage beantworten. Automatisierte Entscheidungen einschließlich Profiling nach Art. 22 DSGVO finden nicht statt.' );
	$h .= n4s_legal_p( 'Stand: ' . wp_date( 'd.m.Y' ) );
	return $h;
}

/** Impressum als Seiteninhalt. */
function n4s_legal_imprint() {
	$d    = n4s_legal_data();
	$form = n4s_legal_forms();
	$t    = isset( $form[ $d['form'] ] ) ? $form[ $d['form'] ] : array( '', 0, 0 );
	$h    = n4s_legal_p( n4s_legal_todo( 'Entwurf von n4s vom ' . wp_date( 'd.m.Y' ) . '. Er ersetzt keine Rechtsberatung. Bitte alle Stellen in eckigen Klammern bearbeiten, den Text prüfen und diesen Absatz vor dem Veröffentlichen löschen.' ) );
	$h   .= n4s_legal_h( 'Angaben nach § 5 DDG' ) . n4s_legal_p( n4s_legal_address( $d ) );
	if ( '' === $d['form'] ) {
		$h .= n4s_legal_p( n4s_legal_todo( 'Bitte ergänzen: Rechtsform' ) );
	}
	if ( $t[1] || '' !== $d['rep'] ) {
		$h .= n4s_legal_p( 'Vertreten durch: ' . n4s_legal_val( $d, 'rep', 'Vor- und Nachname' ) );
	}
	$h .= n4s_legal_h( 'Kontakt' ) . n4s_legal_p( n4s_legal_contact( $d ) );
	if ( '' === $d['phone'] ) {
		$h .= n4s_legal_p( n4s_legal_todo( 'Bitte prüfen: Neben der E-Mail braucht es einen zweiten schnellen Kontaktweg, meist die Telefonnummer.' ) );
	}
	if ( $t[2] || '' !== $d['reg'] ) {
		$h .= n4s_legal_h( 'Registereintrag' ) . n4s_legal_p( n4s_legal_val( $d, 'reg', 'Registergericht und Nummer' ) );
	}
	if ( '' !== $d['vat'] ) {
		$h .= n4s_legal_h( 'Umsatzsteuer- oder Wirtschafts-Identifikationsnummer' ) . n4s_legal_p( esc_html( $d['vat'] ) );
	}
	if ( '' !== $d['authority'] ) {
		$h .= n4s_legal_h( 'Aufsichtsbehörde' ) . n4s_legal_p( esc_html( $d['authority'] ) );
	}
	if ( '' !== $d['prof'] ) {
		$h .= n4s_legal_h( 'Berufsrechtliche Angaben' ) . n4s_legal_p( nl2br( esc_html( $d['prof'] ), false ) );
	}
	if ( '' !== $d['editor'] ) {
		$h .= n4s_legal_h( 'Verantwortlich im Sinne des § 18 Abs. 2 MStV' ) . n4s_legal_p( esc_html( $d['editor'] ) );
	} elseif ( n4s_legal_editor_need() ) {
		$h .= n4s_legal_h( 'Verantwortlich im Sinne des § 18 Abs. 2 MStV' ) . n4s_legal_p( n4s_legal_todo( 'Bitte ergänzen: Vor- und Nachname, Anschrift. Abschnitt löschen, wenn die Beiträge keine redaktionellen Inhalte sind.' ) );
	}
	if ( 'nein' === $d['vsbg'] ) {
		$h .= n4s_legal_h( 'Verbraucherstreitbeilegung' ) . n4s_legal_p( 'Wir sind weder verpflichtet noch bereit, an Streitbeilegungsverfahren vor einer Verbraucherschlichtungsstelle teilzunehmen.' );
	} elseif ( 'ja' === $d['vsbg'] ) {
		$h .= n4s_legal_h( 'Verbraucherstreitbeilegung' ) . n4s_legal_p( 'Wir sind bereit, an Streitbeilegungsverfahren vor einer Verbraucherschlichtungsstelle teilzunehmen. ' . n4s_legal_todo( 'Bitte prüfen: Bei Pflicht zur Teilnahme die zuständige Stelle mit Anschrift und Website nennen.' ) );
	}
	return $h;
}

/* ------------------------------------------------------------------ Aktionen */

/** Angaben speichern (bereinigt). */
function n4s_legal_save( array $in ) {
	$d = n4s_legal_data();
	foreach ( n4s_legal_steps() as $s ) {
		foreach ( $s[1] as $k => $f ) {
			if ( ! isset( $in[ $k ] ) || ! is_scalar( $in[ $k ] ) ) {
				continue;
			}
			$v = trim( (string) $in[ $k ] );
			if ( 'check' === $f[2] ) {
				$d[ $k ] = empty( $v ) ? 0 : 1;
			} elseif ( 'select' === $f[2] ) {
				$d[ $k ] = isset( $f[3][ $v ] ) ? $v : '';
			} elseif ( 'area' === $f[2] ) {
				$d[ $k ] = str_replace( "\r", '', sanitize_textarea_field( $v ) );
			} else {
				$d[ $k ] = 'email' === $f[2] ? sanitize_email( $v ) : sanitize_text_field( $v );
			}
		}
	}
	update_option( 'n4s_legal', $d, false );
	$s = n4s_legal_state();
	if ( $s['check_imprint'] ) { // Abgleich gilt nur für die alten Angaben
		$s['check_imprint'] = array();
		update_option( 'n4s_legal_state', $s, false );
	}
	return $d;
}

/** Neuen Entwurf anlegen (privacy oder imprint). Rückgabe: Seiten-ID oder WP_Error. */
function n4s_legal_create( $doc ) {
	$priv = 'privacy' === $doc;
	$id   = wp_insert_post(
		wp_slash(
			array(
				'post_type'      => 'page',
				'post_status'    => 'draft',
				'post_title'     => $priv ? 'Datenschutzerklärung' : 'Impressum',
				'post_content'   => $priv ? n4s_legal_privacy() : n4s_legal_imprint(),
				'comment_status' => 'closed',
				'ping_status'    => 'closed',
			)
		),
		true
	);
	if ( ! is_wp_error( $id ) ) {
		$s                             = n4s_legal_state();
		$s[ $priv ? 'privacy' : 'imprint' ] = $id;
		if ( $priv ) {
			$s['time'] = time();
			$s['keys'] = array_keys( n4s_consent_active( true ) );
		}
		update_option( 'n4s_legal_state', $s, false );
	}
	return $id;
}

add_action(
	'admin_post_n4s_legal_save',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			n4s_apps_deny();
		}
		n4s_apps_verify( 'n4s_legal_save' );
		n4s_legal_save( isset( $_POST['l'] ) && is_array( $_POST['l'] ) ? wp_unslash( $_POST['l'] ) : array() ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- wird in n4s_legal_save bereinigt.
		$miss = n4s_legal_missing();
		n4s_apps_notice( 'success', $miss ? n4s_t( 'Angaben gespeichert. Es fehlen noch: ', 'Details saved. Still missing: ' ) . implode( ', ', $miss ) . '.' : n4s_t( 'Angaben vollständig gespeichert. Jetzt können Sie die Entwürfe anlegen.', 'All details saved. You can now create the drafts.' ) );
		n4s_apps_back( false, 'n4s-consent' );
	}
);

add_action(
	'admin_post_n4s_legal_create',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			n4s_apps_deny();
		}
		n4s_apps_verify( 'n4s_legal_create' );
		$doc = isset( $_POST['doc'] ) ? sanitize_key( wp_unslash( $_POST['doc'] ) ) : '';
		if ( 'done' === $doc ) { // neue Dienste von Hand ergänzt
			$s         = n4s_legal_state();
			$s['keys'] = array_keys( n4s_consent_active( true ) );
			update_option( 'n4s_legal_state', $s, false );
			n4s_apps_notice( 'success', n4s_t( 'Als ergänzt vermerkt.', 'Marked as added.' ) );
		} elseif ( in_array( $doc, array( 'check_privacy', 'check_imprint' ), true ) ) { // vorhandene Seite abgleichen
			$doc = substr( $doc, 6 );
			$id  = isset( $_POST[ 'page_' . $doc ] ) ? absint( $_POST[ 'page_' . $doc ] ) : 0;
			$ok  = $id && ( 'privacy' === $doc ? n4s_legal_check( $id ) : n4s_legal_check_imprint( $id ) );
			$bad = $ok ? ( 'privacy' === $doc ? n4s_legal_gaps() : n4s_legal_imprint_result() ) : array();
			if ( ! $ok ) {
				n4s_apps_notice( 'error', $id ? n4s_t( 'Die Seite enthält keinen lesbaren Text.', 'The page contains no readable text.' ) : n4s_t( 'Bitte eine Seite auswählen.', 'Please select a page.' ) );
			} else {
				n4s_apps_notice( 'success', $bad ? n4s_t( 'Abgleich fertig. Hinweise stehen in der Karte „Rechtstexte“: ', 'Comparison finished. See the card "Legal texts" for notes: ' ) . count( $bad ) . '.' : n4s_t( 'Abgleich fertig, nichts aufgefallen.', 'Comparison finished, nothing noticed.' ) );
			}
		} elseif ( in_array( $doc, array( 'privacy', 'imprint' ), true ) ) {
			$id = n4s_legal_create( $doc );
			if ( is_wp_error( $id ) ) {
				n4s_apps_notice( 'error', $id->get_error_message() );
			} else {
				n4s_apps_notice( 'success', n4s_t( 'Entwurf angelegt. Bitte öffnen, die Stellen in eckigen Klammern bearbeiten und prüfen lassen. Er ersetzt keine Rechtsberatung.', 'Draft created. Please open it, edit the passages in square brackets and have it reviewed. It does not replace legal advice.' ) );
			}
		}
		n4s_apps_back( false, 'n4s-consent' );
	}
);

/* ------------------------------------------------------------------ Karte und Dialog */

/** Textbausteine zu Diensten zum Aufklappen und Kopieren (leer ohne Dienste). */
function n4s_legal_modules( array $services, $banner = false ) {
	$html = $banner ? n4s_legal_h( 'Cookies und Einwilligung', 3 ) . n4s_legal_banner_text() : '';
	foreach ( $services as $k => $v ) {
		$html .= n4s_legal_service( $k, $v );
	}
	return '' === $html ? '' : '<details><summary>' . esc_html( n4s_t( 'Textbaustein zum Kopieren', 'Text module to copy' ) ) . '</summary><div class="n4s-legal-text">' . wp_kses_post( $html ) . '</div></details>';
}

/** Seitenauswahl und Button für den Abgleich. */
function n4s_legal_check_control( $doc, $page ) {
	$sel = (string) wp_dropdown_pages(
		array(
			'echo'              => 0,
			'id'                => 'n4s-lc-' . esc_attr( $doc ),
			'name'              => 'page_' . esc_attr( $doc ),
			'selected'          => (int) $page,
			'show_option_none'  => esc_html( n4s_t( 'Seite wählen', 'Choose page' ) ),
			'option_none_value' => 0,
		)
	);
	$sel = str_replace( '<select ', '<select form="n4s-legal-create" aria-label="' . esc_attr( n4s_t( 'Seite', 'Page' ) ) . '" class="n4s-legal-sel" ', $sel );
	return '<div class="n4s-legal-ctl">' . $sel . ' <button type="submit" class="button" form="n4s-legal-create" name="doc" value="check_' . esc_attr( $doc ) . '">' . esc_html( n4s_t( 'Abgleichen', 'Compare' ) ) . '</button></div>';
}

/** „ Stand …“ zu einem Abgleich. */
function n4s_legal_asof( array $c ) {
	return $c ? ' ' . n4s_t( 'Stand: ', 'As of: ' ) . wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $c['time'] ) . '.' : '';
}

/** Karte „Rechtstexte“ (im Einstellungsformular; die Buttons gehören zu den Formularen aus n4s_legal_dialog()). */
function n4s_legal_card() {
	$s    = n4s_legal_state();
	$miss = n4s_legal_missing();
	$new  = n4s_legal_new_services();
	echo '<div class="n4s-card" id="n4s-legal"><h3>' . esc_html( n4s_t( 'Rechtstexte', 'Legal texts' ) ) . '</h3>';
	echo '<p class="n4s-legal-note"><b>' . esc_html( n4s_t( 'Ersetzt keine Rechtsberatung.', 'Does not replace legal advice.' ) ) . '</b> ' . esc_html( n4s_t( 'n4s erstellt aus den gefundenen Diensten und Ihren Angaben Entwürfe auf Deutsch. Lassen Sie die Texte vor dem Veröffentlichen fachkundig prüfen.', 'n4s creates drafts in German from the services found and your details. Have the texts reviewed by an expert before publishing.' ) ) . '</p>';
	n4s_apps_ui_row(
		n4s_t( 'Ihre Angaben', 'Your details' ),
		$miss ? n4s_t( 'Es fehlen noch: ', 'Still missing: ' ) . implode( ', ', $miss ) . '.' . ( n4s_legal_find_page( 'imprint' ) || n4s_legal_find_page( 'privacy' ) ? ' ' . n4s_t( 'Beim Öffnen liest n4s Ihr Impressum und Ihre Datenschutzerklärung aus und schlägt Werte vor.', 'On opening, n4s reads your legal notice and privacy policy and suggests values.' ) : '' ) : n4s_t( 'Alle Pflichtangaben sind ausgefüllt.', 'All mandatory details are filled in.' ),
		'<button type="button" class="button' . ( $miss ? ' button-primary' : '' ) . ' n4s-legal-open">' . esc_html( $miss ? n4s_t( 'Angaben ergänzen', 'Add details' ) : n4s_t( 'Angaben bearbeiten', 'Edit details' ) ) . '</button>'
	);
	n4s_legal_editor_row();
	foreach ( array( 'privacy' => n4s_t( 'Datenschutzerklärung', 'Privacy policy' ), 'imprint' => n4s_t( 'Impressum', 'Legal notice' ) ) as $doc => $label ) {
		$post = $s[ $doc ] ? get_post( $s[ $doc ] ) : null;
		$link = $post && 'trash' !== $post->post_status ? ' <a class="button" href="' . esc_url( (string) get_edit_post_link( $post->ID ) ) . '">' . esc_html( n4s_t( 'Öffnen', 'Open' ) ) . '</a>' : '';
		$info = 'privacy' === $doc
			? ( n4s_consent_scan_result() ? n4s_t( 'Aus dem letzten Scan, den Funktionen der Website und Ihren Angaben.', 'From the last scan, the features of the website and your details.' ) : n4s_t( 'Bitte zuerst oben den Scan starten, sonst können Dienste fehlen.', 'Please start the scan above first, otherwise services may be missing.' ) )
			: n4s_t( 'Aus Ihren Angaben.', 'From your details.' );
		if ( '' !== $link ) {
			$info .= ' ' . sprintf( n4s_t( 'Zuletzt angelegt am %s.', 'Last created on %s.' ), mysql2date( get_option( 'date_format' ), $post->post_date ) );
		}
		n4s_apps_ui_row( $label, $info . ' ' . n4s_t( 'Legt immer eine neue Seite als Entwurf an, vorhandene Seiten bleiben unverändert.', 'Always creates a new page as a draft, existing pages remain unchanged.' ), '<button type="submit" class="button" form="n4s-legal-create" name="doc" value="' . esc_attr( $doc ) . '">' . esc_html( n4s_t( 'Entwurf anlegen', 'Create draft' ) ) . '</button>' . $link );
	}
	$page = n4s_legal_find_page( 'privacy' );
	$c    = $page && isset( $s['check']['id'] ) && (int) $s['check']['id'] === $page ? $s['check'] : array();
	$gap  = $c ? n4s_legal_unmentioned() : array();
	$bad  = $c ? n4s_legal_gaps() : array();
	$text = $bad ? n4s_t( 'Es fehlen: ', 'Missing: ' ) . implode( ', ', $bad ) . '.' : ( $c ? n4s_t( 'Alle gefundenen Dienste sind genannt. Ob die Angaben stimmen, prüft n4s nicht.', 'All services found are mentioned. n4s does not check whether the information is correct.' ) : n4s_t( 'Prüft, ob das Cookie-Banner und alle gefundenen Dienste in Ihrer Datenschutzerklärung genannt sind.', 'Checks whether the cookie banner and all services found are mentioned in your privacy policy.' ) );
	n4s_apps_ui_row( n4s_t( 'Vorhandene Datenschutzerklärung abgleichen', 'Compare existing privacy policy' ), $text . n4s_legal_asof( $c ), '', n4s_legal_check_control( 'privacy', $page ) . n4s_legal_modules( $gap, isset( $bad['banner'] ) ) );
	$o = n4s_consent_opt();
	n4s_apps_ui_row(
		n4s_t( 'Datenschutzerklärung automatisch ergänzen', 'Extend privacy policy automatically' ),
		n4s_t( 'Zeigt unter Ihrer Datenschutzerklärung, was dort zum Cookie-Banner und zu den gefundenen Diensten noch fehlt, immer auf dem aktuellen Stand. Die Seite selbst wird nicht geändert. Wirkt nur bei eingeschaltetem Cookie-Banner. Prüfen Sie, ob Ihr vorhandener Text dazu passt, zum Beispiel ein Satz wie „Wir setzen keine Cookies ein“.', 'Shows below your privacy policy what is still missing there about the cookie banner and the services found, always up to date. The page itself is not changed. Only works with the cookie banner switched on. Check whether your existing text matches, for example a sentence such as "We do not use cookies".' ),
		n4s_apps_ui_switch( 'autotext', $o['autotext'], n4s_t( 'Automatisch ergänzen', 'Extend automatically' ) ),
		n4s_legal_auto_status( $page )
	);
	$page = n4s_legal_find_page( 'imprint' );
	$c    = $page && isset( $s['check_imprint']['id'] ) && (int) $s['check_imprint']['id'] === $page ? $s['check_imprint'] : array();
	$bad  = $c ? n4s_legal_imprint_result() : array();
	$text = $bad ? n4s_t( 'Bitte prüfen Sie die Hinweise unten.', 'Please check the notes below.' ) : ( $c ? n4s_t( 'Nichts aufgefallen. Ob das Impressum vollständig ist, kann n4s nicht sicher beurteilen.', 'Nothing noticed. n4s cannot reliably judge whether the legal notice is complete.' ) : n4s_t( 'Prüft Pflichtangaben, veraltete Hinweise und Abweichungen von Ihren gespeicherten Angaben.', 'Checks mandatory details, outdated notes and differences from your saved details.' ) );
	n4s_apps_ui_row( n4s_t( 'Vorhandenes Impressum abgleichen', 'Compare existing legal notice' ), $text . n4s_legal_asof( $c ), '', n4s_legal_check_control( 'imprint', $page ) . ( $bad ? '<ul class="n4s-legal-list"><li>' . implode( '</li><li>', array_map( 'esc_html', $bad ) ) . '</li></ul>' : '' ) );
	$gap  = $gap + ( $o['autotext'] ? $new : array() );
	$new = array_diff_key( $new, $gap );
	if ( $new ) {
		n4s_apps_ui_row(
			n4s_t( 'Neue Dienste seit dem letzten Entwurf', 'New services since the last draft' ),
			implode( ', ', wp_list_pluck( $new, 'name' ) ) . '. ' . n4s_t( 'Ergänzen Sie Ihre Datenschutzerklärung mit dem Textbaustein oder legen Sie einen neuen Entwurf an.', 'Add the text module to your privacy policy or create a new draft.' ),
			'<button type="submit" class="button" form="n4s-legal-create" name="doc" value="done">' . esc_html( n4s_t( 'Ist ergänzt', 'Added' ) ) . '</button>',
			n4s_legal_modules( $new )
		);
	}
	echo '</div>';
}

/** Kasten im ersten Schritt: Angaben aus vorhandenen Seiten übernehmen. */
function n4s_legal_read_box() {
	$sel = function ( $doc, $label ) {
		return '<label>' . esc_html( $label ) . wp_dropdown_pages(
			array(
				'echo'              => 0,
				'id'                => 'n4s-lr-' . $doc,
				'name'              => '',
				'selected'          => n4s_legal_find_page( $doc ), // phpcs:ignore WordPress.Security.EscapeOutput
				'show_option_none'  => esc_html( n4s_t( 'Keine Seite', 'No page' ) ),
				'option_none_value' => 0,
			)
		) . '</label>';
	};
	if ( ! get_pages( array( 'number' => 1 ) ) ) {
		return;
	}
	echo '<div class="n4s-lr" data-nonce="' . esc_attr( wp_create_nonce( 'n4s_legal_read' ) ) . '"><b>' . esc_html( n4s_t( 'Schon ein Impressum oder eine Datenschutzerklärung?', 'Already have a legal notice or privacy policy?' ) ) . '</b><div>'
		. $sel( 'imprint', n4s_t( 'Impressum', 'Legal notice' ) ) . $sel( 'privacy', n4s_t( 'Datenschutzerklärung', 'Privacy policy' ) ) // phpcs:ignore WordPress.Security.EscapeOutput
		. '</div><button type="button" class="button" data-a="read">' . esc_html( n4s_t( 'Aus vorhandenen Seiten übernehmen', 'Take from existing pages' ) ) . '</button><p role="status" aria-live="polite">' . esc_html( n4s_t( 'Fehlen Angaben, liest n4s diese Seiten beim Öffnen selbst. Gefüllt werden nur leere Felder, die Seiten bleiben unverändert.', 'If details are missing, n4s reads these pages itself on opening. Only empty fields are filled, the pages remain unchanged.' ) ) . '</p></div>';
}

/** Dialog mit den Fragen in Schritten und die Formulare zur Karte. Nach dem Einstellungsformular ausgeben. */
function n4s_legal_dialog() {
	$d     = n4s_legal_data();
	$miss  = n4s_legal_missing();
	$steps = n4s_legal_steps();
	$want  = '' === $d['editor'] && n4s_legal_editor_need() ? 'editor' : '';
	n4s_apps_form_head( 'n4s_legal_create', false, 'display:none', 'id="n4s-legal-create"' );
	echo '</form>';
	echo '<style>.n4s-ui .n4s-legal-note{margin:0 0 6px;padding:10px 12px;background:#fff8e5;border:1px solid #f0d58a;border-radius:8px}.n4s-ui .n4s-legal-ctl{display:flex;flex-wrap:wrap;gap:8px;margin:8px 0}.n4s-ui .n4s-legal-sel{flex:0 1 300px;min-width:0;max-width:100%}.n4s-ui .n4s-legal-list{margin:6px 0 0;padding-left:18px;list-style:disc}.n4s-ui .n4s-legal-text{max-height:320px;overflow:auto}'
		. '#n4s-legal-dlg{width:min(640px,calc(100vw - 32px));max-height:calc(100vh - 80px);padding:0;border:0;border-radius:14px;box-shadow:0 20px 60px rgba(0,0,0,.35);color:#1d2327}#n4s-legal-dlg::backdrop{background:rgba(12,14,16,.5)}#n4s-legal-dlg form{display:flex;flex-direction:column;max-height:calc(100vh - 80px)}'
		. '#n4s-legal-dlg header{padding:18px 22px 12px;border-bottom:1px solid #e3e6ee}#n4s-legal-dlg header h3{margin:0;font-size:18px}#n4s-legal-dlg header small{color:#5b6172}#n4s-legal-dlg .n4s-ls{flex:1 1 auto;min-height:0;overflow:auto;padding:14px 22px}#n4s-legal-dlg .n4s-ls[hidden]{display:none}'
		. '#n4s-legal-dlg .n4s-lf{margin:0 0 14px}#n4s-legal-dlg .n4s-lf label{display:block;font-weight:600;margin:0 0 4px}#n4s-legal-dlg .n4s-lf.n4s-lc label{display:flex;gap:10px;align-items:center}#n4s-legal-dlg .n4s-lf small{display:block;margin:3px 0 0;color:#5b6172}#n4s-legal-dlg .n4s-lf input:not([type=checkbox]),#n4s-legal-dlg .n4s-lf select,#n4s-legal-dlg .n4s-lf textarea{width:100%;max-width:none;box-sizing:border-box;border:1px solid #cdd2de;border-radius:8px;min-height:36px}#n4s-legal-dlg .n4s-miss label:after{content:attr(data-miss);margin-left:8px;color:#b32d2e;font-weight:400;font-size:12px}'
		. '.n4s-lr{margin:0 0 18px;padding:12px 14px;background:#f4f6fa;border-radius:10px}.n4s-lr>div{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:10px;margin:8px 0 10px}.n4s-lr label{display:block;font-size:12px;color:#5b6172}.n4s-lr select{display:block;width:100%;max-width:none;margin-top:3px;border:1px solid #cdd2de;border-radius:8px;min-height:36px}.n4s-lr p{margin:8px 0 0;font-size:12px;color:#5b6172}.n4s-lr p.err{color:#b32d2e}#n4s-legal-dlg .n4s-want label:after{content:attr(data-want);margin-left:8px;color:#7a5200;font-weight:400;font-size:12px}#n4s-legal-dlg .n4s-took label:after{content:attr(data-took);margin-left:8px;color:#7a5200;font-weight:400;font-size:12px}#n4s-legal-dlg .n4s-took input:not([type=checkbox]),#n4s-legal-dlg .n4s-took select,#n4s-legal-dlg .n4s-took textarea{background:#fff8e5;border-color:#e0b84c}#n4s-legal-dlg footer{display:flex;flex-wrap:wrap;gap:8px;align-items:center;padding:12px 22px 16px;border-top:1px solid #e3e6ee}#n4s-legal-dlg footer small{flex:1 1 100%;color:#5b6172}</style>';
	echo '<dialog id="n4s-legal-dlg" aria-labelledby="n4s-legal-h">';
	n4s_apps_form_head( 'n4s_legal_save', false, '', 'data-n4s-warn' );
	echo '<header><small></small><h3 id="n4s-legal-h"></h3></header>';
	foreach ( $steps as $i => $s ) {
		echo '<div class="n4s-ls" data-title="' . esc_attr( $s[0] ) . '"' . ( $i ? ' hidden' : '' ) . '>';
		if ( ! $i ) {
			n4s_legal_read_box();
		}
		foreach ( $s[1] as $k => $f ) {
			$id   = 'n4s-l-' . $k;
			$name = 'name="l[' . esc_attr( $k ) . ']" id="' . esc_attr( $id ) . '"';
			$lab  = '<label for="' . esc_attr( $id ) . '" data-miss="' . esc_attr( n4s_t( 'fehlt noch', 'missing' ) ) . '" data-want="' . esc_attr( n4s_t( 'Beiträge gefunden, bitte prüfen', 'posts found, please check' ) ) . '" data-took="' . esc_attr( n4s_t( 'übernommen, bitte prüfen', 'taken over, please check' ) ) . '">';
			$hint = '' !== $f[1] ? '<small>' . esc_html( $f[1] ) . '</small>' : '';
			echo '<div class="n4s-lf' . ( 'check' === $f[2] ? ' n4s-lc' : '' ) . ( isset( $miss[ $k ] ) ? ' n4s-miss' : ( $k === $want ? ' n4s-want' : '' ) ) . '">';
			// phpcs:disable WordPress.Security.EscapeOutput -- Teile sind oben maskiert.
			if ( 'check' === $f[2] ) {
				echo '<input type="hidden" name="l[' . esc_attr( $k ) . ']" value="0">' . $lab . '<input type="checkbox" value="1" ' . $name . checked( (int) $d[ $k ], 1, false ) . '>' . esc_html( $f[0] ) . '</label>' . $hint;
			} elseif ( 'select' === $f[2] ) {
				echo $lab . esc_html( $f[0] ) . '</label><select ' . $name . '>';
				foreach ( $f[3] as $v => $l ) {
					echo '<option value="' . esc_attr( $v ) . '"' . selected( (string) $d[ $k ], (string) $v, false ) . '>' . esc_html( $l ) . '</option>';
				}
				echo '</select>' . $hint;
			} elseif ( 'area' === $f[2] ) {
				echo $lab . esc_html( $f[0] ) . '</label><textarea rows="3" ' . $name . '>' . esc_textarea( $d[ $k ] ) . '</textarea>' . $hint;
			} else {
				echo $lab . esc_html( $f[0] ) . '</label><input type="' . esc_attr( $f[2] ) . '" ' . $name . ' value="' . esc_attr( $d[ $k ] ) . '">' . $hint;
			}
			// phpcs:enable
			echo '</div>';
		}
		echo '</div>';
	}
	echo '<footer><small>' . esc_html( n4s_t( 'Die Angaben bleiben auf dieser Website. Sie können zwischendurch speichern und später weitermachen. Ersetzt keine Rechtsberatung.', 'The details stay on this website. You can save at any time and continue later. Does not replace legal advice.' ) ) . '</small>';
	echo '<button type="button" class="button" data-a="back">' . esc_html( n4s_t( 'Zurück', 'Back' ) ) . '</button><button type="button" class="button button-primary" data-a="next">' . esc_html( n4s_t( 'Weiter', 'Next' ) ) . '</button><button type="submit" class="button" data-a="save">' . esc_html( n4s_t( 'Speichern', 'Save' ) ) . '</button><button type="button" class="button-link" data-a="close">' . esc_html( n4s_t( 'Abbrechen', 'Cancel' ) ) . '</button></footer></form></dialog>';
	echo '<script>(function(){var d=document.getElementById("n4s-legal-dlg"),st=[].slice.call(d.querySelectorAll(".n4s-ls")),n=0,seen=false,T=' . wp_json_encode( n4s_t( 'Schritt %1 von %2', 'Step %1 of %2' ) ) . ';function b(a){return d.querySelector("[data-a="+a+"]")}'
		. 'function show(i){n=Math.max(0,Math.min(st.length-1,i));st.forEach(function(s,j){s.hidden=j!==n});d.querySelector("header small").textContent=T.replace("%1",n+1).replace("%2",st.length);d.querySelector("header h3").textContent=st[n].dataset.title;b("back").style.display=n?"":"none";b("next").style.display=n<st.length-1?"":"none";b("save").classList.toggle("button-primary",n===st.length-1);var f=st[n].querySelector(".n4s-miss input,.n4s-miss select")||st[n].querySelector("input:not([type=hidden]),select");if(f&&d.open)f.focus()}'
		. '[].forEach.call(document.querySelectorAll(".n4s-legal-open"),function(o){o.addEventListener("click",function(){var i=0;st.some(function(s,j){if(s.querySelector(".n4s-miss")){i=j;return true}});var t=o.dataset.f&&document.getElementById("n4s-l-"+o.dataset.f);if(t)st.some(function(s,j){if(s.contains(t)){i=j;return true}});d.showModal();show(i);if(t)t.focus();if(r&&!seen&&d.querySelector(".n4s-miss,.n4s-want")&&["imprint","privacy"].some(function(k){return +document.getElementById("n4s-lr-"+k).value})){seen=true;read(true)}})});'
		. 'b("next").addEventListener("click",function(){show(n+1)});b("back").addEventListener("click",function(){show(n-1)});b("close").addEventListener("click",function(){d.close()});'
		. 'd.addEventListener("keydown",function(e){if(e.key==="Enter"&&e.target.tagName==="INPUT"){e.preventDefault();if(n<st.length-1)show(n+1);else d.querySelector("form").requestSubmit()}});'
		. 'd.addEventListener("invalid",function(e){st.forEach(function(s,j){if(s.contains(e.target)&&j!==n)show(j)})},true);'
		. 'var r=b("read"),M=' . wp_json_encode( array( n4s_t( 'Seiten werden gelesen …', 'Reading pages …' ), n4s_t( '%d Angaben übernommen. Bitte in allen Schritten prüfen und dann speichern.', '%d details taken over. Please check them in all steps and then save.' ), n4s_t( 'Keine neuen Angaben gefunden. Bereits ausgefüllte Felder bleiben unverändert.', 'No new details found. Fields already filled in remain unchanged.' ), n4s_t( 'Das Lesen ist fehlgeschlagen. Bitte erneut versuchen.', 'Reading failed. Please try again.' ), n4s_t( '1 Angabe übernommen. Bitte prüfen und dann speichern.', '1 detail taken over. Please check it and then save.' ) ) ) . ';'
		. 'function read(auto){var x=r.parentNode,p=x.querySelector("p"),f=new FormData();function say(t,e){p.textContent=t;p.className=e?"err":""}f.append("action","n4s_legal_read");f.append("_ajax_nonce",x.dataset.nonce);["imprint","privacy"].forEach(function(k){f.append(k,document.getElementById("n4s-lr-"+k).value)});r.disabled=true;say(M[0]);'
		. 'fetch(ajaxurl,{method:"POST",body:f,credentials:"same-origin"}).then(function(a){return a.json()}).then(function(j){if(!j.success){say(j.data||M[3],1);return}var c=0;Object.keys(j.data.fields).forEach(function(k){var e=document.getElementById("n4s-l-"+k),v=j.data.fields[k];if(!e)return;if(e.type==="checkbox"){if(e.checked)return;e.checked=true}else{if(e.value.trim())return;e.value=v;if(!e.value)return}c++;var w=e.closest(".n4s-lf");w.classList.remove("n4s-miss","n4s-want");w.classList.add("n4s-took");if(!auto)e.dispatchEvent(new Event("change",{bubbles:true}));e.addEventListener("input",function(){w.classList.remove("n4s-took")},{once:true})});say((c>1?M[1].replace("%d",c):c?M[4]:M[2])+(j.data.note?" "+j.data.note:""))}).catch(function(){say(M[3],1)}).then(function(){r.disabled=false})}if(r)r.addEventListener("click",function(){read(false)})})();</script>';
}
