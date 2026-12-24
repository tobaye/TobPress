<?php
/**
 * TobPress custom widgets: About This Site, Hot Posts, Latest Comments.
 *
 * @package TobPress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TobPress_About_Widget extends WP_Widget {
	public function __construct() {
		parent::__construct(
			'tobpress_about',
			__( 'TobPress：关于本站', 'tobpress' ),
			array( 'description' => __( '站点标志、名称与简短介绍。', 'tobpress' ) )
		);
	}

	public function widget( $args, $instance ) {
		$text = isset( $instance['text'] ) ? $instance['text'] : '';
		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput
		echo '<div class="tb-about">';
		if ( has_custom_logo() ) {
			the_custom_logo();
		}
		echo '<div class="tb-about-name">' . esc_html( get_bloginfo( 'name' ) ) . '</div>';
		if ( $text ) {
			echo '<p class="tb-about-text">' . esc_html( $text ) . '</p>';
		} elseif ( get_bloginfo( 'description' ) ) {
			echo '<p class="tb-about-text">' . esc_html( get_bloginfo( 'description' ) ) . '</p>';
		}
		echo '</div>';
		echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput
	}

	public function form( $instance ) {
		$text = isset( $instance['text'] ) ? $instance['text'] : '';
		?>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'text' ) ); ?>"><?php esc_html_e( '介绍文字：', 'tobpress' ); ?></label>
			<textarea class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'text' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'text' ) ); ?>" rows="4"><?php echo esc_textarea( $text ); ?></textarea>
		</p>
		<?php
	}

	public function update( $new, $old ) {
		return array( 'text' => sanitize_textarea_field( isset( $new['text'] ) ? $new['text'] : '' ) );
	}
}

class TobPress_Hot_Posts_Widget extends WP_Widget {
	public function __construct() {
		parent::__construct(
			'tobpress_hot',
			__( 'TobPress：热门文章', 'tobpress' ),
			array( 'description' => __( '浏览量最高的文章。', 'tobpress' ) )
		);
	}

	public function widget( $args, $instance ) {
		$title = isset( $instance['title'] ) && $instance['title'] ? $instance['title'] : __( '热门文章', 'tobpress' );
		$count = isset( $instance['count'] ) ? max( 1, (int) $instance['count'] ) : 5;
		// Rank by the tobpress_views counter. The EXISTS / NOT EXISTS OR
		// pair keeps posts that have no view meta yet in the running
		// (their NULL value sorts last); date breaks ties.
		$q = new WP_Query(
			array(
				'post_type'           => 'post',
				'post_status'         => 'publish',
				'posts_per_page'      => $count,
				'meta_query'          => array( // phpcs:ignore WordPress.DB.SlowDBQuery -- bounded widget query, no_found_rows set.
					'relation' => 'OR',
					array(
						'key'     => 'tobpress_views',
						'compare' => 'NOT EXISTS',
					),
					array(
						'key'     => 'tobpress_views',
						'compare' => 'EXISTS',
					),
				),
				'orderby'             => array(
					'meta_value_num' => 'DESC',
					'date'           => 'DESC',
				),
				'ignore_sticky_posts' => true,
				'no_found_rows'       => true,
			)
		);
		if ( ! $q->have_posts() ) {
			// No viewed posts at all (or meta query unsupported): fall
			// back to the newest posts rather than an empty widget.
			$q = new WP_Query(
				array(
					'post_type'           => 'post',
					'post_status'         => 'publish',
					'posts_per_page'      => $count,
					'orderby'             => 'date',
					'order'               => 'DESC',
					'ignore_sticky_posts' => true,
					'no_found_rows'       => true,
				)
			);
			if ( ! $q->have_posts() ) {
				return;
			}
		}
		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput
		echo $args['before_title'] . esc_html( $title ) . $args['after_title']; // phpcs:ignore WordPress.Security.EscapeOutput
		echo '<ul class="tb-mini-list">';
		while ( $q->have_posts() ) {
			$q->the_post();
			echo '<li><a href="' . esc_url( get_permalink() ) . '">';
			if ( has_post_thumbnail() ) {
				the_post_thumbnail( array( 96, 96 ), array( 'class' => 'tb-mini-thumb', 'loading' => 'lazy', 'alt' => '' ) );
			}
			echo '<span class="tb-mini-title">' . esc_html( get_the_title() ) . '</span>';
			echo '<span class="tb-mini-date">' . esc_html( get_the_date() ) . '</span>';
			echo '</a></li>';
		}
		echo '</ul>';
		echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput
		wp_reset_postdata();
	}

	public function form( $instance ) {
		$title = isset( $instance['title'] ) ? $instance['title'] : '';
		$count = isset( $instance['count'] ) ? (int) $instance['count'] : 5;
		?>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php esc_html_e( '标题：', 'tobpress' ); ?></label>
			<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" type="text" value="<?php echo esc_attr( $title ); ?>">
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'count' ) ); ?>"><?php esc_html_e( '文章数量：', 'tobpress' ); ?></label>
			<input id="<?php echo esc_attr( $this->get_field_id( 'count' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'count' ) ); ?>" type="number" min="1" max="10" value="<?php echo esc_attr( $count ); ?>">
		</p>
		<?php
	}

	public function update( $new, $old ) {
		return array(
			'title' => sanitize_text_field( isset( $new['title'] ) ? $new['title'] : '' ),
			'count' => max( 1, min( 10, (int) ( isset( $new['count'] ) ? $new['count'] : 5 ) ) ),
		);
	}
}

class TobPress_Recent_Comments_Widget extends WP_Widget {
	public function __construct() {
		parent::__construct(
			'tobpress_recent_comments',
			__( 'TobPress：最新评论', 'tobpress' ),
			array( 'description' => __( '带头像的最新已通过评论。', 'tobpress' ) )
		);
	}

	public function widget( $args, $instance ) {
		$title    = isset( $instance['title'] ) && $instance['title'] ? $instance['title'] : __( '最新评论', 'tobpress' );
		$count    = isset( $instance['count'] ) ? max( 1, (int) $instance['count'] ) : 5;
		$comments = get_comments(
			array(
				'number' => $count,
				'status' => 'approve',
				'type'   => 'comment',
			)
		);
		if ( ! $comments ) {
			return;
		}
		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput
		echo $args['before_title'] . esc_html( $title ) . $args['after_title']; // phpcs:ignore WordPress.Security.EscapeOutput
		echo '<ul class="tb-mini-list tb-comments-list">';
		foreach ( $comments as $c ) {
			$url = get_comment_link( $c );
			echo '<li><a href="' . esc_url( $url ) . '">';
			echo get_avatar( $c, 32, '', '', array( 'class' => 'tb-mini-avatar' ) );
			echo '<span class="tb-mini-title">' . esc_html( $c->comment_author ) . ': ' . esc_html( wp_trim_words( $c->comment_content, 12 ) ) . '</span>';
			echo '<span class="tb-mini-date">' . esc_html( get_the_title( $c->comment_post_ID ) ) . '</span>';
			echo '</a></li>';
		}
		echo '</ul>';
		echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput
	}

	public function form( $instance ) {
		$title = isset( $instance['title'] ) ? $instance['title'] : '';
		$count = isset( $instance['count'] ) ? (int) $instance['count'] : 5;
		?>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php esc_html_e( '标题：', 'tobpress' ); ?></label>
			<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" type="text" value="<?php echo esc_attr( $title ); ?>">
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'count' ) ); ?>"><?php esc_html_e( '评论数量：', 'tobpress' ); ?></label>
			<input id="<?php echo esc_attr( $this->get_field_id( 'count' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'count' ) ); ?>" type="number" min="1" max="10" value="<?php echo esc_attr( $count ); ?>">
		</p>
		<?php
	}

	public function update( $new, $old ) {
		return array(
			'title' => sanitize_text_field( isset( $new['title'] ) ? $new['title'] : '' ),
			'count' => max( 1, min( 10, (int) ( isset( $new['count'] ) ? $new['count'] : 5 ) ) ),
		);
	}
}

function tobpress_register_widgets() {
	register_widget( 'TobPress_About_Widget' );
	register_widget( 'TobPress_Hot_Posts_Widget' );
	register_widget( 'TobPress_Recent_Comments_Widget' );
	register_widget( 'TobPress_Stats_Widget' );
	register_widget( 'TobPress_Readers_Widget' );
	register_widget( 'TobPress_Random_Widget' );
	register_widget( 'TobPress_Tags_Widget' );
}
add_action( 'widgets_init', 'tobpress_register_widgets' );

class TobPress_Stats_Widget extends WP_Widget {
	public function __construct() {
		parent::__construct(
			'tobpress_stats',
			__( 'TobPress：站点数据', 'tobpress' ),
			array( 'description' => __( '文章数、总字数、评论数与建站天数。', 'tobpress' ) )
		);
	}

	public function widget( $args, $instance ) {
		if ( ! function_exists( 'tobpress_site_stats' ) ) {
			return;
		}
		$title = isset( $instance['title'] ) && $instance['title'] ? $instance['title'] : __( '站点数据', 'tobpress' );
		$s     = tobpress_site_stats();
		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput
		echo $args['before_title'] . esc_html( $title ) . $args['after_title']; // phpcs:ignore WordPress.Security.EscapeOutput
		echo '<div class="tb-stats-grid">';
		echo '<div class="tb-stat"><span class="tb-stat-num">' . esc_html( number_format_i18n( $s['posts'] ) ) . '</span><span class="tb-stat-label">' . esc_html__( '文章', 'tobpress' ) . '</span></div>';
		echo '<div class="tb-stat"><span class="tb-stat-num">' . esc_html( tobpress_format_count( $s['words'] ) ) . '</span><span class="tb-stat-label">' . esc_html__( '总字数', 'tobpress' ) . '</span></div>';
		echo '<div class="tb-stat"><span class="tb-stat-num">' . esc_html( number_format_i18n( $s['comments'] ) ) . '</span><span class="tb-stat-label">' . esc_html__( '评论', 'tobpress' ) . '</span></div>';
		echo '<div class="tb-stat"><span class="tb-stat-num">' . esc_html( number_format_i18n( $s['days'] ) ) . '</span><span class="tb-stat-label">' . esc_html__( '运行天数', 'tobpress' ) . '</span></div>';
		echo '</div>';
		echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput
	}

	public function form( $instance ) {
		$title = isset( $instance['title'] ) ? $instance['title'] : '';
		?>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php esc_html_e( '标题：', 'tobpress' ); ?></label>
			<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" type="text" value="<?php echo esc_attr( $title ); ?>">
		</p>
		<?php
	}

	public function update( $new, $old ) {
		return array( 'title' => sanitize_text_field( isset( $new['title'] ) ? $new['title'] : '' ) );
	}
}

class TobPress_Readers_Widget extends WP_Widget {
	public function __construct() {
		parent::__construct(
			'tobpress_readers',
			__( 'TobPress：读者墙', 'tobpress' ),
			array( 'description' => __( '近期评论者头像墙（不含博主本人）。', 'tobpress' ) )
		);
	}

	public function widget( $args, $instance ) {
		$count = isset( $instance['count'] ) ? max( 4, min( 24, absint( $instance['count'] ) ) ) : 12;
		// The deduped reader list changes slowly; cache the aggregate for
		// an hour instead of scanning 80 comments on every page load.
		$items = get_transient( 'tobpress_readers_' . $count );
		// Only minimal display fields are cached (author, post/comment
		// IDs, Gravatar hash) — never whole comment objects with
		// e-mail/IP fields serialized into the database. Old-format
		// caches (comment objects) are treated as misses and rebuilt.
		if ( false === $items || ! is_array( $items ) || ( $items && ! is_array( $items[0] ) ) ) {
			$admin = strtolower( (string) get_option( 'admin_email' ) );
			$seen  = array();
			$items = array();
			foreach ( get_comments( array( 'status' => 'approve', 'type' => 'comment', 'number' => 80, 'orderby' => 'comment_date_gmt', 'order' => 'DESC' ) ) as $comment ) {
				$email = strtolower( trim( (string) $comment->comment_author_email ) );
				if ( '' === $email || $email === $admin || isset( $seen[ $email ] ) ) {
					continue;
				}
				$seen[ $email ] = true;
				$items[]        = array(
					'author'      => (string) $comment->comment_author,
					'post_id'     => (int) $comment->comment_post_ID,
					'comment_id'  => (int) $comment->comment_ID,
					'avatar_hash' => md5( $email ),
				);
				if ( count( $items ) >= $count ) {
					break;
				}
			}
			set_transient( 'tobpress_readers_' . $count, $items, HOUR_IN_SECONDS );
		}
		if ( ! $items ) {
			return;
		}
		$title = isset( $instance['title'] ) && '' !== $instance['title'] ? $instance['title'] : __( '读者墙', 'tobpress' );
		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput
		echo $args['before_title'] . esc_html( $title ) . $args['after_title']; // phpcs:ignore WordPress.Security.EscapeOutput
		echo '<div class="tb-readers">';
		foreach ( $items as $reader ) {
			$label = $reader['author'] . ' · 《' . get_the_title( $reader['post_id'] ) . '》';
			echo '<a class="tb-reader" href="' . esc_url( get_comment_link( $reader['comment_id'] ) ) . '" title="' . esc_attr( $label ) . '">' . get_avatar( $reader['avatar_hash'], 44, '', '', array( 'class' => 'tb-reader-avatar' ) ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput -- avatar markup is core-generated.
		}
		echo '</div>';
		echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput
	}

	public function form( $instance ) {
		$title = isset( $instance['title'] ) ? $instance['title'] : '';
		$count = isset( $instance['count'] ) ? absint( $instance['count'] ) : 12;
		?>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php esc_html_e( '标题：', 'tobpress' ); ?></label>
			<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" type="text" value="<?php echo esc_attr( $title ); ?>">
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'count' ) ); ?>"><?php esc_html_e( '头像数量：', 'tobpress' ); ?></label>
			<input class="tiny-text" id="<?php echo esc_attr( $this->get_field_id( 'count' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'count' ) ); ?>" type="number" min="4" max="24" value="<?php echo esc_attr( $count ); ?>">
		</p>
		<?php
	}

	public function update( $new, $old ) {
		return array(
			'title' => sanitize_text_field( isset( $new['title'] ) ? $new['title'] : '' ),
			'count' => isset( $new['count'] ) ? absint( $new['count'] ) : 12,
		);
	}
}

class TobPress_Random_Widget extends WP_Widget {
	public function __construct() {
		parent::__construct(
			'tobpress_random',
			__( 'TobPress：随机文章', 'tobpress' ),
			array( 'description' => __( '随机抽取已发布文章，便于读者发现旧文。', 'tobpress' ) )
		);
	}

	public function widget( $args, $instance ) {
		$count = isset( $instance['count'] ) ? max( 1, min( 10, absint( $instance['count'] ) ) ) : 5;
		// ORDER BY RAND() scans and sorts the whole posts table; instead
		// cache the IDs of all published posts for an hour and shuffle
		// in PHP, so old posts are just as likely to surface as new
		// ones. The pool is flushed when a post changes.
		$pool = get_transient( 'tobpress_random_pool' );
		if ( false === $pool || ! is_array( $pool ) ) {
			// IDs only, cached hourly, shuffled in PHP; fetched in
			// batches so no unbounded query.
			$pool  = array();
			$paged = 1;
			do {
				$batch = get_posts(
					array(
						'posts_per_page'      => 100,
						'paged'               => $paged,
						'fields'              => 'ids',
						'post_status'         => 'publish',
						'ignore_sticky_posts' => true,
						'no_found_rows'       => true,
					)
				);
				$pool        = array_merge( $pool, $batch );
				$batch_count = count( $batch );
				$paged++;
			} while ( 100 === $batch_count );
			set_transient( 'tobpress_random_pool', $pool, HOUR_IN_SECONDS );
		}
		if ( ! $pool ) {
			return;
		}
		shuffle( $pool );
		$posts = get_posts(
			array(
				'post__in'            => array_slice( $pool, 0, $count ),
				'orderby'             => 'post__in',
				'posts_per_page'      => $count,
				'post_status'         => 'publish',
				'ignore_sticky_posts' => true,
				'no_found_rows'       => true,
			)
		);
		if ( ! $posts ) {
			return;
		}
		$title = isset( $instance['title'] ) && '' !== $instance['title'] ? $instance['title'] : __( '随机文章', 'tobpress' );
		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput
		echo $args['before_title'] . esc_html( $title ) . $args['after_title']; // phpcs:ignore WordPress.Security.EscapeOutput
		echo '<ul class="tb-mini-list">';
		foreach ( $posts as $post ) { // phpcs:ignore WordPress.WP.GlobalVariablesOverride
			echo '<li><a href="' . esc_url( get_permalink( $post ) ) . '"><span class="tb-mini-title">' . esc_html( get_the_title( $post ) ) . '</span><span class="tb-mini-date">' . esc_html( get_the_date( '', $post ) ) . '</span></a></li>';
		}
		echo '</ul>';
		echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput
	}

	public function form( $instance ) {
		$title = isset( $instance['title'] ) ? $instance['title'] : '';
		$count = isset( $instance['count'] ) ? absint( $instance['count'] ) : 5;
		?>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php esc_html_e( '标题：', 'tobpress' ); ?></label>
			<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" type="text" value="<?php echo esc_attr( $title ); ?>">
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'count' ) ); ?>"><?php esc_html_e( '文章数量：', 'tobpress' ); ?></label>
			<input class="tiny-text" id="<?php echo esc_attr( $this->get_field_id( 'count' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'count' ) ); ?>" type="number" min="1" max="10" value="<?php echo esc_attr( $count ); ?>">
		</p>
		<?php
	}

	public function update( $new, $old ) {
		return array(
			'title' => sanitize_text_field( isset( $new['title'] ) ? $new['title'] : '' ),
			'count' => isset( $new['count'] ) ? absint( $new['count'] ) : 5,
		);
	}
}

class TobPress_Tags_Widget extends WP_Widget {
	public function __construct() {
		parent::__construct(
			'tobpress_tags',
			__( 'TobPress：标签云', 'tobpress' ),
			array( 'description' => __( '胶囊样式标签云，按文章数排序。', 'tobpress' ) )
		);
	}

	public function widget( $args, $instance ) {
		$count = isset( $instance['count'] ) ? max( 5, min( 60, absint( $instance['count'] ) ) ) : 30;
		$cloud = wp_tag_cloud( array( 'smallest' => 0.8125, 'largest' => 0.8125, 'unit' => 'rem', 'format' => 'flat', 'separator' => ' ', 'orderby' => 'count', 'order' => 'DESC', 'number' => $count, 'echo' => false ) );
		if ( ! $cloud ) {
			return;
		}
		$title = isset( $instance['title'] ) && '' !== $instance['title'] ? $instance['title'] : __( '标签云', 'tobpress' );
		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput
		echo $args['before_title'] . esc_html( $title ) . $args['after_title']; // phpcs:ignore WordPress.Security.EscapeOutput
		echo '<div class="tb-tagcloud">' . $cloud . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- tag cloud markup is core-generated with escaped values.
		echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput
	}

	public function form( $instance ) {
		$title = isset( $instance['title'] ) ? $instance['title'] : '';
		$count = isset( $instance['count'] ) ? absint( $instance['count'] ) : 30;
		?>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php esc_html_e( '标题：', 'tobpress' ); ?></label>
			<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" type="text" value="<?php echo esc_attr( $title ); ?>">
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'count' ) ); ?>"><?php esc_html_e( '标签数量：', 'tobpress' ); ?></label>
			<input class="tiny-text" id="<?php echo esc_attr( $this->get_field_id( 'count' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'count' ) ); ?>" type="number" min="5" max="60" value="<?php echo esc_attr( $count ); ?>">
		</p>
		<?php
	}

	public function update( $new, $old ) {
		return array(
			'title' => sanitize_text_field( isset( $new['title'] ) ? $new['title'] : '' ),
			'count' => isset( $new['count'] ) ? absint( $new['count'] ) : 30,
		);
	}
}
