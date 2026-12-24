<?php
/**
 * TobPress shortcodes (core subset):
 *
 * [tobpress_alert type="info|success|warning|error"]…[/tobpress_alert]
 * [tobpress_collapse title="…"]…[/tobpress_collapse]
 * [tobpress_button url="…"]label[/tobpress_button]
 * [tobpress_download url="…" name="…"]
 * [tobpress_login]…[/tobpress_login]   content for logged-in users
 * [tobpress_reply]…[/tobpress_reply]   content after commenting
 * [tobpress_pass pwd="…"]…[/tobpress_pass]   content behind a password
 *
 * Original implementations on the native shortcode API.
 *
 * @package TobPress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function tobpress_shortcode_alert( $atts, $content = '' ) {
	$atts = shortcode_atts( array( 'type' => 'info' ), $atts, 'tobpress_alert' );
	$type = in_array( $atts['type'], array( 'info', 'success', 'warning', 'error' ), true ) ? $atts['type'] : 'info';
	return '<div class="tb-alert tb-alert-' . esc_attr( $type ) . '">' . do_shortcode( wpautop( (string) $content ) ) . '</div>';
}
add_shortcode( 'tobpress_alert', 'tobpress_shortcode_alert' );

function tobpress_shortcode_collapse( $atts, $content = '' ) {
	$atts  = shortcode_atts( array( 'title' => __( '详情', 'tobpress' ) ), $atts, 'tobpress_collapse' );
	$title = sanitize_text_field( $atts['title'] );
	return '<details class="tb-collapse"><summary>' . esc_html( $title ) . '</summary><div class="tb-collapse-body">'
		. do_shortcode( wpautop( (string) $content ) ) . '</div></details>';
}
add_shortcode( 'tobpress_collapse', 'tobpress_shortcode_collapse' );

function tobpress_shortcode_button( $atts, $content = '' ) {
	$atts  = shortcode_atts(
		array(
			'url'   => '',
			'style' => '',
		),
		$atts,
		'tobpress_button'
	);
	$label = '' !== trim( (string) $content ) ? wp_strip_all_tags( do_shortcode( (string) $content ) ) : __( '按钮', 'tobpress' );
	$class = 'tb-btn' . ( 'ghost' === $atts['style'] ? ' tb-btn-ghost' : '' );
	if ( '' === $atts['url'] ) {
		return '<span class="' . esc_attr( $class ) . '">' . esc_html( $label ) . '</span>';
	}
	return '<a class="' . esc_attr( $class ) . '" href="' . esc_url( $atts['url'] ) . '">' . esc_html( $label ) . '</a>';
}
add_shortcode( 'tobpress_button', 'tobpress_shortcode_button' );

function tobpress_shortcode_download( $atts ) {
	$atts = shortcode_atts(
		array(
			'url'  => '',
			'name' => '',
		),
		$atts,
		'tobpress_download'
	);
	if ( '' === $atts['url'] ) {
		return '';
	}
	$name = '' !== $atts['name'] ? sanitize_text_field( $atts['name'] ) : __( '下载', 'tobpress' );
	return '<p><a class="tb-download" href="' . esc_url( $atts['url'] ) . '" rel="nofollow noopener">'
		. '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12M6 11l6 6 6-6M4 21h16"/></svg>'
		. esc_html( $name ) . '</a></p>';
}
add_shortcode( 'tobpress_download', 'tobpress_shortcode_download' );

/* ------------------------------------------------------------------
 * Hidden content must not leak through secondary channels. The three
 * gated shortcodes keep their inner text (and, for tobpress_pass, the
 * password itself) in post_content, so anything that republishes the
 * raw or lightly processed text — REST responses, excerpts, feeds,
 * SEO descriptions — has to strip those blocks first.
 * ------------------------------------------------------------------ */

/**
 * Remove [tobpress_pass], [tobpress_login] and [tobpress_reply]
 * blocks together with their inner text.
 *
 * Tag tokens are found with a regex (quoted attribute values may
 * contain "]"), then a depth counter drops everything between an
 * opening tag and its matching close, so nested blocks — including
 * nested blocks of the same name — are removed whole. A block that
 * is never closed is dropped through the end of the string, and a
 * stray closing tag is dropped on its own. Self-closing tags
 * ([tobpress_pass pwd="x" /]) drop only the tag itself.
 *
 * @param string $content Raw or rendered content.
 * @return string Content with hidden blocks removed.
 */
function tobpress_strip_hidden_content( $content ) {
	$content = (string) $content;
	if ( '' === $content || false === strpos( $content, 'tobpress_' ) ) {
		return $content;
	}
	$pattern = '/\[(\/?)(tobpress_pass|tobpress_login|tobpress_reply)\b(?:[^\]"\'\/]|\/(?!\])|"[^"]*"|\'[^\']*\')*(\/?)\]/';
	if ( ! preg_match_all( $pattern, $content, $matches, PREG_OFFSET_CAPTURE ) ) {
		return $content;
	}
	$out   = '';
	$pos   = 0;
	$depth = 0;
	foreach ( $matches[0] as $i => $match ) {
		$tag    = $match[0];
		$offset = $match[1];
		if ( 0 === $depth ) {
			$out .= substr( $content, $pos, $offset - $pos );
		}
		if ( '/' === $matches[1][ $i ][0] ) {
			// Closing tag: leave the block, or drop a stray closer.
			if ( $depth > 0 ) {
				$depth--;
			}
		} elseif ( '/' !== $matches[3][ $i ][0] ) {
			$depth++;
		}
		$pos = $offset + strlen( $tag );
	}
	if ( 0 === $depth ) {
		$out .= substr( $content, $pos );
	}
	// Unclosed block: the remainder stays dropped.
	return $out;
}

/**
 * Strip hidden blocks from feed output.
 *
 * @param string $text Feed content.
 * @return string
 */
function tobpress_strip_hidden_filter( $text ) {
	return tobpress_strip_hidden_content( $text );
}
add_filter( 'the_content_feed', 'tobpress_strip_hidden_filter' );
add_filter( 'the_excerpt_rss', 'tobpress_strip_hidden_filter' );

/**
 * Build an excerpt from raw content with hidden blocks removed first.
 *
 * Pure helper (no post lookup) so the leak path is unit-testable:
 * the password and hidden body are gone before tags/shortcodes are
 * stripped and words are trimmed, unlike core wp_trim_excerpt(),
 * which strips the shortcode tags but keeps the gated inner text.
 *
 * @param string $content Raw post content or manual excerpt.
 * @param int    $length  Word limit.
 * @param string $more    Suffix appended when trimmed.
 * @return string
 */
function tobpress_excerpt_from_content( $content, $length = 55, $more = '…' ) {
	$text = tobpress_strip_hidden_content( (string) $content );
	$text = strip_shortcodes( $text );
	$text = wp_strip_all_tags( $text );
	return wp_trim_words( $text, max( 1, (int) $length ), $more );
}

/**
 * Take over excerpt generation so hidden blocks are stripped from
 * the raw source before any trimming happens.
 *
 * Core's wp_trim_excerpt() cannot be fixed with a later filter: by
 * the time get_the_excerpt filters run after it, the shortcode tags
 * are gone and only the gated plain text remains. So this replaces
 * wp_trim_excerpt() on get_the_excerpt entirely. That single path
 * feeds post cards, the REST excerpt.rendered field, RSS excerpts
 * and oEmbed, so all of them inherit the stripping. Manual
 * excerpts keep core behaviour (returned as written) except hidden
 * blocks are removed. A post whose visible text is empty (all
 * hidden) yields an empty excerpt rather than leaking.
 *
 * @param string       $text Manual excerpt, '' when none.
 * @param WP_Post|null $post Post object.
 * @return string
 */
function tobpress_generate_excerpt( $text, $post = null ) {
	if ( null === $post ) {
		$post = get_post();
	}
	if ( $post && function_exists( 'post_password_required' ) && post_password_required( $post ) ) {
		// A password-protected post's manual excerpt is still shown
		// publicly (cards, REST, RSS), so it goes through the same
		// hidden-block stripping; returning it raw would leak gated
		// text and shortcode passwords.
		return tobpress_strip_hidden_content( (string) $text );
	}
	if ( '' !== trim( (string) $text ) ) {
		return tobpress_strip_hidden_content( (string) $text );
	}
	if ( ! $post || ! isset( $post->post_content ) ) {
		return '';
	}
	$content = (string) $post->post_content;
	// Respect the <!--more--> split the way core does: only the
	// part before the marker feeds the auto excerpt.
	$more_pos = strpos( $content, '<!--more' );
	if ( false !== $more_pos ) {
		$content = substr( $content, 0, $more_pos );
	}
	$length = (int) apply_filters( 'excerpt_length', 55 );
	$more   = (string) apply_filters( 'excerpt_more', '…' );
	return tobpress_excerpt_from_content( $content, $length, $more );
}
remove_filter( 'get_the_excerpt', 'wp_trim_excerpt' );
add_filter( 'get_the_excerpt', 'tobpress_generate_excerpt', 10, 2 );

/**
 * Strip hidden blocks from REST post/page responses, so the raw
 * content (passwords included) is not readable via /wp-json/.
 * Users who can edit the post keep the original text, otherwise
 * the block editor could no longer load it.
 *
 * @param WP_REST_Response $response REST response object.
 * @param WP_Post          $post     Post being prepared.
 * @param WP_REST_Request  $request  Current request.
 * @return WP_REST_Response
 */
function tobpress_rest_strip_hidden_content( $response, $post, $request ) {
	if ( is_user_logged_in() && isset( $post->ID ) && current_user_can( 'edit_post', $post->ID ) ) {
		return $response;
	}
	if ( ! isset( $response->data ) || ! is_array( $response->data ) ) {
		return $response;
	}
	foreach ( array( 'content', 'excerpt' ) as $field ) {
		foreach ( array( 'raw', 'rendered' ) as $part ) {
			if ( isset( $response->data[ $field ][ $part ] ) && is_string( $response->data[ $field ][ $part ] ) ) {
				$response->data[ $field ][ $part ] = tobpress_strip_hidden_content( $response->data[ $field ][ $part ] );
			}
		}
	}
	return $response;
}
add_filter( 'rest_prepare_post', 'tobpress_rest_strip_hidden_content', 10, 3 );
add_filter( 'rest_prepare_page', 'tobpress_rest_strip_hidden_content', 10, 3 );

/**
 * Register the REST stripping filter for every public post type
 * exposed over REST, not just post/page: a custom type using the
 * gated shortcodes must not leak raw content either.
 */
function tobpress_register_rest_hidden_filters() {
	if ( ! function_exists( 'get_post_types' ) ) {
		return;
	}
	$types = get_post_types( array( 'public' => true, 'show_in_rest' => true ), 'names' );
	foreach ( (array) $types as $type ) {
		add_filter( 'rest_prepare_' . $type, 'tobpress_rest_strip_hidden_content', 10, 3 );
	}
}
add_action( 'rest_api_init', 'tobpress_register_rest_hidden_filters' );

function tobpress_shortcode_login( $atts, $content = '' ) {
	if ( is_feed() ) {
		// Feeds are redistributed and cached; never embed gated text.
		return '';
	}
	if ( is_user_logged_in() ) {
		return do_shortcode( (string) $content );
	}
	$redirect = is_singular() ? get_permalink() : home_url( '/' );
	return '<div class="tb-hidden-note">'
		. sprintf(
			/* translators: %s: login URL. */
			__( '此内容仅对登录用户可见。<a href="%s">登录</a>', 'tobpress' ),
			esc_url( wp_login_url( $redirect ) )
		)
		. '</div>';
}
add_shortcode( 'tobpress_login', 'tobpress_shortcode_login' );

/**
 * HMAC proving the server saw an approved comment from $email on
 * $post_id. The plain comment_author_email cookie is never trusted:
 * anyone can forge it with a commenter's address.
 */
function tobpress_commented_token( $post_id, $email, $expires = 0 ) {
	return hash_hmac( 'sha256', (int) $post_id . '|' . strtolower( (string) $email ) . '|' . (int) $expires, wp_salt() );
}

/**
 * Build the reply-unlock cookie value: base64url(email).expires.token.
 * The expiry is inside the HMAC, so a copied cookie stops working
 * after 30 days instead of unlocking forever. (Pre-1.2.3 cookies
 * without an expiry no longer verify; comment again to re-issue.)
 */
function tobpress_commented_cookie_value( $post_id, $email, $expires ) {
	// Transport encoding for the cookie, HMAC-verified, not obfuscation.
	// phpcs:disable WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
	$encoded = rtrim( strtr( base64_encode( $email ), '+/', '-_' ), '=' );
	// phpcs:enable WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
	return $encoded . '.' . (int) $expires . '.' . tobpress_commented_token( $post_id, $email, $expires );
}

/**
 * Verify a reply-unlock cookie value; returns the e-mail when the
 * HMAC matches and the expiry is still in the future, '' otherwise.
 */
function tobpress_verify_commented_cookie( $post_id, $value, $now = null ) {
	$parts = explode( '.', (string) $value, 3 );
	if ( 3 !== count( $parts ) ) {
		return '';
	}
	$expires = (int) $parts[1];
	if ( $expires <= ( null === $now ? time() : (int) $now ) ) {
		return '';
	}
	$email = base64_decode( strtr( $parts[0], '-_', '+/' ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- transport decoding, HMAC-verified below.
	if ( false === $email ) {
		return '';
	}
	$email = strtolower( sanitize_email( $email ) );
	if ( ! $email || ! hash_equals( tobpress_commented_token( $post_id, $email, $expires ), $parts[2] ) ) {
		return '';
	}
	return $email;
}

/**
 * Issue the reply-unlock cookie when a comment is approved on
 * submission. Cookies are only issued for comments approved right
 * away — issuing one for a held/spam comment would let a visitor
 * claim any commenter's e-mail and unlock with their history.
 * A comment approved later from moderation does not set the cookie;
 * the visitor can comment again or log in.
 *
 * @param int   $comment_id       New comment ID.
 * @param int   $comment_approved 1 if approved, 0 if held, 'spam'.
 * @param array $commentdata      Submitted comment data.
 */
function tobpress_issue_commented_cookie( $comment_id, $comment_approved, $commentdata ) {
	if ( 1 !== (int) $comment_approved || headers_sent() ) {
		return;
	}
	$post_id = isset( $commentdata['comment_post_ID'] ) ? (int) $commentdata['comment_post_ID'] : 0;
	$email   = isset( $commentdata['comment_author_email'] ) ? sanitize_email( $commentdata['comment_author_email'] ) : '';
	if ( ! $post_id || ! $email ) {
		return;
	}
	$expires = time() + 30 * DAY_IN_SECONDS;
	$value   = tobpress_commented_cookie_value( $post_id, $email, $expires );
	setcookie( 'tobpress_commented_' . $post_id, $value, $expires, COOKIEPATH, COOKIE_DOMAIN, is_ssl(), true );
}
add_action( 'comment_post', 'tobpress_issue_commented_cookie', 10, 3 );

/**
 * Has the current visitor already left an approved comment on the
 * current post? Logged-in users are checked by account; guests must
 * present the server-issued HMAC cookie (see above) and the e-mail
 * inside it must still have an approved comment on the post.
 */
function tobpress_visitor_has_commented( $post_id ) {
	if ( is_user_logged_in() ) {
		$found = get_comments(
			array(
				'post_id' => $post_id,
				'user_id' => get_current_user_id(),
				'number'  => 1,
				'count'   => true,
				'status'  => 'approve',
			)
		);
		return (int) $found > 0;
	}
	$cookie = 'tobpress_commented_' . (int) $post_id;
	if ( ! isset( $_COOKIE[ $cookie ] ) || ! is_string( $_COOKIE[ $cookie ] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- parsed and HMAC-checked below.
		return false;
	}
	$email = tobpress_verify_commented_cookie( $post_id, wp_unslash( $_COOKIE[ $cookie ] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	if ( '' === $email ) {
		return false;
	}
	$found = get_comments(
		array(
			'post_id'      => $post_id,
			'author_email' => $email,
			'number'       => 1,
			'count'        => true,
			'status'       => 'approve',
		)
	);
	return (int) $found > 0;
}

function tobpress_shortcode_reply( $atts, $content = '' ) {
	if ( ! is_singular() ) {
		return '';
	}
	$post_id = get_the_ID();
	if ( $post_id && tobpress_visitor_has_commented( $post_id ) ) {
		return do_shortcode( (string) $content );
	}
	return '<div class="tb-hidden-note">'
		. esc_html__( '此内容已隐藏。在本文下发表评论后即可查看。', 'tobpress' )
		. '</div>';
}
add_shortcode( 'tobpress_reply', 'tobpress_shortcode_reply' );

/* ------------------------------------------------------------------
 * Password-visible content: [tobpress_pass pwd="1234"]...[/tobpress_pass]
 * The unlock form posts back to the same article; tobpress_pass_unlock()
 * verifies against every password used on that post and stores an
 * HMAC token per unlocked password in one cookie (comma-separated,
 * capped at 10), so blocks with different passwords on the same
 * post stay unlocked independently. Failed attempts are rate
 * limited per IP + post via a transient.
 * ------------------------------------------------------------------ */

function tobpress_pass_token( $post_id, $pwd ) {
	return hash_hmac( 'sha256', (int) $post_id . '|' . (string) $pwd, wp_salt() );
}

function tobpress_shortcode_pass( $atts, $content = '' ) {
	if ( ! is_singular() ) {
		return '';
	}
	$atts    = shortcode_atts( array( 'pwd' => '' ), $atts, 'tobpress_pass' );
	// The editor may store the password entity-encoded (pwd="a&amp;b");
	// decode so the token matches the one issued at unlock time.
	$pwd     = html_entity_decode( (string) $atts['pwd'], ENT_QUOTES, 'UTF-8' );
	$post_id = (int) get_the_ID();
	if ( '' === $pwd || ! $post_id ) {
		return '';
	}
	$cookie = 'tobpress_pass_' . $post_id;
	if ( isset( $_COOKIE[ $cookie ] ) && is_string( $_COOKIE[ $cookie ] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- tokens compared with hash_equals below.
		$expected = tobpress_pass_token( $post_id, $pwd );
		foreach ( explode( ',', wp_unslash( $_COOKIE[ $cookie ] ) ) as $token ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			if ( hash_equals( $expected, trim( $token ) ) ) {
				return do_shortcode( (string) $content );
			}
		}
	}
	$err  = isset( $_GET['tb_pass_err'] ) ? sanitize_key( wp_unslash( $_GET['tb_pass_err'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$html = '<form class="tb-pass-form" method="post" action="' . esc_url( get_permalink( $post_id ) ) . '">'
		. wp_nonce_field( 'tobpress_pass_unlock_' . $post_id, '_wpnonce', false, false )
		. '<p class="tb-pass-hint">' . esc_html__( '此内容需密码查看，请输入密码：', 'tobpress' ) . '</p>'
		. '<p class="tb-pass-row">'
		. '<input type="password" name="tobpress_pass_try" autocomplete="off" required>'
		. '<input type="hidden" name="tobpress_pass_post" value="' . $post_id . '">'
		. '<button type="submit">' . esc_html__( '查看', 'tobpress' ) . '</button>'
		. '</p>';
	if ( '2' === $err ) {
		$html .= '<p class="tb-pass-error">' . esc_html__( '尝试次数过多，请稍后再试。', 'tobpress' ) . '</p>';
	} elseif ( '1' === $err ) {
		$html .= '<p class="tb-pass-error">' . esc_html__( '密码不正确，请重试。', 'tobpress' ) . '</p>';
	}
	$html .= '</form>';
	return $html;
}
add_shortcode( 'tobpress_pass', 'tobpress_shortcode_pass' );

/**
 * Transient key for password-unlock failures of one IP on one post.
 */
function tobpress_pass_fail_key( $ip, $post_id ) {
	return 'tobpress_pass_fail_' . md5( (string) $ip . '|' . (int) $post_id );
}

/**
 * Whether the failure count has reached the lockout threshold.
 */
function tobpress_pass_locked( $fails ) {
	return (int) $fails >= 5;
}

/**
 * Record one failed unlock attempt; returns the new count. Each
 * failure refreshes the 10-minute window.
 */
function tobpress_pass_record_failure( $fail_key ) {
	$fails = (int) get_transient( $fail_key ) + 1;
	set_transient( $fail_key, $fails, 10 * MINUTE_IN_SECONDS );
	return $fails;
}

function tobpress_pass_unlock() {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['tobpress_pass_post'] ) || ! isset( $_POST['tobpress_pass_try'] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		return;
	}
	$post_id = (int) $_POST['tobpress_pass_post']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$post    = get_post( $post_id );
	if ( ! $post ) {
		return;
	}
	// Never let passwords of drafts/private posts be probed: only
	// published posts, or posts the current user may read anyway.
	if ( 'publish' !== $post->post_status && ! current_user_can( 'read_post', $post_id ) ) {
		return;
	}
	$target = get_permalink( $post_id );
	if ( ! $target ) {
		$target = home_url( '/' );
	}
	if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'tobpress_pass_unlock_' . $post_id ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		wp_safe_redirect( add_query_arg( 'tb_pass_err', '1', $target ) );
		exit;
	}

	// Rate limit: 5 failures per IP + post lock further tries for
	// 10 minutes (each failure refreshes the window). The IP comes
	// from the shared tobpress_client_ip() so a reverse proxy /
	// Cloudflare front does not collapse every visitor into one
	// bucket (which would let anyone lock the whole site out).
	$ip       = function_exists( 'tobpress_client_ip' ) ? tobpress_client_ip() : ( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$fail_key = tobpress_pass_fail_key( $ip, $post_id );
	$fails    = (int) get_transient( $fail_key );
	if ( tobpress_pass_locked( $fails ) ) {
		wp_safe_redirect( add_query_arg( 'tb_pass_err', '2', $target ) );
		exit;
	}

	// Compare the password verbatim (only unslashed): passwords may
	// contain spaces or characters sanitize_text_field would alter.
	$try = is_string( $_POST['tobpress_pass_try'] ) ? wp_unslash( $_POST['tobpress_pass_try'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput

	// Extract every password used on the post. Quoted values may
	// contain spaces; single, double and unquoted forms all work,
	// and entity-encoded passwords are decoded before comparing.
	$pattern = '/\[tobpress_pass\b[^\]]*?\bpwd\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s\]]+))/i';
	if ( preg_match_all( $pattern, (string) $post->post_content, $m, PREG_SET_ORDER ) ) {
		foreach ( $m as $match ) {
			$pwd = '';
			for ( $i = 1; $i <= 3; $i++ ) {
				if ( isset( $match[ $i ] ) && '' !== $match[ $i ] ) {
					$pwd = $match[ $i ];
					break;
				}
			}
			$pwd = html_entity_decode( $pwd, ENT_QUOTES, 'UTF-8' );
			if ( '' !== $pwd && hash_equals( $pwd, $try ) ) {
				// Merge with tokens already unlocked on this post so
				// unlocking one password does not evict another.
				$cookie_name = 'tobpress_pass_' . $post_id;
				$tokens      = array();
				if ( isset( $_COOKIE[ $cookie_name ] ) && is_string( $_COOKIE[ $cookie_name ] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- format-checked below.
					foreach ( explode( ',', wp_unslash( $_COOKIE[ $cookie_name ] ) ) as $token ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
						$token = trim( $token );
						if ( preg_match( '/^[a-f0-9]{64}$/', $token ) ) {
							$tokens[] = $token;
						}
					}
				}
				$new_token = tobpress_pass_token( $post_id, $pwd );
				if ( ! in_array( $new_token, $tokens, true ) ) {
					$tokens[] = $new_token;
				}
				if ( count( $tokens ) > 10 ) {
					$tokens = array_slice( $tokens, -10 );
				}
				setcookie( $cookie_name, implode( ',', $tokens ), time() + 30 * DAY_IN_SECONDS, COOKIEPATH, COOKIE_DOMAIN, is_ssl(), true );
				delete_transient( $fail_key );
				wp_safe_redirect( $target );
				exit;
			}
		}
	}
	tobpress_pass_record_failure( $fail_key );
	wp_safe_redirect( add_query_arg( 'tb_pass_err', '1', $target ) );
	exit;
}
add_action( 'init', 'tobpress_pass_unlock' );
