<?php
/**
 * A news post (HR News & Updates): the hub article page (0.16) with the news parts (0.17):
 * status and effective date, who is affected, official source, "What Employers Need To Do",
 * official documents, languages ("Also available in") and the email box.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

nh_hub_header();

while ( have_posts() ) :
	the_post();
	$nh_post     = get_post();
	$nh_cats     = get_the_category();
	$nh_cat      = NH_News::category( $nh_post );
	$nh_html     = str_replace( ']]>', ']]&gt;', apply_filters( 'the_content', get_the_content() ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- core filter.
	$nh_toc      = NH_Toc::process( $nh_html );
	$nh_html     = $nh_toc['html'];
	$nh_toc_html = NH_Toc::render( $nh_toc['headings'] );
	$nh_tpl      = NH_App::side_template( $nh_post->ID );
	$nh_id       = $nh_post->ID;
	$nh_date     = NH_News::effective( $nh_id );
	$nh_status   = NH_News::status( $nh_id );
	$nh_affected = (string) get_post_meta( $nh_id, NH_News::AFFECTED, true );
	$nh_source   = (string) get_post_meta( $nh_id, NH_News::SOURCE, true );
	$nh_srclabel = (string) get_post_meta( $nh_id, NH_News::SRC_LABEL, true );
	$nh_actions  = NH_News::actions( $nh_id );
	$nh_docs     = NH_News::docs( $nh_id );
	$nh_sub      = NH_News::subscribe_box();
	$nh_side     = $nh_toc_html || $nh_tpl;
	$nh_facts    = array();
	if ( $nh_date ) {
		$nh_facts[] = array( 'event' === $nh_status ? __( 'Date', 'neurohr-hub' ) : __( 'Effective', 'neurohr-hub' ), esc_html( NH_News::format_date( $nh_date ) ) );
	}
	if ( '' !== $nh_affected ) {
		$nh_facts[] = array( __( 'Who is affected', 'neurohr-hub' ), esc_html( $nh_affected ) );
	}
	if ( '' !== $nh_source ) {
		$nh_host    = preg_replace( '/^www\./', '', (string) wp_parse_url( $nh_source, PHP_URL_HOST ) );
		$nh_facts[] = array( __( 'Source', 'neurohr-hub' ), '<a href="' . esc_url( $nh_source ) . '" target="_blank" rel="noopener">' . esc_html( '' !== $nh_srclabel ? $nh_srclabel : $nh_host ) . ' <span aria-hidden="true">↗</span></a>' );
	}
	?>
	<main id="primary" class="nh-hub nh-single nh-single--post nh-news-single">
		<div class="nh-wrap">
			<div class="nh-single__layout <?php echo $nh_side ? 'has-toc' : ''; ?>">
				<div class="nh-single__main">
					<nav class="nh-breadcrumb nh-breadcrumb--quiet" aria-label="<?php esc_attr_e( 'Breadcrumb', 'neurohr-hub' ); ?>">
						<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'neurohr-hub' ); ?></a>
						<span aria-hidden="true">›</span>
						<a href="<?php echo esc_url( NH_Blog::news_url( $nh_post ) ); ?>"><?php echo esc_html( NH_Blog::label() ); ?></a>
						<?php if ( $nh_cat && (int) get_option( 'page_for_posts' ) ) : ?>
							<span aria-hidden="true">›</span>
							<a href="<?php echo esc_url( get_category_link( $nh_cat ) ); ?>"><?php echo esc_html( $nh_cat->name ); ?></a>
						<?php endif; ?>
					</nav>

					<article <?php post_class( 'nh-article' ); ?>>
						<?php echo NH_Blog::newer_notice( $nh_post->ID ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in method. ?>
						<header class="nh-article__header">
							<?php $nh_chip = NH_News::chip_html( $nh_id ); ?>
							<?php if ( $nh_cat || $nh_chip ) : ?>
								<p class="nh-chiprow">
									<?php if ( $nh_cat ) : ?>
										<a class="nh-topicchip nh-apptopic" href="<?php echo esc_url( get_category_link( $nh_cat ) ); ?>"><?php echo esc_html( $nh_cat->name ); ?></a>
									<?php endif; ?>
									<?php echo $nh_chip; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in method. ?>
								</p>
							<?php endif; ?>
							<h1 class="nh-article__title"><?php the_title(); ?></h1>
							<?php if ( has_excerpt() ) : ?>
								<p class="nh-news-single__lede"><?php echo esc_html( get_the_excerpt() ); ?></p>
							<?php endif; ?>
							<div class="nh-article__meta">
								<span class="nh-article__info">
									<span class="nh-article__date"><?php echo esc_html( get_the_date( 'j M Y' ) ); ?></span>
									<i class="nh-dot" aria-hidden="true"></i>
									<span>
										<?php
										/* translators: %d: minutes */
										echo esc_html( sprintf( _n( '%d min read', '%d min read', NH_Toc::reading_minutes( $nh_post ), 'neurohr-hub' ), NH_Toc::reading_minutes( $nh_post ) ) );
										?>
									</span>
								</span>
								<span class="nh-article__tools"><?php echo NH_App::actions( $nh_post ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in method. ?></span>
							</div>
							<?php echo NH_Lang::versions_bar( $nh_post ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in method. ?>
						</header>

						<?php if ( $nh_facts ) : ?>
							<dl class="nh-news-facts" style="--nh-cols: <?php echo (int) count( $nh_facts ); ?>">
								<?php foreach ( $nh_facts as $nh_fact ) : ?>
									<div><dt><?php echo esc_html( $nh_fact[0] ); ?></dt><dd><?php echo $nh_fact[1]; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above. ?></dd></div>
								<?php endforeach; ?>
							</dl>
						<?php endif; ?>

						<?php if ( $nh_actions ) : ?>
							<section class="nh-news-todo">
								<h2><?php esc_html_e( 'What Employers Need To Do', 'neurohr-hub' ); ?></h2>
								<ul>
									<?php foreach ( $nh_actions as $nh_action ) : ?>
										<li><?php echo esc_html( $nh_action ); ?></li>
									<?php endforeach; ?>
								</ul>
							</section>
						<?php endif; ?>

						<?php if ( $nh_toc_html ) : ?>
							<details class="nh-toc nh-toc--inline">
								<summary><span><?php esc_html_e( 'In This Guide', 'neurohr-hub' ); ?></span><span class="nh-toc__pct" data-nh-pct></span></summary>
								<div class="nh-toc__bar" aria-hidden="true"><i data-nh-bar></i></div>
								<?php echo $nh_toc_html; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in NH_Toc::render. ?>
							</details>
						<?php endif; ?>

						<?php if ( has_post_thumbnail() ) : ?>
							<figure class="nh-article__image"><?php the_post_thumbnail( 'large' ); ?></figure>
						<?php endif; ?>

						<div class="nh-article__content">
							<?php echo $nh_html; // phpcs:ignore WordPress.Security.EscapeOutput -- the_content output. ?>
						</div>

						<?php if ( $nh_docs ) : ?>
							<section class="nh-news-docs">
								<h2><?php esc_html_e( 'Official Documents', 'neurohr-hub' ); ?></h2>
								<ul>
									<?php foreach ( $nh_docs as $nh_doc ) : ?>
										<?php
										$nh_path = (string) wp_parse_url( $nh_doc['url'], PHP_URL_PATH );
										$nh_ext  = strtolower( pathinfo( $nh_path, PATHINFO_EXTENSION ) );
										$nh_file = in_array( $nh_ext, array( 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'jpg', 'jpeg', 'png', 'gif', 'webp' ), true );
										?>
										<li><a href="<?php echo esc_url( $nh_doc['url'] ); ?>" target="_blank" rel="noopener">
											<?php if ( $nh_file ) : ?>
												<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6"/></svg>
											<?php else : ?>
												<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 14a5 5 0 0 0 7 0l3-3a5 5 0 0 0-7-7l-1 1"/><path d="M14 10a5 5 0 0 0-7 0l-3 3a5 5 0 0 0 7 7l1-1"/></svg>
											<?php endif; ?>
											<span><?php echo esc_html( $nh_doc['title'] ); ?></span>
											<small><?php echo esc_html( $nh_file ? strtoupper( $nh_ext ) : (string) preg_replace( '/^www\./', '', (string) wp_parse_url( $nh_doc['url'], PHP_URL_HOST ) ) ); ?> ↗</small>
										</a></li>
									<?php endforeach; ?>
								</ul>
							</section>
						<?php endif; ?>

						<?php $nh_tags = get_the_tags(); ?>
						<?php if ( $nh_tags ) : ?>
							<p class="nh-tags">
								<?php foreach ( $nh_tags as $nh_tag ) : ?>
									<a href="<?php echo esc_url( get_tag_link( $nh_tag ) ); ?>">#<?php echo esc_html( $nh_tag->name ); ?></a>
								<?php endforeach; ?>
							</p>
						<?php endif; ?>

						<?php echo $nh_sub; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in method. The email box, under the article. ?>

						<?php if ( ! is_user_logged_in() ) : ?>
							<div class="nh-sample-cta nh-news-cta">
								<p class="nh-sample-cta__title"><?php esc_html_e( 'Turn the news into action', 'neurohr-hub' ); ?></p>
								<p><?php esc_html_e( 'NeuroHR members get step-by-step HR guides, legal case insights and ready-to-use templates for Malaysian employers. Start with a free account.', 'neurohr-hub' ); ?></p>
								<div class="nh-locked__actions">
									<a class="nh-btn nh-btn--primary" href="<?php echo esc_url( NH_Access::upgrade_url( NH_Access::base_level() ) ); ?>"><?php esc_html_e( 'Create a free account', 'neurohr-hub' ); ?></a>
									<a class="nh-btn" href="<?php echo esc_url( NH_Login::login_url( get_permalink( $nh_post ) ) ); ?>"><?php esc_html_e( 'Log in', 'neurohr-hub' ); ?></a>
								</div>
							</div>
						<?php endif; ?>
					</article>
				</div>

				<?php if ( $nh_side ) : ?>
					<aside class="nh-single__side">
						<div class="nh-single__sticky">
							<?php if ( $nh_toc_html ) : ?>
								<nav class="nh-toc nh-toc--side" aria-label="<?php esc_attr_e( 'Table of contents', 'neurohr-hub' ); ?>">
									<p class="nh-toc__title"><?php esc_html_e( 'In This Guide', 'neurohr-hub' ); ?> <span class="nh-toc__pct" data-nh-pct></span></p>
									<div class="nh-toc__bar" aria-hidden="true"><i data-nh-bar></i></div>
									<?php echo $nh_toc_html; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in NH_Toc::render. ?>
								</nav>
							<?php endif; ?>
							<?php echo $nh_tpl; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in method. ?>
						</div>
					</aside>
				<?php endif; ?>
			</div>

			<?php echo NH_Related::render_sections( $nh_post->ID ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in method. Hub guides and templates picked for this post. ?>

			<?php $nh_more = NH_Blog::more_news( $nh_post->ID, 4 ); // Same tags / categories first; phones show 3. ?>
			<?php if ( $nh_more['posts'] ) : ?>
				<section class="nh-related nh-related--news nh-more-news">
					<h2 class="nh-section__title"><?php echo esc_html( $nh_more['related'] ? __( 'Related News', 'neurohr-hub' ) : __( 'More News', 'neurohr-hub' ) ); ?></h2>
					<div class="nh-panel nh-mrows">
						<?php foreach ( $nh_more['posts'] as $nh_item ) : ?>
							<?php NH_Blog::render_more_row( $nh_item ); ?>
						<?php endforeach; ?>
					</div>
					<?php echo NH_Blog::see_all_link( $nh_post->ID ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in method. ?>
				</section>
			<?php endif; ?>
		</div>
	</main>
	<?php
	echo NH_App::template_bar( $nh_post->ID ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in method.
	echo '<div class="nh-readbar" aria-hidden="true"><i data-nh-read></i></div>';
	echo '<button type="button" class="nh-totop" data-nh-totop hidden aria-label="' . esc_attr__( 'Back to top', 'neurohr-hub' ) . '"><svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 19V5M5 12l7-7 7 7"/></svg></button>';
	if ( $nh_toc_html ) {
		NH_Toc::print_script();
	}
endwhile;

nh_hub_footer();
