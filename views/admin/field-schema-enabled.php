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
<label class="gns-toggle">
	<input
		type="checkbox"
		name="gns_schema[enabled]"
		id="gns_schema_enabled"
		value="1"
		<?php checked( $enabled ); ?>
	>
	<span class="gns-toggle__track" aria-hidden="true"><span class="gns-toggle__thumb"></span></span>
	<span class="gns-toggle__label">
		<?php esc_html_e( 'Inject NewsArticle JSON-LD into singular post pages', 'google-news-sitemap' ); ?>
		<span class="gns-toggle__sublabel"><?php esc_html_e( 'Adds structured data to help Google surface content in News and Top Stories.', 'google-news-sitemap' ); ?></span>
	</span>
</label>
