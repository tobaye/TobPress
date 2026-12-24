<?php
/**
 * Self-hosted update check via GitHub Releases.
 *
 * TobPress is distributed from GitHub (see the Update URI theme
 * header), so WordPress.org never offers updates for it. This file
 * plugs into the standard update transient: when WordPress checks
 * for theme updates, we ask the GitHub API for the latest release
 * of tobaye/TobPress and, if it is newer than the installed
 * version, offer its zip asset as the update package. Results are
 * cached for 12 hours; any network or API failure simply means
 * "no update offered", never an error screen.
 *
 * @package TobPress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Parse a GitHub release payload into update info (pure, testable).
 *
 * The package is the release zip asset whose name matches the theme
 * (tobpress.zip or tobpress-<version>.zip); unrelated zip assets are
 * ignored rather than installed blindly. There is deliberately NO
 * fallback to the GitHub source zipball: that archive is the whole
 * repository (tests/, CI config and all — .gitattributes
 * export-ignore is not something to bet an install on), so a
 * release without the theme zip asset offers no one-click package
 * and tobpress_update_admin_notice() points the admin at the
 * release page instead.
 *
 * @param mixed $data Decoded GitHub API payload.
 * @return array{version:string,package:string,url:string}|null
 */
function tobpress_parse_release( $data ) {
	if ( ! is_array( $data ) || empty( $data['tag_name'] ) ) {
		return null;
	}
	$package = '';
	if ( ! empty( $data['assets'] ) && is_array( $data['assets'] ) ) {
		$fallback_asset = '';
		foreach ( $data['assets'] as $asset ) {
			$name = isset( $asset['name'] ) ? (string) $asset['name'] : '';
			$url  = isset( $asset['browser_download_url'] ) ? (string) $asset['browser_download_url'] : '';
			if ( '' === $url || ! preg_match( '/^tobpress(-[0-9][0-9A-Za-z.\-]*)?\.zip$/', $name ) ) {
				continue;
			}
			if ( 'tobpress.zip' === $name ) {
				$package = $url;
				break;
			}
			if ( '' === $fallback_asset ) {
				$fallback_asset = $url;
			}
		}
		if ( '' === $package ) {
			$package = $fallback_asset;
		}
	}
	// No theme zip asset: package stays '' (no zipball fallback).
	return array(
		'version' => ltrim( (string) $data['tag_name'], 'vV' ),
		'package' => $package,
		'url'     => isset( $data['html_url'] ) ? (string) $data['html_url'] : 'https://github.com/tobaye/TobPress/releases',
	);
}

/**
 * Latest GitHub release info, or null when unavailable.
 *
 * @return array{version:string,package:string,url:string}|null
 */
function tobpress_latest_release() {
	$cached = get_transient( 'tobpress_latest_release' );
	if ( false !== $cached ) {
		return is_array( $cached ) && ! empty( $cached ) ? $cached : null;
	}
	$info = null;
	$resp = wp_remote_get(
		'https://api.github.com/repos/tobaye/TobPress/releases/latest',
		array(
			'timeout' => 5,
			'headers' => array( 'Accept' => 'application/vnd.github+json' ),
		)
	);
	if ( ! is_wp_error( $resp ) && 200 === (int) wp_remote_retrieve_response_code( $resp ) ) {
		$info = tobpress_parse_release( json_decode( (string) wp_remote_retrieve_body( $resp ), true ) );
	}
	if ( is_array( $info ) ) {
		set_transient( 'tobpress_latest_release', $info, 12 * HOUR_IN_SECONDS );
	} else {
		// Cache failures only briefly (1 hour, was 12) so a transient
		// GitHub outage does not hide a new release for half a day,
		// while still not slowing every update check.
		set_transient( 'tobpress_latest_release', array(), HOUR_IN_SECONDS );
	}
	return $info;
}

/**
 * Where an unpacked update source should end up (pure, testable):
 * the theme slug directory inside the upgrade working dir, or ''
 * when the source already has the right name.
 */
function tobpress_update_source_target( $source, $remote_source, $slug ) {
	$source = rtrim( (string) $source, '/' );
	if ( '' === $source || basename( $source ) === $slug ) {
		return '';
	}
	return rtrim( (string) $remote_source, '/' ) . '/' . $slug;
}

/**
 * Rename the unpacked update folder to the theme slug and strip
 * dev-only files. Release zips already contain tobpress/ without
 * them, but a manually uploaded source archive unpacks to
 * tobaye-TobPress-<sha>/ with tests/ and .github/ inside, which
 * WordPress would otherwise install as a separate theme, dev files
 * and all.
 *
 * @param string $source        Unpacked source directory.
 * @param string $remote_source Upgrade working directory.
 * @param object $_upgrader     Upgrader instance (unused).
 * @param array  $hook_extra    Upgrade context.
 * @return string|WP_Error
 */
// phpcs:disable Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- filter signature, upgrader arg unused.
function tobpress_update_source_selection( $source, $remote_source, $_upgrader = null, $hook_extra = array() ) {
	// phpcs:enable Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
	if ( empty( $hook_extra['theme'] ) || get_template() !== $hook_extra['theme'] ) {
		return $source;
	}
	global $wp_filesystem;
	if ( $wp_filesystem ) {
		foreach ( array( 'tests', '.github', 'phpcs.xml.dist', '.gitattributes', '.gitignore' ) as $dev_path ) {
			$dev_full = rtrim( (string) $source, '/' ) . '/' . $dev_path;
			if ( $wp_filesystem->exists( $dev_full ) ) {
				$wp_filesystem->delete( $dev_full, true );
			}
		}
	}
	$target = tobpress_update_source_target( $source, $remote_source, get_template() );
	if ( '' === $target ) {
		return $source;
	}
	if ( ! $wp_filesystem ) {
		return $source;
	}
	if ( $wp_filesystem->exists( $target ) ) {
		$wp_filesystem->delete( $target, true );
	}
	if ( ! $wp_filesystem->move( rtrim( (string) $source, '/' ), $target ) ) {
		return new WP_Error( 'tobpress_update_rename', __( 'TobPress 更新包目录改名失败。', 'tobpress' ) );
	}
	return $target . '/';
}
add_filter( 'upgrader_source_selection', 'tobpress_update_source_selection', 10, 4 );


/**
 * When a newer release exists but carries no theme zip asset, say
 * so in wp-admin with a link to the release page, instead of
 * silently offering nothing (or worse, the source zipball).
 */
function tobpress_update_admin_notice() {
	if ( ! current_user_can( 'update_themes' ) ) {
		return;
	}
	$latest = tobpress_latest_release();
	if ( ! $latest || '' !== $latest['package'] || ! version_compare( $latest['version'], TOBPRESS_VERSION, '>' ) ) {
		return;
	}
	printf(
		'<div class="notice notice-warning"><p>%s <a href="%s" target="_blank" rel="noopener">%s</a></p></div>',
		esc_html(
			sprintf(
				/* translators: %s: new TobPress version. */
				__( 'TobPress %s is available, but the release has no theme zip package, so one-click update is unavailable.', 'tobpress' ),
				$latest['version']
			)
		),
		esc_url( $latest['url'] ),
		esc_html__( 'Open the release page', 'tobpress' )
	);
}
add_action( 'admin_notices', 'tobpress_update_admin_notice' );

/**
 * Offer the GitHub release as an update when it is newer.
 *
 * @param object $transient Update transient.
 * @return object
 */
function tobpress_check_update( $transient ) {
	if ( empty( $transient->checked ) || ! is_array( $transient->checked ) ) {
		return $transient;
	}
	$slug = get_template();
	if ( ! isset( $transient->checked[ $slug ] ) ) {
		return $transient;
	}
	$latest = tobpress_latest_release();
	if ( $latest && '' !== $latest['package'] && version_compare( $latest['version'], TOBPRESS_VERSION, '>' ) ) {
		$transient->response[ $slug ] = array(
			'theme'        => $slug,
			'new_version'  => $latest['version'],
			'url'          => $latest['url'],
			'package'      => $latest['package'],
			'requires'     => '6.6',
			'requires_php' => '8.0',
		);
	} else {
		$transient->no_update[ $slug ] = array(
			'theme'        => $slug,
			'new_version'  => TOBPRESS_VERSION,
			'url'          => 'https://github.com/tobaye/TobPress',
			'package'      => '',
			'requires'     => '6.6',
			'requires_php' => '8.0',
		);
	}
	return $transient;
}
add_filter( 'pre_set_site_transient_update_themes', 'tobpress_check_update' );
