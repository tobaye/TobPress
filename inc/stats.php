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
 * Best-effort client IP for rate limiting. Forwarded headers are only
 * trusted when the direct peer is a loopback/private proxy (e.g. a
 * Cloudflare Tunnel connector on the same host); on a directly exposed
 * origin they would be trivially spoofable, so REMOTE_ADDR wins there.
 */
function tobpress_client_ip() {
	$remote = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	if ( '' !== $remote && ! filter_var( $remote, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
		foreach ( array( 'HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR' ) as $header ) {
			if ( empty( $_SERVER[ $header ] ) ) {
				continue;
			}
			$candidate = trim( explode( ',', sanitize_text_field( wp_unslash( $_SERVER[ $header ] ) ) )[0] );
			if ( filter_var( $candidate, FILTER_VALIDATE_IP ) ) {
				return $candidate;
			}
		}
	}
	return $remote;
}

/**
 * Per-IP rate limit for like counters: at most one counted like per IP
 * per object per hour, even if the guard cookie is cleared. Returns
 * true when this request may count (and records it), false when the
 * same IP already counted within the window.
 */
function tobpress_like_rate_limit_ok( $object ) {
	$ip = tobpress_client_ip();
	if ( '' === $ip ) {
		return true;
	}
	$key = 'tobpress_like_rl_' . md5( $ip . '|' . $object );
	if ( false !== get_transient( $key ) ) {
		return false;
	}
	set_transient( $key, 1, HOUR_IN_SECONDS );
	return true;
}

/**
 * Ajax: count one view. The front-end script beacons here from singular
 * post pages carrying a [data-tb-view] marker; counting server-side on
 * wp_head would fight full-page caches (stale or never counted).
 */
function tobpress_ajax_view() {
	check_ajax_referer( 'tobpress_like' );
	$post_id = isset( $_POST['post_id'] ) ? (int) $_POST['post_id'] : 0;
	if ( ! $post_id || 'post' !== get_post_type( $post_id ) || 'publish' !== get_post_status( $post_id ) ) {
		wp_send_json_error( array( 'message' => 'bad post' ), 400 );
	}
	if ( ( is_user_logged_in() && current_user_can( 'manage_options' ) ) || tobpress_is_bot_ua() ) {
		wp_send_json_success( array( 'count' => tobpress_get_views( $post_id ), 'counted' => false ) );
	}
	$count = tobpress_increment_post_meta( $post_id, 'tobpress_views' );
	wp_send_json_success( array( 'count' => $count, 'counted' => true ) );
}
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
add_action( 'wp_ajax_tobpress_like', 'tobpress_ajax_like' );
add_action( 'wp_ajax_nopriv_tobpress_like', 'tobpress_ajax_like' );

/* ------------------------------------------------------------------
 * Site statistics (cached) — used by the stats widget.
 * ---------------------------------------------------------------- */

function tobpress_site_stats() {
	$stats = get_transient( 'tobpress_site_stats' );
	if ( false !== $stats && is_array( $stats ) ) {
		return $stats;
	}
	global $wpdb;
	$posts = (int) wp_count_posts( 'post' )->publish;
	// Total word count over stripped content: SQL cannot remove HTML tags
	// and shortcodes, so walk post_content in batches (direct column
	// reads, no post objects) and count what readers actually see. The
	// result rides the one-hour transient above, so this stays cheap.
	$chars  = 0;
	$offset = 0;
	$batch  = 100;
	do {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- batched content scan for word count.
		$contents = $wpdb->get_col( $wpdb->prepare( "SELECT post_content FROM {$wpdb->posts} WHERE post_type = 'post' AND post_status = 'publish' ORDER BY ID ASC LIMIT %d OFFSET %d", $batch, $offset ) );
		foreach ( $contents as $content ) {
			$chars += mb_strlen( wp_strip_all_tags( strip_shortcodes( $content ) ), 'UTF-8' );
		}
		$offset += $batch;
	} while ( count( $contents ) === $batch );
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
		$days = max( 0, (int) floor( ( current_time( 'timestamp' ) - (int) get_post_time( 'U', true, $first[0] ) + ( get_option( 'gmt_offset' ) * HOUR_IN_SECONDS ) ) / DAY_IN_SECONDS ) );
	}
	$stats = array(
		'posts'    => $posts,
		'words'    => (int) $chars,
		'comments' => (int) wp_count_comments()->approved,
		'days'     => $days,
	);
	set_transient( 'tobpress_site_stats', $stats, HOUR_IN_SECONDS );
	return $stats;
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
add_action( 'wp_ajax_tobpress_comment_like', 'tobpress_ajax_comment_like' );
add_action( 'wp_ajax_nopriv_tobpress_comment_like', 'tobpress_ajax_comment_like' );
