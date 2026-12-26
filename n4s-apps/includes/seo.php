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
		'google'    => isset( $o['google'] ) ? (string) $o['google'] : '',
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

/** Google-Verifizierung (Search Console): Meta-Tag nur auf der Startseite, unabhängig vom SEO-Plugin. */
function n4s_seo_clean_google( $v ) {
	$v = trim( (string) $v );
	if ( preg_match( '/content\s*=\s*["\']([^"\']+)["\']/i', $v, $m ) ) {
		$v = $m[1]; // ganzes Meta-Tag eingefügt: nur den Code übernehmen
	}
	$v = trim( $v );
	return preg_match( '/^[A-Za-z0-9_\-]{10,100}$/', $v ) ? $v : '';
}

add_action(
	'wp_head',
	function () {
		$o = n4s_seo_opt();
		if ( '' === $o['google'] || ! is_front_page() ) {
			return;
		}
		echo '<meta name="google-site-verification" content="' . esc_attr( $o['google'] ) . '" />' . "\n";
	},
	1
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

/** Bildauswahl aus der Mediathek (verstecktes Feld mit der Medien-ID, Vorschau, Knöpfe); das Skript steht einmal je Seite. */
function n4s_seo_image_picker( $name, $id ) {
	static $script = false;
	$id  = (int) $id;
	$url = $id ? wp_get_attachment_image_url( $id, 'medium' ) : '';
	$out = '<div class="n4s-seo-pick" data-title="' . esc_attr( n4s_t( 'Bild auswählen', 'Choose image' ) ) . '" data-button="' . esc_attr( n4s_t( 'Dieses Bild verwenden', 'Use this image' ) ) . '">';
	$out .= '<div class="n4s-seo-thumb">' . ( $url ? '<img src="' . esc_url( $url ) . '" alt="">' : '' ) . '</div>';
	$out .= '<input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( $id ? $id : '' ) . '">';
	$out .= '<span class="n4s-seo-btns"><button type="button" class="button n4s-seo-choose">' . esc_html( n4s_t( 'Bild auswählen', 'Choose image' ) ) . '</button> ';
	$out .= '<button type="button" class="button-link n4s-seo-clear"' . ( $id ? '' : ' style="display:none"' ) . '>' . esc_html( n4s_t( 'Entfernen', 'Remove' ) ) . '</button></span></div>';
	if ( ! $script ) {
		$script = true;
		wp_enqueue_media();
		$out .= '<style>.n4s-seo-pick{display:flex;align-items:center;gap:12px;flex-wrap:wrap}.n4s-seo-thumb{width:96px;height:56px;border:1px dashed #c3c8d4;border-radius:6px;background:#f6f7f9 center/cover no-repeat;display:flex;align-items:center;justify-content:center;overflow:hidden;flex:none}.n4s-seo-thumb:empty:before{content:"\1F5BC";color:#a0a6b5;font-size:20px}.n4s-seo-thumb img{width:100%;height:100%;object-fit:cover;display:block}.n4s-seo-btns{display:inline-flex;align-items:center;gap:10px}#n4s-seo .n4s-seo-thumb{width:100%;height:110px}#n4s-seo .n4s-seo-pick{display:block}#n4s-seo .n4s-seo-btns{margin-top:6px}</style>';
		$out .= '<script>(function(){function init(){document.addEventListener("click",function(e){var c=e.target.closest(".n4s-seo-choose"),x=e.target.closest(".n4s-seo-clear");if(!c&&!x)return;e.preventDefault();var box=(c||x).closest(".n4s-seo-pick"),inp=box.querySelector("input[type=hidden]"),th=box.querySelector(".n4s-seo-thumb"),cl=box.querySelector(".n4s-seo-clear");if(x){inp.value="";inp.dispatchEvent(new Event("change",{bubbles:true}));th.innerHTML="";cl.style.display="none";return}if(!window.wp||!wp.media){return}var f=wp.media({title:box.dataset.title,button:{text:box.dataset.button},library:{type:"image"},multiple:false});f.on("select",function(){var a=f.state().get("selection").first().toJSON(),u=(a.sizes&&a.sizes.medium?a.sizes.medium.url:a.url);inp.value=a.id;inp.dispatchEvent(new Event("change",{bubbles:true}));th.innerHTML="";var i=document.createElement("img");i.src=u;i.alt="";th.appendChild(i);cl.style.display=""});f.open()})}init()})();</script>';
	}
	return $out;
}

function n4s_seo_box( $post ) {
	if ( '' !== n4s_seo_engine() ) {
		echo '<p class="description">' . esc_html( n4s_t( 'Ein SEO-Plugin (Yoast SEO oder Rank Math) ist aktiv. Titel, Beschreibung, Vorschaubild und noindex stellen Sie dort ein. Aktueller Stand dieser Seite: ', 'An SEO plugin (Yoast SEO or Rank Math) is active. Set title, description, preview image and noindex there. Current state of this page: ' ) . ( n4s_seo_noindex( $post->ID ) ? 'noindex' : 'index' ) ) . '</p>';
		return;
	}
	wp_nonce_field( 'n4s_seo_save', 'n4s_seo_nonce' );
	$t = n4s_seo_get( $post->ID, 'title' );
	$d = n4s_seo_get( $post->ID, 'desc' );
	echo '<style>#n4s-seo .n4s-seo-f{margin:0 0 14px}#n4s-seo .n4s-seo-f>label{display:block;margin-bottom:3px}#n4s-seo .description{display:block;margin-top:3px;color:#646970}#n4s-seo .n4s-seo-cnt{float:right;font-weight:400;color:#646970}#n4s-seo .n4s-seo-cnt.is-over{color:#b32d2e}</style>';
	echo '<div class="n4s-seo-f"><label for="n4s_seo_title"><strong>' . esc_html( n4s_t( 'Titel für Suchmaschinen', 'Title for search engines' ) ) . '</strong><span class="n4s-seo-cnt" data-for="n4s_seo_title" data-max="60"></span></label><input type="text" id="n4s_seo_title" name="n4s_seo_title" value="' . esc_attr( $t ) . '" class="widefat" maxlength="120"><span class="description">' . esc_html( n4s_t( 'Erscheint als blaue Überschrift in Google und im Browser-Tab. Am besten 30 bis 60 Zeichen. Leer = normaler Seitentitel.', 'Shown as the blue headline in Google and in the browser tab. Best 30 to 60 characters. Empty = normal page title.' ) ) . '</span></div>';
	echo '<div class="n4s-seo-f"><label for="n4s_seo_desc"><strong>' . esc_html( n4s_t( 'Beschreibung', 'Description' ) ) . '</strong><span class="n4s-seo-cnt" data-for="n4s_seo_desc" data-max="160"></span></label><textarea id="n4s_seo_desc" name="n4s_seo_desc" rows="3" class="widefat" maxlength="300">' . esc_textarea( $d ) . '</textarea><span class="description">' . esc_html( n4s_t( 'Der kurze Text unter dem Titel in den Suchergebnissen. Am besten 120 bis 160 Zeichen. Leer = Auszug oder Anfang des Seitentextes.', 'The short text below the title in search results. Best 120 to 160 characters. Empty = excerpt or start of the page text.' ) ) . '</span></div>';
	echo '<div class="n4s-seo-f"><label><strong>' . esc_html( n4s_t( 'Vorschaubild', 'Preview image' ) ) . '</strong></label>' . n4s_seo_image_picker( 'n4s_seo_image', n4s_seo_get( $post->ID, 'image' ) ) . '<span class="description">' . esc_html( n4s_t( 'Erscheint beim Teilen der Seite. Leer = Beitragsbild, sonst das Standardbild der Website.', 'Shown when the page is shared. Empty = featured image, otherwise the default image of the site.' ) ) . '</span></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	echo '<div class="n4s-seo-f"><label for="n4s_seo_canonical"><strong>' . esc_html( n4s_t( 'Kanonische Adresse (Canonical)', 'Canonical address' ) ) . '</strong></label><input type="url" id="n4s_seo_canonical" name="n4s_seo_canonical" value="' . esc_attr( n4s_seo_get( $post->ID, 'canonical' ) ) . '" class="widefat" placeholder="https://"><span class="description">' . esc_html( n4s_t( 'Nur nötig, wenn derselbe Inhalt unter mehreren Adressen erreichbar ist: Hier steht die Adresse, die Google zählen soll. Sonst leer lassen.', 'Only needed if the same content is reachable under several addresses: enter the address Google should count. Otherwise leave empty.' ) ) . '</span></div>';
	echo '<div class="n4s-seo-f"><label style="display:block"><input type="checkbox" name="n4s_noindex" value="1"' . checked( n4s_seo_noindex( $post->ID ), true, false ) . '> <strong>' . esc_html( n4s_t( 'Nicht in Suchmaschinen anzeigen (noindex)', 'Hide from search engines (noindex)' ) ) . '</strong></label><span class="description">' . esc_html( n4s_t( 'Die Seite bleibt für Besucher mit Link erreichbar, taucht aber weder in Google noch in der Sitemap auf. Sinnvoll für Danke-Seiten, Entwürfe und interne Seiten.', 'The page stays reachable for visitors with the link, but appears neither in Google nor in the sitemap. Useful for thank-you pages, drafts and internal pages.' ) ) . '</span></div>';
	echo '<div class="n4s-seo-f"><label style="display:block"><input type="checkbox" name="n4s_nofollow" value="1"' . checked( n4s_seo_nofollow( $post->ID ), true, false ) . '> <strong>' . esc_html( n4s_t( 'Links auf dieser Seite nicht verfolgen (nofollow)', 'Do not follow links on this page (nofollow)' ) ) . '</strong></label><span class="description">' . esc_html( n4s_t( 'Suchmaschinen folgen den Links dieser Seite nicht. Nur in Sonderfällen nötig, im Zweifel ausgeschaltet lassen.', 'Search engines do not follow the links on this page. Only needed in special cases, if in doubt leave it off.' ) ) . '</span></div>';
	echo '<script>(function(){function u(c){var i=document.getElementById(c.dataset.for);if(!i)return;var n=i.value.length,m=+c.dataset.max;c.textContent=n+" / "+m;c.classList.toggle("is-over",n>m)}document.querySelectorAll("#n4s-seo .n4s-seo-cnt").forEach(function(c){var i=document.getElementById(c.dataset.for);if(i){i.addEventListener("input",function(){u(c)});u(c)}})})();</script>';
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
		$g_raw = isset( $_POST['google'] ) ? trim( (string) wp_unslash( $_POST['google'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- nur Vergleich, gespeichert wird der bereinigte Code.
		$g_bad = '' !== $g_raw && '' === n4s_seo_clean_google( $g_raw );
		update_option(
			'n4s_seo',
			array(
				'tw_image'  => $img,
				'tw_site'   => $site,
				'twitter'   => empty( $_POST['twitter'] ) ? 0 : 1,
				'og'        => empty( $_POST['og'] ) ? 0 : 1,
				'schema'    => empty( $_POST['schema'] ) ? 0 : 1,
				'org_name'  => isset( $_POST['org_name'] ) ? sanitize_text_field( wp_unslash( $_POST['org_name'] ) ) : '',
				'google'    => n4s_seo_clean_google( isset( $_POST['google'] ) ? wp_unslash( $_POST['google'] ) : '' ), // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitize_text_field würde das eingefügte Meta-Tag komplett entfernen; die Funktion lässt nur den Code (A–Z, a–z, 0–9, - und _) durch.
				'redirects' => n4s_seo_parse_redirects( isset( $_POST['redirects'] ) ? wp_unslash( $_POST['redirects'] ) : '' ), // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			),
			false
		);
		if ( $g_bad ) {
			n4s_apps_notice( 'error', n4s_t( 'Der Bestätigungscode wurde nicht gespeichert: Erwartet wird der Code aus content="…" (10 bis 100 Zeichen aus Buchstaben, Ziffern, - und _) oder das ganze Meta-Tag. Die übrigen Einstellungen sind gespeichert.', 'The verification code was not saved: expected is the code from content="…" (10 to 100 characters of letters, digits, - and _) or the whole meta tag. The other settings are saved.' ) );
		} else {
			n4s_apps_notice( 'success', n4s_t( 'SEO-Einstellungen gespeichert.', 'SEO settings saved.' ) );
		}
		n4s_apps_back( false, 'n4s-seo' );
	}
);

/** Adresse der XML-Sitemap: Yoast SEO und Rank Math haben eine eigene, sonst die von WordPress. */
function n4s_seo_sitemap_url() {
	return '' !== n4s_seo_engine() ? home_url( '/sitemap_index.xml' ) : home_url( '/wp-sitemap.xml' );
}

function n4s_seo_card() {
	$o   = n4s_seo_opt();
	$eng = n4s_seo_engine();
	echo '<h2>SEO</h2>';
	echo '<style>.n4s-ui .n4s-seo-ex{margin:6px 0 0;padding:8px 10px;background:#f6f7f9;border-radius:6px;font-size:12px;line-height:1.7}.n4s-ui .n4s-seo-ex code{background:transparent;padding:0}.n4s-ui .n4s-seo-in{margin-top:8px}.n4s-ui .n4s-seo-in input[type=text]{width:100%;max-width:420px}.n4s-ui .n4s-seo-in textarea{width:100%;max-width:760px}.n4s-ui .n4s-seo-list{margin:6px 0 0;padding-left:18px}.n4s-ui .n4s-seo-savebar{margin:6px 0 28px;padding:0 4px}.n4s-ui .n4s-seo-savebar .button{margin:0}</style>';
	if ( '' !== $eng ) {
		echo '<div class="n4s-card"><p style="margin:0">' . esc_html( n4s_t( 'Yoast SEO oder Rank Math ist aktiv. Titel, Beschreibung, Vorschaubilder, Open Graph, Twitter/X, strukturierte Daten und Sitemap kommen von dort, n4s fügt nichts doppelt ein. Nur „noindex“ kann n4s weiterhin lesen und setzen (auch über die KI-Anbindung); es landet im Feld des SEO-Plugins. Weiterleitungen funktionieren auch mit SEO-Plugin und stehen unten.', 'Yoast SEO or Rank Math is active. Title, description, preview images, Open Graph, Twitter/X, structured data and sitemap come from there, n4s adds nothing twice. n4s can still read and set "noindex" (also via the AI connection); it is stored in the SEO plugin field. Redirects also work with an SEO plugin and are listed below.' ) ) . '</p></div>';
	} else {
		echo '<p class="n4s-lead">' . esc_html( n4s_t( 'Hier stellen Sie ein, was Suchmaschinen und soziale Netzwerke über Ihre Website als Ganzes erfahren. Titel, Beschreibung, Vorschaubild und „noindex“ einer einzelnen Seite stellen Sie direkt im Seiteneditor ein (Feld „n4s – SEO“ neben dem Text).', 'Here you set what search engines and social networks learn about your website as a whole. Title, description, preview image and "noindex" of a single page are set directly in the page editor (field "n4s – SEO" next to the text).' ) ) . '</p>';
	}
	n4s_apps_form_head( 'n4s_seo_save', false, 'display:block', 'data-n4s-warn' );
	if ( '' === $eng ) {
		echo '<div class="n4s-card"><h3>' . esc_html( n4s_t( 'Vorschau beim Teilen', 'Preview when sharing' ) ) . '</h3>';
		n4s_apps_ui_row(
			n4s_t( 'Standardbild', 'Default image' ),
			n4s_t( 'Dieses Bild erscheint, wenn eine Seite geteilt wird (Facebook, LinkedIn, WhatsApp, X) und sie kein eigenes Vorschaubild und kein Beitragsbild hat. Empfohlen: 1200 × 630 Pixel.', 'This image appears when a page is shared (Facebook, LinkedIn, WhatsApp, X) and it has neither its own preview image nor a featured image. Recommended: 1200 × 630 pixels.' ),
			'',
			'<div class="n4s-seo-in">' . n4s_seo_image_picker( 'tw_image', $o['tw_image'] ) . '</div>'
		);
		n4s_apps_ui_row(
			n4s_t( 'Vorschau für Facebook, LinkedIn und WhatsApp', 'Preview for Facebook, LinkedIn and WhatsApp' ),
			n4s_t( 'Gibt Titel, Beschreibung und Bild als „Open Graph“ aus, damit geteilte Links als schöne Karte erscheinen. Nur einschalten, wenn Ihr Theme das nicht schon selbst tut, sonst steht es doppelt im Seitenquelltext.', 'Outputs title, description and image as "Open Graph" so shared links appear as a nice card. Only switch on if your theme does not already do this, otherwise it appears twice in the page source.' ),
			n4s_apps_ui_switch( 'og', $o['og'], n4s_t( 'Open Graph', 'Open Graph' ) )
		);
		n4s_apps_ui_row(
			n4s_t( 'Vorschau für X (Twitter)', 'Preview for X (Twitter)' ),
			n4s_t( 'Gibt eine Karte mit Titel, Beschreibung und Bild für X aus. Ohne Bild erscheint eine kleine, mit Bild eine große Karte.', 'Outputs a card with title, description and image for X. Without an image a small card appears, with an image a large one.' ),
			n4s_apps_ui_switch( 'twitter', $o['twitter'], n4s_t( 'X-Karte', 'X card' ) )
		);
		n4s_apps_ui_row(
			n4s_t( 'Name auf X (Twitter)', 'Name on X (Twitter)' ),
			n4s_t( 'Das Konto Ihres Unternehmens, zum Beispiel @meinefirma. Es wird als Absender der Karte angegeben. Freiwillig, leer lassen ist in Ordnung.', 'Your company account, for example @mycompany. It is given as the sender of the card. Optional, leaving it empty is fine.' ),
			'',
			'<div class="n4s-seo-in"><input type="text" name="tw_site" value="' . esc_attr( $o['tw_site'] ) . '" placeholder="@meinefirma" class="regular-text"></div>'
		);
		echo '</div>';
		echo '<div class="n4s-card"><h3>' . esc_html( n4s_t( 'Strukturierte Daten für Google', 'Structured data for Google' ) ) . '</h3>';
		n4s_apps_ui_row(
			n4s_t( 'Strukturierte Daten ausgeben', 'Output structured data' ),
			n4s_t( 'Teilt Google in maschinenlesbarer Form mit, was Ihre Website ist, wie Ihr Unternehmen heißt und worum es auf der Seite geht. Das kann Suchergebnisse verbessern. Nur einschalten, wenn Ihr Theme das nicht schon selbst tut.', 'Tells Google in machine-readable form what your website is, what your company is called and what the page is about. This can improve search results. Only switch on if your theme does not already do this.' ),
			n4s_apps_ui_switch( 'schema', $o['schema'], n4s_t( 'Strukturierte Daten', 'Structured data' ) )
		);
		n4s_apps_ui_row(
			n4s_t( 'Name des Unternehmens', 'Company name' ),
			n4s_t( 'So soll Ihr Unternehmen in den strukturierten Daten heißen. Leer = Name der Website aus den WordPress-Einstellungen. Wirkt nur, wenn die strukturierten Daten oben eingeschaltet sind.', 'This is how your company is named in the structured data. Empty = site name from the WordPress settings. Only takes effect when the structured data above are switched on.' ),
			'',
			'<div class="n4s-seo-in"><input type="text" name="org_name" value="' . esc_attr( $o['org_name'] ) . '" placeholder="' . esc_attr( get_bloginfo( 'name' ) ) . '" class="regular-text"></div>'
		);
		echo '</div>';
	} else {
		echo '<input type="hidden" name="twitter" value="' . esc_attr( $o['twitter'] ) . '"><input type="hidden" name="og" value="' . esc_attr( $o['og'] ) . '"><input type="hidden" name="schema" value="' . esc_attr( $o['schema'] ) . '"><input type="hidden" name="tw_image" value="' . esc_attr( $o['tw_image'] ) . '"><input type="hidden" name="tw_site" value="' . esc_attr( $o['tw_site'] ) . '"><input type="hidden" name="org_name" value="' . esc_attr( $o['org_name'] ) . '">';
	}
	echo '<div class="n4s-card"><h3>' . esc_html( n4s_t( 'Google Search Console', 'Google Search Console' ) ) . '</h3>';
	n4s_apps_ui_row(
		n4s_t( 'Bestätigungscode', 'Verification code' ),
		n4s_t( 'Zum Bestätigen Ihrer Website in der Google Search Console. Fügen Sie den Code aus dem Meta-Tag ein (der Teil nach content=) oder das ganze Tag. Es erscheint nur auf der Startseite. Leer = nichts wird ausgegeben.', 'To verify your website in Google Search Console. Paste the code from the meta tag (the part after content=) or the whole tag. It appears on the front page only. Empty = nothing is output.' ),
		'',
		'<div class="n4s-seo-in"><input type="text" name="google" value="' . esc_attr( $o['google'] ) . '" class="regular-text"></div>'
	);
	$code = $o['google'];
	$gsc  = 'https://search.google.com/search-console?resource_id=' . rawurlencode( home_url( '/' ) );
	n4s_apps_ui_row(
		n4s_t( 'Stand der Bestätigung', 'Verification status' ),
		'' !== $code ? n4s_t( 'Der Bestätigungscode ist hinterlegt und steht im Kopf der Startseite. Jetzt in der Search Console auf „Bestätigen“ klicken.', 'The verification code is stored and appears in the head of the front page. Now click "Verify" in Search Console.' ) : n4s_t( 'Es ist noch kein Code hinterlegt. In der Search Console die Methode „HTML-Tag“ wählen, den Code oben einfügen und speichern.', 'No code is stored yet. In Search Console choose the "HTML tag" method, paste the code above and save.' ),
		'<span class="n4s-pill ' . ( '' !== $code ? 'g' : 'x' ) . '">' . esc_html( '' !== $code ? n4s_t( 'Code hinterlegt', 'Code stored' ) : n4s_t( 'Kein Code', 'No code' ) ) . '</span> <a class="button" href="' . esc_url( $gsc ) . '" target="_blank" rel="noopener">' . esc_html( n4s_t( 'Google Search Console öffnen', 'Open Google Search Console' ) ) . '</a>'
	);
	$sm   = n4s_seo_sitemap_url();
	$path = ltrim( (string) wp_parse_url( $sm, PHP_URL_PATH ), '/' );
	$cp   = function ( $val ) {
		return '<input type="text" readonly value="' . esc_attr( $val ) . '" class="regular-text code n4s-seo-copyval" style="width:300px;max-width:100%"> <button type="button" class="button n4s-seo-copy" data-done="' . esc_attr( n4s_t( 'Kopiert', 'Copied' ) ) . '">' . esc_html( n4s_t( 'Kopieren', 'Copy' ) ) . '</button>';
	};
	n4s_apps_ui_row(
		n4s_t( 'Sitemap für Google', 'Sitemap for Google' ),
		n4s_t( 'In der Search Console unter „Sitemaps“ eintragen. Google erwartet nur den Pfad hinter der Domain.', 'Enter in Search Console under "Sitemaps". Google expects only the path after the domain.' ),
		'',
		'<div class="n4s-seo-in">' . $cp( $path ) . '</div>'
	);
	n4s_apps_ui_row(
		n4s_t( 'Sitemap für Bing', 'Sitemap for Bing' ),
		n4s_t( 'In den Bing Webmaster Tools unter „Sitemaps“ eintragen. Bing erwartet die vollständige Adresse.', 'Enter in Bing Webmaster Tools under "Sitemaps". Bing expects the full address.' ),
		'<a class="button" href="https://www.bing.com/webmasters" target="_blank" rel="noopener">' . esc_html( n4s_t( 'Bing Webmaster Tools öffnen', 'Open Bing Webmaster Tools' ) ) . '</a>',
		'<div class="n4s-seo-in">' . $cp( $sm ) . ' <a href="' . esc_url( $sm ) . '" target="_blank" rel="noopener">' . esc_html( n4s_t( 'Sitemap ansehen', 'View sitemap' ) ) . '</a></div>'
	);
	$li = function ( $items ) {
		return '<ol style="margin:6px 0 0 18px">' . implode( '', array_map( function ( $t ) {
			return '<li>' . $t . '</li>';
		}, $items ) ) . '</ol>';
	};
	$e = 'esc_html';
	echo '<details style="margin-top:10px"><summary>' . esc_html( n4s_t( 'So tragen Sie die Sitemap bei Google und Bing ein', 'How to submit the sitemap to Google and Bing' ) ) . '</summary>';
	echo '<p>' . esc_html( n4s_t( 'Die Sitemap ist die Liste aller Seiten, die Suchmaschinen kennen sollen. Wenn Sie sie bei Google und Bing eintragen, finden beide neue und geänderte Seiten schneller. Das geht einmal pro Suchmaschine; danach holen sie die Sitemap selbst regelmäßig ab.', 'The sitemap is the list of all pages search engines should know. If you submit it to Google and Bing, both find new and changed pages faster. You do this once per search engine; after that they fetch the sitemap on their own.' ) ) . '</p>';
	echo '<h4 style="margin:12px 0 0">' . esc_html( n4s_t( 'Google Search Console', 'Google Search Console' ) ) . '</h4>';
	echo $li( array( // phpcs:ignore WordPress.Security.EscapeOutput
		$e( n4s_t( 'Website bestätigen (Bestätigungscode oben), dann die Search Console öffnen und Ihre Website auswählen.', 'Verify your website (verification code above), then open Search Console and select your website.' ) ),
		$e( n4s_t( 'Im Menü links unter „Indexierung“ auf „Sitemaps“ klicken.', 'In the left menu under "Indexing" click "Sitemaps".' ) ),
		$e( n4s_t( 'Bei „Neue Sitemap hinzufügen“ den Pfad eintragen: ', 'Under "Add a new sitemap" enter the path: ' ) ) . '<code>' . esc_html( $path ) . '</code>',
		$e( n4s_t( 'Auf „Senden“ klicken. Der Status steht anfangs oft auf „Ausstehend“ und wechselt nach einiger Zeit auf „Erfolgreich“.', 'Click "Submit". The status often shows "Pending" at first and changes to "Success" after a while.' ) ),
	) );
	echo '<h4 style="margin:12px 0 0">' . esc_html( n4s_t( 'Bing Webmaster Tools', 'Bing Webmaster Tools' ) ) . '</h4>';
	echo $li( array( // phpcs:ignore WordPress.Security.EscapeOutput
		$e( n4s_t( 'Bei den Bing Webmaster Tools anmelden. Ist Ihre Website schon in der Google Search Console bestätigt, können Sie sie von dort importieren und sparen die erneute Bestätigung.', 'Sign in to Bing Webmaster Tools. If your website is already verified in Google Search Console, you can import it from there and skip the verification.' ) ),
		$e( n4s_t( 'Website auswählen und im Menü auf „Sitemaps“ gehen.', 'Select your website and go to "Sitemaps" in the menu.' ) ),
		$e( n4s_t( 'Die vollständige Adresse eintragen (Bing braucht anders als Google die ganze Adresse): ', 'Enter the full address (unlike Google, Bing needs the whole address): ' ) ) . '<code>' . esc_html( $sm ) . '</code>',
		$e( n4s_t( 'Absenden. Optional lässt sich zusätzlich „IndexNow“ einschalten: Damit meldet die Website neue und geänderte Seiten sofort an Bing. Es ergänzt die Sitemap, ersetzt sie aber nicht.', 'Submit. Optionally you can also switch on "IndexNow": it reports new and changed pages to Bing right away. It complements the sitemap but does not replace it.' ) ),
	) );
	echo '<h4 style="margin:12px 0 0">' . esc_html( n4s_t( 'Gut zu wissen', 'Good to know' ) ) . '</h4>';
	echo $li( array( // phpcs:ignore WordPress.Security.EscapeOutput
		$e( n4s_t( 'robots.txt: Die automatische robots.txt von WordPress verweist schon auf die Sitemap. Haben Sie eine eigene robots.txt-Datei im Hauptverzeichnis, ergänzen Sie dort die Zeile ', 'robots.txt: the automatic robots.txt of WordPress already points to the sitemap. If you have your own robots.txt file in the root directory, add the line ' ) ) . '<code>Sitemap: ' . esc_html( $sm ) . '</code>',
		$e( n4s_t( 'Nur Seiten, die in Suchmaschinen erscheinen sollen, gehören in die Sitemap: keine Weiterleitungen, keine Fehlerseiten und keine Seiten mit noindex. Die Sitemap von WordPress hält sich daran, Seiten mit noindex fehlen darin.', 'Only pages that should appear in search engines belong in the sitemap: no redirects, no error pages and no pages with noindex. The WordPress sitemap follows this, pages with noindex are left out.' ) ),
	) );
	echo '</details>';
	echo '<script>(function(){document.addEventListener("click",function(e){var b=e.target.closest(".n4s-seo-copy");if(!b)return;e.preventDefault();var i=b.parentNode.querySelector(".n4s-seo-copyval"),t=i.value,o=b.textContent;function ok(){b.textContent=b.dataset.done;setTimeout(function(){b.textContent=o},1500)}i.select();if(navigator.clipboard&&window.isSecureContext){navigator.clipboard.writeText(t).then(ok,function(){document.execCommand("copy");ok()})}else{document.execCommand("copy");ok()}})})();</script>'; // phpcs:ignore WordPress.Security.EscapeOutput
	echo '</div>';
	$lines = array();
	foreach ( $o['redirects'] as $r ) {
		$lines[] = $r['from'] . ' => ' . $r['to'] . ( 301 !== (int) $r['code'] ? ' | ' . (int) $r['code'] : '' );
	}
	echo '<div class="n4s-card"><h3>' . esc_html( n4s_t( 'Weiterleitungen', 'Redirects' ) ) . '</h3>';
	n4s_apps_ui_row(
		n4s_t( 'Alte Adressen umleiten', 'Redirect old addresses' ),
		n4s_t( 'Besucher und Suchmaschinen, die eine alte Adresse aufrufen, landen automatisch auf der neuen. So geht keine Platzierung verloren, wenn Seiten umziehen oder wegfallen. Eine Zeile je Weiterleitung: alte Adresse, dann „=>“, dann das Ziel.', 'Visitors and search engines that open an old address land on the new one automatically. This way no ranking is lost when pages move or disappear. One line per redirect: old address, then "=>", then the target.' ),
		'',
		'<div class="n4s-seo-in"><textarea name="redirects" rows="5" class="large-text code" placeholder="/alte-seite/ => /neue-seite/">' . esc_textarea( implode( "\n", $lines ) ) . '</textarea><div class="n4s-seo-ex"><code>/alt/ => /neu/</code> ' . esc_html( n4s_t( 'dauerhaft umziehen (301, Standard)', 'permanent move (301, default)' ) ) . '<br><code>/aktion/ => /angebot/ | 302</code> ' . esc_html( n4s_t( 'nur vorübergehend (302)', 'temporary only (302)' ) ) . '<br><code>/alt/ => https://example.com/ </code> ' . esc_html( n4s_t( 'auf eine andere Website', 'to another website' ) ) . '<br><code>/entfernt/ => | 410</code> ' . esc_html( n4s_t( 'Seite gibt es nicht mehr („gelöscht“, 410)', 'page is gone for good ("gone", 410)' ) ) . '</div></div>'
	);
	echo '</div>';
	echo '<div class="n4s-save n4s-seo-savebar">';
	submit_button( n4s_t( 'Speichern', 'Save' ), 'primary', 'submit', false );
	echo '</div></form>';
	$ids = n4s_seo_noindex_ids();
	echo '<div class="n4s-card"><h3>' . esc_html( n4s_t( 'Stand', 'Status' ) ) . '</h3>';
	$list = '';
	if ( $ids ) {
		$list = '<ul class="n4s-seo-list">';
		foreach ( $ids as $id ) {
			$list .= '<li><a href="' . esc_url( (string) get_edit_post_link( $id ) ) . '">' . esc_html( get_the_title( $id ) ) . '</a></li>';
		}
		$list .= '</ul>';
	}
	n4s_apps_ui_row(
		n4s_t( 'Seiten mit noindex', 'Pages with noindex' ),
		$ids ? sprintf( n4s_t( '%d Seiten sind für Suchmaschinen versteckt:', '%d pages are hidden from search engines:' ), count( $ids ) ) : n4s_t( 'Keine. Alle Seiten dürfen in Suchmaschinen erscheinen.', 'None. All pages may appear in search engines.' ),
		'',
		$list
	);
	echo '</div>';
}
