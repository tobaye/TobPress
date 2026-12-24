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

// Grouped archive data (year => month => rows) comes from
// tobpress_archives_data(): batched build, single-flight cache,
// flushed whenever a post changes.
$tobpress_groups = tobpress_archives_data();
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
