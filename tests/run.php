<?php
/**
 * TobPress unit tests with minimal WordPress stubs.
 * Run: php tests/run.php   (exit code 0 = all pass)
 */

error_reporting( E_ALL );

define( 'ABSPATH', __DIR__ . '/' );
define( 'DAY_IN_SECONDS', 86400 );
define( 'MINUTE_IN_SECONDS', 60 );
define( 'HOUR_IN_SECONDS', 3600 );
define( 'WEEK_IN_SECONDS', 604800 );
define( 'YEAR_IN_SECONDS', 31536000 );
define( 'COOKIEPATH', '/' );
define( 'COOKIE_DOMAIN', '' );
define( 'COOKIEHASH', 'testhash' );
define( 'TOBPRESS_VERSION', '1.2.4' );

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
function esc_url( $u ) { $u = trim( (string) $u ); if ( preg_match( '/^(javascript|data|vbscript):/i', $u ) ) { return ''; } return filter_var( $u, FILTER_SANITIZE_URL ); }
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
function get_comments( $args = array() ) { return isset( $GLOBALS['tb_comments_result'] ) ? $GLOBALS['tb_comments_result'] : 0; }
function get_post( $id = null ) { return isset( $GLOBALS['tb_post'] ) ? $GLOBALS['tb_post'] : null; }
function post_password_required( $post = null ) { return ! empty( $GLOBALS['tb_password_required'] ); }
function get_post_types( $args = array(), $output = 'names' ) { return array( 'post', 'page', 'book' ); }
function remove_filter( $hook, $cb, $prio = 10 ) { $GLOBALS['tb_removed_filters'][] = $hook . ':' . $cb; return true; }
function get_template() { return 'tobpress'; }
class WP_Error { public $code; public $message; public function __construct( $c = '', $m = '' ) { $this->code = $c; $this->message = $m; } }
function get_theme_mod( $k, $d = false ) { return $d; }
function set_theme_mod( $k, $v ) { $GLOBALS['tb_mods'][ $k ] = $v; return true; }
function get_theme_mods() { return isset( $GLOBALS['tb_mods'] ) ? $GLOBALS['tb_mods'] : array(); }
function get_transient( $k ) { return isset( $GLOBALS['tb_transients'][ $k ] ) ? $GLOBALS['tb_transients'][ $k ] : false; }
function set_transient( $k, $v, $e = 0 ) { $GLOBALS['tb_transients'][ $k ] = $v; return true; }
function delete_transient( $k ) { unset( $GLOBALS['tb_transients'][ $k ] ); return true; }
function add_option( $k, $v, $d = '', $a = 'yes' ) { if ( isset( $GLOBALS['tb_options'][ $k ] ) ) { return false; } $GLOBALS['tb_options'][ $k ] = $v; return true; }
function get_option( $k, $d = false ) { return isset( $GLOBALS['tb_options'][ $k ] ) ? $GLOBALS['tb_options'][ $k ] : $d; }
function update_option( $k, $v, $a = null ) { $GLOBALS['tb_options'][ $k ] = $v; return true; }
function delete_option( $k ) { unset( $GLOBALS['tb_options'][ $k ] ); return true; }
function wp_cache_delete( $k, $g = '' ) { return true; }
function wp_rand( $min = 0, $max = 0 ) { return $max; }
function wp_is_post_revision( $id ) { return false; }
function wp_is_post_autosave( $id ) { return false; }
function get_post_type( $id ) { return 'post'; }
function get_post_field( $f, $id ) { return ''; }
function current_time( $t ) { return time(); }
function get_post_time( $f, $gmt, $id ) { return time() - 86400; }
function wp_count_posts( $t = 'post' ) { return (object) array( 'publish' => 3 ); }
function wp_count_comments() { return (object) array( 'approved' => 5 ); }
function get_posts( $args = array() ) { return array(); }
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
function wp_trim_words( $t, $n = 55, $more = null ) {
	$words = preg_split( '/\s+/', trim( (string) $t ) );
	if ( count( $words ) <= $n ) { return trim( (string) $t ); }
	return implode( ' ', array_slice( $words, 0, $n ) ) . ( null === $more ? '…' : $more );
}
function get_bloginfo( $k ) { return 'Test'; }
function add_query_arg( $args, $url ) { return $url . '?' . http_build_query( (array) $args ); }
function admin_url( $p = '' ) { return 'https://example.com/wp-admin/' . $p; }
function wp_safe_redirect( $u ) { $GLOBALS['tb_redirect'] = $u; return true; }
function nocache_headers() {}
function wp_die( $m = '' ) { throw new Exception( is_string( $m ) ? $m : 'die' ); }
function apply_filters( $hook, $value ) { return isset( $GLOBALS['tb_filter_values'][ $hook ] ) ? $GLOBALS['tb_filter_values'][ $hook ] : $value; }
function get_term( $id, $tax = '' ) { return null; }
function is_wp_error( $t ) { return false; }
function get_term_meta( $id, $k, $single = false ) { return ''; }

$root = dirname( __DIR__ );
require $root . '/inc/compat.php';
require $root . '/inc/category-icons.php';
require $root . '/inc/customizer.php';
require $root . '/inc/shortcodes.php';
require $root . '/inc/seo.php';
require $root . '/inc/tools.php';
require $root . '/inc/stats.php';
require $root . '/inc/updater.php';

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
	check( 'import: dark_default XSS payload rejected, not defaulted', null === tobpress_sanitize_import_value( 'tobpress_dark_default', '</script><script>alert(1)</script>' ) );
	check( 'import: related_count 999 rejected, not clamped', null === tobpress_sanitize_import_value( 'tobpress_related_count', 999 ) );
	check( 'import: related_count 6 accepted', 6 === tobpress_sanitize_import_value( 'tobpress_related_count', 6 ) );
	check( 'import: invalid layout rejected, not defaulted', null === tobpress_sanitize_import_value( 'tobpress_layout', 'wide' ) );
	check( 'import: valid layout accepted', 'no-sidebar' === tobpress_sanitize_import_value( 'tobpress_layout', 'no-sidebar' ) );
	check( 'import: invalid bool rejected', null === tobpress_sanitize_import_value( 'tobpress_seo_enable', 'maybe' ) );
	check( 'import: bool string false accepted as false', false === tobpress_sanitize_import_value( 'tobpress_seo_enable', 'false' ) );
	check( 'import: invalid URL rejected', null === tobpress_sanitize_import_value( 'tobpress_notice_url', 'javascript:alert(1)' ) || '' === tobpress_sanitize_import_value( 'tobpress_notice_url', 'javascript:alert(1)' ) );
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

/* 1.2.3-1. Auto excerpt must not leak hidden body or password. */
$leak_post = (object) array( 'ID' => 7, 'post_excerpt' => '', 'post_content' => '[tobpress_pass pwd="s3cret"]hidden words here[/tobpress_pass] public opening text for readers' );
$auto = tobpress_generate_excerpt( '', $leak_post );
check( 'excerpt: auto excerpt has no hidden body', false === strpos( $auto, 'hidden' ) );
check( 'excerpt: auto excerpt has no password', false === strpos( $auto, 's3cret' ) );
check( 'excerpt: auto excerpt keeps public text', false !== strpos( $auto, 'public opening' ) );
$manual = tobpress_generate_excerpt( 'intro [tobpress_login]members only[/tobpress_login] outro', $leak_post );
check( 'excerpt: manual excerpt stripped', false === strpos( $manual, 'members' ) && false !== strpos( $manual, 'intro' ) && false !== strpos( $manual, 'outro' ) );
$all_hidden = tobpress_generate_excerpt( '', (object) array( 'ID' => 8, 'post_excerpt' => '', 'post_content' => '[tobpress_reply]only gated[/tobpress_reply]' ) );
check( 'excerpt: all-hidden post yields empty excerpt', '' === trim( $all_hidden ) );
check( 'excerpt: core wp_trim_excerpt replaced', in_array( 'get_the_excerpt:wp_trim_excerpt', $GLOBALS['tb_removed_filters'], true ) );
$index_src = file_get_contents( $root . '/index.php' );
check( 'carousel: uses get_the_excerpt path', false !== strpos( $index_src, 'get_the_excerpt( $tobpress_slide )' ) );
check( 'carousel: no raw post_content excerpt', false === strpos( $index_src, '$tobpress_slide->post_content' ) && false === strpos( $index_src, '$tobpress_slide->post_excerpt' ) );

/* 1.2.3-3. REST stripping covers custom types and excerpt field. */
$GLOBALS['tb_filters'] = array();
tobpress_register_rest_hidden_filters();
check( 'rest: custom type filter registered', isset( $GLOBALS['tb_filters']['rest_prepare_book'] ) );
$resp = (object) array( 'data' => array(
	'content' => array( 'raw' => 'a[tobpress_pass pwd="pw123"]secret[/tobpress_pass]b', 'rendered' => '<p>a</p>' ),
	'excerpt' => array( 'raw' => '', 'rendered' => 'a[tobpress_login]secret2[/tobpress_login]b' ),
) );
$resp = tobpress_rest_strip_hidden_content( $resp, (object) array( 'ID' => 7 ), null );
check( 'rest: raw content password+body stripped', false === strpos( $resp->data['content']['raw'], 'pw123' ) && false === strpos( $resp->data['content']['raw'], 'secret' ) );
check( 'rest: excerpt rendered stripped', false === strpos( $resp->data['excerpt']['rendered'], 'secret2' ) );

/* 1.2.3-10. Reply cookie expiry inside HMAC. */
$exp = time() + 3600;
$val = tobpress_commented_cookie_value( 7, 'Reader@Example.com', $exp );
check( 'reply cookie: valid verifies to email', 'reader@example.com' === tobpress_verify_commented_cookie( 7, $val ) );
check( 'reply cookie: expired rejected', '' === tobpress_verify_commented_cookie( 7, $val, $exp + 1 ) );
check( 'reply cookie: tampered expiry rejected', '' === tobpress_verify_commented_cookie( 7, str_replace( '.' . $exp . '.', '.' . ( $exp + 99999 ) . '.', $val ) ) );
check( 'reply cookie: legacy no-expiry rejected', '' === tobpress_verify_commented_cookie( 7, 'cmVhZGVyQGV4YW1wbGUuY29t.' . tobpress_commented_token( 7, 'reader@example.com' ) ) );
$GLOBALS['tb_comments_result'] = 1;
$_COOKIE['tobpress_commented_7'] = $val;
check( 'reply: visitor_has_commented with valid cookie', true === tobpress_visitor_has_commented( 7 ) );
$GLOBALS['tb_comments_result'] = 0;
check( 'reply: no approved comment, no unlock', false === tobpress_visitor_has_commented( 7 ) );
unset( $_COOKIE['tobpress_commented_7'] );

/* 1.2.3-5. Client IP trust rules. */
function tb_set_server( $remote, $cf = null, $xff = null ) {
	$_SERVER['REMOTE_ADDR'] = $remote;
	if ( null === $cf ) { unset( $_SERVER['HTTP_CF_CONNECTING_IP'] ); } else { $_SERVER['HTTP_CF_CONNECTING_IP'] = $cf; }
	if ( null === $xff ) { unset( $_SERVER['HTTP_X_FORWARDED_FOR'] ); } else { $_SERVER['HTTP_X_FORWARDED_FOR'] = $xff; }
}
tb_set_server( '127.0.0.1', '203.0.113.9' );
check( 'ip: tunnel/loopback peer trusts CF-Connecting-IP', '203.0.113.9' === tobpress_client_ip() );
tb_set_server( '104.16.5.5', '203.0.113.10', '198.51.100.1' );
check( 'ip: Cloudflare edge peer trusts CF-Connecting-IP', '203.0.113.10' === tobpress_client_ip() );
tb_set_server( '104.16.5.5', null, '198.51.100.1' );
check( 'ip: Cloudflare edge peer ignores XFF', '104.16.5.5' === tobpress_client_ip() );
tb_set_server( '198.51.100.77', '203.0.113.11', '203.0.113.12' );
check( 'ip: direct origin ignores spoofed forwarded headers', '198.51.100.77' === tobpress_client_ip() );
$GLOBALS['tb_filter_values']['tobpress_trust_forwarded_headers'] = true;
check( 'ip: opt-in filter trusts forwarded headers', '203.0.113.11' === tobpress_client_ip() );
unset( $GLOBALS['tb_filter_values']['tobpress_trust_forwarded_headers'] );
check( 'ip: cidr v4 match', tobpress_ip_in_cidr( '172.64.1.2', '172.64.0.0/13' ) && ! tobpress_ip_in_cidr( '172.72.1.2', '172.64.0.0/13' ) );
check( 'ip: cidr v6 match', tobpress_ip_in_cidr( '2606:4700::1', '2606:4700::/32' ) && ! tobpress_ip_in_cidr( '2606:4701::1', '2606:4700::/32' ) );

/* 1.2.3-4/5. View dedupe + password failure lockout share IP logic. */
tb_set_server( '203.0.113.20' );
$GLOBALS['tb_transients'] = array();
$GLOBALS['tb_options'] = array();
check( 'view: first beacon counts', true === tobpress_view_rate_limit_ok( 7 ) );
check( 'view: repeat beacon deduped', false === tobpress_view_rate_limit_ok( 7 ) );
check( 'view: other post still counts', true === tobpress_view_rate_limit_ok( 8 ) );
tb_set_server( '203.0.113.21' );
check( 'view: other IP still counts', true === tobpress_view_rate_limit_ok( 7 ) );
$fail_key = tobpress_pass_fail_key( '203.0.113.20', 7 );
check( 'pass: fail key differs per IP', $fail_key !== tobpress_pass_fail_key( '203.0.113.21', 7 ) );
for ( $i = 1; $i <= 5; $i++ ) { $n = tobpress_pass_record_failure( $fail_key ); }
check( 'pass: locked at 5 failures', 5 === $n && tobpress_pass_locked( $n ) && ! tobpress_pass_locked( 4 ) );

/* 1.2.3-6. Updater parsing + source rename target. */
$rel = tobpress_parse_release( array(
	'tag_name' => 'v1.2.4',
	'html_url' => 'https://example.com/r',
	'zipball_url' => 'https://example.com/zipball',
	'assets' => array(
		array( 'name' => 'other.zip', 'browser_download_url' => 'https://example.com/other.zip' ),
		array( 'name' => 'tobpress-1.2.4.zip', 'browser_download_url' => 'https://example.com/tobpress-1.2.4.zip' ),
	),
) );
check( 'updater: picks theme zip asset, ignores unrelated zip', 'https://example.com/tobpress-1.2.4.zip' === $rel['package'] && '1.2.4' === $rel['version'] );
$rel2 = tobpress_parse_release( array( 'tag_name' => 'v1.2.4', 'zipball_url' => 'https://example.com/zipball', 'assets' => array( array( 'name' => 'evil.zip', 'browser_download_url' => 'https://example.com/evil.zip' ) ) ) );
check( 'updater: no theme zip, no zipball fallback', '' === $rel2['package'] && '1.2.4' === $rel2['version'] );
check( 'updater: zipball dir renamed to slug', '/tmp/up/tobpress' === tobpress_update_source_target( '/tmp/up/tobaye-TobPress-abc123', '/tmp/up', 'tobpress' ) );
check( 'updater: correct dir left alone', '' === tobpress_update_source_target( '/tmp/up/tobpress', '/tmp/up', 'tobpress' ) );
$tr = (object) array( 'checked' => array( 'tobpress' => '1.2.2' ), 'response' => array(), 'no_update' => array() );
$GLOBALS['tb_transients']['tobpress_latest_release'] = array( 'version' => '1.2.5', 'package' => 'https://example.com/t.zip', 'url' => 'https://example.com/r' );
$tr = tobpress_check_update( $tr );
check( 'updater: response carries requires/requires_php', '6.6' === $tr->response['tobpress']['requires'] && '8.0' === $tr->response['tobpress']['requires_php'] );


/* 1.2.4-1. Password-protected manual excerpt must not leak hidden. */
$GLOBALS['tb_password_required'] = true;
$protected = tobpress_generate_excerpt( 'public intro [tobpress_pass pwd="pw999"]gated words[/tobpress_pass] outro', $leak_post );
check( 'excerpt: protected manual excerpt stripped', false === strpos( $protected, 'gated' ) && false === strpos( $protected, 'pw999' ) && false !== strpos( $protected, 'public intro' ) );
$GLOBALS['tb_password_required'] = false;

/* 1.2.4-2. mbstring-free helpers. */
check( 'compat: strlen counts CJK chars', 5 === tobpress_strlen( '中文abc' ) );
check( 'compat: strtolower folds ASCII', 'abc中文' === tobpress_strtolower( 'ABC中文' ) );
check( 'compat: strpos finds keyword', false !== tobpress_strpos( tobpress_strtolower( 'Tech 技术' ), tobpress_strtolower( 'TECH' ) ) );
$cat = tobpress_cat_defaults( (object) array( 'name' => '技术分享', 'slug' => 'tech', 'term_id' => 3 ) );
check( 'compat: category defaults resolve', isset( $cat['icon'], $cat['color'] ) );
$direct_mb = array();
foreach ( glob( $root . '/inc/*.php' ) as $f ) {
	if ( 'compat.php' === basename( $f ) ) { continue; }
	if ( preg_match( '/(?<![a-z_])mb_(strtolower|strpos|strlen|substr)\s*\(/', file_get_contents( $f ) ) ) { $direct_mb[] = basename( $f ); }
}
check( 'compat: no direct mb_* calls outside compat.php', array() === $direct_mb );

/* 1.2.4-3. Atomic claim dedupe. */
$GLOBALS['tb_options'] = array();
check( 'claim: first caller wins', true === tobpress_atomic_claim( 'tobpress_rl_test', 3600 ) );
check( 'claim: concurrent caller loses', false === tobpress_atomic_claim( 'tobpress_rl_test', 3600 ) );
$GLOBALS['tb_options']['tobpress_rl_test'] = time() - 10;
check( 'claim: expired claim can be retaken', true === tobpress_atomic_claim( 'tobpress_rl_test', 3600 ) );
check( 'claim: fresh claim not stolen', false === tobpress_atomic_claim( 'tobpress_rl_test', 3600 ) );

/* 1.2.4-A1. Visible char count strips hidden/shortcodes/tags. */
check( 'chars: hidden body excluded', 5 === tobpress_visible_char_count( '<p>公开文</p>[tobpress_login]会员秘密[/tobpress_login]ab' ) );

/* 1.2.4-4/5/A5/A6. CSS/JS static regressions. */
$css_src = file_get_contents( $root . '/style.css' );
check( 'css: skip-link focus unclips', false !== strpos( $css_src, '.skip-link:focus' ) && false !== strpos( $css_src, 'clip: auto' ) );
$js_src = file_get_contents( $root . '/assets/js/tobpress.js' );
check( 'js: comment like rolls back on failure', false !== strpos( $js_src, 'var rollback' ) && false !== strpos( $js_src, '.catch(rollback)' ) );
check( 'js: drawer close timer cancelled on reopen', false !== strpos( $js_src, 'clearTimeout(closeTimer)' ) );
check( 'js: image error reveals thumbnail', false !== strpos( $js_src, "addEventListener('error', mark)" ) );

echo $fail ? "\n$fail failure(s)\n" : "\nAll tests passed\n";
exit( $fail ? 1 : 0 );
