<?php
/**
 * Field: Schema — Publisher logo URL
 *
 * @package GoogleNewsSitemap
 */

defined( 'WPINC' ) || die;

$schema_opts = (array) get_option( 'gns_schema', array() );
$logo_url    = ! empty( $schema_opts['logo_url'] ) ? $schema_opts['logo_url'] : '';

// Suggest the site icon if no logo is saved yet.
$placeholder = '';
if ( ! $logo_url ) {
	$site_icon = get_site_icon_url( 512 );
	if ( $site_icon ) {
		$placeholder = $site_icon;
	}
}
?>
<fieldset>
	<legend class="screen-reader-text"><?php esc_html_e( 'Publisher logo', 'google-news-sitemap' ); ?></legend>
	<input
		type="url"
		name="gns_schema[logo_url]"
		id="gns_schema_logo_url"
		value="<?php echo esc_attr( $logo_url ); ?>"
		class="large-text"
		placeholder="<?php echo esc_attr( $placeholder ?: 'https://example.com/logo.png' ); ?>"
	>
	<p class="description">
		<?php esc_html_e( 'Full URL to your publication\'s logo. Google recommends a rectangular image (max 600 × 60 px) on a white or transparent background. Included in the publisher object of the JSON-LD output.', 'google-news-sitemap' ); ?>
		<?php if ( $placeholder && ! $logo_url ) : ?>
			<br><em>
			<?php
			printf(
				/* translators: %s: site icon URL */
				esc_html__( 'Your current Site Icon (%s) will be used if this field is left blank.', 'google-news-sitemap' ),
				'<a href="' . esc_url( $placeholder ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $placeholder ) . '</a>'
			);
			?>
			</em>
		<?php endif; ?>
	</p>
</fieldset>
