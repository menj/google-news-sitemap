<?php
/**
 * Field: Ping — Google
 *
 * @package GoogleNewsSitemap
 */

defined( 'WPINC' ) || die;

$ping_opts = (array) get_option( 'gns_ping', array() );
$enabled   = ! empty( $ping_opts['google'] );
?>
<fieldset>
	<legend class="screen-reader-text"><?php esc_html_e( 'Google sitemap ping', 'google-news-sitemap' ); ?></legend>
	<label class="gns-checkbox-label">
		<input
			type="checkbox"
			name="gns_ping[google]"
			id="gns_ping_google"
			value="1"
			<?php checked( $enabled ); ?>
		>
		<?php esc_html_e( 'Notify Google when a post is published', 'google-news-sitemap' ); ?>
	</label>
	<p class="description">
		<?php esc_html_e( 'Sends a ping to Google\'s sitemap submission endpoint (google.com/ping) immediately after a news post is published so Google can crawl it faster.', 'google-news-sitemap' ); ?>
	</p>
</fieldset>
