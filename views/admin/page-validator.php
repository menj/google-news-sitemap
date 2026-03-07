<?php
/**
 * Google News Sitemap — Validator Tab
 *
 * Renders the on-demand feed validator UI.
 * Results are fetched via AJAX and rendered by admin.js.
 *
 * @package GoogleNewsSitemap
 */

defined( 'WPINC' ) || die;
?>
<div class="gns-card">
	<div class="gns-card__header">
		<h2 class="gns-card__title"><?php esc_html_e( 'Feed Validator', 'google-news-sitemap' ); ?></h2>
		<p class="gns-card__desc">
			<?php
			printf(
				/* translators: %s: sitemap URL */
				esc_html__( 'Validates %s against Google News Sitemap requirements.', 'google-news-sitemap' ),
				'<a href="' . esc_url( gns()->sitemap_news->get_sitemap_url() ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( gns()->sitemap_news->get_sitemap_url() ) . '</a>'
			);
			?>
		</p>
	</div>
	<div class="gns-card__body">

		<div class="gns-validator-trigger">
			<button type="button" id="gns-run-validator" class="button button-primary">
				<span class="dashicons dashicons-search" aria-hidden="true"></span>
				<?php esc_html_e( 'Validate feed', 'google-news-sitemap' ); ?>
			</button>
			<span class="gns-validator-spinner spinner" id="gns-validator-spinner"></span>
		</div>

		<div id="gns-validator-results" class="gns-validator-results" aria-live="polite" hidden>

			<div class="gns-validator-summary" id="gns-validator-summary"></div>

			<div class="gns-checklist" id="gns-checklist" role="list"></div>

		</div>

	</div>
</div>
