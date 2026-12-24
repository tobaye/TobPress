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
 * Latest GitHub release info, or null when unavailable.
 *
 * @return array{version:string,package:string,url:string}|null
 */
function tobpress_latest_release() {
	$cached = get_transient( 'tobpress_latest_release' );
	if ( false !== $cached ) {
		return is_array( $cached ) ? $cached : null;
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
		$data = json_decode( (string) wp_remote_retrieve_body( $resp ), true );
		if ( is_array( $data ) && ! empty( $data['tag_name'] ) ) {
			$package = '';
			if ( ! empty( $data['assets'] ) && is_array( $data['assets'] ) ) {
				foreach ( $data['assets'] as $asset ) {
					if ( ! empty( $asset['browser_download_url'] ) && '.zip' === substr( (string) $asset['browser_download_url'], -4 ) ) {
						$package = (string) $asset['browser_download_url'];
						break;
					}
				}
			}
			if ( '' === $package && ! empty( $data['zipball_url'] ) ) {
				$package = (string) $data['zipball_url'];
			}
			$info = array(
				'version' => ltrim( (string) $data['tag_name'], 'vV' ),
				'package' => $package,
				'url'     => isset( $data['html_url'] ) ? (string) $data['html_url'] : 'https://github.com/tobaye/TobPress/releases',
			);
		}
	}
	// Cache failures too (as an empty array) so a GitHub outage does
	// not slow down every update check; retry after 12 hours.
	set_transient( 'tobpress_latest_release', is_array( $info ) ? $info : array(), 12 * HOUR_IN_SECONDS );
	return $info;
}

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
			'theme'       => $slug,
			'new_version' => $latest['version'],
			'url'         => $latest['url'],
			'package'     => $latest['package'],
		);
	} else {
		$transient->no_update[ $slug ] = array(
			'theme'       => $slug,
			'new_version' => TOBPRESS_VERSION,
			'url'         => 'https://github.com/tobaye/TobPress',
			'package'     => '',
		);
	}
	return $transient;
}
add_filter( 'pre_set_site_transient_update_themes', 'tobpress_check_update' );
