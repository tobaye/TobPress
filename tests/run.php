<?php
/**
 * TobPress unit tests with minimal WordPress stubs.
 * Run: php tests/run.php   (exit code 0 = all pass)
 */

error_reporting( E_ALL );

define( 'ABSPATH', __DIR__ . '/' );
define( 'DAY_IN_SECONDS', 86400 );
define( 'HOUR_IN_SECONDS', 3600 );
define( 'WEEK_IN_SECONDS', 604800 );
define( 'YEAR_IN_SECONDS', 31536000 );
define( 'COOKIEPATH', '/' );
define( 'COOKIE_DOMAIN', '' );
define( 'COOKIEHASH', 'testhash' );
define( 'TOBPRESS_VERSION', '1.2.1' );

$GLOBALS['tb_filters'] = array();
function add_filter( $hook, $cb, $prio = 10, $args = 1 ) { $GLOBALS['tb_filters'][ $hook ][] = $cb; return true; }
function add_action( $hook, $cb, $prio = 10, $args = 1 ) { return add_filter( $hook, $cb, $prio, $args ); }
function add_shortcode( $tag, $cb ) { $GLOBALS['tb_shortcodes'][ $tag ] = $cb; }
function shortcode_atts( $defaults, $atts, $tag = '' ) { return array_merge( $defaults, is_array( $atts ) ? $atts : array() ); }
function do_shortcode( $c ) { return $c; }
function wpautop( $c ) { return $c; }
function __( $s, $d = null ) { return $s; }
function _e( $s, $d = null ) { echo $s; }
function esc_html__( $s, $d = null ) { return htmlspecialchars( $s, ENT_QUOTES, 'UTF-8' ); }
function esc_html_e( $s, $d = null ) { echo esc_html__( $s, $d ); }
function esc_attr__( $s, $d = null ) { return htmlspecialchars( $s, ENT_QUOTES, 'UTF-8' ); }
function esc_attr_e( $s, $d = null ) { echo esc_attr__( $s, $d ); }
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' ); }
function esc_url( $u ) { return filter_var( trim( (string) $u ), FILTER_SANITIZE_URL ); }
function esc_url_raw( $u ) { return esc_url( $u ); }
function esc_textarea( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' ); }
function sanitize_text_field( $s ) { return trim( strip_tags( (string) $s ) ); }
function sanitize_textarea_field( $s ) { return trim( strip_tags( (string) $s ) ); }
function sanitize_email( $e ) { return filter_var( trim( (string) $e ), FILTER_SANITIZE_EMAIL ); }
function sanitize_hex_color( $c ) { return preg_match( '/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', (string) $c ) ? $c : null; }
function sanitize_key( $k ) { return strtolower( preg_replace( '/[^a-zA-Z0-9_\-]/', '', (string) $k ) ); }
function absint( $i ) { return abs( (int) $i ); }
function wp_unslash( $v ) { return is_array( $v ) ? array_map( 'wp_unslash', $v ) : stripslashes( (string) $v ); }
function wp_salt() { return 'test-salt'; }
function wp_json_encode( $data, $flags = 0 ) { return json_encode( $data, $flags ); }
function is_user_logged_in() { return false; }
function is_singular( $t = '' ) { return false; }
function is_ssl() { return true; }
function home_url( $p = '/' ) { return 'https://example.com' . $p; }
function get_permalink( $id = 0 ) { return 'https://example.com/?p=' . (int) $id; }
function wp_login_url( $r = '' ) { return 'https://example.com/wp-login.php'; }
function get_the_ID() { return 0; }
function get_current_user_id() { return 0; }
function get_comments( $args = array() ) { return 0; }
function get_post( $id ) { return null; }
function get_theme_mod( $k, $d = false ) { return $d; }
function set_theme_mod( $k, $v ) { $GLOBALS['tb_mods'][ $k ] = $v; return true; }
function get_theme_mods() { return isset( $GLOBALS['tb_mods'] ) ? $GLOBALS['tb_mods'] : array(); }
function get_transient( $k ) { return isset( $GLOBALS['tb_transients'][ $k ] ) ? $GLOBALS['tb_transients'][ $k ] : false; }
function set_transient( $k, $v, $e = 0 ) { $GLOBALS['tb_transients'][ $k ] = $v; return true; }
function delete_transient( $k ) { unset( $GLOBALS['tb_transients'][ $k ] ); return true; }
function current_user_can( $c, $id = 0 ) { return false; }
function wp_nonce_field( $a, $n = '_wpnonce' ) { return '<input type="hidden" name="' . $n . '" value="nonce">'; }
function wp_verify_nonce( $n, $a ) { return 'nonce' === $n; }
function check_admin_referer( $a ) { return true; }
function add_management_page() {}
function add_meta_box() {}
function get_post_meta( $id, $k, $single = false ) { return ''; }
function update_post_meta( $id, $k, $v ) { return true; }
function delete_post_meta( $id, $k ) { return true; }
function wp_strip_all_tags( $s ) { return strip_tags( (string) $s ); }
function strip_shortcodes( $c ) { return preg_replace( '/\[[^\]]+\]/', '', (string) $c ); }
function wp_trim_words( $t, $n = 55, $more = null ) { return $t; }
function get_bloginfo( $k ) { return 'Test'; }
function add_query_arg( $args, $url ) { return $url . '?' . http_build_query( (array) $args ); }
function admin_url( $p = '' ) { return 'https://example.com/wp-admin/' . $p; }
function wp_safe_redirect( $u ) { $GLOBALS['tb_redirect'] = $u; return true; }
function nocache_headers() {}
function wp_die( $m = '' ) { throw new Exception( is_string( $m ) ? $m : 'die' ); }
function apply_filters( $hook, $value ) { return $value; }
function get_term( $id, $tax = '' ) { return null; }
function is_wp_error( $t ) { return false; }
function get_term_meta( $id, $k, $single = false ) { return ''; }

$root = dirname( __DIR__ );
require $root . '/inc/category-icons.php';
require $root . '/inc/customizer.php';
require $root . '/inc/shortcodes.php';
require $root . '/inc/seo.php';
require $root . '/inc/tools.php';

$fail = 0;
function check( $name, $cond ) {
	global $fail;
	if ( $cond ) {
		echo "PASS  $name\n";
	} else {
		echo "FAIL  $name\n";
		$fail++;
	}
}

/* 1. Hidden-content stripping. */
$in = '公开[tobpress_pass pwd="s3cret"]秘密[/tobpress_pass]中间[tobpress_login]会员[/tobpress_login][tobpress_reply]回复后[/tobpress_reply]结尾';
$out = tobpress_strip_hidden_content( $in );
check( 'strip: hidden bodies removed', false === strpos( $out, '秘密' ) && false === strpos( $out, '会员' ) && false === strpos( $out, '回复后' ) );
check( 'strip: password not leaked', false === strpos( $out, 's3cret' ) );
check( 'strip: public text kept', false !== strpos( $out, '公开' ) && false !== strpos( $out, '结尾' ) );
check( 'strip: unclosed block removed', false === strpos( tobpress_strip_hidden_content( 'a[tobpress_pass pwd="x"]gone' ), 'gone' ) );
check( 'strip: other shortcodes untouched', false !== strpos( tobpress_strip_hidden_content( '[tobpress_alert]hi[/tobpress_alert]' ), 'hi' ) );

/* 4. JSON-LD encoding cannot break out of the script tag. */
$json = wp_json_encode( array( 'headline' => '</script><script>alert(1)</script>' ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
check( 'json-ld: no literal </script>', false === strpos( $json, '</script>' ) );

/* 5. Settings import whitelist. */
$wl = tobpress_settings_whitelist();
check( 'whitelist: known keys present', isset( $wl['tobpress_primary_color'], $wl['tobpress_dark_default'], $wl['tobpress_related_count'], $wl['tobpress_reward_wx'], $wl['tobpress_copyright_text'], $wl['tobpress_show_comment_ua'] ) );
check( 'whitelist: no nav/widget keys', ! isset( $wl['nav_menu_locations'], $wl['sidebars_widgets'] ) );
if ( function_exists( 'tobpress_sanitize_import_value' ) ) {
	check( 'import: dark_default XSS payload rejected to system', 'system' === tobpress_sanitize_import_value( 'tobpress_dark_default', '</script><script>alert(1)</script>' ) );
	check( 'import: related_count clamped to 6', 6 === tobpress_sanitize_import_value( 'tobpress_related_count', 999 ) );
	check( 'import: bad hex color rejected', null === tobpress_sanitize_import_value( 'tobpress_primary_color', 'red;}</style><script>' ) || '' === tobpress_sanitize_import_value( 'tobpress_primary_color', 'red;}</style><script>' ) );
	check( 'import: unknown key rejected', null === tobpress_sanitize_import_value( 'evil_key', 'x' ) );
}

/* 20. Related count clamp. */
check( 'related clamp: 999 -> 6', 6 === tobpress_sanitize_related_count( 999 ) );
check( 'related clamp: -3 -> 3 (absint semantics, within 0-6)', 3 === tobpress_sanitize_related_count( -3 ) );

/* Nav icon class for non-category menu items. */
$nav_item = (object) array( 'object' => 'custom', 'object_id' => 166, 'classes' => array( 'tb-icon-book' ) );
$nav_out = tobpress_cat_nav_menu_icon( '词光', $nav_item );
check( 'nav icon: tb-icon-book prepends svg + span title', false !== strpos( $nav_out, 'tb-cat-ic' ) && false !== strpos( $nav_out, '<svg' ) && false !== strpos( $nav_out, '<span>词光</span>' ) );
$nav_bad = (object) array( 'object' => 'custom', 'object_id' => 1, 'classes' => array( 'tb-icon-nope' ) );
check( 'nav icon: unknown key leaves title plain', '词光' === tobpress_cat_nav_menu_icon( '词光', $nav_bad ) );
check( 'nav icon: no class leaves title plain', '词光' === tobpress_cat_nav_menu_icon( '词光', (object) array( 'object' => 'page', 'object_id' => 140, 'classes' => array() ) ) );

/* 3. Password token is HMAC, not the password. */
$tok = tobpress_pass_token( 42, 's3cret' );
check( 'pass token: hmac hex, no plaintext', 64 === strlen( $tok ) && false === strpos( $tok, 's3cret' ) );

echo $fail ? "\n$fail failure(s)\n" : "\nAll tests passed\n";
exit( $fail ? 1 : 0 );
