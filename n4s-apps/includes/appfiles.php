<?php
/**
 * n4s Apps / Hilfsfunktionen für App-Dateien (Name prüfen, Code prüfen, Dateikopf lesen, Abgleich).
 * Immer geladen (auch bei Cron-Läufen für automatische App-Updates).
 */

defined( 'ABSPATH' ) || exit;

/** Gültiger App-Dateiname (index.php ist für den Verzeichnisschutz reserviert). */
function n4s_apps_valid_name( $name ) {
	return (bool) preg_match( '/^[a-z0-9_-]+\.php$/', $name ) && 'index.php' !== $name;
}

/** Ordner für eigene Apps anlegen und vor direktem Aufruf schützen. */
function n4s_apps_prepare_dir() {
	if ( ! wp_mkdir_p( N4S_APPS_USER_DIR ) ) {
		return false;
	}
	$root = dirname( rtrim( N4S_APPS_USER_DIR, '/' ) );
	if ( ! file_exists( $root . '/.htaccess' ) ) {
		file_put_contents( $root . '/.htaccess', "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n" );
	}
	foreach ( array( $root, rtrim( N4S_APPS_USER_DIR, '/' ) ) as $d ) {
		if ( ! file_exists( $d . '/index.php' ) ) {
			file_put_contents( $d . '/index.php', "<?php\n// Silence is golden.\n" );
		}
	}
	return true;
}

/** Prüft den Code einer App, ohne ihn auszuführen. Gibt true oder eine Fehlermeldung zurück. */
function n4s_apps_validate_code( $code ) {
	if ( strlen( $code ) > 2097152 ) {
		return n4s_t( 'Die Datei ist größer als 2048 KB.', 'The file is larger than 2048 KB.' );
	}
	if ( false === strpos( $code, '<?php' ) ) {
		return n4s_t( 'Das ist keine PHP-Datei (<?php fehlt).', 'This is not a PHP file (<?php missing).' );
	}
	if ( false === strpos( $code, 'n4s_register_app' ) ) {
		return n4s_t( 'Die Datei registriert kein Modul (n4s_register_app fehlt).', 'The file does not register a module (n4s_register_app missing).' );
	}
	if ( ! preg_match( '/defined\s*\(\s*[\'"]ABSPATH[\'"]\s*\)/', $code ) ) {
		return n4s_t( 'Aus Sicherheitsgründen muss die Datei mit defined( \'ABSPATH\' ) || exit; geschützt sein, damit sie nicht direkt aufrufbar ist.', 'For security, the file must be protected with defined( \'ABSPATH\' ) || exit; so it cannot be called directly.' );
	}
	if ( ! n4s_apps_meta( $code )['slugs'] ) {
		return n4s_t( 'Der Modulname (Slug) muss in n4s_register_app( \'name\', … ) als feste Zeichenkette stehen.', 'The module slug must be a literal string in n4s_register_app( \'name\', … ).' );
	}
	// Die Syntaxprüfung zerlegt die ganze Datei in Tokens (bei großen Apps 20 MB und mehr): Speichergrenze anheben
	// (wie WordPress im Admin), vorher Zwischenspeicher freigeben und das Ergebnis sofort verwerfen.
	if ( function_exists( 'wp_raise_memory_limit' ) ) {
		wp_raise_memory_limit( 'admin' );
	}
	if ( function_exists( 'gc_collect_cycles' ) ) {
		gc_collect_cycles();
	}
	try {
		$tokens = token_get_all( $code, TOKEN_PARSE );
		unset( $tokens );
	} catch ( ParseError $e ) {
		return n4s_t( 'PHP-Syntaxfehler in Zeile ', 'PHP syntax error on line ' ) . $e->getLine() . ': ' . $e->getMessage();
	}
	return true;
}

/** Liest Slugs, Anzeigename und Version einer App aus dem Quelltext (ohne Ausführung). */
function n4s_apps_meta( $code ) {
	$head = substr( $code, 0, 8192 );
	$out  = array( 'slugs' => array(), 'name' => '', 'version' => '', 'update_uri' => '', 'data_prefix' => '' );
	if ( preg_match( '/^[ \t\/*#@]*App Name:[ \t]*([^\r\n]+)/mi', $head, $m ) ) {
		$out['name'] = trim( $m[1], " \t*/" );
	}
	if ( preg_match( '/^[ \t\/*#@]*Version:[ \t]*([^\r\n]+)/mi', $head, $m ) ) {
		$out['version'] = trim( $m[1], " \t*/" );
	}
	if ( preg_match( '/^[ \t\/*#@]*Update URI:[ \t]*([^\r\n]+)/mi', $head, $m ) ) {
		$out['update_uri'] = trim( $m[1], " \t*/" );
	}
	// Dateikopf „Data Prefix:“ – Präfix der Optionen, die die App in der Datenbank anlegt (nur n4s_…_, mindestens 6 Zeichen).
	if ( preg_match( '/^[ \t\/*#@]*Data Prefix:[ \t]*([a-z0-9_]+)/mi', $head, $m ) && preg_match( '/^n4s_[a-z0-9]+_$/', strtolower( $m[1] ) ) && strlen( $m[1] ) >= 6 ) {
		$out['data_prefix'] = strtolower( $m[1] );
	}
	if ( preg_match_all( '/n4s_register_app\s*\(\s*([\'"])([A-Za-z0-9_-]+)\1/', $code, $m ) ) {
		$out['slugs'] = array_values( array_unique( array_map( 'sanitize_key', $m[2] ) ) );
		sort( $out['slugs'] );
	}
	return $out;
}

/** Alle installierten Slugs mit Dateischlüssel (statisch gelesen). */
function n4s_apps_installed_slugs() {
	$map = array();
	foreach ( n4s_apps_files() as $f ) {
		$meta = n4s_apps_meta( (string) file_get_contents( $f['file'] ) );
		foreach ( $meta['slugs'] as $s ) {
			$map[ $s ] = $f['source'] . ':' . basename( $f['file'] );
		}
	}
	return $map;
}

/**
 * Abgleich installierte App gegen Update.
 * Rückgabe: array( 'error' => string|'', 'warnings' => string[], 'old' => meta, 'new' => meta, 'cmp' => int )
 */
function n4s_apps_compare( $old_code, $new_code, $target, $upload_name ) {
	$old = n4s_apps_meta( $old_code );
	$new = n4s_apps_meta( $new_code );
	$res = array( 'error' => '', 'warnings' => array(), 'notes' => array(), 'old' => $old, 'new' => $new, 'cmp' => 0 );

	if ( $old['slugs'] !== $new['slugs'] ) {
		$res['error'] = n4s_t(
			'Das Update gehört nicht zu diesem Modul. Installiert: ' . implode( ', ', $old['slugs'] ) . ' · Hochgeladen: ' . implode( ', ', $new['slugs'] ) . '. Es wurde nichts verändert.',
			'This update does not belong to this module. Installed: ' . implode( ', ', $old['slugs'] ) . ' · Uploaded: ' . implode( ', ', $new['slugs'] ) . '. Nothing was changed.'
		);
		return $res;
	}
	if ( $old['name'] && $new['name'] && 0 !== strcasecmp( $old['name'], $new['name'] ) ) {
		$res['warnings'][] = n4s_t( 'Der Modulname weicht ab: „' . $old['name'] . '" → „' . $new['name'] . '".', 'The module name differs: "' . $old['name'] . '" → "' . $new['name'] . '".' );
	}
	if ( $upload_name && $upload_name !== $target ) {
		$res['warnings'][] = n4s_t( 'Der Dateiname weicht ab: ' . $target . ' → ' . $upload_name . '. Gespeichert wird als ' . $target . '.', 'The file name differs: ' . $target . ' → ' . $upload_name . '. It will be saved as ' . $target . '.' );
	}
	if ( '' === $new['version'] && '' === $old['version'] ) {
		$res['notes'][] = n4s_t( 'Weder das installierte Modul noch das Update haben eine Versionsangabe (älteres Modul). Verglichen wurde nur der Modulname. Tipp: „Version:" und „App Name:" im Dateikopf ergänzen, dann ist künftig ein Versionsabgleich möglich.', 'Neither the installed module nor the update has a version (older module). Only the module name was compared. Tip: add "Version:" and "App Name:" to the file header to enable version comparison in future.' );
	} elseif ( '' === $new['version'] ) {
		$res['warnings'][] = n4s_t( 'Das Update enthält keine Versionsangabe („Version:" im Dateikopf), das installierte Modul hat Version ' . $old['version'] . '.', 'The update has no version ("Version:" in the file header), the installed module has version ' . $old['version'] . '.' );
	} elseif ( '' === $old['version'] ) {
		$res['notes'][] = n4s_t( 'Das installierte Modul hat keine Versionsangabe, ein Versionsvergleich ist nicht möglich.', 'The installed module has no version, so versions cannot be compared.' );
	} else {
		$res['cmp'] = version_compare( $new['version'], $old['version'] );
		if ( 0 === $res['cmp'] ) {
			$res['warnings'][] = n4s_t( 'Gleiche Version wie installiert (' . $old['version'] . ').', 'Same version as installed (' . $old['version'] . ').' );
		} elseif ( $res['cmp'] < 0 ) {
			$res['warnings'][] = n4s_t( 'ACHTUNG: Das Update ist ÄLTER als die installierte Version (' . $new['version'] . ' < ' . $old['version'] . ').', 'WARNING: The update is OLDER than the installed version (' . $new['version'] . ' < ' . $old['version'] . ').' );
		}
	}
	return $res;
}
