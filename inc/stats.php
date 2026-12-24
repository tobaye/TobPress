<?php
/**
 * Lightweight engagement stats: post view counter and a like button.
 *
 * Views are stored in the `tobpress_views` post meta and counted through
 * an Ajax beacon fired from singular post pages (admins and known bots
 * skipped), so full-page caches never block or inflate the counter.
 * Likes are stored in `tobpress_likes`, incremented through Ajax and
 * guarded by a long-lived cookie plus a per-IP transient rate limit.
 * All counters use atomic SQL increments to survive concurrent hits.
 *
 * @package TobPress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Format a counter the way Chinese blogs usually show it:
 * 184 stays 184, 1630 becomes 1.6K+, 45000 becomes 45K+.
 */
function tobpress_format_count( $n ) {
	$n = (int) $n;
	if ( $n < 1000 ) {
		return (string) $n;
	}
	$k = $n / 1000;
	$s = ( $k >= 100 ) ? (string) round( $k ) : number_format( $k, 1 );
	if ( substr( $s, -2 ) === '.0' ) {
		$s = substr( $s, 0, -2 );
	}
	return $s . 'K+';
}

function tobpress_get_views( $post_id = 0 ) {
	$post_id = $post_id ? $post_id : get_the_ID();
	return (int) get_post_meta( $post_id, 'tobpress_views', true );
}

function tobpress_get_likes( $post_id = 0 ) {
	$post_id = $post_id ? $post_id : get_the_ID();
	return (int) get_post_meta( $post_id, 'tobpress_likes', true );
}

/**
 * Whether the current request looks like a bot / script client.
 */
function tobpress_is_bot_ua() {
	$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? strtolower( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) ) : '';
	foreach ( array( 'bot', 'spider', 'crawler', 'curl', 'wget', 'python-requests', 'httpclient', 'headless' ) as $needle ) {
		if ( '' !== $ua && false !== strpos( $ua, $needle ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Atomically increment a numeric post meta counter and return the new
 * value. A single UPDATE ... SET meta_value = meta_value + 1 avoids the
 * read-modify-write race of update_post_meta(); when the meta row does
 * not exist yet it is created, and losing that creation race falls back
 * to the atomic UPDATE once more.
 */
function tobpress_increment_post_meta( $post_id, $key ) {
	global $wpdb;
	$post_id = (int) $post_id;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- atomic counter increment.
	$updated = $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->postmeta} SET meta_value = meta_value + 1 WHERE post_id = %d AND meta_key = %s ORDER BY meta_id ASC LIMIT 1", $post_id, $key ) );
	if ( ! $updated && ! add_post_meta( $post_id, $key, 1, true ) ) {
		// Another request created the row first; increment it atomically.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- atomic counter increment.
		$wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->postmeta} SET meta_value = meta_value + 1 WHERE post_id = %d AND meta_key = %s ORDER BY meta_id ASC LIMIT 1", $post_id, $key ) );
	}
	wp_cache_delete( $post_id, 'post_meta' );
	return (int) get_post_meta( $post_id, $key, true );
}

/**
 * Comment-meta twin of tobpress_increment_post_meta().
 */
function tobpress_increment_comment_meta( $comment_id, $key ) {
	global $wpdb;
	$comment_id = (int) $comment_id;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- atomic counter increment.
	$updated = $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->commentmeta} SET meta_value = meta_value + 1 WHERE comment_id = %d AND meta_key = %s ORDER BY meta_id ASC LIMIT 1", $comment_id, $key ) );
	if ( ! $updated && ! add_comment_meta( $comment_id, $key, 1, true ) ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- atomic counter increment.
		$wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->commentmeta} SET meta_value = meta_value + 1 WHERE comment_id = %d AND meta_key = %s ORDER BY meta_id ASC LIMIT 1", $comment_id, $key ) );
	}
	wp_cache_delete( $comment_id, 'comment_meta' );
	return (int) get_comment_meta( $comment_id, $key, true );
}

/**
 * Cloudflare edge ranges (https://www.cloudflare.com/ips/, fetched
 * 2026-12-24). When REMOTE_ADDR is one of these, the request really
 * came through Cloudflare's orange-cloud proxy, so CF-Connecting-IP
 * is set by Cloudflare itself and can be trusted. Refresh this list
 * if Cloudflare publishes new ranges.
 */
function tobpress_cloudflare_ranges() {
	return array(
		'173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22',
		'141.101.64.0/18', '108.162.192.0/18', '190.93.240.0/20', '188.114.96.0/20',
		'197.234.240.0/22', '198.41.128.0/17', '162.158.0.0/15', '104.16.0.0/13',
		'104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
		'2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32',
		'2405:8100::/32', '2a06:98c0::/29', '2c0f:f248::/32',
	);
}

/**
 * Whether $ip falls inside the CIDR range $cidr (IPv4 or IPv6).
 */
function tobpress_ip_in_cidr( $ip, $cidr ) {
	$parts = explode( '/', (string) $cidr, 2 );
	if ( 2 !== count( $parts ) ) {
		return false;
	}
	$ip_bin  = inet_pton( (string) $ip );
	$net_bin = inet_pton( $parts[0] );
	if ( false === $ip_bin || false === $net_bin || strlen( $ip_bin ) !== strlen( $net_bin ) ) {
		return false;
	}
	$bits  = (int) $parts[1];
	$bytes = intdiv( $bits, 8 );
	$rem   = $bits % 8;
	if ( $bytes > 0 && substr( $ip_bin, 0, $bytes ) !== substr( $net_bin, 0, $bytes ) ) {
		return false;
	}
	if ( 0 === $rem ) {
		return true;
	}
	$mask = ( 0xFF << ( 8 - $rem ) ) & 0xFF;
	return ( ord( $ip_bin[ $bytes ] ) & $mask ) === ( ord( $net_bin[ $bytes ] ) & $mask );
}

/**
 * Best-effort client IP for rate limiting (likes, views, password
 * unlocks all share this). Forwarded headers are spoofable on a
 * directly exposed origin, so they are only trusted when the direct
 * peer proves a proxy is in front:
 *
 * - peer is loopback/private/reserved (local reverse proxy or a
 *   Cloudflare Tunnel connector on the same host): trust
 *   CF-Connecting-IP, then the first X-Forwarded-For entry;
 * - peer is a Cloudflare edge address (orange-cloud proxy): trust
 *   CF-Connecting-IP only (Cloudflare sets it; XFF is not needed);
 * - the site opts in via the tobpress_trust_forwarded_headers
 *   filter (other known proxies): trust CF-Connecting-IP / XFF;
 * - otherwise REMOTE_ADDR wins and forwarded headers are ignored.
 *
 * Without this, a proxied site would see one shared IP for every
 * visitor: like limits would count once per hour site-wide and five
 * bad password tries would lock out everyone.
 */
function tobpress_client_ip() {
	$remote = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	if ( '' === $remote || ! filter_var( $remote, FILTER_VALIDATE_IP ) ) {
		return $remote;
	}
	$forwarded = static function ( $headers ) {
		foreach ( $headers as $header ) {
			if ( empty( $_SERVER[ $header ] ) ) {
				continue;
			}
			$candidate = trim( explode( ',', sanitize_text_field( wp_unslash( $_SERVER[ $header ] ) ) )[0] );
			if ( filter_var( $candidate, FILTER_VALIDATE_IP ) ) {
				return $candidate;
			}
		}
		return '';
	};
	$is_public = (bool) filter_var( $remote, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE );
	if ( ! $is_public ) {
		$ip = $forwarded( array( 'HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR' ) );
		return '' !== $ip ? $ip : $remote;
	}
	foreach ( tobpress_cloudflare_ranges() as $range ) {
		if ( tobpress_ip_in_cidr( $remote, $range ) ) {
			$ip = $forwarded( array( 'HTTP_CF_CONNECTING_IP' ) );
			return '' !== $ip ? $ip : $remote;
		}
	}
	if ( apply_filters( 'tobpress_trust_forwarded_headers', false, $remote ) ) {
		$ip = $forwarded( array( 'HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR' ) );
		return '' !== $ip ? $ip : $remote;
	}
	return $remote;
}

/**
 * Atomically claim $key for $window seconds: true for exactly one
 * caller, false for everyone else until the claim expires.
 *
 * A get_transient()/set_transient() pair is a read-then-write race:
 * two concurrent requests can both see "not counted yet" and both
 * count. add_option() instead relies on the UNIQUE index on
 * wp_options.option_name, so the insert itself is the lock — only
 * one concurrent caller wins. The stored value is the expiry
 * timestamp; an expired claim is removed with a conditional DELETE
 * (matching the exact old expiry) so a slow caller can never delete
 * a fresh claim another request just won, then add_option() races
 * again and still only one wins. No external cache or extra table
 * needed; claims are non-autoloaded options.
 *
 * @param string $key    Claim key (option name, <=191 chars).
 * @param int    $window Claim lifetime in seconds.
 * @return bool
 */
function tobpress_atomic_claim( $key, $window ) {
	$now    = time();
	$expiry = $now + max( 1, (int) $window );
	if ( add_option( $key, $expiry, '', false ) ) {
		return true;
	}
	$existing = (int) get_option( $key, 0 );
	if ( $existing > $now ) {
		return false;
	}
	// Expired (or unreadable) claim: remove only that exact value.
	global $wpdb;
	if ( isset( $wpdb->options ) ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- conditional delete is the atomicity mechanism.
		$deleted = $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name = %s AND option_value = %s", $key, (string) $existing ) );
		wp_cache_delete( $key, 'options' );
		if ( ! $deleted ) {
			// Someone else already replaced it with a fresh claim.
			return false;
		}
	} else {
		delete_option( $key );
	}
	return (bool) add_option( $key, $expiry, '', false );
}

/**
 * Opportunistically drop expired rate-limit claims so the options
 * table does not accumulate one row per IP/object forever. Runs on
 * roughly 1% of claims, bounded per run.
 */
function tobpress_cleanup_expired_claims() {
	global $wpdb;
	if ( ! isset( $wpdb->options ) || ! function_exists( 'wp_rand' ) || 1 !== wp_rand( 1, 100 ) ) {
		return;
	}
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- bounded cleanup of expired claim rows.
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s AND CAST(option_value AS UNSIGNED) < %d LIMIT 500", 'tobpress_rl\_%', time() ) );
}

/**
 * Generic per-IP short-window dedupe: true (and recorded) the first
 * time this IP hits $bucket|$object inside $window seconds, false
 * on repeats. Used for view beacons and like counters. The claim is
 * atomic (see tobpress_atomic_claim), so concurrent duplicates
 * cannot both count.
 */
function tobpress_rate_limit_ok( $bucket, $object, $window ) {
	$ip = tobpress_client_ip();
	if ( '' === $ip ) {
		return true;
	}
	$key = 'tobpress_rl_' . md5( $bucket . '|' . $ip . '|' . $object );
	$ok  = tobpress_atomic_claim( $key, $window );
	if ( $ok ) {
		tobpress_cleanup_expired_claims();
	}
	return $ok;
}

/**
 * Per-IP rate limit for like counters: at most one counted like per IP
 * per object per hour, even if the guard cookie is cleared. Returns
 * true when this request may count (and records it), false when the
 * same IP already counted within the window.
 */
function tobpress_like_rate_limit_ok( $object ) {
	return tobpress_rate_limit_ok( 'like', $object, HOUR_IN_SECONDS );
}

/**
 * View dedupe: one counted view per IP per post per 30 minutes.
 * The beacon nonce sits in the page, so without this a script could
 * loop POSTs and inflate the counter (and the hot-posts ranking).
 */
function tobpress_view_rate_limit_ok( $post_id ) {
	return tobpress_rate_limit_ok( 'view', 'post_' . (int) $post_id, 30 * MINUTE_IN_SECONDS );
}

/**
 * Ajax: count one view. The front-end script beacons here from singular
 * post pages carrying a [data-tb-view] marker; counting server-side on
 * wp_head would fight full-page caches (stale or never counted).
 */
// phpcs:disable WordPress.Security.NonceVerification.Recommended -- check_ajax_referer() is the first statement.
function tobpress_ajax_view() {
	check_ajax_referer( 'tobpress_like' );
	$post_id = isset( $_POST['post_id'] ) ? (int) $_POST['post_id'] : 0;
	if ( ! $post_id || 'post' !== get_post_type( $post_id ) || 'publish' !== get_post_status( $post_id ) ) {
		wp_send_json_error( array( 'message' => 'bad post' ), 400 );
	}
	if ( ( is_user_logged_in() && current_user_can( 'manage_options' ) ) || tobpress_is_bot_ua() || ! tobpress_view_rate_limit_ok( $post_id ) ) {
		wp_send_json_success( array( 'count' => tobpress_get_views( $post_id ), 'counted' => false ) );
	}
	$count = tobpress_increment_post_meta( $post_id, 'tobpress_views' );
	wp_send_json_success( array( 'count' => $count, 'counted' => true ) );
}
// phpcs:enable WordPress.Security.NonceVerification.Recommended
add_action( 'wp_ajax_tobpress_view', 'tobpress_ajax_view' );
add_action( 'wp_ajax_nopriv_tobpress_view', 'tobpress_ajax_view' );

/**
 * Drop the post-derived transients (archives list, random-post pool,
 * footer first year, site stats) whenever a post changes, so their
 * hour/day-long caches never show stale data after publishing.
 */
function tobpress_flush_post_caches( $post_id, $post = null ) {
	// On deleted_post the row is already gone; the post object says the type.
	$type = $post ? $post->post_type : get_post_type( $post_id );
	if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) || 'post' !== $type ) {
		return;
	}
	delete_transient( 'tobpress_archives_data' );
	delete_transient( 'tobpress_random_pool' );
	delete_transient( 'tobpress_first_year' );
	delete_transient( 'tobpress_site_stats' );
}
add_action( 'save_post', 'tobpress_flush_post_caches' );
add_action( 'trashed_post', 'tobpress_flush_post_caches' );
add_action( 'untrashed_post', 'tobpress_flush_post_caches' );
add_action( 'deleted_post', 'tobpress_flush_post_caches', 10, 2 );

/**
 * Drop readers-wall transients when comment visibility changes, so a
 * deleted/spammed/held commenter's avatar and link do not linger for
 * the cache hour. Keys are per display count (4-24).
 */
function tobpress_flush_readers_cache() {
	for ( $n = 4; $n <= 24; $n++ ) {
		delete_transient( 'tobpress_readers_' . $n );
	}
}
add_action( 'comment_post', 'tobpress_flush_readers_cache' );
add_action( 'transition_comment_status', 'tobpress_flush_readers_cache' );
add_action( 'deleted_comment', 'tobpress_flush_readers_cache' );
add_action( 'trashed_comment', 'tobpress_flush_readers_cache' );
add_action( 'spammed_comment', 'tobpress_flush_readers_cache' );

/**
 * Hand the Ajax endpoint + nonce to the front-end script.
 */
function tobpress_localize_stats() {
	if ( wp_script_is( 'tobpress-main', 'enqueued' ) ) {
		wp_localize_script(
			'tobpress-main',
			'tobpressData',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'tobpress_like' ),
			)
		);
	}
}
add_action( 'wp_enqueue_scripts', 'tobpress_localize_stats', 20 );

/**
 * Render the like button for a post.
 */
function tobpress_like_button( $post_id = 0 ) {
	$post_id = $post_id ? $post_id : get_the_ID();
	$liked   = isset( $_COOKIE[ 'tobpress_liked_' . $post_id ] );
	?>
	<button type="button" class="tb-like-btn<?php echo $liked ? ' is-liked' : ''; ?>" data-like="<?php echo esc_attr( $post_id ); ?>" aria-pressed="<?php echo $liked ? 'true' : 'false'; ?>">
		<svg viewBox="0 0 24 24" fill="<?php echo $liked ? 'currentColor' : 'none'; ?>" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
		<span class="tb-like-label"><?php esc_html_e( '点赞', 'tobpress' ); ?></span>
		<span class="tb-like-count"><?php echo esc_html( tobpress_format_count( tobpress_get_likes( $post_id ) ) ); ?></span>
	</button>
	<?php
}

/**
 * Ajax: register one like.
 */
// phpcs:disable WordPress.Security.NonceVerification.Recommended -- check_ajax_referer() is the first statement.
function tobpress_ajax_like() {
	check_ajax_referer( 'tobpress_like' );
	$post_id = isset( $_POST['post_id'] ) ? (int) $_POST['post_id'] : 0;
	if ( ! $post_id || 'post' !== get_post_type( $post_id ) || 'publish' !== get_post_status( $post_id ) ) {
		wp_send_json_error( array( 'message' => 'bad post' ), 400 );
	}
	$cookie = 'tobpress_liked_' . $post_id;
	if ( isset( $_COOKIE[ $cookie ] ) || ! tobpress_like_rate_limit_ok( 'post_' . $post_id ) ) {
		// Already liked (cookie), or this IP counted within the hour and
		// the cookie was cleared: report the current total, count nothing.
		if ( ! headers_sent() ) {
			setcookie( $cookie, '1', time() + YEAR_IN_SECONDS, COOKIEPATH, COOKIE_DOMAIN, is_ssl(), true );
		}
		wp_send_json_success(
			array(
				'count'     => tobpress_get_likes( $post_id ),
				'formatted' => tobpress_format_count( tobpress_get_likes( $post_id ) ),
				'liked'     => true,
			)
		);
	}
	$count = tobpress_increment_post_meta( $post_id, 'tobpress_likes' );
	if ( ! headers_sent() ) {
		setcookie( $cookie, '1', time() + YEAR_IN_SECONDS, COOKIEPATH, COOKIE_DOMAIN, is_ssl(), true );
	}
	wp_send_json_success(
		array(
			'count'     => $count,
			'formatted' => tobpress_format_count( $count ),
			'liked'     => true,
		)
	);
}
// phpcs:enable WordPress.Security.NonceVerification.Recommended
add_action( 'wp_ajax_tobpress_like', 'tobpress_ajax_like' );
add_action( 'wp_ajax_nopriv_tobpress_like', 'tobpress_ajax_like' );

/* ------------------------------------------------------------------
 * Site statistics (cached) — used by the stats widget.
 * ---------------------------------------------------------------- */

/**
 * Visible character count of one post's content: hidden blocks,
 * shortcodes and HTML tags removed, so the total matches what
 * readers actually see. Pure, testable.
 *
 * @param string $content Raw post_content.
 * @return int
 */
function tobpress_visible_char_count( $content ) {
	$visible = function_exists( 'tobpress_strip_hidden_content' ) ? tobpress_strip_hidden_content( (string) $content ) : (string) $content;
	return tobpress_strlen( wp_strip_all_tags( strip_shortcodes( $visible ) ) );
}

/**
 * Maintain the per-post character count incrementally: computed
 * once when a post is saved and stored in post meta, so rebuilding
 * site stats never rescans every post body.
 */
function tobpress_store_char_count( $post_id, $post = null ) {
	if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
		return;
	}
	$type = $post ? $post->post_type : get_post_type( $post_id );
	if ( 'post' !== $type ) {
		return;
	}
	$content = $post ? (string) $post->post_content : (string) get_post_field( 'post_content', $post_id );
	update_post_meta( $post_id, '_tobpress_char_count', tobpress_visible_char_count( $content ) );
}
add_action( 'save_post', 'tobpress_store_char_count', 20, 2 );

/**
 * Total visible characters across published posts: one SQL SUM over
 * the maintained meta, plus a batched backfill for posts saved
 * before the meta existed (each backfilled once, then maintained
 * by tobpress_store_char_count on save).
 *
 * @return int
 */
function tobpress_total_char_count() {
	global $wpdb;
	if ( ! isset( $wpdb->posts ) ) {
		return 0;
	}
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- aggregate over maintained meta.
	$total = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(CAST(m.meta_value AS UNSIGNED)),0) FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = %s WHERE p.post_type = 'post' AND p.post_status = 'publish'", '_tobpress_char_count' ) );
	// Backfill posts without the meta yet, in batches so a large
	// site never loads every body at once.
	do {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- batched one-time backfill.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT p.ID, p.post_content FROM {$wpdb->posts} p LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = %s WHERE p.post_type = 'post' AND p.post_status = 'publish' AND m.meta_id IS NULL ORDER BY p.ID ASC LIMIT %d", '_tobpress_char_count', 100 ) );
		$row_count = is_array( $rows ) ? count( $rows ) : 0;
		foreach ( (array) $rows as $row ) {
			$count  = tobpress_visible_char_count( $row->post_content );
			$total += $count;
			update_post_meta( (int) $row->ID, '_tobpress_char_count', $count );
		}
	} while ( 100 === $row_count );
	return $total;
}

/**
 * Single-flight cache rebuild helper: returns the cached transient,
 * or rebuilds it under an atomic claim lock so a cache flush does
 * not make every concurrent visitor redo the expensive build.
 * Callers that lose the lock get the last built value (kept in a
 * non-expiring option) instead of stampeding; only a site that has
 * never built the value waits briefly for the winner.
 *
 * @param string   $transient Transient key.
 * @param int      $ttl       Transient lifetime in seconds.
 * @param callable $builder   Builds the fresh value.
 * @return mixed
 */
function tobpress_single_flight_cache( $transient, $ttl, $builder ) {
	$cached = get_transient( $transient );
	if ( false !== $cached ) {
		return $cached;
	}
	$lock_key = 'tobpress_lock_' . $transient;
	if ( ! tobpress_atomic_claim( $lock_key, 60 ) ) {
		$last = get_option( $transient . '_last', false );
		if ( false !== $last ) {
			return $last;
		}
		// First build ever: wait briefly for the winner to publish.
		for ( $i = 0; $i < 20; $i++ ) {
			usleep( 100000 );
			$cached = get_transient( $transient );
			if ( false !== $cached ) {
				return $cached;
			}
		}
		return call_user_func( $builder );
	}
	try {
		$value = call_user_func( $builder );
		set_transient( $transient, $value, $ttl );
		update_option( $transient . '_last', $value, false );
		return $value;
	} finally {
		delete_option( $lock_key );
	}
}

function tobpress_build_site_stats() {
	$posts = (int) wp_count_posts( 'post' )->publish;
	$first = get_posts(
		array(
			'posts_per_page' => 1,
			'orderby'        => 'date',
			'order'          => 'ASC',
			'post_status'    => 'publish',
			'fields'         => 'ids',
			'no_found_rows'  => true,
		)
	);
	$days = 0;
	if ( $first ) {
		$days = max( 0, (int) floor( ( time() - (int) get_post_time( 'U', true, $first[0] ) ) / DAY_IN_SECONDS ) );
	}
	return array(
		'posts'    => $posts,
		'words'    => tobpress_total_char_count(),
		'comments' => (int) wp_count_comments()->approved,
		'days'     => $days,
	);
}

function tobpress_site_stats() {
	$stats = tobpress_single_flight_cache( 'tobpress_site_stats', HOUR_IN_SECONDS, 'tobpress_build_site_stats' );
	return is_array( $stats ) ? $stats : array( 'posts' => 0, 'words' => 0, 'comments' => 0, 'days' => 0 );
}

/**
 * Archives page data (year => month => title/url/date rows), built
 * in batches of 200 posts so a cache miss never loads every post
 * object at once, and single-flighted so concurrent visitors after
 * a flush share one rebuild. Covers all published posts (no silent
 * cap), so headline total and per-year counts agree with the list.
 *
 * @return array
 */
function tobpress_build_archives_data() {
	$groups = array();
	$paged  = 1;
	do {
		$posts = get_posts(
			array(
				'post_type'              => 'post',
				'post_status'            => 'publish',
				'posts_per_page'         => 200,
				'paged'                  => $paged,
				'orderby'                => 'date',
				'order'                  => 'DESC',
				'ignore_sticky_posts'    => true,
				'no_found_rows'          => true,
				'update_post_term_cache' => false,
				'update_post_meta_cache' => false,
			)
		);
		foreach ( $posts as $post ) {
			$year  = get_the_date( 'Y', $post );
			$month = get_the_date( 'm', $post );
			$groups[ $year ][ $month ][] = array(
				'title'   => get_the_title( $post ),
				'url'     => get_permalink( $post ),
				'date_c'  => get_the_date( 'c', $post ),
				'date_md' => get_the_date( 'm-d', $post ),
			);
		}
		$post_count = count( $posts );
		$paged++;
	} while ( 200 === $post_count );
	return $groups;
}

function tobpress_archives_data() {
	$groups = tobpress_single_flight_cache( 'tobpress_archives_data', HOUR_IN_SECONDS, 'tobpress_build_archives_data' );
	return is_array( $groups ) ? $groups : array();
}

/* ------------------------------------------------------------------
 * Comment likes (comment meta counter + cookie guard, Ajax).
 * ---------------------------------------------------------------- */

function tobpress_comment_likes( $comment_id ) {
	return (int) get_comment_meta( (int) $comment_id, 'tobpress_clikes', true );
}

function tobpress_comment_like_button( $comment_id ) {
	$comment_id = (int) $comment_id;
	$liked      = ! empty( $_COOKIE[ 'tobpress_cliked_' . $comment_id ] );
	echo '<button type="button" class="tb-clike-btn' . ( $liked ? ' is-liked' : '' ) . '" data-comment-id="' . esc_attr( $comment_id ) . '" aria-pressed="' . ( $liked ? 'true' : 'false' ) . '">';
	echo '<svg viewBox="0 0 24 24" width="13" height="13" fill="' . ( $liked ? 'currentColor' : 'none' ) . '" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1L12 21.2l7.8-7.8 1-1a5.5 5.5 0 0 0 0-7.8z"/></svg>';
	echo '<span class="tb-clike-count">' . esc_html( tobpress_comment_likes( $comment_id ) ) . '</span>';
	echo '</button>';
}

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- check_ajax_referer() is the first statement.
function tobpress_ajax_comment_like() {
	check_ajax_referer( 'tobpress_like', 'nonce' );
	$comment_id = isset( $_POST['comment_id'] ) ? (int) $_POST['comment_id'] : 0;
	$comment    = $comment_id ? get_comment( $comment_id ) : null;
	if ( ! $comment || '1' !== (string) $comment->comment_approved ) {
		wp_send_json_error( array( 'message' => '评论不存在' ), 400 );
	}
	if ( ! empty( $_COOKIE[ 'tobpress_cliked_' . $comment_id ] ) || ! tobpress_like_rate_limit_ok( 'comment_' . $comment_id ) ) {
		if ( ! headers_sent() ) {
			setcookie( 'tobpress_cliked_' . $comment_id, '1', time() + YEAR_IN_SECONDS, COOKIEPATH, COOKIE_DOMAIN, is_ssl(), true );
		}
		wp_send_json_success( array( 'count' => tobpress_comment_likes( $comment_id ), 'liked' => true ) );
	}
	$count = tobpress_increment_comment_meta( $comment_id, 'tobpress_clikes' );
	if ( ! headers_sent() ) {
		setcookie( 'tobpress_cliked_' . $comment_id, '1', time() + YEAR_IN_SECONDS, COOKIEPATH, COOKIE_DOMAIN, is_ssl(), true );
	}
	wp_send_json_success( array( 'count' => $count, 'liked' => true ) );
}
// phpcs:enable WordPress.Security.NonceVerification.Recommended
add_action( 'wp_ajax_tobpress_comment_like', 'tobpress_ajax_comment_like' );
add_action( 'wp_ajax_nopriv_tobpress_comment_like', 'tobpress_ajax_comment_like' );
