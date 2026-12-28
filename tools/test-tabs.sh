#!/usr/bin/env bash
# Prüft alle Tabs (Einstellungsseiten) des Plugins in einem echten WordPress: jede Seite muss vollständig und ohne
# PHP-Fehler oder -Warnung aus dem Plugin geladen werden. Läuft im Workflow „PHP lint“ bei jedem Pull Request.
# Aufruf: tools/test-tabs.sh [Arbeitsordner]. Braucht php mit sqlite3, curl und unzip. Der Ordner wird neu angelegt.
set -euo pipefail
root="$(cd "$(dirname "$0")/.." && pwd)"
dir="${1:-$(mktemp -d)/n4s-tabs}"
port="${N4S_TEST_PORT:-8899}"
url="http://127.0.0.1:$port"
[ ! -e "$dir" ] || { echo "Ordner existiert schon: $dir"; exit 1; }
mkdir -p "$dir"
curl -fsSL --retry 3 -o "$dir/wp.zip" https://wordpress.org/latest.zip
curl -fsSL --retry 3 -o "$dir/sqlite.zip" https://downloads.wordpress.org/plugin/sqlite-database-integration.zip
unzip -q "$dir/wp.zip" -d "$dir"
wp="$dir/wordpress"
unzip -q "$dir/sqlite.zip" -d "$wp/wp-content/plugins"
sed -e "s#{SQLITE_IMPLEMENTATION_FOLDER_PATH}#$wp/wp-content/plugins/sqlite-database-integration#" \
	-e "s#{SQLITE_PLUGIN}#sqlite-database-integration/load.php#" \
	"$wp/wp-content/plugins/sqlite-database-integration/db.copy" > "$wp/wp-content/db.php"
cp -r "$root/n4s-apps" "$wp/wp-content/plugins/n4s-apps"
cat > "$wp/wp-config.php" <<PHP
<?php
define( 'DB_NAME', 'test' ); define( 'DB_USER', '' ); define( 'DB_PASSWORD', '' ); define( 'DB_HOST', '' );
define( 'DB_CHARSET', 'utf8mb4' ); define( 'DB_COLLATE', '' );
foreach ( array( 'AUTH_KEY', 'SECURE_AUTH_KEY', 'LOGGED_IN_KEY', 'NONCE_KEY', 'AUTH_SALT', 'SECURE_AUTH_SALT', 'LOGGED_IN_SALT', 'NONCE_SALT' ) as \$k ) { define( \$k, 'test-' . \$k ); }
define( 'WP_DEBUG', true ); define( 'WP_DEBUG_LOG', true ); define( 'WP_DEBUG_DISPLAY', false );
define( 'COOKIEHASH', 'test' ); define( 'DISABLE_WP_CRON', true ); define( 'WP_HTTP_BLOCK_EXTERNAL', true );
define( 'WP_HOME', '$url' ); define( 'WP_SITEURL', '$url' );
\$table_prefix = 'wp_';
if ( ! defined( 'ABSPATH' ) ) { define( 'ABSPATH', __DIR__ . '/' ); }
require_once ABSPATH . 'wp-settings.php';
PHP
cat > "$dir/setup.php" <<'PHP'
<?php
// Installieren, Plugin mit allen Funktionen einschalten, Anmelde-Cookie und Seitenliste ausgeben.
define( 'WP_INSTALLING', true );
function wp_mail() { return true; } // keine Installations-Mail
$_SERVER['HTTP_HOST'] = '127.0.0.1';
require $argv[1] . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/upgrade.php';
wp_install( 'Test', 'admin', 'test@example.org', false, '', wp_generate_password() );
update_option( 'active_plugins', array( 'n4s-apps/n4s-apps.php' ) );
require_once WP_PLUGIN_DIR . '/n4s-apps/n4s-apps.php';
update_option( 'n4s_features', array_fill_keys( array_keys( n4s_features() ), 1 ) );
$exp = time() + DAY_IN_SECONDS;
$tok = WP_Session_Tokens::get_instance( 1 )->create( $exp );
file_put_contents( $argv[2], AUTH_COOKIE . '=' . wp_generate_auth_cookie( 1, $exp, 'auth', $tok ) . '; ' . LOGGED_IN_COOKIE . '=' . wp_generate_auth_cookie( 1, $exp, 'logged_in', $tok ) );
PHP
php "$dir/setup.php" "$wp" "$dir/cookie" >/dev/null
log="$wp/wp-content/debug.log"
php -S "127.0.0.1:$port" -t "$wp" >"$dir/server.log" 2>&1 &
srv=$!
trap 'kill $srv 2>/dev/null || true' EXIT
get() { curl -s -o "$dir/out.html" -w '%{http_code}' --retry 10 --retry-connrefused --retry-delay 1 -b "$(cat "$dir/cookie")" "$1"; }
get "$url/wp-admin/admin.php?page=n4s" >/dev/null
pages="$(grep -oE 'admin\.php\?page=n4s[a-z0-9-]*' "$dir/out.html" | sed 's/.*page=//' | sort -u)"
fail=0
n=0
for need in n4s n4s-features n4s-apps n4s-security n4s-snippets n4s-theme n4s-backup n4s-consent n4s-ki n4s-maintenance n4s-seo; do
	grep -qx "$need" <<<"$pages" || { echo "FEHLER $need: Tab fehlt im Menü"; fail=1; }
done
for p in $pages; do
	rm -f "$log"
	code="$(get "$url/wp-admin/admin.php?page=$p")"
	err="$(grep -E 'PHP (Fatal|Parse|Warning|Notice|Deprecated|Recoverable).*plugins/n4s-apps/' "$log" 2>/dev/null | sort -u || true)"
	n=$((n + 1))
	if [ "$code" != 200 ] || ! grep -q 'id="wpfooter"' "$dir/out.html" || [ -n "$err" ]; then
		echo "FEHLER $p (HTTP $code)"
		echo "$err"
		fail=1
	else
		echo "ok     $p"
	fi
done
# Skripte der Module dürfen bei einem Block-Theme (Standard-Theme von WordPress) nicht verändert werden.
mkdir -p "$wp/wp-content/n4s-apps-data/apps"
cat > "$wp/wp-content/n4s-apps-data/apps/skripttest.php" <<'PHP'
<?php
/** App Name: Skripttest */
defined( 'ABSPATH' ) || exit;
add_filter( 'n4s_apps_tabs', function ( $t ) { $t['skripttest'] = array( 'page' => 'n4s-skripttest', 'label' => 'Skripttest', 'render' => '__return_empty_string' ); return $t; } );
n4s_register_app( 'skripttest', function () { return '<p>Skripttest</p><script>if(1<2&&3>2){window.n4sSkripttest=1}</script>'; } );
PHP
cat > "$dir/seite.php" <<'PHP'
<?php
$_SERVER['HTTP_HOST'] = '127.0.0.1';
require $argv[1] . '/wp-load.php';
if ( ! wp_is_block_theme() ) { exit( 1 ); }
echo wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Skripttest', 'post_content' => '[n4s_app name="skripttest"]' ) );
PHP
if id="$(php "$dir/seite.php" "$wp")" && get "$url/?page_id=$id" >/dev/null && [ "$(grep -cF 'if(1<2&&3>2){window.n4sSkripttest=1}' "$dir/out.html")" = 1 ]; then
	echo "ok     Modul-Skript mit Block-Theme"
else
	echo "FEHLER Modul-Skript mit Block-Theme fehlt oder wurde verändert"
	fail=1
fi
# Admin-Leiste: „n4s Module“ und alle festen Tabs stehen im Dropdown des Seitennamens, im Dashboard und auf der Website.
for u in "$url/wp-admin/index.php" "$url/"; do
	get "$u" >/dev/null
	miss=""
	for need in n4s-apps-menu n4s-apps-menu-skripttest n4s-menu $(for k in overview features apps security snippets theme backup consent ki maintenance seo; do echo "n4s-menu-$k"; done); do
		grep -qE "id=['\"]wp-admin-bar-$need['\"]" "$dir/out.html" || miss="$miss $need"
	done
	if [ -z "$miss" ]; then echo "ok     Admin-Leiste $u"; else echo "FEHLER Admin-Leiste $u: es fehlt$miss"; fail=1; fi
done
# Modul-Update: Hinweis im Menü „n4s Module“ und auf der Seite des Moduls, Update dort installieren, danach ist beides weg.
cat > "$dir/modul.php" <<'PHP'
<?php
$_SERVER['HTTP_HOST'] = '127.0.0.1';
require $argv[1] . '/wp-load.php';
$code = function ( $v ) {
	return "<?php\n/**\n * App Name: Updatetest\n * Version: $v\n * Update URI: https://n4s.one\n */\ndefined( 'ABSPATH' ) || exit;\nfunction n4s_updatetest_tab() { echo '<p>Updatetest</p>'; }\nadd_filter( 'n4s_apps_tabs', function ( \$t ) { \$t['updatetest'] = array( 'page' => 'n4s-updatetest', 'label' => 'Updatetest', 'render' => 'n4s_updatetest_tab' ); return \$t; } );\nn4s_register_app( 'updatetest', '__return_empty_string' );\n";
};
file_put_contents( N4S_APPS_USER_DIR . 'updatetest.php', $code( '1.0.0' ) );
$new  = $code( '1.1.0' );
$sha  = hash( 'sha256', $new );
$pair = sodium_crypto_sign_keypair();
$sig  = base64_encode( sodium_crypto_sign_detached( n4s_apps_sign_message( 'updatetest', '1.1.0', $sha ), sodium_crypto_sign_secretkey( $pair ) ) );
$e    = array( 'slug' => 'updatetest', 'name' => 'Updatetest', 'version' => '1.1.0', 'sha256' => $sha, 'signature' => $sig, 'download' => 'https://n4s.one/updatetest', 'changelog' => 'Neue Anzeige.' );
wp_mkdir_p( WPMU_PLUGIN_DIR );
// Katalog im selben WordPress nachgestellt, mit eigenem Signaturschlüssel.
file_put_contents( WPMU_PLUGIN_DIR . '/katalog.php', '<?php add_filter( "n4s_apps_trusted_keys", function () { return array( ' . var_export( base64_encode( sodium_crypto_sign_publickey( $pair ) ), true ) . ' ); } ); add_filter( "n4s_apps_pre_request", function ( $r, $url ) { return array( "body" => "https://n4s.one/updatetest" === $url ? ' . var_export( $new, true ) . ' : ' . var_export( wp_json_encode( array( 'apps' => array( 'updatetest' => $e ) ) ), true ) . ' ); }, 10, 2 );' );
delete_transient( 'n4s_apps_badge' );
delete_transient( 'n4s_apps_updates' );
delete_transient( 'n4s_apps_refresh' );
PHP
cat > "$dir/modulcheck.php" <<'PHP'
<?php
// Zählt die Hinweise an den Stellen im Menü: All in One, n4s Module, Skripttest, Updatetest; dazu der Button auf der Seite.
$x = new DOMDocument();
@$x->loadHTML( '<?xml encoding="utf-8">' . file_get_contents( $argv[1] ) );
$x = new DOMXPath( $x );
$b = '//span[@class="n4s-menubadge"]';
$o = array();
foreach ( array( '//li[@id="toplevel_page_n4s"]/a' . $b, '//li[@id="toplevel_page_n4s-skripttest"]/a' . $b, '//li[@id="toplevel_page_n4s-skripttest"]/ul//a[contains(@href,"n4s-skripttest")]' . $b, '//li[@id="toplevel_page_n4s-skripttest"]/ul//a[contains(@href,"n4s-updatetest")]' . $b, '//li[@id="wp-admin-bar-n4s-apps-menu-updatetest"]' . $b, '//span[@class="n4s-modupd"]//button' ) as $q ) { $o[] = $x->query( $q )->length; }
echo implode( ' ', $o );
PHP
php "$dir/modul.php" "$wp"
rm -f "$log"
get "$url/wp-admin/admin.php?page=n4s-updatetest" >/dev/null
cp "$dir/out.html" "$dir/modul-vorher.html"
before="$(php "$dir/modulcheck.php" "$dir/out.html")"
nonce="$(grep -oE 'value="n4s_app_catalog_update"><input type="hidden" name="_wpnonce" value="[a-z0-9]+' "$dir/out.html" | sed 's/.*"//' || true)"
to="$(curl -s -o /dev/null -w '%{redirect_url}' -b "$(cat "$dir/cookie")" -d "action=n4s_app_catalog_update&_wpnonce=$nonce&slug=updatetest&back=n4s-updatetest" "$url/wp-admin/admin-post.php")"
sleep 3 # OPcache prüft geänderte Dateien alle 2 Sekunden
get "$url/wp-admin/admin.php?page=n4s-updatetest" >/dev/null
after="$(php "$dir/modulcheck.php" "$dir/out.html")"
if [ "$before" = "0 1 0 1 1 1" ] && [ "$after" = "0 0 0 0 0 0" ] && [ "$to" = "$url/wp-admin/admin.php?page=n4s-updatetest" ] && grep -q 'Version 1.1.0<' "$dir/out.html" && ! grep -q 'PHP .*plugins/n4s-apps/' "$log" 2>/dev/null; then
	echo "ok     Modul-Update im Menü und auf der Seite des Moduls"
else
	echo "FEHLER Modul-Update: vorher $before, nachher $after, Ziel $to"
	grep 'plugins/n4s-apps/' "$log" 2>/dev/null || true
	fail=1
fi
# Datenschutz: Der Scanner findet einen bekannten Dienst, danach blockiert die Seite ihn und liefert das Cookie-Banner aus.
cat > "$dir/scan.php" <<'PHP'
<?php
$_SERVER['HTTP_HOST'] = '127.0.0.1';
require $argv[1] . '/wp-load.php';
kses_remove_filters();
$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Video', 'post_content' => '<iframe src="https://www.youtube.com/embed/abc"></iframe>' ) );
n4s_consent_apply( array( 'active' => 1 ) );
n4s_consent_scan_start( array() );
n4s_consent_scan_work( 60 );
if ( array( 'youtube' ) !== array_keys( n4s_consent_found() ) || n4s_consent_scan_result()['errors'] ) {
	fwrite( STDERR, print_r( n4s_consent_scan_result(), true ) );
	exit( 1 );
}
echo $id;
PHP
if id="$(php "$dir/scan.php" "$wp")" && get "$url/?page_id=$id" >/dev/null && grep -q 'n4sConsentCfg' "$dir/out.html" && ! grep -qE '<iframe[^>]* src="https://www.youtube' "$dir/out.html" && grep -q 'data-n4s-src="https://www.youtube' "$dir/out.html"; then
	echo "ok     Datenschutz: Scanner, Cookie-Banner und Blocker"
else
	echo "FEHLER Datenschutz: Scanner, Cookie-Banner oder Blocker"
	fail=1
fi
# Rechtstexte: Entwürfe entstehen als neue Seiten, enthalten gefundene Dienste und den Hinweis zur Rechtsberatung.
cat > "$dir/legal.php" <<'PHP'
<?php
$_SERVER['HTTP_HOST'] = '127.0.0.1';
require $argv[1] . '/wp-load.php';
n4s_legal_save( array( 'form' => 'gmbh', 'name' => 'Muster <b>& Söhne GmbH' ) );
$a = get_post( n4s_legal_create( 'privacy' ) );
$b = get_post( n4s_legal_create( 'privacy' ) );
$i = get_post( n4s_legal_create( 'imprint' ) );
$ok = $a->ID !== $b->ID && 'draft' === $a->post_status && 'draft' === $i->post_status && ! n4s_legal_new_services()
	&& strpos( $a->post_content, 'YouTube' ) && strpos( $a->post_content, 'ersetzt keine Rechtsberatung' ) && strpos( $i->post_content, 'Bitte ergänzen: Registergericht' ) && ! strpos( $i->post_content, '<b>' );
exit( $ok ? 0 : 1 );
PHP
cat > "$dir/read.php" <<'PHP'
<?php
$_SERVER['HTTP_HOST'] = '127.0.0.1';
require $argv[1] . '/wp-load.php';
$t = n4s_legal_html_text( '<main><h1>Impressum</h1><p>Muster &amp; Söhne GmbH<br>Industriestr. 12a<br>D-24937 Flensburg</p><p>Vertreten durch:<br>Dr. Erika Muster<br>Max Meier-Müller</p><p>Telefon: +49 461 123-0<br>E-Mail: info(at)example.org</p><p>Registergericht: Amtsgericht Flensburg<br>Registernummer: HRB 1234</p><p>USt-IdNr.: DE 123 456 789<br>IBAN DE12 3456 7890 1234 5678 90</p></main>' );
$i = n4s_legal_parse( n4s_legal_clean_text( $t[0] ), 'imprint' );
$soll = array( 'name' => 'Muster & Söhne GmbH', 'street' => 'Industriestr. 12a', 'city' => '24937 Flensburg', 'mail' => 'info@example.org', 'phone' => '+49 461 123-0', 'form' => 'gmbh', 'rep' => 'Dr. Erika Muster, Max Meier-Müller', 'reg' => 'Amtsgericht Flensburg, HRB 1234', 'vat' => 'DE123456789' );
$t = n4s_legal_html_text( '<h2>Hosting</h2><p>Anbieter ist die Hetzner Online GmbH, Industriestr. 25, 91710 Gunzenhausen.</p><h2>Server-Log-Dateien</h2><p>Die Daten werden nach 7 Tagen gelöscht.</p><h3>YouTube</h3><p>Beschwerde: <a href="https://www.datenschutz-berlin.de/">Behörde</a></p>' );
$x = n4s_legal_clean_text( $t[0] );
$p = n4s_legal_parse( $x, 'privacy', $t[1] );
if ( $soll != $i || array( 'host' => 'Hetzner Online GmbH, Gunzenhausen', 'logdays' => '7', 'sa' => 'be' ) != $p || array( 'youtube' ) !== n4s_legal_mentioned( $x ) ) {
	fwrite( STDERR, print_r( array( $i, $p ), true ) );
	exit( 1 );
}
PHP
cat > "$dir/auto.php" <<'PHP'
<?php
$_SERVER['HTTP_HOST'] = '127.0.0.1';
require $argv[1] . '/wp-load.php';
wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Alles zum Impressum', 'post_content' => 'x' ) );
$i = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Impressum', 'post_content' => '<p>Angaben gemäß § 5 TMG</p><p>Muster GmbH<br>Weg 9<br>10115 Berlin</p>' ) );
$d = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Datenschutzerklärung', 'post_content' => '<p>Eigener Text.</p>' ) );
update_option( 'wp_page_for_privacy_policy', $d );
n4s_consent_apply( array( 'active' => 1, 'autotext' => 1 ) );
wp_insert_post( array( 'post_status' => 'publish', 'post_title' => 'Beitrag', 'post_content' => 'x' ) );
$e = array( 'editor' => '' ) + n4s_legal_data();
if ( ! n4s_legal_editor_need() || ! in_array( 'editor', n4s_legal_compare_imprint( 'Muster GmbH', $e )['missing'], true ) || in_array( 'editor', n4s_legal_compare_imprint( 'Verantwortlich nach § 18 Abs. 2 MStV: Erika Muster', $e )['missing'], true ) ) {
	fwrite( STDERR, "Prüfung § 18 Abs. 2 MStV\n" );
	exit( 1 );
}
$c = n4s_legal_compare_imprint( "§ 5 TMG\nMuster GmbH\nWeg 9\n10115 Berlin", array( 'form' => 'gmbh', 'street' => 'Beispielstraße 1' ) + n4s_legal_data() );
if ( get_permalink( $i ) !== n4s_consent_imprint_url() || array( 'tmg' ) !== $c['old'] || ! isset( $c['differ']['street'] ) || ! in_array( 'mail', $c['missing'], true ) ) {
	fwrite( STDERR, print_r( $c, true ) );
	exit( 1 );
}
echo $d;
PHP
if id="$(php "$dir/auto.php" "$wp")" && get "$url/?page_id=$id" >/dev/null && grep -q 'n4s-legal-auto' "$dir/out.html" && grep -q 'n4s_consent“' "$dir/out.html" && ! grep -q 'Bitte \(ergänzen\|prüfen\)' "$dir/out.html"; then
	echo "ok     Datenschutz: Impressum finden und abgleichen, automatische Ergänzung"
else
	echo "FEHLER Datenschutz: Impressum finden und abgleichen, automatische Ergänzung"
	fail=1
fi
if php "$dir/read.php" "$wp"; then
	echo "ok     Datenschutz: Angaben aus vorhandenen Seiten"
else
	echo "FEHLER Datenschutz: Angaben aus vorhandenen Seiten"
	fail=1
fi
if php "$dir/legal.php" "$wp"; then
	echo "ok     Datenschutz: Rechtstexte als Entwurf"
else
	echo "FEHLER Datenschutz: Rechtstexte als Entwurf"
	fail=1
fi
echo "$n Tabs geprüft."
exit $fail
