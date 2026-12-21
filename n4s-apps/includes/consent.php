<?php
/**
 * Datenschutz (Funktion „Datenschutz“): Einwilligungsbanner, Blocker, Protokoll, Google Consent Mode v2.
 *  - Banner mit Kategorien (notwendig, Funktionen, Statistik, Marketing, externe Medien); „Alle akzeptieren“ und
 *    „Nur notwendige“ sind gleichwertig, nichts ist vorausgewählt. Wahl im Cookie n4s_consent (180 Tage).
 *  - Blocker: Skripte und iFrames bekannter Dienste (und eigene Einträge) werden im Seitenquelltext durch inaktive
 *    Platzhalter ersetzt und erst nach Einwilligung im Browser geladen. Das geschieht unabhängig vom Cookie und ist damit
 *    mit Seiten-Caches verträglich.
 *  - Protokoll: Zeit, Bannerversion, Auswahl, täglich wechselnde Kurzkennung (kein Klartext, keine IP), Aufbewahrungsfrist, CSV-Export.
 *  - Google Consent Mode v2: Standard „verweigert“, Update beim Klick.
 * Kompatibilität: Ist ein anderes Consent-Plugin aktiv (Complianz, Borlabs, Real Cookie Banner, CookieYes, Cookiebot u. a.),
 * zeigt n4s kein Banner und blockiert nichts; der Tab zeigt einen Hinweis.
 * Einstellungen: Option n4s_consent. Hilfsmittel, keine Rechtsberatung.
 */

defined( 'ABSPATH' ) || exit;

define( 'N4S_CONSENT_DB', 1 );

/** Kategorien (außer „notwendig“, die immer an ist): Schlüssel => array( Name, Erklärung ). */
function n4s_consent_cats() {
	return array(
		'functional' => array( n4s_t( 'Funktionen', 'Functions' ), n4s_t( 'Komfortfunktionen, zum Beispiel gespeicherte Einstellungen.', 'Convenience features, for example saved settings.' ) ),
		'statistics' => array( n4s_t( 'Statistik', 'Statistics' ), n4s_t( 'Helfen zu verstehen, wie die Website genutzt wird.', 'Help to understand how the website is used.' ) ),
		'marketing'  => array( n4s_t( 'Marketing', 'Marketing' ), n4s_t( 'Für Werbung und Auswertung über mehrere Websites hinweg.', 'For advertising and analysis across several websites.' ) ),
		'media'      => array( n4s_t( 'Externe Medien', 'External media' ), n4s_t( 'Videos, Karten und Beiträge anderer Anbieter. Dabei wird Ihre IP-Adresse an diese übertragen.', 'Videos, maps and posts from other providers. Your IP address is transmitted to them.' ) ),
	);
}

function n4s_consent_default_texts() {
	return array(
		'title' => n4s_t( 'Wir respektieren Ihre Privatsphäre', 'We respect your privacy' ),
		'text'  => n4s_t( 'Wir verwenden Cookies und externe Dienste. Notwendige sind immer aktiv. Alle anderen laden wir nur, wenn Sie zustimmen. Ihre Wahl können Sie jederzeit ändern.', 'We use cookies and external services. Necessary ones are always active. We load all others only if you agree. You can change your choice at any time.' ),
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
	);
}

/** Aktives anderes Consent-Plugin (Ordnername) oder ''. */
function n4s_consent_other_plugin() {
	$slugs = array( 'complianz-gdpr', 'complianz-gdpr-premium', 'complianz-terms-conditions', 'borlabs-cookie', 'real-cookie-banner', 'real-cookie-banner-pro', 'cookie-law-info', 'cookie-notice', 'cookiebot', 'gdpr-cookie-compliance', 'cookies-and-content-security-policy', 'usercentrics-cmp' );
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

/** Soll das Banner mit Blocker jetzt ausgeliefert werden? */
function n4s_consent_live() {
	static $r = null;
	if ( null !== $r ) {
		return $r;
	}
	$o = n4s_consent_opt();
	$r = (bool) $o['active'] && '' === n4s_consent_other_plugin();
	if ( $r && ( is_admin() || wp_doing_ajax() || is_feed() || is_embed() || is_customize_preview() || isset( $_GET['et_fb'] ) || isset( $_GET['et_pb_preview'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$r = false;
	}
	return $r;
}

/**
 * Bekannte Dienste: Name, Kategorie, Fundstellen in der Adresse (src) und im Skripttext (inline).
 * Erweiterbar mit dem Filter n4s_consent_templates.
 */
function n4s_consent_templates() {
	$t = array(
		array( 'YouTube', 'media', array( 'youtube.com/embed', 'youtube-nocookie.com', 'youtube.com/iframe_api' ), array() ),
		array( 'Vimeo', 'media', array( 'player.vimeo.com', 'vimeo.com/api/player' ), array() ),
		array( 'Google Maps', 'media', array( 'google.com/maps', 'maps.googleapis.com', 'maps.google.com' ), array( 'maps.googleapis.com' ) ),
		array( 'OpenStreetMap', 'media', array( 'openstreetmap.org/export/embed' ), array() ),
		array( 'Spotify', 'media', array( 'open.spotify.com/embed' ), array() ),
		array( 'SoundCloud', 'media', array( 'w.soundcloud.com/player' ), array() ),
		array( 'Instagram', 'media', array( 'instagram.com/embed', 'instagram.com/p/', 'platform.instagram.com' ), array() ),
		array( 'TikTok', 'media', array( 'tiktok.com/embed', 'tiktok.com/player' ), array() ),
		array( 'X (Twitter)', 'media', array( 'platform.twitter.com', 'platform.x.com' ), array() ),
		array( 'Google Tag Manager', 'statistics', array( 'googletagmanager.com' ), array( 'googletagmanager.com' ) ),
		array( 'Google Analytics', 'statistics', array( 'google-analytics.com', 'analytics.google.com' ), array( 'google-analytics.com', "gtag('config'", 'gtag("config"' ) ),
		array( 'Matomo', 'statistics', array( 'matomo.js', 'piwik.js' ), array( '_paq.push' ) ),
		array( 'Hotjar', 'statistics', array( 'static.hotjar.com' ), array( 'static.hotjar.com' ) ),
		array( 'Microsoft Clarity', 'statistics', array( 'clarity.ms' ), array( 'clarity.ms' ) ),
		array( 'Meta Pixel', 'marketing', array( 'connect.facebook.net' ), array( 'connect.facebook.net', 'fbq(' ) ),
		array( 'Google Ads', 'marketing', array( 'googleadservices.com', 'googlesyndication.com', 'doubleclick.net' ), array( 'googleadservices.com' ) ),
		array( 'LinkedIn Insight', 'marketing', array( 'snap.licdn.com' ), array( 'snap.licdn.com' ) ),
		array( 'TikTok Pixel', 'marketing', array( 'analytics.tiktok.com' ), array( 'analytics.tiktok.com' ) ),
		array( 'Pinterest', 'marketing', array( 'assets.pinterest.com', 's.pinimg.com' ), array() ),
	);
	foreach ( n4s_consent_opt()['custom'] as $c ) {
		$t[] = array( $c['name'], $c['cat'], array( $c['needle'] ), array( $c['needle'] ) );
	}
	$t = apply_filters( 'n4s_consent_templates', $t );
	return is_array( $t ) ? $t : array();
}

function n4s_consent_match( array $tpl, $subject, $is_src ) {
	foreach ( $tpl as $t ) {
		if ( ! is_array( $t ) || count( $t ) < 4 ) {
			continue;
		}
		foreach ( (array) ( $is_src ? $t[2] : $t[3] ) as $needle ) {
			if ( '' !== $needle && false !== stripos( $subject, $needle ) ) {
				return $t;
			}
		}
	}
	return null;
}

/** Seitenquelltext: Skripte und iFrames bekannter Dienste durch inaktive Platzhalter ersetzen. */
function n4s_consent_filter( $html ) {
	if ( ! is_string( $html ) || false === stripos( $html, '<html' ) ) {
		return $html;
	}
	$tpl  = n4s_consent_templates();
	$cats = n4s_consent_cats();
	$out  = preg_replace_callback(
		'#<script\b([^>]*)>(.*?)</script>#is',
		function ( $m ) use ( $tpl, $cats ) {
			$attrs = $m[1];
			$body  = $m[2];
			if ( false !== strpos( $attrs, 'data-n4s-' ) || false !== strpos( $attrs . $body, 'n4s-consent' ) || false !== strpos( $body, 'n4sConsent' ) ) {
				return $m[0];
			}
			if ( preg_match( '/\btype\s*=\s*["\']?([^"\'\s>]+)/i', $attrs, $ty ) && ! preg_match( '#^(text|application)/(javascript|ecmascript)$|^module$#i', $ty[1] ) ) {
				return $m[0];
			}
			$src = '';
			$has = preg_match( '/\bsrc\s*=\s*(["\'])(.*?)\1/is', $attrs, $s );
			if ( $has ) {
				$src = $s[2];
			}
			$hit = n4s_consent_match( $tpl, $has ? $src : $body, (bool) $has );
			if ( ! $hit || ! isset( $cats[ $hit[1] ] ) ) {
				return $m[0];
			}
			$attrs = preg_replace( '/\s(type|src)\s*=\s*(["\'])(.*?)\2/is', '', $attrs );
			return '<script type="text/plain" data-n4s-cat="' . esc_attr( $hit[1] ) . '" data-n4s-name="' . esc_attr( $hit[0] ) . '"' . ( $has ? ' data-n4s-src="' . $src . '"' : '' ) . $attrs . '>' . ( $has ? '' : $body ) . '</script>';
		},
		$html
	);
	if ( null === $out ) {
		return $html;
	}
	$out2 = preg_replace_callback(
		'#<iframe\b([^>]*)>(.*?)</iframe>#is',
		function ( $m ) use ( $tpl, $cats ) {
			$attrs = $m[1];
			if ( false !== strpos( $attrs, 'data-n4s-' ) || ! preg_match( '/\b(?:data-)?src\s*=\s*(["\'])(.*?)\1/is', $attrs, $s ) ) {
				return $m[0];
			}
			$hit = n4s_consent_match( $tpl, $s[2], true );
			if ( ! $hit || ! isset( $cats[ $hit[1] ] ) ) {
				return $m[0];
			}
			$attrs = preg_replace( '/\s(?:data-)?(?:src|srcdoc)\s*=\s*(["\'])(.*?)\1/is', '', $attrs );
			return '<iframe data-n4s-cat="' . esc_attr( $hit[1] ) . '" data-n4s-name="' . esc_attr( $hit[0] ) . '" data-n4s-src="' . $s[2] . '" hidden' . $attrs . '></iframe>';
		},
		$out
	);
	return null === $out2 ? $out : $out2;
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
		echo '<script id="n4s-consent-mode">window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}gtag("consent","default",{ad_storage:"denied",ad_user_data:"denied",ad_personalization:"denied",analytics_storage:"denied",functionality_storage:"denied",personalization_storage:"denied",security_storage:"granted",wait_for_update:500});(function(){var m=document.cookie.match(/(?:^|; )n4s_consent=([^;]*)/);if(!m)return;var p=decodeURIComponent(m[1]).split(":");if(+p[0]!==' . (int) $o['ver'] . ')return;var a=p[1]?p[1].split(","):[],g=function(x){return a.indexOf(x)>-1?"granted":"denied"};gtag("consent","update",{analytics_storage:g("statistics"),ad_storage:g("marketing"),ad_user_data:g("marketing"),ad_personalization:g("marketing"),functionality_storage:g("functional"),personalization_storage:g("functional")})})();</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- feste Zeichenfolge, nur die Version ist eine Zahl.
	},
	0
);

/** Banner und Aktivierung im Browser. */
add_action(
	'wp_footer',
	function () {
		if ( ! n4s_consent_live() ) {
			return;
		}
		$o   = n4s_consent_opt();
		$def = n4s_consent_default_texts();
		$pol = '' !== $o['policy'] ? $o['policy'] : (string) get_privacy_policy_url();
		$cfg = array(
			'v'    => (int) $o['ver'],
			'cm'   => (int) $o['consent_mode'],
			'log'  => $o['log'] ? admin_url( 'admin-ajax.php' ) : '',
			'cats' => array_map(
				function ( $k, $c ) {
					return array( 'k' => $k, 'l' => $c[0], 'd' => $c[1] );
				},
				array_keys( n4s_consent_cats() ),
				array_values( n4s_consent_cats() )
			),
			'nec'  => array( n4s_t( 'Notwendig', 'Necessary' ), n4s_t( 'Für Betrieb und Sicherheit der Website nötig, immer aktiv.', 'Needed for operation and security of the website, always active.' ) ),
			'title' => '' !== $o['title'] ? $o['title'] : $def['title'],
			'text'  => '' !== $o['text'] ? $o['text'] : $def['text'],
			'links' => array_values( array_filter( array(
				$pol ? array( n4s_t( 'Datenschutzerklärung', 'Privacy policy' ), $pol ) : null,
				$o['imprint'] ? array( n4s_t( 'Impressum', 'Legal notice' ), $o['imprint'] ) : null,
			) ) ),
			't'    => array(
				'all'    => n4s_t( 'Alle akzeptieren', 'Accept all' ),
				'none'   => n4s_t( 'Nur notwendige', 'Necessary only' ),
				'set'    => n4s_t( 'Einstellungen', 'Settings' ),
				'save'   => n4s_t( 'Auswahl speichern', 'Save selection' ),
				'load'   => n4s_t( 'Inhalt laden', 'Load content' ),
				'ph'     => n4s_t( '%s ist blockiert. Beim Laden werden Daten an den Anbieter übertragen.', '%s is blocked. Loading it transmits data to the provider.' ),
				'region' => n4s_t( 'Datenschutz-Einstellungen', 'Privacy settings' ),
			),
		);
		echo '<style id="n4s-consent-css">#n4s-consent{position:fixed;left:12px;right:12px;bottom:12px;z-index:2147483000;max-width:760px;margin:0 auto;background:#fff;color:#1d2327;border:1px solid #c3c4c7;border-radius:10px;box-shadow:0 8px 30px rgba(0,0,0,.25);padding:18px 20px;font:15px/1.5 system-ui,-apple-system,Segoe UI,sans-serif}#n4s-consent h2{margin:0 0 6px;font-size:17px}#n4s-consent p{margin:0 0 10px}#n4s-consent a{color:inherit;text-decoration:underline}#n4s-consent .n4s-c-r{display:flex;flex-wrap:wrap;gap:8px;margin-top:12px}#n4s-consent button,.n4s-ph button{font:inherit;cursor:pointer;padding:9px 14px;border-radius:6px;border:1px solid #1d2327;background:#fff;color:#1d2327;flex:1 1 140px}#n4s-consent button:hover,.n4s-ph button:hover{background:#1d2327;color:#fff}#n4s-consent .n4s-c-set{display:none;margin-top:10px}#n4s-consent .n4s-c-set label{display:block;margin:6px 0}#n4s-consent .n4s-c-set small{display:block;margin-left:24px;opacity:.75}#n4s-consent .n4s-c-l{margin-top:10px;font-size:13px}#n4s-consent .n4s-c-l a{margin-right:14px}.n4s-ph{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:10px;text-align:center;padding:20px;background:#f0f0f1;color:#1d2327;border:1px solid #c3c4c7;border-radius:8px;font:14px/1.4 system-ui,sans-serif;min-height:120px;box-sizing:border-box;max-width:100%}.n4s-ph button{flex:0 0 auto}</style>' . "\n";
		echo '<script id="n4s-consent-js">window.n4sConsentCfg=' . wp_json_encode( $cfg ) . ';' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput
		echo '(function(){var C=window.n4sConsentCfg,D=document,K="n4s_consent";' . "\n";
		echo 'function rd(){var m=D.cookie.match(new RegExp("(?:^|; )"+K+"=([^;]*)"));if(!m)return null;var p=decodeURIComponent(m[1]).split(":");if(+p[0]!==C.v)return null;return p[1]?p[1].split(","):[]}' . "\n";
		echo 'function wr(a){D.cookie=K+"="+encodeURIComponent(C.v+":"+a.join(","))+";path=/;max-age=15552000;SameSite=Lax"+(location.protocol==="https:"?";Secure":"")}' . "\n";
		echo 'function cm(a){if(!C.cm||!window.gtag)return;var g=function(x){return a.indexOf(x)>-1?"granted":"denied"};gtag("consent","update",{analytics_storage:g("statistics"),ad_storage:g("marketing"),ad_user_data:g("marketing"),ad_personalization:g("marketing"),functionality_storage:g("functional"),personalization_storage:g("functional")})}' . "\n";
		echo 'function el(t,c,x){var e=D.createElement(t);if(c)e.className=c;if(x)e.textContent=x;return e}' . "\n";
		echo 'function ph(f,a){if(f.n4sPh)return;var d=el("div","n4s-ph"),h=parseInt(f.getAttribute("height"),10),w=f.getAttribute("width");if(h)d.style.minHeight=h+"px";if(w&&/^\d+$/.test(w))d.style.maxWidth=w+"px";d.appendChild(el("span","",C.t.ph.replace("%s",f.getAttribute("data-n4s-name"))));var b=el("button","",C.t.load);b.type="button";b.onclick=function(){var c=f.getAttribute("data-n4s-cat"),n=(rd()||[]).slice();if(n.indexOf(c)<0)n.push(c);save(n)};d.appendChild(b);f.parentNode.insertBefore(d,f);f.n4sPh=d}' . "\n";
		echo 'function act(a){[].forEach.call(D.querySelectorAll("script[data-n4s-cat]"),function(s){if(a.indexOf(s.getAttribute("data-n4s-cat"))<0||s.n4sDone)return;s.n4sDone=1;var n=D.createElement("script");[].forEach.call(s.attributes,function(t){if(!/^(type|data-n4s-)/.test(t.name))n.setAttribute(t.name,t.value)});var u=s.getAttribute("data-n4s-src");if(u){n.src=u;n.async=false}else n.text=s.text;s.parentNode.replaceChild(n,s)});[].forEach.call(D.querySelectorAll("iframe[data-n4s-cat]"),function(f){if(a.indexOf(f.getAttribute("data-n4s-cat"))<0){ph(f,a);return}if(f.n4sPh){f.n4sPh.parentNode.removeChild(f.n4sPh);f.n4sPh=null}f.removeAttribute("hidden");f.src=f.getAttribute("data-n4s-src")})}' . "\n";
		echo 'function lg(a){if(!C.log)return;var f=new FormData();f.append("action","n4s_consent_log");f.append("v",C.v);f.append("c",a.join(","));if(navigator.sendBeacon)navigator.sendBeacon(C.log,f);else if(window.fetch)fetch(C.log,{method:"POST",body:f,keepalive:true})}' . "\n";
		echo 'function save(a){wr(a);cm(a);act(a);lg(a);var b=D.getElementById("n4s-consent");if(b)b.parentNode.removeChild(b);try{D.dispatchEvent(new CustomEvent("n4s-consent",{detail:a}))}catch(e){}}' . "\n";
		echo 'function open(show){var o=D.getElementById("n4s-consent");if(o)o.parentNode.removeChild(o);var cur=rd()||[],b=el("div");b.id="n4s-consent";b.setAttribute("role","dialog");b.setAttribute("aria-label",C.t.region);b.appendChild(el("h2","",C.title));b.appendChild(el("p","",C.text));var s=el("div","n4s-c-set"),l=el("label");var c0=el("input");c0.type="checkbox";c0.checked=true;c0.disabled=true;l.appendChild(c0);l.appendChild(D.createTextNode(" "+C.nec[0]));l.appendChild(el("small","",C.nec[1]));s.appendChild(l);var cb=[];C.cats.forEach(function(k){var l=el("label"),i=el("input");i.type="checkbox";i.value=k.k;i.checked=cur.indexOf(k.k)>-1;cb.push(i);l.appendChild(i);l.appendChild(D.createTextNode(" "+k.l));l.appendChild(el("small","",k.d));s.appendChild(l)});b.appendChild(s);var r=el("div","n4s-c-r");function bt(t,f){var x=el("button","",t);x.type="button";x.onclick=f;r.appendChild(x);return x}bt(C.t.all,function(){save(C.cats.map(function(k){return k.k}))});bt(C.t.none,function(){save([])});var sv=bt(C.t.save,function(){save(cb.filter(function(i){return i.checked}).map(function(i){return i.value}))});sv.style.display="none";var st=bt(C.t.set,function(){s.style.display="block";sv.style.display="";st.style.display="none"});if(show){st.click()}b.appendChild(r);if(C.links.length){var ls=el("div","n4s-c-l");C.links.forEach(function(x){var a=el("a","",x[0]);a.href=x[1];ls.appendChild(a)});b.appendChild(ls)}D.body.appendChild(b)}' . "\n";
		echo 'window.n4sConsentOpen=function(){open(true)};D.addEventListener("click",function(e){var t=e.target.closest&&e.target.closest(".n4s-consent-open,a[href=\"#n4s-consent\"]");if(t){e.preventDefault();open(true)}});' . "\n";
		echo 'function go(){var a=rd();if(a===null){act([]);open(false)}else act(a)}if(D.readyState==="loading")D.addEventListener("DOMContentLoaded",go);else go()})();</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput
	},
	99
);

/** Shortcode [n4s_consent_settings text="Cookie-Einstellungen"]: Link, der das Banner wieder öffnet (für Fußzeile oder Datenschutzerklärung). */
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

/** Wahl protokollieren (öffentlich, ohne Nonce, weil Seiten gecacht sind; Kurzkennung wechselt täglich). */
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
	if ( $ver !== $o['ver'] || get_transient( $key ) === $cats ) {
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

/* ------------------------------------------------------------------ Einstellungen */

/** Eigene Blocker aus Text: je Zeile „Fundstelle | Kategorie | Name“. */
function n4s_consent_parse_custom( $text ) {
	$out = array();
	foreach ( preg_split( '/\r\n|\r|\n/', (string) $text ) as $line ) {
		$p = array_map( 'trim', explode( '|', $line ) );
		if ( count( $p ) < 2 ) {
			continue;
		}
		$needle = sanitize_text_field( $p[0] );
		$cat    = strtolower( sanitize_text_field( $p[1] ) );
		if ( strlen( $needle ) < 4 || strlen( $needle ) > 100 || ! isset( n4s_consent_cats()[ $cat ] ) ) {
			continue;
		}
		$out[] = array( 'needle' => $needle, 'cat' => $cat, 'name' => isset( $p[2] ) && '' !== $p[2] ? sanitize_text_field( $p[2] ) : $needle );
		if ( count( $out ) >= 50 ) {
			break;
		}
	}
	return $out;
}

/** Einstellungen speichern: nur die übergebenen Schlüssel ändern sich. Gemeinsam für den Tab und das KI-Werkzeug. */
function n4s_consent_apply( array $in ) {
	$o   = n4s_consent_opt();
	$old = $o;
	foreach ( array( 'active', 'consent_mode', 'log' ) as $k ) {
		if ( isset( $in[ $k ] ) ) {
			$o[ $k ] = filter_var( $in[ $k ], FILTER_VALIDATE_BOOLEAN ) ? 1 : 0;
		}
	}
	foreach ( array( 'title', 'text' ) as $k ) {
		if ( isset( $in[ $k ] ) ) {
			$o[ $k ] = 'text' === $k ? sanitize_textarea_field( (string) $in[ $k ] ) : sanitize_text_field( (string) $in[ $k ] );
		}
	}
	foreach ( array( 'policy', 'imprint' ) as $k ) {
		if ( isset( $in[ $k ] ) ) {
			$o[ $k ] = esc_url_raw( trim( (string) $in[ $k ] ) );
		}
	}
	if ( isset( $in['log_days'] ) ) {
		$o['log_days'] = max( 1, min( 3650, (int) $in['log_days'] ) );
	}
	if ( isset( $in['custom'] ) ) {
		$o['custom'] = n4s_consent_parse_custom( $in['custom'] );
	}
	if ( ! empty( $in['reask'] ) || $o['title'] !== $old['title'] || $o['text'] !== $old['text'] || $o['custom'] !== $old['custom'] ) {
		$o['ver'] = $old['ver'] + 1; // Texte oder Dienste geändert: alle Besucher werden erneut gefragt.
	}
	update_option( 'n4s_consent', $o, false );
	return $o;
}

add_action(
	'admin_post_n4s_consent_save',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			n4s_apps_deny();
		}
		n4s_apps_verify( 'n4s_consent_save' );
		n4s_consent_apply(
			array(
				'active'       => ! empty( $_POST['active'] ),
				'consent_mode' => ! empty( $_POST['consent_mode'] ),
				'log'          => ! empty( $_POST['log'] ),
				'log_days'     => isset( $_POST['log_days'] ) ? absint( wp_unslash( $_POST['log_days'] ) ) : 365,
				'title'        => isset( $_POST['title'] ) ? wp_unslash( $_POST['title'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- wird in n4s_consent_apply bereinigt.
				'text'         => isset( $_POST['text'] ) ? wp_unslash( $_POST['text'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
				'policy'       => isset( $_POST['policy'] ) ? wp_unslash( $_POST['policy'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
				'imprint'      => isset( $_POST['imprint'] ) ? wp_unslash( $_POST['imprint'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
				'custom'       => isset( $_POST['custom'] ) ? wp_unslash( $_POST['custom'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
				'reask'        => ! empty( $_POST['reask'] ),
			)
		);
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

function n4s_consent_card() {
	$o     = n4s_consent_opt();
	$def   = n4s_consent_default_texts();
	$other = n4s_consent_other_plugin();
	echo '<h2>' . esc_html( n4s_t( 'Datenschutz', 'Privacy' ) ) . '</h2>';
	echo '<style>.n4s-ui .n4s-pv-in{margin-top:8px}.n4s-ui .n4s-pv-in input[type=text],.n4s-ui .n4s-pv-in input[type=url],.n4s-ui .n4s-pv-in textarea{width:100%;max-width:520px}</style>';
	echo '<p class="n4s-lead">' . esc_html( n4s_t( 'Einwilligungsbanner mit Blocker für Skripte und eingebettete Inhalte, Protokoll der Einwilligungen und Google Consent Mode v2. Das ist ein Hilfsmittel, keine Rechtsberatung: Datenschutzerklärung und Einstellungen müssen zu den tatsächlich genutzten Diensten passen.', 'Consent banner with blocker for scripts and embedded content, consent log and Google Consent Mode v2. This is a tool, not legal advice: the privacy policy and settings must match the services actually used.' ) ) . '</p>';
	if ( '' !== $other ) {
		echo '<div class="n4s-card"><p style="margin:0"><b>' . esc_html( n4s_t( 'Anderes Consent-Plugin aktiv', 'Another consent plugin is active' ) ) . '</b> (' . esc_html( $other ) . '). ' . esc_html( n4s_t( 'n4s zeigt deshalb kein Banner und blockiert nichts, damit nichts doppelt erscheint. Die Einstellungen bleiben gespeichert.', 'n4s therefore shows no banner and blocks nothing, so nothing appears twice. The settings stay saved.' ) ) . '</p></div>';
	}
	n4s_apps_form_head( 'n4s_consent_save', false, 'display:block' );
	echo '<div class="n4s-card"><h3>' . esc_html( n4s_t( 'Banner', 'Banner' ) ) . '</h3>';
	n4s_apps_ui_row(
		n4s_t( 'Banner und Blocker einschalten', 'Switch on banner and blocker' ),
		n4s_t( 'Solange das aus ist, zeigt die Website nichts an und blockiert nichts. Erst Dienste und Texte prüfen, dann einschalten.', 'While this is off, the website shows nothing and blocks nothing. Check services and texts first, then switch on.' ),
		n4s_apps_ui_switch( 'active', $o['active'], n4s_t( 'Banner', 'Banner' ) )
	);
	n4s_apps_ui_row(
		n4s_t( 'Überschrift', 'Heading' ),
		'',
		'',
		'<div class="n4s-pv-in"><input type="text" name="title" value="' . esc_attr( $o['title'] ) . '" placeholder="' . esc_attr( $def['title'] ) . '"></div>'
	);
	n4s_apps_ui_row(
		n4s_t( 'Text', 'Text' ),
		n4s_t( 'Leer = Standardtext. Ändern Sie Text oder Dienste, werden alle Besucher beim nächsten Besuch erneut gefragt.', 'Empty = default text. If you change the text or services, all visitors are asked again on their next visit.' ),
		'',
		'<div class="n4s-pv-in"><textarea name="text" rows="4" placeholder="' . esc_attr( $def['text'] ) . '">' . esc_textarea( $o['text'] ) . '</textarea></div>'
	);
	n4s_apps_ui_row(
		n4s_t( 'Link zur Datenschutzerklärung', 'Link to privacy policy' ),
		n4s_t( 'Leer = die in WordPress festgelegte Datenschutzseite (Einstellungen, Datenschutz).', 'Empty = the privacy page set in WordPress (Settings, Privacy).' ),
		'',
		'<div class="n4s-pv-in"><input type="url" name="policy" value="' . esc_attr( $o['policy'] ) . '" placeholder="' . esc_attr( (string) get_privacy_policy_url() ) . '"></div>'
	);
	n4s_apps_ui_row(
		n4s_t( 'Link zum Impressum', 'Link to legal notice' ),
		'',
		'',
		'<div class="n4s-pv-in"><input type="url" name="imprint" value="' . esc_attr( $o['imprint'] ) . '" placeholder="https://"></div>'
	);
	n4s_apps_ui_row(
		n4s_t( 'Einstellungen erneut öffnen', 'Reopen settings' ),
		n4s_t( 'Besucher müssen ihre Wahl jederzeit ändern können. Fügen Sie dazu den Shortcode in die Fußzeile oder die Datenschutzerklärung ein, oder verlinken Sie auf #n4s-consent.', 'Visitors must be able to change their choice at any time. Add the shortcode to the footer or the privacy policy, or link to #n4s-consent.' ),
		'<code>[n4s_consent_settings]</code>'
	);
	echo '</div>';
	echo '<div class="n4s-card"><h3>' . esc_html( n4s_t( 'Blocker', 'Blocker' ) ) . '</h3>';
	$names = array();
	foreach ( n4s_consent_templates() as $t ) {
		$names[ $t[1] ][] = $t[0];
	}
	$list = '';
	foreach ( n4s_consent_cats() as $k => $c ) {
		if ( ! empty( $names[ $k ] ) ) {
			$list .= '<li><b>' . esc_html( $c[0] ) . ':</b> ' . esc_html( implode( ', ', array_unique( $names[ $k ] ) ) ) . '</li>';
		}
	}
	n4s_apps_ui_row(
		n4s_t( 'Bekannte Dienste', 'Known services' ),
		n4s_t( 'Skripte und eingebettete Inhalte dieser Dienste werden blockiert, bis die passende Kategorie erlaubt ist. Das gilt für alles im Seitenquelltext, auch aus Theme und Plugins.', 'Scripts and embedded content of these services are blocked until the matching category is allowed. This applies to everything in the page source, including theme and plugins.' ),
		'',
		'<ul style="margin:6px 0 0 18px;list-style:disc">' . $list . '</ul>'
	);
	$lines = array();
	foreach ( $o['custom'] as $c ) {
		$lines[] = $c['needle'] . ' | ' . $c['cat'] . ' | ' . $c['name'];
	}
	n4s_apps_ui_row(
		n4s_t( 'Eigene Dienste', 'Own services' ),
		n4s_t( 'Eine Zeile je Dienst: Teil der Adresse oder des Skripts, Kategorie (functional, statistics, marketing, media), Name. Beispiel: static.beispiel.de | statistics | Beispiel-Statistik', 'One line per service: part of the address or script, category (functional, statistics, marketing, media), name. Example: static.example.com | statistics | Example statistics' ),
		'',
		'<div class="n4s-pv-in"><textarea name="custom" rows="4" class="code" placeholder="static.beispiel.de | statistics | Beispiel">' . esc_textarea( implode( "\n", $lines ) ) . '</textarea></div>'
	);
	n4s_apps_ui_row(
		n4s_t( 'Nicht erfasst', 'Not covered' ),
		n4s_t( 'Schriftarten und Stylesheets von Google Fonts werden hier noch nicht blockiert; sie gehören lokal eingebunden. Skripte, die ein Plugin erst im Browser nachlädt, sieht der Blocker nicht. Prüfen Sie die Seite nach dem Einschalten mit den Entwicklerwerkzeugen des Browsers (Netzwerk).', 'Google Fonts and stylesheets are not blocked here yet; they should be hosted locally. Scripts that a plugin loads later in the browser are not seen by the blocker. After switching on, check the page with the browser developer tools (network).' ),
		''
	);
	echo '</div>';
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
		n4s_t( 'Speichert Zeit, Bannerversion und Auswahl als Nachweis. Dazu eine Kurzkennung, die sich täglich ändert und nicht auf Person oder IP-Adresse zurückführbar ist. Erwähnen Sie das in der Datenschutzerklärung.', 'Stores time, banner version and choice as proof, plus a short ID that changes daily and cannot be traced back to a person or IP address. Mention this in the privacy policy.' ),
		n4s_apps_ui_switch( 'log', $o['log'], n4s_t( 'Protokoll', 'Log' ) )
	);
	n4s_apps_ui_row(
		n4s_t( 'Aufbewahrung in Tagen', 'Retention in days' ),
		n4s_t( 'Ältere Einträge werden täglich gelöscht.', 'Older entries are deleted daily.' ),
		'<input type="number" name="log_days" min="1" max="3650" value="' . esc_attr( $o['log_days'] ) . '" class="small-text">'
	);
	n4s_apps_ui_row(
		n4s_t( 'Alle erneut fragen', 'Ask everyone again' ),
		n4s_t( 'Erhöht die Bannerversion (jetzt ' . $o['ver'] . '). Beim nächsten Besuch erscheint das Banner wieder.', 'Raises the banner version (now ' . $o['ver'] . '). The banner appears again on the next visit.' ),
		'<label><input type="checkbox" name="reask" value="1"> ' . esc_html( n4s_t( 'Beim Speichern', 'On save' ) ) . '</label>'
	);
	echo '</div>';
	echo '<div class="n4s-save">';
	submit_button( n4s_t( 'Speichern', 'Save' ), 'primary', 'submit', false );
	echo '</div></form>';
	echo '<div class="n4s-card"><h3>' . esc_html( n4s_t( 'Stand', 'Status' ) ) . '</h3>';
	$live = $o['active'] && '' === $other;
	n4s_apps_ui_row(
		n4s_t( 'Banner', 'Banner' ),
		$live ? n4s_t( 'Das Banner wird ausgeliefert.', 'The banner is being delivered.' ) : n4s_t( 'Das Banner wird nicht ausgeliefert.', 'The banner is not being delivered.' ),
		'<span class="n4s-pill ' . ( $live ? 'g' : 'x' ) . '">' . esc_html( $live ? n4s_t( 'Aktiv', 'Active' ) : n4s_t( 'Aus', 'Off' ) ) . '</span>'
	);
	ob_start();
	n4s_apps_form_head( 'n4s_consent_export' );
	echo '<button type="submit" class="button">' . esc_html( n4s_t( 'CSV exportieren', 'Export CSV' ) ) . '</button></form>';
	$exp = ob_get_clean();
	n4s_apps_ui_row(
		n4s_t( 'Protokolleinträge', 'Log entries' ),
		sprintf( n4s_t( '%d Einträge gespeichert.', '%d entries stored.' ), n4s_consent_log_count() ),
		$exp
	);
	echo '</div>';
}
