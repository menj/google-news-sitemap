<?php
/**
 * Meta box: Google News per-post exclusion + ping status
 *
 * @package GoogleNewsSitemap
 */

defined( 'WPINC' ) || die;

wp_nonce_field( GNS_BASENAME, '_gns_news_nonce' );

$exclude   = 'private' === $post_status || get_post_meta( $post_id, '_gns_news_exclude', true );
$disabled  = 'private' === $post_status;

// Ping info.
$ping_opts  = (array) get_option( 'gns_ping', array() );
$pinging_on = ! empty( $ping_opts['google'] ) || ! empty( $ping_opts['indexnow'] );
$last_ping  = get_post_meta( $post_id, '_gns_last_ping', true );
$is_pub     = 'publish' === $post_status;
?>
<p>
	<label>
		<input
			type="checkbox"
			name="gns_news_exclude"
			id="gns_news_exclude"
			value="1"
			<?php checked( ! empty( $exclude ) ); ?>
			<?php disabled( $disabled ); ?>
		>
		<?php esc_html_e( 'Exclude from Google News Sitemap', 'google-news-sitemap' ); ?>
	</label>
</p>
<?php if ( $disabled ) : ?>
<p class="description">
	<?php esc_html_e( 'Private posts are always excluded.', 'google-news-sitemap' ); ?>
</p>
<?php endif; ?>

<?php if ( $pinging_on && $is_pub ) : ?>
<hr class="gns-meta-divider">
<div class="gns-ping-status" id="gns-ping-status">
	<?php if ( $last_ping ) : ?>
	<p class="gns-ping-last">
		<span class="dashicons dashicons-yes-alt" aria-hidden="true"></span>
		<?php
		printf(
			/* translators: %s: formatted date/time */
			esc_html__( 'Last pinged: %s', 'google-news-sitemap' ),
			'<time datetime="' . esc_attr( $last_ping ) . '">' . esc_html( get_date_from_gmt( $last_ping, get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ) ) . '</time>'
		);
		?>
	</p>
	<?php else : ?>
	<p class="gns-ping-last gns-ping-none">
		<?php esc_html_e( 'Not yet pinged.', 'google-news-sitemap' ); ?>
	</p>
	<?php endif; ?>

	<button
		type="button"
		class="button button-small gns-manual-ping-btn"
		data-post-id="<?php echo esc_attr( $post_id ); ?>"
		data-nonce="<?php echo esc_attr( wp_create_nonce( 'gns_manual_ping' ) ); ?>"
	>
		<?php esc_html_e( 'Ping now', 'google-news-sitemap' ); ?>
	</button>
	<span class="gns-ping-feedback" id="gns-ping-feedback" aria-live="polite"></span>
</div>
<?php endif; ?>
