<?php
/**
 * Template Name: 文章归档 (Archives)
 * Template Post Type: page
 *
 * All published posts grouped by year and month, with counts.
 *
 * @package TobPress
 */

get_header();

// Grouped archive data (year => month => title/url/date rows) is cached
// for an hour and flushed whenever a post changes, so this page never
// loads every post object per visit. The list covers all published
// posts (no silent cap), so the headline total and the per-year counts
// always agree with what is listed.
$tobpress_groups = get_transient( 'tobpress_archives_data' );
if ( false === $tobpress_groups || ! is_array( $tobpress_groups ) ) {
	$tobpress_posts  = get_posts(
		array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'posts_per_page'      => -1,
			'orderby'             => 'date',
			'order'               => 'DESC',
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
			'update_post_term_cache' => false,
			'update_post_meta_cache' => false,
		)
	);
	$tobpress_groups = array();
	foreach ( $tobpress_posts as $tobpress_p ) {
		$tobpress_y = get_the_date( 'Y', $tobpress_p );
		$tobpress_m = get_the_date( 'm', $tobpress_p );
		$tobpress_groups[ $tobpress_y ][ $tobpress_m ][] = array(
			'title'   => get_the_title( $tobpress_p ),
			'url'     => get_permalink( $tobpress_p ),
			'date_c'  => get_the_date( 'c', $tobpress_p ),
			'date_md' => get_the_date( 'm-d', $tobpress_p ),
		);
	}
	set_transient( 'tobpress_archives_data', $tobpress_groups, HOUR_IN_SECONDS );
}
$tobpress_total = (int) wp_count_posts( 'post' )->publish;
?>
<div class="tb-wrap">
	<div class="tb-layout">
		<main class="tb-main" id="tb-content">
			<?php
			while ( have_posts() ) :
				the_post();
				?>
				<article id="post-<?php the_ID(); ?>" <?php post_class( 'tb-article' ); ?>>
					<?php tobpress_breadcrumb(); ?>
					<header class="tb-article-head">
						<h1 class="tb-article-title"><?php the_title(); ?></h1>
						<p class="tb-archive-desc">
							<?php
							printf(
								/* translators: %s: total number of published posts. */
								esc_html__( '%s posts in total', 'tobpress' ),
								esc_html( number_format_i18n( $tobpress_total ) )
							);
							?>
						</p>
					</header>
					<div class="tb-content">
						<?php the_content(); ?>
					</div>

					<?php foreach ( $tobpress_groups as $tobpress_y => $tobpress_months ) : ?>
						<h2 class="tb-archive-year">
							<?php echo esc_html( $tobpress_y ); ?>
							<small class="tb-archive-desc">
								<?php
								$tobpress_year_count = 0;
								foreach ( $tobpress_months as $tobpress_list ) {
									$tobpress_year_count += count( $tobpress_list );
								}
								printf(
									/* translators: %s: number of posts in the year. */
									esc_html__( '(%s posts)', 'tobpress' ),
									esc_html( number_format_i18n( $tobpress_year_count ) )
								);
								?>
							</small>
						</h2>
						<?php foreach ( $tobpress_months as $tobpress_m => $tobpress_list ) : ?>
							<h3>
								<?php
								echo esc_html(
									date_i18n(
										'F',
										mktime( 0, 0, 0, (int) $tobpress_m, 1, (int) $tobpress_y )
									)
								);
								?>
							</h3>
							<ul class="tb-archive-list">
								<?php foreach ( $tobpress_list as $tobpress_item ) : ?>
									<li>
										<time datetime="<?php echo esc_attr( $tobpress_item['date_c'] ); ?>"><?php echo esc_html( $tobpress_item['date_md'] ); ?></time>
										<a href="<?php echo esc_url( $tobpress_item['url'] ); ?>"><?php echo esc_html( $tobpress_item['title'] ); ?></a>
									</li>
								<?php endforeach; ?>
							</ul>
						<?php endforeach; ?>
					<?php endforeach; ?>
				</article>
			<?php endwhile; ?>
		</main>
	</div>
</div>
<?php
get_footer();
