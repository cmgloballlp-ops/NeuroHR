<?php
/**
 * Section home: /knowledge/, /legal-case-insights/, /faq/
 * 0.18: hero with "26 ARTICLES · UPDATED 13 DEC 2026", (phones: section chips), search with
 * All · EN · 中文 on the same row, then: Latest (3 cards; phones: one big card) and Browse by
 * Topic (masonry) — or, with fewer than 6 items, one simple list; with none, Coming Soon.
 * FAQ: the questions.
 * The Knowledge Hub home can be replaced by a page chosen in Settings → General.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$nh_section = NH_Sections::current();
$nh_custom  = 'knowledge' === $nh_section ? NH_Display::custom_home_page() : 0;

nh_hub_header();
?>
<main id="primary" class="nh-hub nh-section-home nh-section--<?php echo esc_attr( $nh_section ); ?>">
	<?php if ( $nh_custom ) : ?>
		<?php echo NH_Display::render_custom_home( $nh_custom ); // phpcs:ignore WordPress.Security.EscapeOutput -- page builder / the_content output. ?>
	<?php else : ?>
		<div class="nh-wrap">
			<?php echo NH_Display::render_hero( $nh_section ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in method. ?>
			<?php echo NH_App::phone_chips( $nh_section ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in method. Phones (NeuroHR App). ?>
			<div class="nh-section-home__search">
				<?php echo NH_Display::search_box( $nh_section ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in method. ?>
				<?php echo NH_Lang::switcher( $nh_section ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in method. ?>
			</div>
			<?php
			$nh_stats = NH_Display::section_stats( $nh_section );
			if ( NH_Sections::is_faq( $nh_section ) ) {
				echo NH_Faq::render_section(); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in method.
			} elseif ( ! $nh_stats['count'] && ! NH_Lang::filter() ) {
				echo NH_Display::coming_soon( $nh_section ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in method.
			} elseif ( $nh_stats['count'] < 6 ) {
				echo NH_Display::section_list( $nh_section ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in method.
			} else {
				echo NH_App::phone_feature( $nh_section ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in method. Phones: one big Latest card.
				echo NH_Display::latest_cards( $nh_section ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in method. Computers: 3 cards.
				echo '<div class="nh-sechead" id="nh-browse"><h2>' . esc_html__( 'Browse by Topic', 'neurohr-hub' ) . '</h2></div>';
				echo NH_Display::topic_cards( $nh_section ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in method.
			}
			?>
		</div>
	<?php endif; ?>
</main>
<?php
nh_hub_footer();
