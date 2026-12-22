<?php
/**
 * Dashboard-Farben: färbt den WordPress-Adminbereich (Menü links, Admin-Leiste oben, Buttons, Links)
 * mit der Hauptfarbe des aktiven Themes. Es werden nur Farben überschrieben, keine Layouts.
 * Wird nur geladen, wenn unter n4s → Customize eingeschaltet. Filter n4s_admincolor zum Anpassen.
 */

defined( 'ABSPATH' ) || exit;

require_once N4S_APPS_DIR . 'includes/colors.php';

/** Farben des Dashboards aus der Hauptfarbe des Themes. */
function n4s_admincolor_palette() {
	$c = n4s_login_colors();
	$p = n4s_login_hex( isset( $c['primary'] ) ? $c['primary'] : '' );
	if ( ! $p ) {
		$p = '#2271b1';
	}
	$menu = n4s_login_lum( $p ) > 0.12 ? n4s_login_mix( $p, '#000000', 0.62 ) : $p; // helle Hauptfarbe abdunkeln, dunkle direkt nehmen
	$pal  = array(
		'primary'   => $p,
		'on_primary' => n4s_login_on( $p ),
		'menu'      => $menu,
		'menu_text' => n4s_login_on( $menu ),
		'sub'       => n4s_login_mix( $menu, '#000000', 0.22 ),
		'hover'     => n4s_login_mix( $menu, '#ffffff', 0.14 ),
	);
	// Aktiver Punkt: Hauptfarbe; hebt sie sich vom Menü nicht ab, heller Ton.
	$pal['current']    = n4s_login_contrast( $p, $menu ) >= 1.5 ? $p : n4s_login_mix( $menu, '#ffffff', 0.28 );
	$pal['on_current'] = n4s_login_on( $pal['current'] );
	$pal = (array) apply_filters( 'n4s_admincolor', $pal );
	// Text normaler Buttons (heller Grund): Hauptfarbe, bei heller Hauptfarbe bis zur Lesbarkeit abgedunkelt.
	if ( empty( $pal['btn_text'] ) ) {
		$pal['btn_text'] = $pal['primary'];
		for ( $t = 0.1; $t < 1 && n4s_login_contrast( $pal['btn_text'], '#f6f7f7' ) < 4.5; $t += 0.1 ) {
			$pal['btn_text'] = n4s_login_mix( $pal['primary'], '#000000', $t );
		}
	}
	return $pal;
}

/** CSS für Admin-Bereich (und Admin-Leiste im Frontend). */
function n4s_admincolor_css() {
	$k = n4s_admincolor_palette();
	$css  = ':root{--wp-admin-theme-color:' . $k['primary'] . ';--wp-admin-theme-color-darker-10:' . n4s_login_mix( $k['primary'], '#000000', 0.12 ) . ';--wp-admin-theme-color-darker-20:' . n4s_login_mix( $k['primary'], '#000000', 0.25 ) . '}';
	$css .= '#adminmenu,#adminmenuback,#adminmenuwrap{background:' . $k['menu'] . '}';
	$css .= '#adminmenu a,#adminmenu div.wp-menu-image:before,#adminmenu .wp-menu-arrow{color:' . $k['menu_text'] . '}';
	$css .= '#adminmenu li.menu-top:hover,#adminmenu li.opensub>a.menu-top,#adminmenu li>a.menu-top:focus{background:' . $k['hover'] . ';color:' . $k['menu_text'] . '}';
	$css .= '#adminmenu li.menu-top:hover div.wp-menu-image:before,#adminmenu li.opensub>a.menu-top div.wp-menu-image:before{color:' . $k['menu_text'] . '}';
	$css .= '#adminmenu .wp-submenu,#adminmenu .wp-has-current-submenu .wp-submenu,#adminmenu a.wp-has-current-submenu:focus+.wp-submenu,.folded #adminmenu .wp-has-current-submenu .wp-submenu{background:' . $k['sub'] . '}';
	$css .= '#adminmenu .wp-submenu a{color:' . n4s_login_mix( $k['menu_text'], $k['sub'], 0.25 ) . '}';
	$css .= '#adminmenu .wp-submenu a:hover,#adminmenu .wp-submenu a:focus,#adminmenu .wp-submenu li.current a,#adminmenu .wp-submenu li.current a:hover{color:' . $k['menu_text'] . '}';
	$css .= '#adminmenu li.current a.menu-top,#adminmenu li.wp-has-current-submenu a.wp-has-current-submenu,#adminmenu li.wp-has-current-submenu .wp-submenu .wp-submenu-head{background:' . $k['current'] . ';color:' . $k['on_current'] . '}';
	$css .= '#adminmenu li.current a.menu-top div.wp-menu-image:before,#adminmenu li.wp-has-current-submenu div.wp-menu-image:before,#adminmenu li.wp-has-current-submenu a.wp-has-current-submenu{color:' . $k['on_current'] . '}';
	$css .= '#adminmenu li.wp-has-submenu.wp-not-current-submenu.opensub:hover:after,#adminmenu li.wp-has-submenu.wp-not-current-submenu:focus-within:after{border-right-color:' . $k['sub'] . '}';
	$css .= '#adminmenu .awaiting-mod,#adminmenu .update-plugins,#adminmenu li.current a .awaiting-mod{background:' . $k['primary'] . ';color:' . $k['on_primary'] . '}';
	$css .= '#collapse-button,#collapse-button .collapse-button-icon:after{color:' . n4s_login_mix( $k['menu_text'], $k['menu'], 0.35 ) . '}#collapse-button:hover,#collapse-button:focus{color:' . $k['menu_text'] . '}';
	$css .= '#wpadminbar{background:' . $k['menu'] . ';color:' . $k['menu_text'] . '}';
	$css .= '#wpadminbar .ab-item,#wpadminbar a.ab-item,#wpadminbar>#wp-toolbar span.ab-label,#wpadminbar>#wp-toolbar span.noticon,#wpadminbar .ab-icon:before,#wpadminbar .ab-item:before{color:' . $k['menu_text'] . '}';
	$css .= '#wpadminbar .ab-top-menu>li:hover>.ab-item,#wpadminbar .ab-top-menu>li.hover>.ab-item,#wpadminbar .ab-top-menu>li>.ab-item:focus,#wpadminbar.nojq .quicklinks .ab-top-menu>li>.ab-item:focus,#wpadminbar:not(.mobile) .ab-top-menu>li:hover>.ab-item,#wpadminbar:not(.mobile) .ab-top-menu>li>.ab-item:focus{background:' . $k['hover'] . ';color:' . $k['menu_text'] . '}';
	$css .= '#wpadminbar .menupop .ab-sub-wrapper{background:' . $k['sub'] . '}';
	$css .= '#wpadminbar .ab-submenu .ab-item,#wpadminbar .quicklinks .menupop ul li a,#wpadminbar .quicklinks .menupop.hover ul li a{color:' . n4s_login_mix( $k['menu_text'], $k['sub'], 0.2 ) . '}';
	$css .= '#wpadminbar .quicklinks .menupop ul li a:hover,#wpadminbar .quicklinks .menupop ul li a:focus,#wpadminbar .quicklinks .menupop.hover ul li a:hover{color:' . $k['menu_text'] . ';background:' . $k['hover'] . '}';
	$css .= '#wpadminbar #adminbarsearch:before{color:' . $k['menu_text'] . '}#wpadminbar .ab-top-menu>li>.ab-item .ab-icon:before{color:' . $k['menu_text'] . '}';
	if ( is_admin() ) {
		$css .= 'a{color:' . $k['primary'] . '}a:hover,a:active,a:focus{color:' . n4s_login_mix( $k['primary'], '#000000', 0.2 ) . '}';
		// Normale Buttons ohne Primär- und Link-Buttons, sonst überschreibt ihre Textfarbe die der Primär-Buttons (:where hält die Gewichtung niedrig).
		$not  = ':where(:not(.button-primary,.button-link,.button-link-delete))';
		$css .= '.wp-core-ui .button' . $not . ',.wp-core-ui .button-secondary{color:' . $k['btn_text'] . ';border-color:' . $k['btn_text'] . '}';
		$css .= '.wp-core-ui .button' . $not . ':hover,.wp-core-ui .button' . $not . ':focus,.wp-core-ui .button-secondary:hover,.wp-core-ui .button-secondary:focus{border-color:' . n4s_login_mix( $k['btn_text'], '#000000', 0.2 ) . ';color:' . n4s_login_mix( $k['btn_text'], '#000000', 0.2 ) . '}';
		$dark = n4s_login_mix( $k['primary'], '#000000', 0.12 );
		$css .= '.wp-core-ui .button-primary{background:' . $k['primary'] . ';border-color:' . $k['primary'] . ';color:' . $k['on_primary'] . '}';
		$css .= '.wp-core-ui .button-primary:hover,.wp-core-ui .button-primary:focus,.wp-core-ui .button-primary:active{background:' . $dark . ';border-color:' . $dark . ';color:' . n4s_login_on( $dark ) . '}';
		$css .= 'input[type=checkbox]:checked::before,input[type=radio]:checked::before{color:' . $k['primary'] . '}input[type=radio]:checked::before{background:' . $k['primary'] . '}';
		$css .= 'input:focus,select:focus,textarea:focus{border-color:' . $k['primary'] . ';box-shadow:0 0 0 1px ' . $k['primary'] . '}';
		$css .= '.nav-tab-active,.nav-tab-active:hover{border-bottom-color:' . $k['primary'] . '}.wrap .add-new-h2,.wrap .page-title-action{border-color:' . $k['btn_text'] . ';color:' . $k['btn_text'] . '}';
		$css .= '.wrap .page-title-action:hover,.wrap .page-title-action:focus{border-color:' . n4s_login_mix( $k['btn_text'], '#000000', 0.2 ) . ';color:' . n4s_login_mix( $k['btn_text'], '#000000', 0.2 ) . '}';
		$css .= '.wp-menu-image img{filter:none}';
	}
	return $css;
}

/** Ausgabe im Admin-Bereich (nur Farben) und für die Admin-Leiste im Frontend. */
function n4s_admincolor_print() {
	if ( ! is_user_logged_in() ) {
		return;
	}
	echo '<style id="n4s-admincolor">' . n4s_admincolor_css() . '</style>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Farben sind geprüfte Hexwerte.
}
add_action( 'admin_head', 'n4s_admincolor_print', 99 );
add_action( 'wp_head', function () {
	if ( is_admin_bar_showing() ) {
		n4s_admincolor_print();
	}
}, 99 );
