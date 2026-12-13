<?php
/**
 * SEO (Funktion „SEO“), Funktionsumfang nach dem Vorbild von Yoast SEO und Rank Math:
 *  - je Seite: SEO-Titel, Beschreibung, Canonical, noindex, nofollow, Bild für die Vorschau (Meta _n4s_seo_*)
 *  - Twitter/X-Tags und Open Graph (je einzeln schaltbar), Standardbild, Twitter-Name
 *  - XML-Sitemap (die von WordPress); Seiten mit noindex fehlen darin
 *  - strukturierte Daten (JSON-LD: WebSite, Organisation, WebPage), schaltbar
 *  - Weiterleitungen (301/302/307/410) mit einfacher Liste
 * Kompatibilität: Ist Yoast SEO oder Rank Math aktiv, gibt diese Funktion nichts aus (Titel, Beschreibung, Robots,
 * Open Graph, Twitter, Schema, Sitemap kommen vom SEO-Plugin); noindex lesen und setzen schreibt dann deren Feld.
 * Einstellungen: Option n4s_seo. Titel und Beschreibung bleiben unverändert, solange sie hier leer sind.
 */

defined( 'ABSPATH' ) || exit;

/** Beitragstypen mit SEO-Feld. */
function n4s_seo_types() {
	return (array) apply_filters( 'n4s_seo_post_types', array( 'page', 'post' ) );
}

/** Aktives SEO-Plugin: 'yoast', 'rankmath' oder '' (keines). */
function n4s_seo_engine() {
	if ( defined( 'WPSEO_VERSION' ) || class_exists( 'WPSEO_Options' ) ) {
		return 'yoast';
	}
	if ( defined( 'RANK_MATH_VERSION' ) || class_exists( 'RankMath' ) ) {
		return 'rankmath';
	}
	return '';
}

function n4s_seo_opt() {
	$o = get_option( 'n4s_seo', array() );
	$o = is_array( $o ) ? $o : array();
	return array(
		'tw_image'  => isset( $o['tw_image'] ) ? (int) $o['tw_image'] : 0,
		'tw_site'   => isset( $o['tw_site'] ) ? (string) $o['tw_site'] : '',
		'twitter'   => isset( $o['twitter'] ) ? (int) $o['twitter'] : 1,
		'og'        => isset( $o['og'] ) ? (int) $o['og'] : 0,
		'schema'    => isset( $o['schema'] ) ? (int) $o['schema'] : 0,
		'org_name'  => isset( $o['org_name'] ) ? (string) $o['org_name'] : '',
		'redirects' => isset( $o['redirects'] ) && is_array( $o['redirects'] ) ? $o['redirects'] : array(),
	);
}

/** Metafelder je Seite: Schlüssel => Meta. */
function n4s_seo_fields() {
	return array(
		'title'     => '_n4s_seo_title',
		'desc'      => '_n4s_seo_desc',
		'canonical' => '_n4s_seo_canonical',
		'image'     => '_n4s_seo_image',
	);
}

function n4s_seo_get( $id, $key ) {
	$f = n4s_seo_fields();
	return isset( $f[ $key ] ) ? (string) get_post_meta( (int) $id, $f[ $key ], true ) : '';
}

/** noindex lesen: bei Yoast/Rank Math deren Feld. */
function n4s_seo_noindex( $id ) {
	$id = (int) $id;
	switch ( n4s_seo_engine() ) {
		case 'yoast':
			return '1' === (string) get_post_meta( $id, '_yoast_wpseo_meta-robots-noindex', true );
		case 'rankmath':
			$r = get_post_meta( $id, 'rank_math_robots', true );
			return is_array( $r ) && in_array( 'noindex', $r, true );
		default:
			return '1' === (string) get_post_meta( $id, '_n4s_noindex', true );
	}
}

function n4s_seo_nofollow( $id ) {
	return '1' === (string) get_post_meta( (int) $id, '_n4s_nofollow', true );
}

/** noindex setzen oder aufheben (bei Yoast/Rank Math in deren Feld). */
function n4s_seo_set_noindex( $id, $on ) {
	$id = (int) $id;
	switch ( n4s_seo_engine() ) {
		case 'yoast':
			if ( $on ) {
				update_post_meta( $id, '_yoast_wpseo_meta-robots-noindex', '1' );
			} else {
				delete_post_meta( $id, '_yoast_wpseo_meta-robots-noindex' );
			}
			break;
		case 'rankmath':
			$r = get_post_meta( $id, 'rank_math_robots', true );
			$r = is_array( $r ) ? array_values( array_diff( $r, array( 'index', 'noindex' ) ) ) : array();
			array_unshift( $r, $on ? 'noindex' : 'index' );
			update_post_meta( $id, 'rank_math_robots', $r );
			break;
		default:
			if ( $on ) {
				update_post_meta( $id, '_n4s_noindex', '1' );
			} else {
				delete_post_meta( $id, '_n4s_noindex' );
			}
	}
	if ( n4s_seo_engine() && 'trash' !== get_post_status( $id ) ) {
		wp_update_post( array( 'ID' => $id ) ); // das SEO-Plugin aktualisiert dabei seine eigenen Daten (Sitemap, Index)
	}
}

/** IDs aller Seiten mit noindex. */
function n4s_seo_noindex_ids() {
	$args = array(
		'post_type'      => n4s_seo_types(),
		'post_status'    => 'any',
		'posts_per_page' => 500,
		'fields'         => 'ids',
		'no_found_rows'  => true,
	);
	switch ( n4s_seo_engine() ) {
		case 'yoast':
			$args['meta_key']   = '_yoast_wpseo_meta-robots-noindex'; // phpcs:ignore WordPress.DB.SlowDBQuery
			$args['meta_value'] = '1'; // phpcs:ignore WordPress.DB.SlowDBQuery
			break;
		case 'rankmath':
			$args['meta_query'] = array( array( 'key' => 'rank_math_robots', 'value' => '"noindex"', 'compare' => 'LIKE' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
			break;
		default:
			$args['meta_key']   = '_n4s_noindex'; // phpcs:ignore WordPress.DB.SlowDBQuery
			$args['meta_value'] = '1'; // phpcs:ignore WordPress.DB.SlowDBQuery
	}
	$q = new WP_Query( $args );
	return array_map( 'intval', $q->posts );
}

/* ------------------------------------------------------------------ Ausgabe (nur ohne SEO-Plugin) */

/** Robots: noindex, nofollow. */
add_filter(
	'wp_robots',
	function ( $robots ) {
		if ( '' !== n4s_seo_engine() || ! is_singular() ) {
			return $robots;
		}
		$id = get_queried_object_id();
		if ( n4s_seo_noindex( $id ) ) {
			$robots['noindex'] = true;
			unset( $robots['max-image-preview'] );
		}
		if ( n4s_seo_nofollow( $id ) ) {
			$robots['nofollow'] = true;
		}
		return $robots;
	}
);

add_action(
	'wp',
	function () {
		if ( '' === n4s_seo_engine() && is_singular() && n4s_seo_noindex( get_queried_object_id() ) && ! headers_sent() ) {
			header( 'X-Robots-Tag: noindex' . ( n4s_seo_nofollow( get_queried_object_id() ) ? ', nofollow' : '' ), true );
		}
	}
);

/** SEO-Titel (nur wenn für die Seite eingetragen). */
add_filter(
	'pre_get_document_title',
	function ( $title ) {
		if ( '' !== n4s_seo_engine() || ! is_singular() ) {
			return $title;
		}
		$t = n4s_seo_get( get_queried_object_id(), 'title' );
		return '' !== $t ? $t : $title;
	},
	20
);

/** Canonical (nur wenn eingetragen). */
add_filter(
	'get_canonical_url',
	function ( $url, $post ) {
		if ( '' !== n4s_seo_engine() || ! $post ) {
			return $url;
		}
		$c = n4s_seo_get( $post->ID, 'canonical' );
		return '' !== $c ? $c : $url;
	},
	20,
	2
);

/** Aus der WordPress-Sitemap herausnehmen. */
add_filter(
	'wp_sitemaps_posts_query_args',
	function ( $args ) {
		if ( '' !== n4s_seo_engine() ) {
			return $args; // die Sitemap des SEO-Plugins richtet sich nach dessen noindex-Feld
		}
		$ids = n4s_seo_noindex_ids();
		if ( $ids ) {
			$args['post__not_in'] = array_values( array_unique( array_merge( isset( $args['post__not_in'] ) ? (array) $args['post__not_in'] : array(), $ids ) ) );
		}
		return $args;
	}
);

/** Angaben der aktuellen Seite für Beschreibung, Open Graph und Twitter. */
function n4s_seo_page_data() {
	$o  = n4s_seo_opt();
	$id = is_singular() ? get_queried_object_id() : 0;
	$d  = array( 'id' => $id, 'title' => wp_get_document_title(), 'desc' => '', 'image' => '', 'url' => '' );
	if ( $id ) {
		$p         = get_post( $id );
		$d['desc'] = n4s_seo_get( $id, 'desc' );
		if ( '' === $d['desc'] && $p ) {
			$d['desc'] = $p->post_excerpt ? $p->post_excerpt : wp_trim_words( wp_strip_all_tags( strip_shortcodes( $p->post_content ) ), 30, '…' );
		}
		$img = (int) n4s_seo_get( $id, 'image' );
		if ( $img ) {
			$d['image'] = (string) wp_get_attachment_image_url( $img, 'large' );
		}
		if ( ! $d['image'] && has_post_thumbnail( $id ) ) {
			$d['image'] = (string) get_the_post_thumbnail_url( $id, 'large' );
		}
		$d['url'] = (string) get_permalink( $id );
	} else {
		$d['desc'] = get_bloginfo( 'description' );
		$d['url']  = home_url( '/' );
	}
	if ( ! $d['image'] && $o['tw_image'] ) {
		$d['image'] = (string) wp_get_attachment_image_url( $o['tw_image'], 'large' );
	}
	$d['desc'] = mb_substr( trim( wp_strip_all_tags( (string) $d['desc'] ) ), 0, 200 );
	return $d;
}

/** Beschreibung (nur wenn eingetragen), Open Graph und Twitter/X. */
add_action(
	'wp_head',
	function () {
		if ( '' !== n4s_seo_engine() || ( ! is_singular() && ! is_front_page() ) ) {
			return; // mit Yoast SEO oder Rank Math kommen die Tags von dort
		}
		$id = is_singular() ? get_queried_object_id() : 0;
		if ( $id && n4s_seo_noindex( $id ) ) {
			return;
		}
		$o = n4s_seo_opt();
		$d = n4s_seo_page_data();
		if ( $id && '' !== n4s_seo_get( $id, 'desc' ) ) {
			echo "\n" . '<meta name="description" content="' . esc_attr( $d['desc'] ) . '">' . "\n";
		}
		if ( $o['og'] ) {
			echo '<meta property="og:locale" content="' . esc_attr( get_locale() ) . '">' . "\n";
			echo '<meta property="og:type" content="' . esc_attr( $id ? 'article' : 'website' ) . '">' . "\n";
			echo '<meta property="og:title" content="' . esc_attr( $d['title'] ) . '">' . "\n";
			if ( '' !== $d['desc'] ) {
				echo '<meta property="og:description" content="' . esc_attr( $d['desc'] ) . '">' . "\n";
			}
			echo '<meta property="og:url" content="' . esc_url( $d['url'] ) . '">' . "\n";
			echo '<meta property="og:site_name" content="' . esc_attr( get_bloginfo( 'name' ) ) . '">' . "\n";
			if ( $d['image'] ) {
				echo '<meta property="og:image" content="' . esc_url( $d['image'] ) . '">' . "\n";
			}
		}
		if ( $o['twitter'] ) {
			echo '<meta name="twitter:card" content="' . esc_attr( $d['image'] ? 'summary_large_image' : 'summary' ) . '">' . "\n";
			echo '<meta name="twitter:title" content="' . esc_attr( $d['title'] ) . '">' . "\n";
			if ( '' !== $d['desc'] ) {
				echo '<meta name="twitter:description" content="' . esc_attr( $d['desc'] ) . '">' . "\n";
			}
			if ( $d['image'] ) {
				echo '<meta name="twitter:image" content="' . esc_url( $d['image'] ) . '">' . "\n";
			}
			if ( '' !== $o['tw_site'] ) {
				echo '<meta name="twitter:site" content="' . esc_attr( $o['tw_site'] ) . '">' . "\n";
			}
		}
	},
	5
);

/** Strukturierte Daten (JSON-LD): WebSite und Organisation, dazu WebPage der aktuellen Seite. */
add_action(
	'wp_head',
	function () {
		$o = n4s_seo_opt();
		if ( '' !== n4s_seo_engine() || ! $o['schema'] || ( ! is_singular() && ! is_front_page() ) ) {
			return;
		}
		$id = is_singular() ? get_queried_object_id() : 0;
		if ( $id && n4s_seo_noindex( $id ) ) {
			return;
		}
		$d    = n4s_seo_page_data();
		$home = home_url( '/' );
		$org  = '' !== $o['org_name'] ? $o['org_name'] : get_bloginfo( 'name' );
		$g    = array(
			array( '@type' => 'WebSite', '@id' => $home . '#website', 'url' => $home, 'name' => get_bloginfo( 'name' ), 'inLanguage' => get_bloginfo( 'language' ) ),
			array( '@type' => 'Organization', '@id' => $home . '#organization', 'name' => $org, 'url' => $home ),
			array( '@type' => 'WebPage', '@id' => $d['url'] . '#webpage', 'url' => $d['url'], 'name' => $d['title'], 'isPartOf' => array( '@id' => $home . '#website' ), 'publisher' => array( '@id' => $home . '#organization' ) ),
		);
		$icon = get_site_icon_url( 512 );
		if ( $icon ) {
			$g[1]['logo'] = $icon;
		}
		if ( '' !== $d['desc'] ) {
			$g[2]['description'] = $d['desc'];
		}
		if ( $d['image'] ) {
			$g[2]['primaryImageOfPage'] = $d['image'];
		}
		echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => $g ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput
	},
	6
);

/** Weiterleitungen: Liste von Pfaden (z. B. /alt/) nach Ziel; Code 301, 302, 307 oder 410. */
add_action(
	'template_redirect',
	function () {
		if ( is_admin() ) {
			return;
		}
		$o = n4s_seo_opt();
		if ( ! $o['redirects'] ) {
			return;
		}
		$path = untrailingslashit( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '', PHP_URL_PATH ) );
		foreach ( $o['redirects'] as $r ) {
			if ( empty( $r['from'] ) || untrailingslashit( $r['from'] ) !== $path ) {
				continue;
			}
			$code = isset( $r['code'] ) ? (int) $r['code'] : 301;
			if ( 410 === $code ) {
				status_header( 410 );
				nocache_headers();
				wp_die( esc_html( n4s_t( 'Diese Seite gibt es nicht mehr.', 'This page no longer exists.' ) ), '', array( 'response' => 410 ) );
			}
			if ( ! empty( $r['to'] ) ) {
				wp_redirect( $r['to'], in_array( $code, array( 301, 302, 307 ), true ) ? $code : 301 ); // phpcs:ignore WordPress.Security.SafeRedirect -- Ziel stammt vom Administrator, auch externe Adressen erlaubt.
				exit;
			}
		}
	},
	1
);

/** Liste „von => nach“ (eine Zeile je Weiterleitung, optional „ | Code“) lesen und bereinigen. */
function n4s_seo_parse_redirects( $text ) {
	$out = array();
	foreach ( preg_split( '/\r\n|\r|\n/', (string) $text ) as $line ) {
		$parts = array_map( 'trim', explode( '=>', $line, 2 ) );
		if ( 2 !== count( $parts ) || '' === $parts[0] ) {
			continue;
		}
		$code = 301;
		$to   = $parts[1];
		if ( false !== strpos( $to, '|' ) ) {
			list( $to, $c ) = array_map( 'trim', explode( '|', $to, 2 ) );
			$code           = in_array( (int) $c, array( 301, 302, 307, 410 ), true ) ? (int) $c : 301;
		}
		$from = '/' . ltrim( (string) wp_parse_url( $parts[0], PHP_URL_PATH ), '/' );
		$to   = esc_url_raw( $to );
		if ( '/' === $from || ( '' === $to && 410 !== $code ) || untrailingslashit( $from ) === untrailingslashit( (string) wp_parse_url( $to, PHP_URL_PATH ) ) ) {
			continue; // Startseite, leeres Ziel oder Schleife
		}
		$out[] = array( 'from' => $from, 'to' => $to, 'code' => $code );
	}
	return array_slice( $out, 0, 200 );
}

/* ------------------------------------------------------------------ Felder im Editor (nur Administratoren) */

add_action(
	'add_meta_boxes',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		foreach ( n4s_seo_types() as $t ) {
			add_meta_box( 'n4s-seo', 'n4s – SEO', 'n4s_seo_box', $t, 'side', 'default' );
		}
	}
);

function n4s_seo_box( $post ) {
	if ( '' !== n4s_seo_engine() ) {
		echo '<p class="description">' . esc_html( n4s_t( 'Ein SEO-Plugin (Yoast SEO oder Rank Math) ist aktiv: Titel, Beschreibung, noindex, Open Graph, Twitter/X und Sitemap stellen Sie dort ein. Aktuell: ', 'An SEO plugin (Yoast SEO or Rank Math) is active: set title, description, noindex, Open Graph, Twitter/X and sitemap there. Currently: ' ) . ( n4s_seo_noindex( $post->ID ) ? 'noindex' : 'index' ) ) . '</p>';
		return;
	}
	wp_nonce_field( 'n4s_seo_save', 'n4s_seo_nonce' );
	$t = n4s_seo_get( $post->ID, 'title' );
	$d = n4s_seo_get( $post->ID, 'desc' );
	echo '<p><label for="n4s_seo_title"><strong>' . esc_html( n4s_t( 'SEO-Titel', 'SEO title' ) ) . '</strong></label><input type="text" id="n4s_seo_title" name="n4s_seo_title" value="' . esc_attr( $t ) . '" class="widefat" maxlength="120"><span class="description">' . esc_html( n4s_t( 'Leer = Titel des Themes. Empfohlen 30–60 Zeichen.', 'Empty = theme title. Recommended 30–60 characters.' ) ) . '</span></p>';
	echo '<p><label for="n4s_seo_desc"><strong>' . esc_html( n4s_t( 'Beschreibung', 'Description' ) ) . '</strong></label><textarea id="n4s_seo_desc" name="n4s_seo_desc" rows="3" class="widefat" maxlength="300">' . esc_textarea( $d ) . '</textarea><span class="description">' . esc_html( n4s_t( 'Leer = Auszug oder Theme. Empfohlen 120–160 Zeichen.', 'Empty = excerpt or theme. Recommended 120–160 characters.' ) ) . '</span></p>';
	echo '<p><label for="n4s_seo_canonical"><strong>Canonical</strong></label><input type="url" id="n4s_seo_canonical" name="n4s_seo_canonical" value="' . esc_attr( n4s_seo_get( $post->ID, 'canonical' ) ) . '" class="widefat" placeholder="https://"></p>';
	echo '<p><label for="n4s_seo_image"><strong>' . esc_html( n4s_t( 'Vorschaubild (Medien-ID)', 'Preview image (media ID)' ) ) . '</strong></label><input type="number" min="0" id="n4s_seo_image" name="n4s_seo_image" value="' . esc_attr( n4s_seo_get( $post->ID, 'image' ) ) . '" class="small-text"></p>';
	echo '<p><label style="display:block"><input type="checkbox" name="n4s_noindex" value="1"' . checked( n4s_seo_noindex( $post->ID ), true, false ) . '> ' . esc_html( n4s_t( 'Nicht in Suchmaschinen anzeigen (noindex)', 'Hide from search engines (noindex)' ) ) . '</label>';
	echo '<label style="display:block"><input type="checkbox" name="n4s_nofollow" value="1"' . checked( n4s_seo_nofollow( $post->ID ), true, false ) . '> ' . esc_html( n4s_t( 'Links nicht verfolgen (nofollow)', 'Do not follow links (nofollow)' ) ) . '</label></p>';
	echo '<p class="description">' . esc_html( n4s_t( 'noindex: Die Seite bleibt erreichbar, erscheint aber nicht in Suchergebnissen und nicht in der Sitemap.', 'noindex: the page stays reachable but does not appear in search results or in the sitemap.' ) ) . '</p>';
}

add_action(
	'save_post',
	function ( $post_id ) {
		if ( ! isset( $_POST['n4s_seo_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['n4s_seo_nonce'] ) ), 'n4s_seo_save' ) || ! current_user_can( 'manage_options' ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ) {
			return;
		}
		if ( '' !== n4s_seo_engine() ) {
			return; // mit Yoast SEO oder Rank Math gilt deren Feld im Editor
		}
		$img  = isset( $_POST['n4s_seo_image'] ) ? absint( $_POST['n4s_seo_image'] ) : 0;
		$vals = array(
			'title'     => isset( $_POST['n4s_seo_title'] ) ? sanitize_text_field( wp_unslash( $_POST['n4s_seo_title'] ) ) : '',
			'desc'      => isset( $_POST['n4s_seo_desc'] ) ? sanitize_textarea_field( wp_unslash( $_POST['n4s_seo_desc'] ) ) : '',
			'canonical' => isset( $_POST['n4s_seo_canonical'] ) ? esc_url_raw( wp_unslash( $_POST['n4s_seo_canonical'] ) ) : '',
			'image'     => ( $img && wp_attachment_is_image( $img ) ) ? (string) $img : '',
		);
		foreach ( n4s_seo_fields() as $k => $meta ) {
			if ( '' === $vals[ $k ] ) {
				delete_post_meta( $post_id, $meta );
			} else {
				update_post_meta( $post_id, $meta, $vals[ $k ] );
			}
		}
		if ( empty( $_POST['n4s_nofollow'] ) ) {
			delete_post_meta( $post_id, '_n4s_nofollow' );
		} else {
			update_post_meta( $post_id, '_n4s_nofollow', '1' );
		}
		n4s_seo_set_noindex( $post_id, ! empty( $_POST['n4s_noindex'] ) );
	}
);

/** Spalte „SEO“ in der Seitenliste. */
add_filter(
	'manage_pages_columns',
	function ( $c ) {
		if ( current_user_can( 'manage_options' ) ) {
			$c['n4s_seo'] = 'SEO';
		}
		return $c;
	}
);
add_action(
	'manage_pages_custom_column',
	function ( $col, $id ) {
		if ( 'n4s_seo' === $col ) {
			echo n4s_seo_noindex( $id ) ? 'noindex' : '—';
		}
	},
	10,
	2
);

/* ------------------------------------------------------------------ Einstellungen (eigener Tab „SEO“) */

if ( is_admin() ) {
	add_filter(
		'n4s_apps_tabs',
		function ( $t ) {
			$t['seo'] = array( 'page' => 'n4s-seo', 'label' => 'SEO', 'render' => 'n4s_seo_card' );
			return $t;
		}
	);
}


add_action(
	'admin_post_n4s_seo_save',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			n4s_apps_deny();
		}
		n4s_apps_verify( 'n4s_seo_save' );
		$site = isset( $_POST['tw_site'] ) ? sanitize_text_field( wp_unslash( $_POST['tw_site'] ) ) : '';
		$site = preg_match( '/^@?[A-Za-z0-9_]{1,15}$/', $site ) ? ( '@' === $site[0] ? $site : '@' . $site ) : '';
		$img  = isset( $_POST['tw_image'] ) ? absint( wp_unslash( $_POST['tw_image'] ) ) : 0;
		if ( $img && ! wp_attachment_is_image( $img ) ) {
			$img = 0;
		}
		update_option(
			'n4s_seo',
			array(
				'tw_image'  => $img,
				'tw_site'   => $site,
				'twitter'   => empty( $_POST['twitter'] ) ? 0 : 1,
				'og'        => empty( $_POST['og'] ) ? 0 : 1,
				'schema'    => empty( $_POST['schema'] ) ? 0 : 1,
				'org_name'  => isset( $_POST['org_name'] ) ? sanitize_text_field( wp_unslash( $_POST['org_name'] ) ) : '',
				'redirects' => n4s_seo_parse_redirects( isset( $_POST['redirects'] ) ? wp_unslash( $_POST['redirects'] ) : '' ), // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			),
			false
		);
		n4s_apps_notice( 'success', n4s_t( 'SEO-Einstellungen gespeichert.', 'SEO settings saved.' ) );
		n4s_apps_back( false, 'n4s-seo' );
	}
);

function n4s_seo_card() {
	$o   = n4s_seo_opt();
	$eng = n4s_seo_engine();
	echo '<h2>SEO</h2><div class="n4s-card">';
	if ( '' !== $eng ) {
		echo '<p>' . esc_html( n4s_t( 'Yoast SEO oder Rank Math ist aktiv. Titel, Beschreibung, Robots, Open Graph, Twitter/X, Schema und Sitemap kommen von dort, n4s fügt nichts doppelt ein. noindex lesen und setzen kann n4s weiterhin (auch über die KI-Anbindung); es landet im Feld des SEO-Plugins. Weiterleitungen gelten auch mit SEO-Plugin.', 'Yoast SEO or Rank Math is active. Title, description, robots, Open Graph, Twitter/X, schema and sitemap come from there, n4s adds nothing twice. n4s can still read and set noindex (also via the AI connection); it is stored in the SEO plugin field. Redirects also work with an SEO plugin.' ) ) . '</p>';
	} else {
		echo '<p>' . esc_html( n4s_t( 'Je Seite im Editor (Feld „n4s – SEO“): Titel, Beschreibung, Canonical, Vorschaubild, noindex und nofollow. Hier die Einstellungen für die ganze Website. Die XML-Sitemap von WordPress (/wp-sitemap.xml) bleibt aktiv, Seiten mit noindex fehlen darin.', 'Per page in the editor (field "n4s – SEO"): title, description, canonical, preview image, noindex and nofollow. Here the settings for the whole site. The WordPress XML sitemap (/wp-sitemap.xml) stays active, pages with noindex are left out.' ) ) . '</p>';
	}
	n4s_apps_form_head( 'n4s_seo_save', false, 'display:block' );
	if ( '' === $eng ) {
		echo '<p><label><input type="checkbox" name="twitter" value="1"' . checked( (bool) $o['twitter'], true, false ) . '> ' . esc_html( n4s_t( 'Twitter/X-Tags ausgeben (Karte, Titel, Beschreibung, Bild)', 'Output Twitter/X tags (card, title, description, image)' ) ) . '</label><br>';
		echo '<label><input type="checkbox" name="og" value="1"' . checked( (bool) $o['og'], true, false ) . '> ' . esc_html( n4s_t( 'Open-Graph-Tags ausgeben (nur einschalten, wenn das Theme keine ausgibt)', 'Output Open Graph tags (only switch on if the theme outputs none)' ) ) . '</label><br>';
		echo '<label><input type="checkbox" name="schema" value="1"' . checked( (bool) $o['schema'], true, false ) . '> ' . esc_html( n4s_t( 'Strukturierte Daten ausgeben (Website, Organisation, Seite; nur einschalten, wenn das Theme keine ausgibt)', 'Output structured data (website, organization, page; only switch on if the theme outputs none)' ) ) . '</label></p>';
	} else {
		echo '<input type="hidden" name="twitter" value="' . esc_attr( $o['twitter'] ) . '"><input type="hidden" name="og" value="' . esc_attr( $o['og'] ) . '"><input type="hidden" name="schema" value="' . esc_attr( $o['schema'] ) . '">';
	}
	echo '<p><label>' . esc_html( n4s_t( 'Standardbild (Medien-ID): ', 'Default image (media ID): ' ) ) . '<input type="number" min="0" name="tw_image" value="' . esc_attr( $o['tw_image'] ? $o['tw_image'] : '' ) . '" class="small-text"></label> ';
	echo '<label>' . esc_html( n4s_t( 'Twitter/X-Name: ', 'Twitter/X handle: ' ) ) . '<input type="text" name="tw_site" value="' . esc_attr( $o['tw_site'] ) . '" placeholder="@name" class="regular-text"></label> ';
	echo '<label>' . esc_html( n4s_t( 'Name der Organisation: ', 'Organization name: ' ) ) . '<input type="text" name="org_name" value="' . esc_attr( $o['org_name'] ) . '" class="regular-text"></label></p>';
	$lines = array();
	foreach ( $o['redirects'] as $r ) {
		$lines[] = $r['from'] . ' => ' . $r['to'] . ( 301 !== (int) $r['code'] ? ' | ' . (int) $r['code'] : '' );
	}
	echo '<p><label>' . esc_html( n4s_t( 'Weiterleitungen (eine Zeile je Weiterleitung: /alt/ => https://… oder /neu/, optional „ | 302“, „ | 307“ oder „ | 410“ für „gelöscht“):', 'Redirects (one line each: /old/ => https://… or /new/, optionally " | 302", " | 307" or " | 410" for "gone"):' ) ) . '<br><textarea name="redirects" rows="4" class="large-text code">' . esc_textarea( implode( "\n", $lines ) ) . '</textarea></label></p>';
	submit_button( n4s_t( 'Speichern', 'Save' ), 'secondary', 'submit', false );
	echo '</form>';
	$ids = n4s_seo_noindex_ids();
	echo '<p class="description">' . esc_html( n4s_t( 'Seiten mit noindex: ', 'Pages with noindex: ' ) . ( $ids ? implode( ', ', array_map( 'get_the_title', $ids ) ) : '—' ) ) . '</p></div>';
}
