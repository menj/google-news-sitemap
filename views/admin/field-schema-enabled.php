<?php
/**
 * Field: Schema — Enable JSON-LD
 *
 * @package GoogleNewsSitemap
 */

defined( 'WPINC' ) || die;

$schema_opts = (array) get_option( 'gns_schema', array() );
$enabled     = ! empty( $schema_opts['enabled'] );
?>
<fieldset>
	<legend class="screen-reader-text"><?php esc_html_e( 'Schema markup', 'google-news-sitemap' ); ?></legend>
	<label class="gns-checkbox-label">
		<input
			type="checkbox"
			name="gns_schema[enabled]"
			id="gns_schema_enabled"
			value="1"
			<?php checked( $enabled ); ?>
		>
		<?php esc_html_e( 'Inject NewsArticle JSON-LD into singular post pages', 'google-news-sitemap' ); ?>
	</label>
	<p class="description">
		<?php esc_html_e( 'Adds structured data to help Google understand your content and surface it in News and Top Stories carousels.', 'google-news-sitemap' ); ?>
	</p>
</fieldset>
