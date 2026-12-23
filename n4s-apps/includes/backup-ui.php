<?php
/**
 * Backup: Tab „Backup“ und Aktionen der Oberfläche (Einstellungen, Speicherziele, Import, Download, Löschen).
 * Der Ablauf der Sicherung und Wiederherstellung steht in backup.php.
 */

defined( 'ABSPATH' ) || exit;

add_filter(
	'n4s_apps_tabs',
	function ( $t ) {
		$t['backup'] = array( 'page' => 'n4s-backup', 'label' => 'Backup', 'render' => 'n4s_bk_render' );
		return $t;
	}
);

/* ------------------------------------------------------------------ Aktionen */

function n4s_bk_guard( $action ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		n4s_apps_deny();
	}
	n4s_apps_verify( $action );
}

function n4s_bk_text( $key, $max = 300 ) {
	return isset( $_POST[ $key ] ) ? mb_substr( sanitize_text_field( wp_unslash( $_POST[ $key ] ) ), 0, $max ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- siehe n4s_bk_guard.
}

add_action(
	'admin_post_n4s_bk_save',
	function () {
		n4s_bk_guard( 'n4s_bk_save' );
		$o  = n4s_bk_opt();
		$iv = n4s_bk_intervals();
		foreach ( array( 'files', 'db' ) as $k ) {
			$e                = n4s_bk_text( $k . '_every' );
			$o[ $k . '_every' ] = isset( $iv[ $e ] ) ? $e : 'off';
			$tm               = n4s_bk_text( $k . '_time' );
			$o[ $k . '_time' ] = preg_match( '/^\d{1,2}:\d{2}$/', $tm ) ? $tm : '03:00';
			$o[ $k . '_keep' ] = max( 1, min( 99, (int) n4s_bk_text( $k . '_keep' ) ) );
		}
		$o['keep_days'] = max( 0, min( 3650, (int) n4s_bk_text( 'keep_days' ) ) );
		$o['full_keep'] = max( 1, min( 99, (int) n4s_bk_text( 'full_keep' ) ) );
		foreach ( array_keys( $o['file_parts'] ) as $p ) {
			$o['file_parts'][ $p ] = ! empty( $_POST['file_parts'][ $p ] ) ? 1 : 0; // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		}
		$o['all_tables'] = ! empty( $_POST['all_tables'] ) ? 1 : 0; // phpcs:ignore WordPress.Security.NonceVerification
		$o['exclude']    = isset( $_POST['exclude'] ) ? implode( "\n", array_filter( array_map( 'trim', preg_split( '/\R/', sanitize_textarea_field( wp_unslash( $_POST['exclude'] ) ) ) ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$pw              = isset( $_POST['encrypt'] ) ? (string) wp_unslash( $_POST['encrypt'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		if ( ! empty( $_POST['encrypt_clear'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$o['encrypt'] = '';
		} elseif ( '' !== $pw ) {
			$o['encrypt'] = mb_substr( $pw, 0, 200 );
		}
		if ( isset( $_POST['maint_present'] ) ) { // nur, wenn die Felder (Wartungsmodus aktiv) im Formular waren // phpcs:ignore WordPress.Security.NonceVerification
			foreach ( array( 'maint_restore', 'maint_backup', 'maint_pre' ) as $mk ) {
				$o[ $mk ] = ! empty( $_POST[ $mk ] ) ? 1 : 0; // phpcs:ignore WordPress.Security.NonceVerification
			}
		}
		$o['pre_update']  = ! empty( $_POST['pre_update'] ) ? 1 : 0; // phpcs:ignore WordPress.Security.NonceVerification
		$o['keep_local']  = ! empty( $_POST['keep_local'] ) ? 1 : 0; // phpcs:ignore WordPress.Security.NonceVerification
		$o['split_mb']    = max( 20, min( 2000, (int) n4s_bk_text( 'split_mb' ) ) );
		$o['mail']        = mb_substr( implode( ', ', array_filter( array_map( 'trim', preg_split( '/[\s,;]+/', n4s_bk_text( 'mail', 500 ) ) ), 'is_email' ) ), 0, 500 );
		$w                = n4s_bk_text( 'mail_when' );
		$o['mail_when']   = in_array( $w, array( 'always', 'error', 'never' ), true ) ? $w : 'error';
		update_option( 'n4s_backup', $o, false );
		n4s_bk_reschedule();
		n4s_apps_notice( 'success', n4s_t( 'Backup-Einstellungen gespeichert.', 'Backup settings saved.' ) );
		n4s_apps_back( false, 'n4s-backup' );
	}
);

add_action(
	'admin_post_n4s_bk_target',
	function () {
		n4s_bk_guard( 'n4s_bk_target' );
		$o    = n4s_bk_opt();
		$do   = n4s_bk_text( 'do' );
		$id   = preg_replace( '/[^a-f0-9]/', '', n4s_bk_text( 'id', 12 ) );
		$idx  = null;
		foreach ( $o['targets'] as $i => $t ) {
			if ( $t['id'] === $id && '' !== $id ) {
				$idx = $i;
			}
		}
		if ( 'delete' === $do ) {
			if ( null !== $idx ) {
				array_splice( $o['targets'], $idx, 1 );
				update_option( 'n4s_backup', $o, false );
			}
			n4s_apps_notice( 'success', n4s_t( 'Speicherziel entfernt (bereits übertragene Sicherungen bleiben dort liegen).', 'Storage target removed (backups already sent stay there).' ) );
			n4s_apps_back( false, 'n4s-backup' );
		}
		$types = n4s_bk_target_types();
		$type  = n4s_bk_text( 'type' );
		if ( ! isset( $types[ $type ] ) ) {
			n4s_apps_notice( 'error', n4s_t( 'Unbekannter Zieltyp.', 'Unknown target type.' ) );
			n4s_apps_back( false, 'n4s-backup' );
		}
		$old = null !== $idx ? $o['targets'][ $idx ] : array();
		$new = array(
			'id'    => null !== $idx ? $id : substr( md5( uniqid( '', true ) ), 0, 8 ),
			'type'  => $type,
			'label' => n4s_bk_text( 'label', 60 ),
		);
		$secret = function ( $key ) use ( $old ) {
			$v = isset( $_POST[ $key ] ) ? (string) wp_unslash( $_POST[ $key ] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
			return '' !== $v ? mb_substr( $v, 0, 300 ) : ( isset( $old[ $key ] ) ? $old[ $key ] : '' );
		};
		if ( 'ftp' === $type ) {
			$new += array( 'host' => n4s_bk_text( 'host', 200 ), 'port' => (int) n4s_bk_text( 'port', 5 ), 'user' => n4s_bk_text( 'user', 200 ), 'pass' => $secret( 'pass' ), 'dir' => n4s_bk_text( 'dir', 300 ), 'ssl' => ! empty( $_POST['ssl'] ) ? 1 : 0 ); // phpcs:ignore WordPress.Security.NonceVerification
		} elseif ( 'local' === $type ) {
			$new += array( 'dir' => n4s_bk_text( 'dir', 300 ) );
		} elseif ( 'webdav' === $type ) {
			$new += array( 'url' => esc_url_raw( n4s_bk_text( 'url', 400 ) ), 'user' => n4s_bk_text( 'user', 200 ), 'pass' => $secret( 'pass' ) );
		} elseif ( 's3' === $type ) {
			$new += array( 'endpoint' => n4s_bk_text( 'endpoint', 200 ), 'region' => n4s_bk_text( 'region', 40 ), 'bucket' => n4s_bk_text( 'bucket', 100 ), 'access' => n4s_bk_text( 'access', 100 ), 'secret' => $secret( 'secret' ), 'prefix' => n4s_bk_text( 'prefix', 200 ), 'pathstyle' => ! empty( $_POST['pathstyle'] ) ? 1 : 0 ); // phpcs:ignore WordPress.Security.NonceVerification
		} else {
			$new += array( 'to' => is_email( n4s_bk_text( 'to' ) ) ? n4s_bk_text( 'to' ) : '' );
		}
		if ( null !== $idx ) {
			$o['targets'][ $idx ] = $new;
		} else {
			$o['targets'][] = $new;
		}
		update_option( 'n4s_backup', $o, false );
		if ( 'test' === $do ) {
			$r = n4s_bk_t_test( $new );
			if ( true === $r ) {
				n4s_apps_notice( 'success', n4s_t( 'Speicherziel gespeichert, Verbindung funktioniert.', 'Storage target saved, connection works.' ), false );
			} else {
				n4s_apps_notice( 'error', n4s_t( 'Speicherziel gespeichert, aber die Verbindung schlug fehl: ', 'Storage target saved, but the connection failed: ' ) . $r );
			}
		} else {
			n4s_apps_notice( 'success', n4s_t( 'Speicherziel gespeichert.', 'Storage target saved.' ) );
		}
		n4s_apps_back( false, 'n4s-backup' );
	}
);

add_action(
	'admin_post_n4s_bk_delete',
	function () {
		n4s_bk_guard( 'n4s_bk_delete' );
		$id = n4s_bk_text( 'set', 40 );
		if ( n4s_bk_running() ) {
			n4s_apps_notice( 'error', n4s_t( 'Es läuft ein Auftrag. Bitte warten.', 'A job is running. Please wait.' ) );
		} elseif ( n4s_bk_delete_set( $id, ! empty( $_POST['remote'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			n4s_apps_notice( 'success', n4s_t( 'Sicherung gelöscht: ', 'Backup deleted: ' ) . $id );
		}
		n4s_apps_back( false, 'n4s-backup' );
	}
);

add_action(
	'admin_post_n4s_bk_rescan',
	function () {
		n4s_bk_guard( 'n4s_bk_rescan' );
		$n = n4s_bk_rescan();
		n4s_apps_notice( 'success', sprintf( n4s_t( 'Sicherungsordner eingelesen, %d neue Sicherung(en).', 'Backup folder scanned, %d new backup(s).' ), $n ), false );
		n4s_apps_back( false, 'n4s-backup' );
	}
);

/** Erlaubte Dateinamen einer Sicherung (feste Namensform von n4s Backup). */
function n4s_bk_name_ok( $name ) {
	return (bool) preg_match( '/^\d{8}-\d{6}-[a-f0-9]{4}-(manifest\.json|db\d+\.sql\.gz(\.n4s)?|(plugins|themes|uploads|others|core)\d*\.zip)$/', $name );
}

/**
 * Komplettes Sicherungs-ZIP (alle Dateien einer Sicherung) auspacken: nur Einträge mit erlaubtem Namen. Ordner im ZIP sind egal
 * (ein vom Browser entpackter und wieder gepackter Ordner geht auch), Mac-Reste (__MACOSX, ._*, .DS_Store) werden übergangen.
 * $why sammelt Gründe für die Meldung.
 */
function n4s_bk_import_bundle( $tmp, &$ok, &$bad, &$why = array() ) {
	if ( ! class_exists( 'ZipArchive' ) ) {
		++$bad;
		$why[] = n4s_t( 'Die PHP-Erweiterung „zip“ fehlt.', 'The PHP extension "zip" is missing.' );
		return;
	}
	$z = new ZipArchive();
	if ( true !== $z->open( $tmp ) ) {
		++$bad;
		$why[] = n4s_t( 'Die ZIP-Datei ist nicht lesbar (unvollständig hochgeladen oder beschädigt).', 'The ZIP file is not readable (incomplete upload or damaged).' );
		return;
	}
	$dir  = n4s_bk_dir();
	$seen = array();
	for ( $i = 0; $i < $z->numFiles; $i++ ) {
		$raw = str_replace( '\\', '/', (string) $z->getNameIndex( $i ) );
		if ( '' === $raw || '/' === substr( $raw, -1 ) || 0 === strpos( $raw, '__MACOSX/' ) || false !== strpos( $raw, '/__MACOSX/' ) ) {
			continue; // Ordnereintrag oder Mac-Rest
		}
		$name = basename( $raw );
		if ( 0 === strpos( $name, '._' ) || '.DS_Store' === $name ) {
			continue;
		}
		if ( ! n4s_bk_name_ok( $name ) ) {
			++$bad;
			if ( count( $seen ) < 3 ) {
				$seen[] = $raw;
			}
			continue;
		}
		$in  = $z->getStream( $raw );
		$out = $in ? fopen( $dir . '/' . $name, 'wb' ) : false; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		if ( $in && $out ) {
			stream_copy_to_stream( $in, $out );
			++$ok;
		} else {
			++$bad;
			$why[] = n4s_t( 'Datei nicht schreibbar: ', 'File not writable: ' ) . $name;
		}
		if ( $out ) {
			fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		}
		if ( $in ) {
			fclose( $in ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		}
	}
	$z->close();
	if ( $seen ) {
		$why[] = n4s_t( 'Kein Name einer n4s-Sicherung, z. B. ', 'Not the name of an n4s backup, e.g. ' ) . implode( ', ', $seen );
	}
}

/** Sicherungsdateien oder ein komplettes Sicherungs-ZIP hochladen (Import). Bei genau einer neuen Sicherung öffnet sich danach die Wiederherstellung. */
add_action(
	'admin_post_n4s_bk_import',
	function () {
		n4s_bk_guard( 'n4s_bk_import' );
		$ok     = 0;
		$bad    = 0;
		$why    = array();
		$dir    = n4s_bk_dir();
		$before = array_keys( n4s_bk_sets() );
		$f      = isset( $_FILES['bk_files'] ) ? $_FILES['bk_files'] : null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( $f && is_array( $f['name'] ) ) {
			foreach ( $f['name'] as $i => $name ) {
				$name = basename( (string) $name );
				$err = (int) $f['error'][ $i ];
				if ( UPLOAD_ERR_NO_FILE === $err ) {
					continue;
				}
				if ( UPLOAD_ERR_OK !== $err || ! is_uploaded_file( $f['tmp_name'][ $i ] ) ) {
					++$bad;
					$why[] = $name . ': ' . ( in_array( $err, array( UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE ), true ) ? sprintf( n4s_t( 'größer als die Upload-Grenze des Servers (%s)', 'larger than the server upload limit (%s)' ), size_format( wp_max_upload_size() ) ) : n4s_t( 'Upload fehlgeschlagen (Fehler ', 'upload failed (error ' ) . $err . ')' );
					continue;
				}
				if ( n4s_bk_name_ok( $name ) ) {
					if ( move_uploaded_file( $f['tmp_name'][ $i ], $dir . '/' . $name ) ) {
						++$ok;
					} else {
						++$bad;
					}
				} elseif ( '.zip' === strtolower( substr( $name, -4 ) ) ) {
					n4s_bk_import_bundle( $f['tmp_name'][ $i ], $ok, $bad, $why ); // komplettes Sicherungs-ZIP
				} else {
					++$bad;
					$why[] = $name . ': ' . n4s_t( 'weder ZIP noch Datei einer n4s-Sicherung', 'neither a ZIP nor a file of an n4s backup' );
				}
			}
		}
		n4s_bk_rescan();
		$new = array_values( array_diff( array_keys( n4s_bk_sets() ), $before ) );
		n4s_apps_notice( $ok ? 'success' : 'error', sprintf( n4s_t( '%1$d Datei(en) übernommen, %2$d abgelehnt (erlaubt sind die Dateien einer n4s-Sicherung oder ein komplettes Sicherungs-ZIP), %3$d neue Sicherung(en) erkannt.', '%1$d file(s) accepted, %2$d rejected (allowed are the files of an n4s backup or a complete backup ZIP), %3$d new backup(s) detected.' ), $ok, $bad, count( $new ) ) . ( $why ? ' ' . implode( ' · ', array_slice( $why, 0, 4 ) ) : '' ) . ( ! $ok && ! $why ? ' ' . n4s_t( 'Es wurde keine Datei ausgewählt oder sie war zu groß für den Server (Upload-Grenze: ', 'No file was chosen or it was too large for the server (upload limit: ' ) . size_format( wp_max_upload_size() ) . ').' : '' ), false );
		if ( 1 === count( $new ) ) {
			wp_safe_redirect( admin_url( 'admin.php?page=n4s-backup&restore=' . rawurlencode( $new[0] ) ) );
			exit;
		}
		n4s_apps_back( false, 'n4s-backup' );
	}
);

/** Datei einer Sicherung herunterladen. */
add_action(
	'admin_post_n4s_bk_download',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			n4s_apps_deny();
		}
		check_admin_referer( 'n4s_bk_dl' );
		$file = isset( $_GET['file'] ) ? basename( sanitize_text_field( wp_unslash( $_GET['file'] ) ) ) : '';
		$set  = isset( $_GET['set'] ) ? sanitize_text_field( wp_unslash( $_GET['set'] ) ) : '';
		$sets = n4s_bk_sets();
		if ( '__zip' === $file && isset( $sets[ $set ] ) && class_exists( 'ZipArchive' ) ) { // komplette Sicherung als eine ZIP-Datei
			$dir   = n4s_bk_dir();
			$files = array_merge( array_keys( $sets[ $set ]['parts'] ), array( $set . '-manifest.json' ) );
			$tmp   = wp_tempnam( 'n4s-backup.zip' );
			$z     = new ZipArchive();
			if ( ! $tmp || true !== $z->open( $tmp, ZipArchive::OVERWRITE ) ) {
				wp_die( esc_html( n4s_t( 'Die ZIP-Datei kann nicht angelegt werden.', 'The ZIP file cannot be created.' ) ), '', array( 'response' => 500 ) );
			}
			foreach ( $files as $bf ) {
				if ( is_file( $dir . '/' . $bf ) ) {
					$z->addFile( $dir . '/' . $bf, $bf );
					$z->setCompressionName( $bf, ZipArchive::CM_STORE ); // die Teile sind schon gepackt
				}
			}
			if ( true !== $z->close() ) {
				wp_delete_file( $tmp );
				wp_die( esc_html( n4s_t( 'Die ZIP-Datei konnte nicht abgeschlossen werden (Speicherplatz?).', 'The ZIP file could not be finished (disk space?).' ) ), '', array( 'response' => 500 ) );
			}
			nocache_headers();
			while ( ob_get_level() ) { // vorhandene Ausgabe (Hinweise, Leerzeichen) darf die Datei nicht verfälschen
				ob_end_clean();
			}
			@ini_set( 'zlib.output_compression', 'Off' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.PHP.IniSet

			header( 'Content-Type: application/zip' );
			header( 'Content-Disposition: attachment; filename="n4s-backup-' . $set . '.zip"' );
			header( 'Content-Length: ' . filesize( $tmp ) );
			$fh = fopen( $tmp, 'rb' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
			while ( ! feof( $fh ) ) {
				echo fread( $fh, 1048576 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Dateiinhalt.
				flush();
			}
			fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
			wp_delete_file( $tmp );
			exit;
		}
		$path = n4s_bk_dir() . '/' . $file;
		if ( ! isset( $sets[ $set ] ) || ( ! isset( $sets[ $set ]['parts'][ $file ] ) && $file !== $set . '-manifest.json' ) || ! is_file( $path ) ) {
			wp_die( esc_html( n4s_t( 'Datei nicht gefunden.', 'File not found.' ) ), '', array( 'response' => 404 ) );
		}
		nocache_headers();
			while ( ob_get_level() ) { // vorhandene Ausgabe (Hinweise, Leerzeichen) darf die Datei nicht verfälschen
				ob_end_clean();
			}
			@ini_set( 'zlib.output_compression', 'Off' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.PHP.IniSet

		header( 'Content-Type: application/octet-stream' );
		header( 'Content-Disposition: attachment; filename="' . $file . '"' );
		header( 'Content-Length: ' . filesize( $path ) );
		$fh = fopen( $path, 'rb' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		while ( ! feof( $fh ) ) {
			echo fread( $fh, 1048576 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Dateiinhalt.
			flush();
		}
		fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		exit;
	}
);

/* ------------------------------------------------------------------ Tab */

function n4s_bk_select( $name, $opts, $cur, $extra = '' ) {
	$h = '<select name="' . esc_attr( $name ) . '"' . $extra . '>';
	foreach ( $opts as $k => $v ) {
		$h .= '<option value="' . esc_attr( $k ) . '"' . selected( (string) $cur, (string) $k, false ) . '>' . esc_html( is_array( $v ) ? $v[0] : $v ) . '</option>';
	}
	return $h . '</select>';
}

function n4s_bk_render() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	n4s_apps_ui_dialog_script();
	$o     = n4s_bk_opt();
	$sets  = n4s_bk_rescan_cached();
	$names = n4s_bk_part_names();
	$job   = n4s_bk_running();
	$dir   = n4s_bk_dir();
	$free  = @disk_free_space( $dir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	$used  = 0;
	foreach ( glob( $dir . '/*' ) ?: array() as $f ) {
		$used += is_file( $f ) ? filesize( $f ) : 0;
	}
	if ( ! class_exists( 'ZipArchive' ) ) {
		echo '<div class="notice notice-error inline"><p>' . esc_html( n4s_t( 'Die PHP-Erweiterung „zip“ fehlt: Dateien können nicht gesichert werden (die Datenbank schon).', 'The PHP extension "zip" is missing: files cannot be backed up (the database can).' ) ) . '</p></div>';
	}
	if ( defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON ) {
		echo '<div class="notice notice-warning inline"><p>' . esc_html( n4s_t( 'WP-Cron ist abgeschaltet (DISABLE_WP_CRON): Zeitpläne laufen nur, wenn der Server wp-cron.php regelmäßig aufruft.', 'WP-Cron is disabled (DISABLE_WP_CRON): schedules only run if the server calls wp-cron.php regularly.' ) ) . '</p></div>';
	}
	echo '<style>.n4s-ui [hidden]{display:none!important}.n4s-bar{height:10px;background:#e3e6ee;border-radius:6px;overflow:hidden;margin:8px 0}.n4s-bar i{display:block;height:100%;width:0;background:#00ccff;transition:width .3s}#n4s-bk-log{max-height:160px;overflow:auto;background:#f6f7fb;border-radius:8px;padding:8px 10px;margin:8px 0;font-size:12px;white-space:pre-wrap}.n4s-bk-parts label{display:inline-block;margin:0 14px 6px 0}.n4s-bk-chip{display:inline-block;background:#e0f8ff;color:#00708c;border-radius:10px;padding:1px 8px;margin:0 4px 2px 0;font-size:12px}.n4s-bk-tbl td{vertical-align:top}.n4s-bk-act{display:flex;gap:6px;flex-wrap:wrap;align-items:center}.n4s-bk-dl{position:relative;display:inline-block}.n4s-bk-dlm{position:absolute;right:0;top:100%;margin-top:4px;min-width:260px;background:#fff;border:1px solid #e3e6ee;border-radius:10px;box-shadow:0 6px 20px rgba(20,24,40,.15);padding:6px;z-index:20}.n4s-bk-dlm a{display:block;padding:6px 10px;border-radius:6px;text-decoration:none;font-size:12px;word-break:break-all}.n4s-bk-dlm a:hover{background:#e0f8ff}.n4s-ui .n4s-dlg label.blk{display:block;margin:6px 0}</style>';

	/* --- Jetzt sichern --- */
	$last  = $sets ? reset( $sets ) : null;
	$nextf = wp_next_scheduled( 'n4s_backup_files' );
	$nextd = wp_next_scheduled( 'n4s_backup_db' );
	echo '<div class="n4s-card"><h3>' . esc_html( n4s_t( 'Jetzt sichern', 'Back up now' ) ) . '</h3>';
	echo '<p class="description" style="margin:0 0 10px">' . esc_html(
		( $last ? n4s_t( 'Letzte Sicherung: ', 'Last backup: ' ) . wp_date( 'd.m.Y H:i', (int) $last['time'] ) : n4s_t( 'Noch keine Sicherung vorhanden.', 'No backup yet.' ) )
		. ( $nextf ? ' · ' . n4s_t( 'Nächste Dateien-Sicherung: ', 'Next files backup: ' ) . wp_date( 'd.m.Y H:i', $nextf ) : '' )
		. ( $nextd ? ' · ' . n4s_t( 'Nächste Datenbank-Sicherung: ', 'Next database backup: ' ) . wp_date( 'd.m.Y H:i', $nextd ) : '' )
	) . '</p>';
	if ( ! $o['targets'] ) {
		echo '<div class="notice notice-warning inline" style="margin:0 0 10px"><p>' . esc_html( sprintf( n4s_t( 'Ohne Speicherziel liegen die Sicherungen nur auf diesem Server (Ordner wp-content/%s). Fällt der Server aus oder wird die Seite gehackt, sind sie mit der Seite verloren. Bitte unten ein Speicherziel einrichten (z. B. S3, WebDAV, FTP oder einen lokalen Ordner auf einem anderen Laufwerk).', 'Without a storage target the backups only live on this server (folder wp-content/%s). If the server fails or the site is hacked they are lost together with the site. Please set up a storage target below (e.g. S3, WebDAV, FTP or a local folder on another drive).' ), basename( $dir ) ) ) . '</p></div>';
	}
	echo '<div class="n4s-bk-parts" id="n4s-bk-pick">';
	foreach ( $names as $k => $label ) {
		$on = ( 'db' === $k ) || ! empty( $o['file_parts'][ $k ] );
		echo '<label><input type="checkbox" value="' . esc_attr( $k ) . '"' . ( $on ? ' checked' : '' ) . '> ' . esc_html( $label ) . '</label>';
	}
	echo '</div><p style="margin:8px 0 0"><button type="button" class="button button-primary" id="n4s-bk-start"' . ( $job ? ' disabled' : '' ) . '>' . esc_html( n4s_t( 'Sicherung starten', 'Start backup' ) ) . '</button> <button type="button" class="button" id="n4s-bk-full"' . ( $job ? ' disabled' : '' ) . ' title="' . esc_attr( n4s_t( 'Alles sichern: Datenbank (alle Tabellen), Plugins, Themes, Uploads, weitere Dateien und Kerndateien (wp-config.php, .htaccess)', 'Back up everything: database (all tables), plugins, themes, uploads, other files and core files (wp-config.php, .htaccess)' ) ) . '">' . esc_html( n4s_t( 'Vollbackup starten', 'Start full backup' ) ) . '</button> <span class="description">' . esc_html( sprintf( n4s_t( 'Sicherungsordner: %1$s belegt, %2$s frei.', 'Backup folder: %1$s used, %2$s free.' ), n4s_bk_size( $used ), false !== $free ? n4s_bk_size( $free ) : '–' ) ) . '</span></p>';
	echo '<div id="n4s-bk-prog" hidden><div class="n4s-bar"><i id="n4s-bk-bar"></i></div><b id="n4s-bk-txt"></b><pre id="n4s-bk-log"></pre><p style="margin:0"><button type="button" class="button" id="n4s-bk-cancel">' . esc_html( n4s_t( 'Abbrechen', 'Cancel' ) ) . '</button> <button type="button" class="button button-primary" id="n4s-bk-reload" hidden>' . esc_html( n4s_t( 'Seite neu laden', 'Reload page' ) ) . '</button></p></div>';
	echo '</div>';

	/* --- Vorhandene Sicherungen --- */
	echo '<h3>' . esc_html( n4s_t( 'Vorhandene Sicherungen', 'Existing backups' ) ) . '</h3><div class="n4s-card">';
	if ( ! $sets ) {
		echo '<p class="n4s-lead" style="margin:0">' . esc_html( n4s_t( 'Noch keine Sicherungen.', 'No backups yet.' ) ) . '</p>';
	} else {
		echo '<table class="n4s-tbl n4s-bk-tbl"><tr><th>' . esc_html( n4s_t( 'Datum', 'Date' ) ) . '</th><th>' . esc_html( n4s_t( 'Inhalt', 'Contents' ) ) . '</th><th>' . esc_html( n4s_t( 'Ablage', 'Stored' ) ) . '</th><th></th></tr>';
		foreach ( $sets as $id => $s ) {
			$chips = array();
			foreach ( $s['parts'] as $f => $p ) {
				$chips[ $p['part'] ] = ( isset( $chips[ $p['part'] ] ) ? $chips[ $p['part'] ] : 0 ) + (int) $p['size'];
			}
			echo '<tr><td style="white-space:nowrap"><b>' . esc_html( wp_date( 'd.m.Y H:i', (int) $s['time'] ) ) . '</b>';
			$trl = array( 'schedule' => n4s_t( 'Zeitplan', 'Schedule' ), 'preupdate' => n4s_t( 'vor Update', 'before update' ), 'prerestore' => n4s_t( 'vor Wiederherstellung', 'before restore' ), 'ki' => 'KI' );
			if ( isset( $trl[ $s['trigger'] ] ) ) {
				echo '<br><small>' . esc_html( $trl[ $s['trigger'] ] ) . '</small>';
			}
			echo '</td><td>';
			foreach ( $chips as $k => $sz ) {
				echo '<span class="n4s-bk-chip">' . esc_html( ( isset( $names[ $k ] ) ? preg_replace( '/ \(.*\)$/', '', $names[ $k ] ) : $k ) . ' · ' . n4s_bk_size( $sz ) ) . '</span>';
			}
			if ( ! empty( $s['full'] ) ) {
				echo '<span class="n4s-bk-chip" style="background:#14833b;color:#fff">' . esc_html( n4s_t( 'Vollbackup', 'Full backup' ) ) . '</span>';
			}
			if ( ! empty( $s['encrypted'] ) ) {
				echo '<span class="n4s-bk-chip">' . esc_html( n4s_t( 'verschlüsselt', 'encrypted' ) ) . '</span>';
			}
			echo '</td><td>';
			$where = array();
			if ( ! empty( $s['local'] ) ) {
				$where[] = n4s_t( 'lokal', 'local' );
			}
			foreach ( $o['targets'] as $t ) {
				if ( isset( $s['remote'][ $t['id'] ] ) ) {
					$where[] = '' !== $t['label'] ? $t['label'] : $t['type'];
				}
			}
			echo esc_html( $where ? implode( ', ', $where ) : '–' ) . '</td><td><div class="n4s-bk-act">';
			$diff = ( rtrim( $s['site'], '/' ) !== rtrim( site_url(), '/' ) || rtrim( $s['home'], '/' ) !== rtrim( home_url(), '/' ) ) ? 1 : 0;
			echo '<button type="button" class="button button-primary n4s-bk-restore" data-set="' . esc_attr( $id ) . '" data-parts="' . esc_attr( wp_json_encode( array_keys( $chips ) ) ) . '" data-enc="' . ( ! empty( $s['encrypted'] ) ? 1 : 0 ) . '" data-diff="' . $diff . '" data-old="' . esc_attr( $s['site'] ) . '">' . esc_html( n4s_t( 'Wiederherstellen', 'Restore' ) ) . '</button>';
			if ( ! empty( $s['local'] ) ) {
				echo '<span class="n4s-bk-dl"><button type="button" class="button n4s-bk-dlb" aria-expanded="false">' . esc_html( n4s_t( 'Herunterladen', 'Download' ) ) . '</button><div class="n4s-bk-dlm" hidden>';
				if ( class_exists( 'ZipArchive' ) ) {
					echo '<a href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=n4s_bk_download&set=' . rawurlencode( $id ) . '&file=__zip' ), 'n4s_bk_dl' ) ) . '"><b>' . esc_html( n4s_t( 'Komplette Sicherung als ZIP', 'Complete backup as ZIP' ) ) . '</b></a>';
				}
				foreach ( array_merge( array_keys( $s['parts'] ), array( $id . '-manifest.json' ) ) as $f ) {
					echo '<a href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=n4s_bk_download&set=' . rawurlencode( $id ) . '&file=' . rawurlencode( $f ) ), 'n4s_bk_dl' ) ) . '">' . esc_html( $f ) . '</a>';
				}
				echo '</div></span>';
			}
			n4s_apps_post_form( 'n4s_bk_delete', array( 'set' => $id, 'remote' => '1' ), n4s_t( 'Löschen', 'Delete' ), 'button', n4s_t( 'Diese Sicherung wirklich löschen (auch auf den Speicherzielen)?', 'Really delete this backup (also on the storage targets)?' ) );
			echo '</div></td></tr>';
		}
		echo '</table>';
	}
	echo '<div style="display:flex;gap:14px;align-items:center;flex-wrap:wrap;margin-top:12px;padding-top:10px;border-top:1px solid #eef0f5">';
	n4s_apps_form_head( 'n4s_bk_import', true );
	echo '<input type="file" name="bk_files[]" multiple accept=".zip,.gz,.n4s,.json"> <button type="submit" class="button">' . esc_html( n4s_t( 'ZIP oder Sicherungsdateien hochladen', 'Upload ZIP or backup files' ) ) . '</button></form>';
	n4s_apps_post_form( 'n4s_bk_rescan', array(), n4s_t( 'Ordner neu einlesen', 'Rescan folder' ) );
	echo '<span class="description">' . esc_html( n4s_t( 'Zum Umziehen auf eine andere Seite: das komplette Sicherungs-ZIP (Herunterladen → „Komplette Sicherung als ZIP“) oder die einzelnen Dateien hochladen; danach öffnet sich die Wiederherstellung. Größte Datei laut Server: ' . size_format( wp_max_upload_size() ) . '. Safari entpackt geladene ZIP-Dateien selbst: dann den entpackten Ordner wieder komprimieren (wird akzeptiert) oder in Safari „Sichere Dateien nach dem Laden öffnen“ ausschalten. Größere Sicherungen per FTP in den Sicherungsordner kopieren und „Ordner neu einlesen“.', 'To move to another site: upload the complete backup ZIP (Download → "Complete backup as ZIP") or the single files; the restore then opens. Largest file allowed by the server: ' . size_format( wp_max_upload_size() ) . '. Safari unpacks downloaded ZIP files by itself: then compress the unpacked folder again (accepted) or switch off "Open safe files after downloading" in Safari. Copy larger backups into the backup folder by FTP and use "Rescan folder".' ) ) . '</span></div></div>';

	/* --- Zeitplan und Einstellungen --- */
	$iv = n4s_bk_intervals();
	n4s_apps_unsaved_script();
	n4s_apps_form_head( 'n4s_bk_save', false, 'display:block', 'data-n4s-warn' );
	echo '<h3>' . esc_html( n4s_t( 'Zeitplan', 'Schedule' ) ) . '</h3><div class="n4s-card">';
	foreach ( array( 'files' => n4s_t( 'Dateien', 'Files' ), 'db' => n4s_t( 'Datenbank', 'Database' ) ) as $k => $label ) {
		n4s_apps_ui_row(
			$label,
			'files' === $k ? n4s_t( 'Plugins, Themes, Uploads usw. nach den unten gewählten Bestandteilen.', 'Plugins, themes, uploads etc. according to the parts chosen below.' ) : n4s_t( 'Nur die Datenbank, getrennt vom Zeitplan der Dateien.', 'Only the database, separate from the files schedule.' ),
			n4s_bk_select( $k . '_every', $iv, $o[ $k . '_every' ] ) . ' <label>' . esc_html( n4s_t( 'um', 'at' ) ) . ' <input type="time" name="' . esc_attr( $k ) . '_time" value="' . esc_attr( $o[ $k . '_time' ] ) . '"></label> <label>' . esc_html( n4s_t( 'behalten', 'keep' ) ) . ' <input type="number" min="1" max="99" style="width:60px" name="' . esc_attr( $k ) . '_keep" value="' . (int) $o[ $k . '_keep' ] . '"></label>'
		); // phpcs:ignore WordPress.Security.EscapeOutput -- Steuerelemente oben escaped.
	}
	n4s_apps_ui_row( n4s_t( 'Manuelle Vollbackups', 'Manual full backups' ), n4s_t( 'So viele Vollbackups bleiben erhalten (getrennt von den Zeitplänen).', 'This many full backups are kept (separate from the schedules).' ), '<input type="number" min="1" max="99" style="width:70px" name="full_keep" value="' . (int) $o['full_keep'] . '">' ); // phpcs:ignore WordPress.Security.EscapeOutput
	n4s_apps_ui_row( n4s_t( 'Zusätzlich nach Alter löschen', 'Also delete by age' ), n4s_t( 'Sicherungen, die älter sind als diese Tage, werden gelöscht (die neueste bleibt). 0 = nur nach Anzahl.', 'Backups older than this many days are deleted (the newest stays). 0 = by count only.' ), '<input type="number" min="0" style="width:80px" name="keep_days" value="' . (int) $o['keep_days'] . '"> ' . esc_html( n4s_t( 'Tage', 'days' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput
	echo '</div><h3>' . esc_html( n4s_t( 'Umfang', 'Scope' ) ) . '</h3><div class="n4s-card">';
	$cb = '';
	foreach ( $o['file_parts'] as $k => $on ) {
		$cb .= '<label style="display:block;margin:2px 0"><input type="checkbox" name="file_parts[' . esc_attr( $k ) . ']" value="1"' . ( $on ? ' checked' : '' ) . '> ' . esc_html( $names[ $k ] ) . '</label>';
	}
	n4s_apps_ui_row( n4s_t( 'Dateien im Zeitplan', 'Files in the schedule' ), n4s_t( 'Diese Bestandteile sichert der Zeitplan „Dateien“ (die Datenbank hat ihren eigenen Zeitplan). Kerndateien enthalten Zugangsdaten der Datenbank (wp-config.php): nur sichern, wenn das Ziel vertrauenswürdig ist.', 'The "Files" schedule backs up these parts (the database has its own schedule). Core files contain database credentials (wp-config.php): only back up to a trusted target.' ), $cb ); // phpcs:ignore WordPress.Security.EscapeOutput
	n4s_apps_ui_row( n4s_t( 'Ausschlüsse', 'Exclusions' ), n4s_t( 'Eine Zeile je Muster (* und ? erlaubt), geprüft gegen den Pfad und jeden Ordnernamen darin. Der Sicherungsordner wird nie gesichert.', 'One pattern per line (* and ? allowed), checked against the path and every folder name in it. The backup folder is never included.' ), '<textarea name="exclude" rows="6" style="width:260px">' . esc_textarea( $o['exclude'] ) . '</textarea>' ); // phpcs:ignore WordPress.Security.EscapeOutput
	n4s_apps_ui_row( n4s_t( 'Alle Tabellen der Datenbank', 'All tables of the database' ), n4s_t( 'Auch Tabellen ohne das Präfix dieser WordPress-Installation sichern.', 'Also back up tables without this installation\'s prefix.' ), '<input type="checkbox" name="all_tables" value="1"' . ( $o['all_tables'] ? ' checked' : '' ) . '>' ); // phpcs:ignore WordPress.Security.EscapeOutput
	n4s_apps_ui_row( n4s_t( 'Größe der ZIP-Teile', 'Size of ZIP parts' ), n4s_t( 'Große Bestandteile werden in mehrere ZIP-Dateien dieser Größe geteilt (günstig für Übertragung und Speicher).', 'Large parts are split into several ZIP files of this size (good for transfer and memory).' ), '<input type="number" min="20" max="2000" style="width:80px" name="split_mb" value="' . (int) $o['split_mb'] . '"> MB' ); // phpcs:ignore WordPress.Security.EscapeOutput
	echo '</div><h3>' . esc_html( n4s_t( 'Sicherheit und Ablauf', 'Security and workflow' ) ) . '</h3><div class="n4s-card">';
	n4s_apps_ui_row( n4s_t( 'Datenbank verschlüsseln', 'Encrypt database' ), n4s_t( 'Passwort für AES-256 (leer lassen = unverändert). Ohne dieses Passwort lässt sich die Datenbank nicht wiederherstellen. Es wird in den Einstellungen dieser Seite gespeichert, damit Zeitpläne verschlüsseln können.', 'Passphrase for AES-256 (leave empty = unchanged). Without it the database cannot be restored. It is stored in this site\'s settings so schedules can encrypt.' ), ( '' !== (string) $o['encrypt'] ? '<span class="n4s-pill g">' . esc_html( n4s_t( 'aktiv', 'active' ) ) . '</span> ' : '' ) . '<input type="password" name="encrypt" autocomplete="new-password" style="width:200px"> ' . ( '' !== (string) $o['encrypt'] ? '<label><input type="checkbox" name="encrypt_clear" value="1"> ' . esc_html( n4s_t( 'abschalten', 'turn off' ) ) . '</label>' : '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
	n4s_apps_ui_row( n4s_t( 'Sicherung vor Updates', 'Backup before updates' ), n4s_t( 'Vor jedem Update von WordPress, Plugins und Themes: Datenbank und das betroffene Plugin/Theme sichern.', 'Before every update of WordPress, plugins and themes: back up the database and the affected plugin/theme.' ), '<input type="checkbox" name="pre_update" value="1"' . ( $o['pre_update'] ? ' checked' : '' ) . '>' ); // phpcs:ignore WordPress.Security.EscapeOutput
	n4s_apps_ui_row( n4s_t( 'Lokal behalten', 'Keep locally' ), n4s_t( 'Aus: Nach erfolgreicher Übertragung auf ein Speicherziel (FTP, WebDAV, S3, lokaler Ordner) wird die Kopie im Sicherungsordner gelöscht. Ohne Speicherziel bleibt sie immer erhalten.', 'Off: after a successful transfer to a storage target (FTP, WebDAV, S3, local folder) the copy in the backup folder is deleted. Without a storage target it is always kept.' ), '<input type="checkbox" name="keep_local" value="1"' . ( $o['keep_local'] ? ' checked' : '' ) . '>' ); // phpcs:ignore WordPress.Security.EscapeOutput
	n4s_apps_ui_row( n4s_t( 'Bericht per E-Mail', 'Report by e-mail' ), n4s_t( 'Empfänger, getrennt durch Komma. Vorgabe: die Administrator-Adresse von WordPress (Einstellungen → Allgemein).', 'Recipients, comma-separated. Default: the WordPress administrator address (Settings → General).' ), '<input type="text" name="mail" style="width:240px" value="' . esc_attr( '' !== trim( (string) $o['mail'] ) ? $o['mail'] : get_option( 'admin_email' ) ) . '"> ' . n4s_bk_select( 'mail_when', array( 'always' => n4s_t( 'immer', 'always' ), 'error' => n4s_t( 'nur bei Warnung/Fehler', 'only on warning/error' ), 'never' => n4s_t( 'nie', 'never' ) ), $o['mail_when'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput
	if ( n4s_bk_maint_ok() ) {
		echo '</div><h3>' . esc_html( n4s_t( 'Verbindung zum Wartungsmodus', 'Connection to maintenance mode' ) ) . '</h3><div class="n4s-card"><input type="hidden" name="maint_present" value="1"><p class="description" style="margin:0 0 6px">' . esc_html( n4s_t( 'Beide Funktionen sind eingeschaltet: Backup kann den Wartungsmodus (Anlass „Update läuft“) selbst schalten und umgekehrt. War der Wartungsmodus schon an, bleibt er unverändert.', 'Both features are on: Backup can switch maintenance mode (purpose "Update in progress") by itself and vice versa. If maintenance mode was already on, it stays unchanged.' ) ) . '</p>';
		n4s_apps_ui_row( n4s_t( 'Bei Wiederherstellung', 'During a restore' ), n4s_t( 'Wartungsmodus für die Dauer der Wiederherstellung einschalten (Datenbank und Dateien ändern sich, Besucher sähen sonst einen halben Stand) und danach wieder ausschalten.', 'Switch maintenance mode on for the duration of the restore (database and files change, visitors would see a half-restored site) and off afterwards.' ), '<input type="checkbox" name="maint_restore" value="1"' . ( $o['maint_restore'] ? ' checked' : '' ) . '>' ); // phpcs:ignore WordPress.Security.EscapeOutput
		n4s_apps_ui_row( n4s_t( 'Bei Sicherung', 'During a backup' ), n4s_t( 'Wartungsmodus auch während einer manuellen oder zeitgesteuerten Sicherung einschalten, damit Dateien und Datenbank denselben Stand haben. Für lange Sicherungen und Zeitpläne mit Vorsicht verwenden.', 'Also switch maintenance mode on during a manual or scheduled backup so files and database have the same state. Use with care for long backups and schedules.' ), '<input type="checkbox" name="maint_backup" value="1"' . ( $o['maint_backup'] ? ' checked' : '' ) . '>' ); // phpcs:ignore WordPress.Security.EscapeOutput
		n4s_apps_ui_row( n4s_t( 'Vor Beginn der Wartung', 'Before maintenance starts' ), n4s_t( 'Sobald der Wartungsmodus beginnt (von Hand oder nach Zeitplan), zuerst die Datenbank sichern.', 'As soon as maintenance mode starts (manually or by schedule), back up the database first.' ), '<input type="checkbox" name="maint_pre" value="1"' . ( $o['maint_pre'] ? ' checked' : '' ) . '>' ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
	echo '</div><p>';
	submit_button( n4s_t( 'Speichern', 'Save' ), 'primary', 'submit', false );
	echo '</p></form>';

	/* --- Speicherziele --- */
	echo '<h3>' . esc_html( n4s_t( 'Speicherziele', 'Storage targets' ) ) . '</h3><div class="n4s-card"><p class="description" style="margin:0 0 10px">' . esc_html( n4s_t( 'Jede Sicherung wird zuerst im Sicherungsordner dieses Servers abgelegt (wp-content/n4s-backups-…) und danach auf alle eingerichteten Ziele übertragen; ohne Ziel bleibt sie nur dort. Zugangsdaten stehen in den Einstellungen dieser Seite (Datenbank); nur Konten mit eingeschränkten Rechten verwenden.', 'Every backup is first stored in this server\'s backup folder (wp-content/n4s-backups-…) and then sent to all configured targets; without a target it stays only there. Credentials are stored in this site\'s settings (database); use restricted accounts only.' ) ) . '</p>';
	foreach ( $o['targets'] as $t ) {
		echo '<details style="margin:0 0 8px"><summary><b>' . esc_html( '' !== $t['label'] ? $t['label'] : $t['type'] ) . '</b> <small>' . esc_html( n4s_bk_target_types()[ $t['type'] ] ) . '</small></summary>';
		n4s_bk_target_form( $t );
		echo '</details>';
	}
	echo '<details><summary class="button">' . esc_html( n4s_t( 'Speicherziel hinzufügen', 'Add storage target' ) ) . '</summary>';
	n4s_bk_target_form( array() );
	echo '</details></div>';

	/* --- Nicht möglich --- */
	echo '<p class="description" style="max-width:900px">' . esc_html( n4s_t( 'Nicht enthalten: Dropbox, Google Drive, OneDrive und weitere Dienste mit Anmeldung über eigene Entwickler-Apps, SFTP/SCP, inkrementelle Sicherungen, Multisite-Netzwerke, Anonymisierung, UpdraftVault, Klonen/Staging und zentrale Verwaltung mehrerer Seiten.', 'Not included: Dropbox, Google Drive, OneDrive and other services that need their own developer apps, SFTP/SCP, incremental backups, multisite networks, anonymisation, UpdraftVault, cloning/staging and central management of several sites.' ) ) . '</p>';

	/* --- Wiederherstellen-Dialog --- */
	echo '<dialog id="n4s-bk-rdlg" class="n4s-dlg"><h3 style="margin:0 0 6px">' . esc_html( n4s_t( 'Wiederherstellen', 'Restore' ) ) . '</h3>';
	echo '<p class="description" style="margin:0 0 8px" id="n4s-bk-rinfo"></p><div id="n4s-bk-rparts"></div>';
	echo '<label class="blk" id="n4s-bk-rsr" hidden><input type="checkbox" id="n4s-bk-sr" checked> ' . esc_html( n4s_t( 'Adressen anpassen (alte Adresse durch die dieser Seite ersetzen, auch in serialisierten Daten)', 'Adjust addresses (replace the old address with this site\'s, also in serialised data)' ) ) . '</label>';
	echo '<label class="blk"><input type="checkbox" id="n4s-bk-pre" checked> ' . esc_html( n4s_t( 'Vorher die aktuelle Datenbank sichern', 'Back up the current database first' ) ) . '</label>';
	echo '<label class="blk" id="n4s-bk-rpw" hidden>' . esc_html( n4s_t( 'Passwort der verschlüsselten Datenbank', 'Passphrase of the encrypted database' ) ) . '<br><input type="password" id="n4s-bk-pw" autocomplete="off" style="width:100%"></label>';
	echo '<p style="color:#b32d2e;margin:10px 0 0"><b>' . esc_html( n4s_t( 'Achtung:', 'Warning:' ) ) . '</b> ' . esc_html( n4s_t( 'Die Datenbank wird ersetzt, vorhandene Dateien werden überschrieben (das Plugin n4s All in One und der Sicherungsordner bleiben). Benutzer und Anmeldung können sich ändern. Wiederherstellung nur mit einer aktuellen Sicherung der Seite.', 'The database is replaced and existing files are overwritten (the n4s All in One plugin and the backup folder stay). Users and login may change. Only restore with a current backup of the site.' ) ) . '</p>';
	echo '<div style="display:flex;gap:8px;justify-content:flex-end;margin-top:14px"><button type="button" class="button button-primary" id="n4s-bk-rgo">' . esc_html( n4s_t( 'Wiederherstellung starten', 'Start restore' ) ) . '</button><button type="button" class="button" data-n4s-dlg-close>' . esc_html( n4s_t( 'Abbrechen', 'Cancel' ) ) . '</button></div></dialog>';

	n4s_bk_script( $job ? true : false, $names );
}

/** Sicherungen anzeigen: Verzeichnis einmal je Aufruf mit dem Ordner abgleichen. */
function n4s_bk_rescan_cached() {
	n4s_bk_rescan();
	return n4s_bk_sets();
}

function n4s_bk_target_form( $t ) {
	$id = isset( $t['id'] ) ? $t['id'] : '';
	$v  = function ( $k, $d = '' ) use ( $t ) {
		return isset( $t[ $k ] ) ? $t[ $k ] : $d;
	};
	$f = function ( $label, $name, $type = 'text', $ph = '', $secret = false ) use ( $v ) {
		return '<label style="display:block;margin:4px 0">' . esc_html( $label ) . '<br><input type="' . esc_attr( $type ) . '" name="' . esc_attr( $name ) . '" style="width:100%;max-width:380px" value="' . ( $secret ? '' : esc_attr( $v( $name ) ) ) . '" placeholder="' . esc_attr( $secret && $v( $name ) ? n4s_t( '(unverändert)', '(unchanged)' ) : $ph ) . '" autocomplete="off"></label>';
	};
	n4s_apps_form_head( 'n4s_bk_target', false, 'display:block;margin:8px 0 0' );
	echo '<input type="hidden" name="id" value="' . esc_attr( $id ) . '">';
	echo '<label style="display:block;margin:4px 0">' . esc_html( n4s_t( 'Art', 'Type' ) ) . '<br>' . n4s_bk_select( 'type', n4s_bk_target_types(), $v( 'type', 'ftp' ), ' class="n4s-bk-type"' ) . '</label>'; // phpcs:ignore WordPress.Security.EscapeOutput
	echo $f( n4s_t( 'Bezeichnung', 'Label' ), 'label', 'text', 'z. B. Nextcloud' ); // phpcs:ignore WordPress.Security.EscapeOutput
	echo '<div data-t="local">' . $f( n4s_t( 'Absoluter Pfad des Ordners', 'Absolute path of the folder' ), 'dir', 'text', '/var/backups/meine-seite' ) . '<p class="description">' . esc_html( n4s_t( 'Am besten außerhalb des Web-Verzeichnisses oder auf einem anderen Laufwerk. Der Ordner wird angelegt; liegt er im Web-Verzeichnis, wird er gegen Abruf gesperrt.', 'Preferably outside the web root or on another drive. The folder is created; inside the web root it is blocked from direct access.' ) ) . '</p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	echo '<div data-t="ftp">' . $f( 'Host', 'host' ) . $f( 'Port', 'port', 'number', '21' ) . $f( n4s_t( 'Benutzer', 'User' ), 'user' ) . $f( n4s_t( 'Passwort', 'Password' ), 'pass', 'password', '', true ) . $f( n4s_t( 'Ordner', 'Folder' ), 'dir', 'text', '/backups/meine-seite' ) . '<label><input type="checkbox" name="ssl" value="1"' . ( $v( 'ssl' ) ? ' checked' : '' ) . '> FTPS (TLS)</label></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	echo '<div data-t="webdav">' . $f( n4s_t( 'Adresse des Ordners', 'Folder address' ), 'url', 'url', 'https://cloud.example.com/remote.php/dav/files/user/backups' ) . $f( n4s_t( 'Benutzer', 'User' ), 'user' ) . $f( n4s_t( 'Passwort (bei Nextcloud: App-Passwort)', 'Password (Nextcloud: app password)' ), 'pass', 'password', '', true ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	echo '<div data-t="s3">' . $f( n4s_t( 'Endpunkt (leer = AWS)', 'Endpoint (empty = AWS)' ), 'endpoint', 'text', 's3.eu-central-003.backblazeb2.com' ) . $f( n4s_t( 'Region', 'Region' ), 'region', 'text', 'eu-central-1' ) . $f( 'Bucket', 'bucket' ) . $f( 'Access Key', 'access' ) . $f( 'Secret Key', 'secret', 'password', '', true ) . $f( n4s_t( 'Ordner im Bucket (optional)', 'Folder in the bucket (optional)' ), 'prefix' ) . '<label><input type="checkbox" name="pathstyle" value="1"' . ( $v( 'pathstyle' ) ? ' checked' : '' ) . '> ' . esc_html( n4s_t( 'Adressierung mit Pfad statt Subdomain (nötig bei vielen Nicht-AWS-Diensten)', 'Path-style addressing instead of subdomain (needed for many non-AWS services)' ) ) . '</label></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	echo '<div data-t="mail">' . $f( n4s_t( 'Empfänger (leer = Administrator)', 'Recipient (empty = administrator)' ), 'to', 'email' ) . '<p class="description">' . esc_html( n4s_t( 'Es werden nur Dateien bis 10 MB angehängt.', 'Only files up to 10 MB are attached.' ) ) . '</p></div>';
	echo '<p style="display:flex;gap:8px;flex-wrap:wrap;margin:10px 0 0"><button class="button button-primary" name="do" value="save">' . esc_html( n4s_t( 'Speichern', 'Save' ) ) . '</button><button class="button" name="do" value="test">' . esc_html( n4s_t( 'Speichern und Verbindung testen', 'Save and test connection' ) ) . '</button>';
	if ( '' !== $id ) {
		echo '<button class="button" name="do" value="delete" onclick="return confirm(\'' . esc_js( n4s_t( 'Speicherziel entfernen?', 'Remove storage target?' ) ) . '\')">' . esc_html( n4s_t( 'Entfernen', 'Remove' ) ) . '</button>';
	}
	echo '</p></form>';
}

/** Skript: Fortschritt, Aufträge starten, Dialog „Wiederherstellen“, Felder je Zieltyp. */
function n4s_bk_script( $resume, $names ) {
	$t = array(
		'start'  => n4s_t( 'Sicherung läuft …', 'Backup running …' ),
		'rest'   => n4s_t( 'Wiederherstellung läuft …', 'Restore running …' ),
		'done'   => n4s_t( 'Fertig.', 'Done.' ),
		'doneW'  => n4s_t( 'Fertig, mit Warnungen (siehe Verlauf).', 'Done, with warnings (see log).' ),
		'err'    => n4s_t( 'Fehlgeschlagen: ', 'Failed: ' ),
		'lost'   => n4s_t( 'Verbindung unterbrochen. Der Auftrag läuft im Hintergrund weiter; bitte die Seite später neu laden.', 'Connection lost. The job continues in the background; please reload the page later.' ),
		'cancel' => n4s_t( 'Auftrag abbrechen?', 'Cancel the job?' ),
		'ask'    => n4s_t( 'Wirklich wiederherstellen? Die Datenbank und Dateien dieser Seite werden ersetzt.', 'Really restore? The database and files of this site will be replaced.' ),
		'old'    => n4s_t( 'Sicherung der Adresse: ', 'Backup from address: ' ),
		'big'    => sprintf( n4s_t( 'Die gewählten Dateien sind größer als die Upload-Grenze des Servers (%s). Bitte per FTP in den Sicherungsordner kopieren und „Ordner neu einlesen“ wählen.', 'The chosen files are larger than the server upload limit (%s). Please copy them into the backup folder by FTP and use "Rescan folder".' ), size_format( wp_max_upload_size() ) ),
		'full'   => n4s_t( 'Vollbackup starten? Es sichert alles (auch Kerndateien mit den Datenbank-Zugangsdaten und alle Tabellen) und kann bei großen Seiten lange dauern.', 'Start a full backup? It backs up everything (including core files with the database credentials and all tables) and can take long on large sites.' ),
	);
	echo '<script>(function(){var T=' . wp_json_encode( $t ) . ',NM=' . wp_json_encode( $names ) . ',N=' . wp_json_encode( wp_create_nonce( 'n4s_backup' ) ) . ',U=' . wp_json_encode( admin_url( 'admin-ajax.php' ) ) . ',tok="",fails=0;'
		. 'function $(i){return document.getElementById(i)}'
		. 'function post(d){var fd=new FormData();fd.append("action","n4s_backup");fd.append("nonce",N);fd.append("token",tok);Object.keys(d).forEach(function(k){if(Array.isArray(d[k]))d[k].forEach(function(v){fd.append(k+"[]",v)});else fd.append(k,d[k])});return fetch(U,{method:"POST",credentials:"same-origin",body:fd}).then(function(r){return r.json()})}'
		. 'function show(s,head){$("n4s-bk-prog").hidden=false;$("n4s-bk-bar").style.width=(s.percent||0)+"%";$("n4s-bk-txt").textContent=(head||"")+(s.label||"")+" ("+(s.percent||0)+" %)";$("n4s-bk-log").textContent=(s.log||[]).map(function(l){return l[2]}).join("\n");$("n4s-bk-log").scrollTop=1e6}'
		. 'function end(s){$("n4s-bk-cancel").hidden=true;$("n4s-bk-reload").hidden=false;var b=$("n4s-bk-txt");if(s.state==="done"){b.textContent=s.warn?T.doneW:T.done;$("n4s-bk-bar").style.width="100%"}else{b.textContent=T.err+(s.error||s.state)}b.style.color=s.state==="done"?(s.warn?"#b45309":"#14833b"):"#b32d2e"}'
		. 'function loop(head){post({op:"step"}).then(function(j){if(!j||!j.success)throw 0;fails=0;var s=j.data;if(s.token)tok=s.token;if(s.next)head=T.rest;show(s,head);if(s.state==="running"){setTimeout(function(){loop(head)},s.busy?3000:150)}else end(s)}).catch(function(){if(++fails>40){$("n4s-bk-txt").textContent=T.lost;return}setTimeout(function(){loop(head)},4000)})}'
		. 'function begin(d,head){$("n4s-bk-prog").hidden=false;$("n4s-bk-cancel").hidden=false;$("n4s-bk-reload").hidden=true;$("n4s-bk-txt").style.color="";$("n4s-bk-start").disabled=true;$("n4s-bk-full").disabled=true;post(d).then(function(j){if(!j||!j.success){$("n4s-bk-txt").textContent=T.err+((j&&j.data&&j.data.message)||"");$("n4s-bk-start").disabled=false;$("n4s-bk-full").disabled=false;return}if(j.data.token)tok=j.data.token;show(j.data,head);loop(head)}).catch(function(){$("n4s-bk-txt").textContent=T.lost})}'
		. '$("n4s-bk-start").addEventListener("click",function(){var p=[].slice.call($("n4s-bk-pick").querySelectorAll("input:checked")).map(function(i){return i.value});begin({op:"start",parts:p},T.start+" ")});'
		. 'document.addEventListener("click",function(e){var b=e.target.closest&&e.target.closest(".n4s-bk-dlb");[].forEach.call(document.querySelectorAll(".n4s-bk-dlm"),function(m){var own=b&&m.parentNode===b.parentNode;m.hidden=own?!m.hidden:true;m.parentNode.querySelector(".n4s-bk-dlb").setAttribute("aria-expanded",m.hidden?"false":"true")})});'
		. '$("n4s-bk-full").addEventListener("click",function(){if(!confirm(T.full))return;begin({op:"start",full:1},T.start+" ")});'
		. '$("n4s-bk-cancel").addEventListener("click",function(){if(!confirm(T.cancel))return;post({op:"cancel"}).then(function(j){if(j&&j.success)end(j.data)})});'
		. '$("n4s-bk-reload").addEventListener("click",function(){location.href=location.pathname+"?page=n4s-backup"});'
		. 'var cur=null;document.addEventListener("click",function(e){var b=e.target.closest&&e.target.closest(".n4s-bk-restore");if(!b)return;cur=b;var parts=JSON.parse(b.getAttribute("data-parts")),h="";parts.forEach(function(p){h+="<label class=\"blk\"><input type=\"checkbox\" value=\""+p+"\" checked> "+(NM[p]||p)+"</label>"});$("n4s-bk-rparts").innerHTML=h;$("n4s-bk-rinfo").textContent=b.getAttribute("data-set")+(b.getAttribute("data-diff")==="1"?" · "+T.old+b.getAttribute("data-old"):"");$("n4s-bk-rsr").hidden=b.getAttribute("data-diff")!=="1";$("n4s-bk-rpw").hidden=b.getAttribute("data-enc")!=="1";$("n4s-bk-rdlg").showModal()});'
		. '$("n4s-bk-rgo").addEventListener("click",function(){var p=[].slice.call($("n4s-bk-rparts").querySelectorAll("input:checked")).map(function(i){return i.value});if(!p.length||!confirm(T.ask))return;$("n4s-bk-rdlg").close();begin({op:"restore",set:cur.getAttribute("data-set"),parts:p,sr:$("n4s-bk-sr").checked&&cur.getAttribute("data-diff")==="1"?1:"",pre:$("n4s-bk-pre").checked?1:"",pass:$("n4s-bk-pw").value},T.rest+" ")});'
		. 'function ty(sel){var f=sel.closest("form");[].forEach.call(f.querySelectorAll("[data-t]"),function(d){d.hidden=d.getAttribute("data-t")!==sel.value;[].forEach.call(d.querySelectorAll("input"),function(i){i.disabled=d.hidden})})}'
		. '[].forEach.call(document.querySelectorAll(".n4s-bk-type"),function(s){ty(s);s.addEventListener("change",function(){ty(s)})});'
		. 'var imp=document.querySelector("input[name=\\"bk_files[]\\"]");if(imp&&imp.form)imp.form.addEventListener("submit",function(e){var t=0;[].forEach.call(imp.files,function(f){t+=f.size});if(t>'. (int) wp_max_upload_size() .'){e.preventDefault();alert(T.big)}});'
		. 'var rq=new URLSearchParams(location.search).get("restore");if(rq)[].forEach.call(document.querySelectorAll(".n4s-bk-restore"),function(b){if(b.getAttribute("data-set")===rq)b.click()});'
		. ( $resume ? 'begin2();function begin2(){$("n4s-bk-prog").hidden=false;$("n4s-bk-start").disabled=true;$("n4s-bk-full").disabled=true;$("n4s-bk-reload").hidden=true;loop(T.start+" ")}' : '' )
		. '})();</script>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Skript aus festen Texten, Werte per wp_json_encode.
}
