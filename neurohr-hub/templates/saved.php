<?php
/**
 * Saved resources of the logged-in member (/knowledge/saved/).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

nh_hub_header();
?>
<main id="primary" class="nh-hub nh-section-list nh-section--saved">
	<div class="nh-wrap nh-wrap--list">
		<?php
		// 0.18.2: one row per item — "HR NEWS & UPDATE · 13 Dec 2026", the title over the full width,
		// a small bookmark (tap: removed, with Undo) and share. Filter chips when items are of several kinds.
		$nh_rows  = array();
		$nh_kinds = array();
		while ( have_posts() ) {
			the_post();
			$nh_p = get_post();
			if ( 'post' === $nh_p->post_type ) {
				$nh_k = 'news';
				$nh_l = NH_Blog::label();
			} else {
				$nh_k = NH_Sections::of_post( $nh_p );
				$nh_l = NH_Sections::get( $nh_k )['label'] ?? '';
			}
			$nh_kinds[ $nh_k ] = $nh_l;
			$nh_rows[]         = array( $nh_p, $nh_k, $nh_l );
		}
		$nh_count = NH_App::saved_ids() ? count( $nh_rows ) : 0;
		?>
		<header class="nh-list-head nh-saved-head">
			<div>
				<h1 class="nh-list-head__title"><?php esc_html_e( 'Saved', 'neurohr-hub' ); ?></h1>
				<p class="nh-list-head__meta" data-nh-saved-count data-one="<?php esc_attr_e( '1 saved', 'neurohr-hub' ); ?>" data-many="<?php esc_attr_e( '%d saved', 'neurohr-hub' ); ?>">
					<?php
					if ( $nh_count ) {
						/* translators: %d: number of saved items */
						echo '<strong>' . esc_html( sprintf( _n( '%d saved', '%d saved', $nh_count, 'neurohr-hub' ), $nh_count ) ) . '</strong> · ';
					}
					esc_html_e( 'Guides, cases, templates and news you saved for later.', 'neurohr-hub' );
					?>
				</p>
			</div>
		</header>
		<?php if ( $nh_count ) : ?>
			<?php if ( count( $nh_kinds ) > 1 && $nh_count >= 4 ) : ?>
				<nav class="nh-saved-filter" aria-label="<?php esc_attr_e( 'Show', 'neurohr-hub' ); ?>">
					<button type="button" class="is-on" data-nh-saved-filter=""><?php esc_html_e( 'All', 'neurohr-hub' ); ?></button>
					<?php foreach ( $nh_kinds as $nh_k => $nh_l ) : ?>
						<button type="button" data-nh-saved-filter="<?php echo esc_attr( $nh_k ); ?>"><?php echo esc_html( $nh_l ); ?></button>
					<?php endforeach; ?>
				</nav>
			<?php endif; ?>
			<div class="nh-panel nh-srows">
				<?php foreach ( $nh_rows as $nh_r ) : ?>
					<?php list( $nh_p, $nh_k, $nh_l ) = $nh_r; ?>
					<div class="nh-srow" data-nh-saved-row data-kind="<?php echo esc_attr( $nh_k ); ?>">
						<a class="nh-srow__main" href="<?php echo esc_url( get_permalink( $nh_p ) ); ?>">
							<span class="nh-imeta"><span class="nh-imeta__cat"><?php echo esc_html( $nh_l ); ?></span><span aria-hidden="true">·</span><time datetime="<?php echo esc_attr( get_the_date( 'Y-m-d', $nh_p ) ); ?>"><?php echo esc_html( get_the_date( 'j M Y', $nh_p ) ); ?></time><?php echo NH_Review::badge( $nh_p ) . NH_Lang::badge( $nh_p ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in methods. ?></span>
							<span class="nh-srow__t"><?php echo esc_html( get_the_title( $nh_p ) ); ?></span>
							<?php if ( is_user_logged_in() && ! NH_Access::can_view( $nh_p ) ) : ?>
								<span class="nh-srow__lock">&#128274; <?php echo esc_html( nh_hub_level_label( NH_Access::get_post_level( $nh_p ) ) ); ?></span>
							<?php endif; ?>
						</a>
						<?php echo NH_App::actions( $nh_p ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in method. ?>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
		<div class="nh-panel nh-empty-state" data-nh-saved-empty<?php echo $nh_count ? ' hidden' : ''; ?>>
			<p class="nh-empty-state__title"><?php esc_html_e( 'Nothing saved yet', 'neurohr-hub' ); ?></p>
			<p><?php esc_html_e( 'Tap the bookmark on any guide, case, template or news to keep it here.', 'neurohr-hub' ); ?></p>
			<a class="nh-btn" href="<?php echo esc_url( NH_Rewrite::url( 'knowledge' ) ); ?>"><?php esc_html_e( 'Browse the Knowledge Hub', 'neurohr-hub' ); ?></a>
		</div>
	</div>
</main>
<?php
nh_hub_footer();
