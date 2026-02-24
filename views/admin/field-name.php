<?php
/**
 * Field: Publication name
 *
 * @package GoogleNewsSitemap
 */

defined( 'WPINC' ) || die;

$options  = (array) get_option( 'gns_news_tags', array() );
$name     = ! empty( $options['name'] ) ? $options['name'] : '';
$override = defined( 'GNS_PUBLICATION_NAME' ) && GNS_PUBLICATION_NAME;

if ( $override ) {
	$name = GNS_PUBLICATION_NAME;
}
?>
<fieldset>
	<legend class="screen-reader-text"><?php esc_html_e( 'Publication name', 'google-news-sitemap' ); ?></legend>
	<input
		type="text"
		name="gns_news_tags[name]"
		id="gns_news_name"
		value="<?php echo esc_attr( $name ); ?>"
		class="regular-text"
		placeholder="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>"
		<?php disabled( $override ); ?>
	>
	<p class="description">
		<?php printf(
			/* translators: %s: link to General Settings */
			esc_html__( 'Defaults to your %s if left blank.', 'google-news-sitemap' ),
			'<a href="' . esc_url( admin_url( 'options-general.php' ) ) . '">' . esc_html__( 'Site Title', 'google-news-sitemap' ) . '</a>'
		); ?>
		<?php if ( $override ) : ?>
			<em><?php esc_html_e( 'This value is overridden by the GNS_PUBLICATION_NAME constant.', 'google-news-sitemap' ); ?></em>
		<?php endif; ?>
	</p>
</fieldset>
