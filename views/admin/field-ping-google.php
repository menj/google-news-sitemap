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
<label class="gns-toggle">
	<input
		type="checkbox"
		name="gns_ping[google]"
		id="gns_ping_google"
		value="1"
		<?php checked( $enabled ); ?>
	>
	<span class="gns-toggle__track" aria-hidden="true"><span class="gns-toggle__thumb"></span></span>
	<span class="gns-toggle__label">
		<?php esc_html_e( 'Notify Google when a post is published', 'google-news-sitemap' ); ?>
		<span class="gns-toggle__sublabel"><?php esc_html_e( 'Sends a ping to google.com/ping at shutdown — never delays the post-save request.', 'google-news-sitemap' ); ?></span>
	</span>
</label>
