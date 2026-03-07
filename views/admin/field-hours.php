<?php
/**
 * Field: Post age window
 *
 * @package GoogleNewsSitemap
 */

defined( 'WPINC' ) || die;

$hours = (int) apply_filters( 'gns_news_hours_old', get_option( 'gns_news_hours', 48 ) );
?>
<fieldset>
	<legend class="screen-reader-text"><?php esc_html_e( 'Post age window', 'google-news-sitemap' ); ?></legend>
	<input
		type="number"
		name="gns_news_hours"
		id="gns_news_hours"
		value="<?php echo esc_attr( $hours ); ?>"
		min="1"
		max="168"
		class="small-text"
	>
	<p class="description">
		<?php esc_html_e( 'Only posts published within this many hours will be included in the sitemap. Google News requires posts to be less than 48 hours old; the maximum allowed here is 168 hours (7 days).', 'google-news-sitemap' ); ?>
	</p>
</fieldset>
