<?php
/**
 * Lightweight SEO output for TobPress: canonical, meta description,
 * Open Graph basics and BlogPosting structured data on single posts.
 *
 * Controlled by the tobpress_seo_enable Customizer switch (default
 * on). TobPress also steps aside automatically when a known SEO
 * plugin is active, so tags are never printed twice.
 *
 * @package TobPress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether the theme's own SEO output should run.
 */
function tobpress_seo_enabled() {
	if ( ! get_theme_mod( 'tobpress_seo_enable', true ) ) {
		return false;
	}
	// Yield to dedicated SEO plugins (Yoast, Rank Math, All in One
	// SEO, SEOPress, The SEO Framework, Slim SEO).
	$seo_plugins = array(
		'WPSEO_VERSION',
		'RANK_MATH_VERSION',
		'AIOSEO_VERSION',
		'SEOPRESS_VERSION',
		'THE_SEO_FRAMEWORK_VERSION',
		'SLIM_SEO_VER',
	);
	foreach ( $seo_plugins as $constant ) {
		if ( defined( $constant ) ) {
			return false;
		}
	}
	return true;
}

/**
 * Canonical URL for the current view ('' when none applies).
 * Paginated views canonicalize to their own page, not page 1.
 */
function tobpress_seo_canonical() {
	$url = '';
	if ( is_singular() ) {
		$permalink = get_permalink();
		$url       = $permalink ? $permalink : '';
		// Multi-page posts use the "page" query var, not "paged".
		$page = (int) get_query_var( 'page' );
		if ( $url && $page > 1 ) {
			$url = get_option( 'permalink_structure' )
				? trailingslashit( $url ) . $page . '/'
				: add_query_arg( 'page', $page, $url );
		}
		return $url;
	}
	if ( is_front_page() || is_home() ) {
		$url = home_url( '/' );
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$term = get_queried_object();
		if ( $term && isset( $term->term_id ) ) {
			$term_link = get_term_link( $term );
			$url       = is_wp_error( $term_link ) ? '' : $term_link;
		}
	} elseif ( is_author() ) {
		$url = get_author_posts_url( get_queried_object_id() );
	} elseif ( is_post_type_archive() ) {
		$archive_link = get_post_type_archive_link( get_query_var( 'post_type' ) );
		$url          = $archive_link ? $archive_link : '';
	}
	$paged = (int) get_query_var( 'paged' );
	if ( $url && $paged > 1 ) {
		// Same shape get_pagenum_link() builds, but anchored on the
		// canonical base so stray query args never leak into it.
		$url = get_option( 'permalink_structure' )
			? trailingslashit( $url ) . 'page/' . $paged . '/'
			: add_query_arg( 'paged', $paged, $url );
	}
	return $url;
}

function tobpress_seo_description() {
	if ( is_singular() ) {
		$post = get_queried_object();
		// Hidden-content blocks (and their passwords) must never end
		// up in the meta description.
		$strip_hidden = function_exists( 'tobpress_strip_hidden_content' );
		if ( $post ) {
			$custom_desc = trim( (string) get_post_meta( $post->ID, '_tobpress_seo_desc', true ) );
			if ( $strip_hidden ) {
				$custom_desc = trim( tobpress_strip_hidden_content( $custom_desc ) );
			}
			if ( '' !== $custom_desc ) {
				return $custom_desc;
			}
		}
		if ( $post && ! empty( $post->post_excerpt ) ) {
			$excerpt = $strip_hidden ? tobpress_strip_hidden_content( $post->post_excerpt ) : $post->post_excerpt;
			return wp_trim_words( wp_strip_all_tags( strip_shortcodes( $excerpt ) ), 40, '' );
		}
		if ( $post ) {
			$content = $strip_hidden ? tobpress_strip_hidden_content( $post->post_content ) : $post->post_content;
			return wp_trim_words( wp_strip_all_tags( strip_shortcodes( $content ) ), 40, '' );
		}
	}
	if ( is_category() || is_tag() || is_tax() ) {
		$desc = term_description();
		if ( $desc ) {
			return wp_trim_words( wp_strip_all_tags( $desc ), 40, '' );
		}
	}
	return get_bloginfo( 'description' );
}

function tobpress_seo_output() {
	if ( ! tobpress_seo_enabled() ) {
		return;
	}

	// Take over the canonical from core to avoid printing it twice.
	remove_action( 'wp_head', 'rel_canonical' );
	$canonical = tobpress_seo_canonical();
	if ( $canonical ) {
		echo '<link rel="canonical" href="' . esc_url( $canonical ) . '">' . "\n";
	}

	$desc = tobpress_seo_description();
	if ( $desc ) {
		echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
	}

	$title = wp_get_document_title();
	// og:url follows the canonical (archive/paginated pages point at
	// themselves, not at the homepage).
	$url  = $canonical ? $canonical : ( is_singular() ? get_permalink() : home_url( '/' ) );
	$type = is_singular( 'post' ) ? 'article' : 'website';
	echo '<meta property="og:type" content="' . esc_attr( $type ) . '">' . "\n";
	echo '<meta property="og:title" content="' . esc_attr( $title ) . '">' . "\n";
	echo '<meta property="og:url" content="' . esc_url( $url ) . '">' . "\n";
	echo '<meta property="og:site_name" content="' . esc_attr( get_bloginfo( 'name' ) ) . '">' . "\n";
	if ( $desc ) {
		echo '<meta property="og:description" content="' . esc_attr( $desc ) . '">' . "\n";
	}
	$image = null;
	if ( is_singular() && has_post_thumbnail() ) {
		$image = wp_get_attachment_image_src( get_post_thumbnail_id( get_queried_object_id() ), 'large' );
		if ( $image ) {
			echo '<meta property="og:image" content="' . esc_url( $image[0] ) . '">' . "\n";
			if ( ! empty( $image[1] ) ) {
				echo '<meta property="og:image:width" content="' . esc_attr( $image[1] ) . '">' . "\n";
			}
			if ( ! empty( $image[2] ) ) {
				echo '<meta property="og:image:height" content="' . esc_attr( $image[2] ) . '">' . "\n";
			}
		}
	}
	echo '<meta name="twitter:card" content="' . ( $image ? 'summary_large_image' : 'summary' ) . '">' . "\n";
	echo '<meta name="twitter:title" content="' . esc_attr( $title ) . '">' . "\n";
	if ( $desc ) {
		echo '<meta name="twitter:description" content="' . esc_attr( $desc ) . '">' . "\n";
	}
	if ( $image ) {
		echo '<meta name="twitter:image" content="' . esc_url( $image[0] ) . '">' . "\n";
	}

	if ( is_singular( 'post' ) ) {
		$post = get_queried_object();
		$data = array(
			'@context'         => 'https://schema.org',
			'@type'            => 'BlogPosting',
			'headline'         => get_the_title( $post ),
			'datePublished'    => get_the_date( 'c', $post ),
			'dateModified'     => get_the_modified_date( 'c', $post ),
			'author'           => array(
				'@type' => 'Person',
				'name'  => get_the_author_meta( 'display_name', $post->post_author ),
			),
			'publisher'        => array(
				'@type' => 'Organization',
				'name'  => get_bloginfo( 'name' ),
			),
			'mainEntityOfPage' => get_permalink( $post ),
		);
		if ( $desc ) {
			$data['description'] = $desc;
		}
		// HEX flags keep a title/author containing "</script>" from
		// breaking out of the JSON-LD block.
		echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . '</script>' . "\n";
	}
}
add_action( 'wp_head', 'tobpress_seo_output', 5 );

/* ------------------------------------------------------------------
 * Per-post SEO description: a small meta box on the post/page editor.
 * Stored as _tobpress_seo_desc; tobpress_seo_description() prefers it
 * over the excerpt and the auto-trimmed content.
 * ------------------------------------------------------------------ */

function tobpress_seo_meta_box() {
	foreach ( array( 'post', 'page' ) as $screen ) {
		add_meta_box(
			'tobpress_seo_desc',
			__( 'TobPress：SEO 描述', 'tobpress' ),
			'tobpress_seo_meta_box_html',
			$screen,
			'normal',
			'default'
		);
	}
}
add_action( 'add_meta_boxes', 'tobpress_seo_meta_box' );

function tobpress_seo_meta_box_html( $post ) {
	wp_nonce_field( 'tobpress_seo_desc_save', 'tobpress_seo_desc_nonce' );
	$value = (string) get_post_meta( $post->ID, '_tobpress_seo_desc', true );
	?>
	<p>
		<label class="screen-reader-text" for="tobpress-seo-desc"><?php esc_html_e( 'SEO 描述', 'tobpress' ); ?></label>
		<textarea id="tobpress-seo-desc" name="tobpress_seo_desc" rows="3" class="large-text" maxlength="300" placeholder="<?php esc_attr_e( '留空则自动使用摘要或正文开头。建议 60–120 字，写清这篇讲什么。', 'tobpress' ); ?>"><?php echo esc_textarea( $value ); ?></textarea>
	</p>
	<?php
}

function tobpress_seo_meta_box_save( $post_id ) {
	if ( ! isset( $_POST['tobpress_seo_desc_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['tobpress_seo_desc_nonce'] ) ), 'tobpress_seo_desc_save' ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$value = isset( $_POST['tobpress_seo_desc'] ) ? sanitize_textarea_field( wp_unslash( $_POST['tobpress_seo_desc'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	if ( '' === $value ) {
		delete_post_meta( $post_id, '_tobpress_seo_desc' );
	} else {
		update_post_meta( $post_id, '_tobpress_seo_desc', $value );
	}
}
add_action( 'save_post', 'tobpress_seo_meta_box_save' );
