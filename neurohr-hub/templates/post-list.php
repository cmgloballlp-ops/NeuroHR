<?php
/**
 * HR News & Updates list — news design (0.17): the posts page, a category or tag, a news
 * search (?q=) and later pages. Latest story large on page 1, the rest as cards, category
 * chips, search with results while typing, Language switch, Key Dates and the email box.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$nh_label   = NH_Blog::label();
$nh_keyword = NH_Blog::keyword();
$nh_search  = '' !== $nh_keyword;
$nh_is_home = NH_Blog::is_home_page();
$nh_term    = ( is_category() || is_tag() ) ? get_queried_object() : null;
if ( $nh_search ) {
	/* translators: %s: search words */
	$nh_title = sprintf( __( 'Results for "%s"', 'neurohr-hub' ), $nh_keyword );
	$nh_desc  = '';
} elseif ( $nh_term ) {
	$nh_title = $nh_term->name;
	$nh_desc  = '' !== trim( (string) $nh_term->description ) ? '<p>' . esc_html( wp_strip_all_tags( $nh_term->description ) ) . '</p>' : '';
} else {
	$nh_title = $nh_label;
	$nh_desc  = '' !== NH_Blog::intro() ? '<p>' . esc_html( NH_Blog::intro() ) . '</p>' : '';
}
$nh_paged    = max( 1, (int) get_query_var( 'paged' ) );
$nh_featured = ! $nh_search && 1 === $nh_paged;
$nh_cats     = NH_Blog::categories();
$nh_side     = NH_Blog::key_dates_box() . NH_News::subscribe_box();
$nh_found    = (int) $GLOBALS['wp_query']->found_posts;

nh_hub_header();
?>
<main id="primary" class="nh-hub nh-news nh-section--news<?php echo $nh_is_home ? ' nh-news--home' : ''; ?>">
	<div class="nh-wrap">
		<nav class="nh-breadcrumb nh-breadcrumb--quiet" aria-label="<?php esc_attr_e( 'Breadcrumb', 'neurohr-hub' ); ?>">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'neurohr-hub' ); ?></a>
			<?php if ( $nh_term || $nh_search ) : ?>
				<span aria-hidden="true">›</span>
				<a href="<?php echo esc_url( NH_Blog::news_url() ); ?>"><?php echo esc_html( $nh_label ); ?></a>
			<?php endif; ?>
			<span aria-hidden="true">›</span>
			<span class="nh-breadcrumb__current" aria-current="page"><?php echo esc_html( $nh_title ); ?></span>
		</nav>

		<header class="nh-news-head">
			<div class="nh-news-head__text">
				<h1 class="nh-news-head__title"><?php echo esc_html( $nh_title ); ?></h1>
				<?php if ( $nh_desc ) : ?>
					<div class="nh-news-head__desc"><?php echo wp_kses_post( $nh_desc ); ?></div>
				<?php endif; ?>
				<?php if ( $nh_search ) : ?>
					<p class="nh-news-head__meta"><?php echo esc_html( sprintf( /* translators: %d: number of results */ _n( '%d result', '%d results', $nh_found, 'neurohr-hub' ), $nh_found ) ); ?></p>
				<?php endif; ?>
			</div>
			<div class="nh-news-head__tools">
				<?php echo NH_Lang::switcher( 'news' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside. ?>
				<div class="nh-news-search"><?php echo NH_Blog::search_box( $nh_keyword ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in method; results while typing. ?></div>
			</div>
		</header>

		<?php
		if ( $nh_is_home ) {
			echo NH_App::phone_extras( 'news' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in method. Shown on phones by NeuroHR App.
		}
		?>
		<?php if ( $nh_cats ) : ?>
			<nav class="nh-news-chips" aria-label="<?php esc_attr_e( 'Categories', 'neurohr-hub' ); ?>">
				<a class="<?php echo ( ! $nh_term && ! $nh_search ) ? 'is-active' : ''; ?>" href="<?php echo esc_url( NH_Lang::keep_filter( NH_Blog::news_url() ) ); ?>"<?php echo ( ! $nh_term && ! $nh_search ) ? ' aria-current="page"' : ''; ?>><?php esc_html_e( 'All', 'neurohr-hub' ); ?></a>
				<?php foreach ( $nh_cats as $nh_cat ) : ?>
					<?php $nh_on = ! $nh_search && $nh_term && 'category' === $nh_term->taxonomy && (int) $nh_term->term_id === (int) $nh_cat->term_id; ?>
					<a class="<?php echo $nh_on ? 'is-active' : ''; ?>" href="<?php echo esc_url( NH_Lang::keep_filter( get_category_link( $nh_cat ) ) ); ?>"<?php echo $nh_on ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $nh_cat->name ); ?></a>
				<?php endforeach; ?>
			</nav>
		<?php endif; ?>

		<div class="nh-news-layout<?php echo $nh_side ? ' has-side' : ''; ?>">
			<div class="nh-news-main">
				<?php if ( have_posts() ) : ?>
					<?php
					$nh_first = true;
					$nh_open  = false;
					while ( have_posts() ) :
						the_post();
						if ( $nh_first && $nh_featured ) {
							NH_Blog::render_featured( get_post() );
							$nh_first = false;
							continue;
						}
						if ( ! $nh_open ) {
							echo '<div class="nh-news-grid">';
							$nh_open = true;
						}
						NH_Blog::render_card( get_post() );
						$nh_first = false;
					endwhile;
					if ( $nh_open ) {
						echo '</div>';
					}
					the_posts_pagination(
						array(
							'class'     => 'nh-pagination',
							'prev_text' => __( 'Newer News', 'neurohr-hub' ),
							'next_text' => __( 'Older News', 'neurohr-hub' ),
						)
					);
					?>
				<?php elseif ( NH_Lang::filter() ) : ?>
					<?php echo NH_Lang::empty_state( __( 'news', 'neurohr-hub' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in method. ?>
				<?php else : ?>
					<div class="nh-panel nh-empty-state">
						<p class="nh-empty-state__title"><?php echo esc_html( $nh_search ? __( 'No news found', 'neurohr-hub' ) : __( 'No news yet', 'neurohr-hub' ) ); ?></p>
						<?php if ( $nh_search || $nh_term ) : ?>
							<a class="nh-btn" href="<?php echo esc_url( NH_Blog::news_url() ); ?>"><?php echo esc_html( sprintf( /* translators: %s: section name */ __( 'Back to %s', 'neurohr-hub' ), $nh_label ) ); ?></a>
						<?php endif; ?>
					</div>
				<?php endif; ?>
			</div>
			<?php if ( $nh_side ) : ?>
				<aside class="nh-news-side">
					<?php echo $nh_side; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside. ?>
				</aside>
			<?php endif; ?>
		</div>
	</div>
</main>
<?php
nh_hub_footer();
