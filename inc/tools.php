<?php
/**
 * Admin tool: export / import TobPress theme mods as JSON
 * (whitelisted keys only, each sanitized on the way in and out).
 * Lives under Tools → TobPress Settings Migration. Guarded by the
 * manage_options capability and nonces on both directions.
 *
 * @package TobPress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function tobpress_tools_menu() {
	add_management_page(
		__( 'TobPress Settings Migration', 'tobpress' ),
		__( 'TobPress Settings', 'tobpress' ),
		'manage_options',
		'tobpress-tools',
		'tobpress_tools_page'
	);
}
add_action( 'admin_menu', 'tobpress_tools_menu' );

/**
 * The only theme mods export/import may touch, mapped to the same
 * sanitize callbacks the Customizer uses (inc/customizer.php).
 * Anything else in an imported file — nav_menu_locations, widget
 * data, invented keys — is ignored, so importing someone else's
 * JSON can never write unsanitized values into theme mods.
 *
 * @return array<string,string> Mod key => sanitize callback name.
 */
function tobpress_settings_whitelist() {
	return array(
		'tobpress_primary_color'   => 'sanitize_hex_color',
		'tobpress_layout'          => 'tobpress_sanitize_layout',
		'tobpress_dark_default'    => 'tobpress_sanitize_dark',
		'tobpress_card_style'      => 'tobpress_sanitize_card_style',
		'tobpress_show_carousel'   => 'tobpress_sanitize_bool',
		'tobpress_show_welcome'    => 'tobpress_sanitize_bool',
		'tobpress_mobile_tabbar'   => 'tobpress_sanitize_bool',
		'tobpress_seo_enable'      => 'tobpress_sanitize_bool',
		'tobpress_hero_title'      => 'tobpress_sanitize_bool',
		'tobpress_show_comment_ua' => 'tobpress_sanitize_bool',
		'tobpress_welcome_text'    => 'sanitize_text_field',
		'tobpress_notice_text'     => 'sanitize_text_field',
		'tobpress_icp_text'        => 'sanitize_text_field',
		'tobpress_notice_url'      => 'esc_url_raw',
		'tobpress_icp_url'         => 'esc_url_raw',
		'tobpress_theme_url'       => 'esc_url_raw',
		'tobpress_reward_wx'       => 'esc_url_raw',
		'tobpress_reward_ali'      => 'esc_url_raw',
		'tobpress_copyright_text'  => 'sanitize_textarea_field',
		'tobpress_related_count'   => 'tobpress_sanitize_related_count',
	);
}

/**
 * Related-posts count: absolute integer clamped to the 0–6 range
 * the Customizer control offers.
 *
 * @param mixed $value Raw value.
 * @return int
 */
if ( ! function_exists( 'tobpress_sanitize_related_count' ) ) {
	function tobpress_sanitize_related_count( $value ) {
		return min( 6, absint( $value ) );
	}
}

/**
 * Sanitize one imported/exported setting value.
 *
 * @param string $key   Theme mod key.
 * @param mixed  $value Raw value from the JSON payload.
 * @return mixed Sanitized value, or null when the key is not
 *               whitelisted or the value is invalid (e.g. a bad
 *               hex colour) and must be skipped.
 */
function tobpress_sanitize_import_value( $key, $value ) {
	$whitelist = tobpress_settings_whitelist();
	if ( ! isset( $whitelist[ $key ] ) || is_array( $value ) || is_object( $value ) || null === $value ) {
		return null;
	}
	$callback = $whitelist[ $key ];

	// Import is strict: an invalid value is rejected (null, skipped
	// and reported by the importer), never silently replaced with a
	// default the file did not ask for. The Customizer sanitize
	// callbacks fall back to defaults, which is right for its own
	// controls but wrong for a file import.
	if ( 'tobpress_sanitize_bool' === $callback ) {
		if ( is_bool( $value ) ) {
			return $value;
		}
		if ( is_int( $value ) && ( 0 === $value || 1 === $value ) ) {
			return (bool) $value;
		}
		if ( is_string( $value ) ) {
			$lower = strtolower( trim( $value ) );
			if ( in_array( $lower, array( '1', 'true', 'yes', 'on' ), true ) ) {
				return true;
			}
			if ( in_array( $lower, array( '0', 'false', 'no', 'off', '' ), true ) ) {
				return false;
			}
		}
		return null;
	}

	if ( 'tobpress_sanitize_related_count' === $callback ) {
		if ( is_int( $value ) || ( is_string( $value ) && preg_match( '/^-?\d+$/', trim( $value ) ) ) ) {
			$count = (int) $value;
			return ( $count >= 0 && $count <= 6 ) ? $count : null;
		}
		return null;
	}

	$enums = array(
		'tobpress_sanitize_layout'     => array( 'sidebar-right', 'no-sidebar' ),
		'tobpress_sanitize_dark'       => array( 'system', 'light', 'dark' ),
		'tobpress_sanitize_card_style' => array( 'list', 'card' ),
	);
	if ( isset( $enums[ $callback ] ) ) {
		return in_array( $value, $enums[ $callback ], true ) ? $value : null;
	}

	// Remaining callbacks all take a string.
	if ( ! is_string( $value ) && ! is_numeric( $value ) ) {
		return null;
	}
	$value = (string) $value;
	if ( function_exists( $callback ) ) {
		$sanitized = call_user_func( $callback, $value );
	} else {
		// Core sanitizers are always present in WordPress; this is
		// only a defensive fallback.
		$sanitized = trim( wp_strip_all_tags( $value ) );
	}

	if ( 'sanitize_hex_color' === $callback && ( null === $sanitized || '' === $sanitized ) ) {
		return null;
	}
	if ( 'esc_url_raw' === $callback && '' !== trim( $value ) && '' === $sanitized ) {
		// A non-empty value that sanitizes to nothing was not a URL.
		return null;
	}
	return $sanitized;
}

/**
 * Export: GET with a nonce streams a JSON download of the
 * whitelisted TobPress theme mods.
 */
function tobpress_tools_export() {
	if ( ! isset( $_GET['tobpress_export'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- verified below.
		return;
	}
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	check_admin_referer( 'tobpress_export' );

	$mods = get_theme_mods();
	if ( ! is_array( $mods ) ) {
		$mods = array();
	}
	// Export only whitelisted keys (never nav_menu_locations and
	// friends), sanitized the same way import would sanitize them.
	$export_mods = array();
	foreach ( tobpress_settings_whitelist() as $key => $callback ) {
		if ( array_key_exists( $key, $mods ) ) {
			$sanitized = tobpress_sanitize_import_value( $key, $mods[ $key ] );
			if ( null !== $sanitized ) {
				$export_mods[ $key ] = $sanitized;
			}
		}
	}
	$mods = $export_mods;
	$payload = array(
		'theme'    => 'tobpress',
		'version'  => TOBPRESS_VERSION,
		'exported' => gmdate( 'c' ),
		'mods'     => $mods,
	);

	nocache_headers();
	header( 'Content-Type: application/json; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="tobpress-settings-' . gmdate( 'Ymd-His' ) . '.json"' );
	echo wp_json_encode( $payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
	exit;
}
add_action( 'admin_init', 'tobpress_tools_export' );

/**
 * Import: POST of a JSON payload restores the mods it contains.
 */
function tobpress_tools_import() {
	if ( ! isset( $_POST['tobpress_import'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- verified below.
		return;
	}
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	check_admin_referer( 'tobpress_import' );

	$count   = 0;
	$skipped = 0;
	$raw   = isset( $_POST['tobpress_import_json'] ) ? wp_unslash( $_POST['tobpress_import_json'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- JSON payload, decoded and type-checked below.
	$data  = json_decode( (string) $raw, true );
	if ( is_array( $data ) && isset( $data['mods'] ) && is_array( $data['mods'] ) ) {
		foreach ( $data['mods'] as $key => $value ) {
			if ( ! is_string( $key ) || '' === $key ) {
				continue;
			}
			// Whitelist + per-key sanitize; unknown keys and invalid
			// values come back null and are skipped, never written.
			$sanitized = tobpress_sanitize_import_value( $key, $value );
			if ( null === $sanitized ) {
				// Unknown key or invalid value: skipped, never
				// written as a default, and reported below.
				$skipped++;
				continue;
			}
			set_theme_mod( $key, $sanitized );
			$count++;
		}
	}

	wp_safe_redirect(
		add_query_arg(
			array(
				'page'            => 'tobpress-tools',
				'tobpress_notice' => $count > 0 ? 'imported' : 'failed',
				'count'           => $count,
				'skipped'         => $skipped,
			),
			admin_url( 'tools.php' )
		)
	);
	exit;
}
add_action( 'admin_init', 'tobpress_tools_import' );

function tobpress_tools_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to access this page.', 'tobpress' ) );
	}
	$export_url = wp_nonce_url(
		add_query_arg(
			array(
				'page'            => 'tobpress-tools',
				'tobpress_export' => '1',
			),
			admin_url( 'tools.php' )
		),
		'tobpress_export'
	);
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'TobPress Settings Migration', 'tobpress' ); ?></h1>

		<?php if ( isset( $_GET['tobpress_notice'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification -- display-only notice. ?>
			<?php if ( 'imported' === sanitize_key( wp_unslash( $_GET['tobpress_notice'] ) ) ) : ?>
				<div class="notice notice-success is-dismissible"><p>
					<?php
					printf(
						/* translators: %s: number of settings restored. */
						esc_html__( 'Import complete: %s setting(s) restored.', 'tobpress' ),
						esc_html( isset( $_GET['count'] ) ? absint( $_GET['count'] ) : 0 ) // phpcs:ignore WordPress.Security.NonceVerification -- display only.
					);
					?>
				</p></div>
			<?php else : ?>
				<div class="notice notice-error is-dismissible"><p><?php esc_html_e( 'Import failed: the pasted content is not a valid TobPress settings JSON.', 'tobpress' ); ?></p></div>
			<?php endif; ?>
		<?php endif; ?>

		<h2><?php esc_html_e( 'Export', 'tobpress' ); ?></h2>
		<p><?php esc_html_e( 'Download every TobPress Customizer setting (theme mods) as a JSON file. Nav menus, widgets and site content are not included — those belong to WordPress itself, not the theme.', 'tobpress' ); ?></p>
		<p><a class="button button-primary" href="<?php echo esc_url( $export_url ); ?>"><?php esc_html_e( 'Download settings JSON', 'tobpress' ); ?></a></p>

		<hr>

		<h2><?php esc_html_e( 'Import', 'tobpress' ); ?></h2>
		<p><?php esc_html_e( 'Paste a previously exported TobPress settings JSON below. Existing settings with the same keys will be overwritten; settings not present in the file are left untouched.', 'tobpress' ); ?></p>
		<form method="post" action="">
			<?php wp_nonce_field( 'tobpress_import' ); ?>
			<p>
				<label class="screen-reader-text" for="tobpress-import-json"><?php esc_html_e( 'Settings JSON', 'tobpress' ); ?></label>
				<textarea id="tobpress-import-json" name="tobpress_import_json" rows="12" class="large-text code" placeholder='{"theme":"tobpress","mods":{…}}'></textarea>
			</p>
			<p>
				<button type="submit" name="tobpress_import" value="1" class="button"><?php esc_html_e( 'Import settings', 'tobpress' ); ?></button>
			</p>
		</form>
	</div>
	<?php
}
