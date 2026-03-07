<?php
/**
 * Meta box: Google News per-post exclusion + embargo + ping status
 *
 * @package GoogleNewsSitemap
 */

defined( 'WPINC' ) || die;

wp_nonce_field( GNS_BASENAME, '_gns_news_nonce' );

$exclude   = 'private' === $post_status || get_post_meta( $post_id, '_gns_news_exclude', true );
$disabled  = 'private' === $post_status;

// Embargo.
$embargo_val    = \GNS\Embargo::get( $post_id );
$embargo_active = \GNS\Embargo::is_active( $post_id );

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

<hr class="gns-meta-divider">

<div class="gns-embargo-wrap">
	<label class="gns-embargo-label" for="gns_embargo_until">
		<?php esc_html_e( 'Embargo until (UTC)', 'google-news-sitemap' ); ?>
	</label>
	<p class="description gns-embargo-desc">
		<?php esc_html_e( 'Suppress this post from the sitemap and pings until the specified date and time. Leave blank for no embargo.', 'google-news-sitemap' ); ?>
	</p>
	<div class="gns-embargo-controls">
		<input
			type="datetime-local"
			name="gns_embargo_until"
			id="gns_embargo_until"
			class="gns-embargo-input"
			value="<?php echo esc_attr( $embargo_val ); ?>"
		>
		<button type="button" class="button button-small gns-embargo-clear-btn" id="gns-embargo-clear"<?php echo $embargo_val ? '' : ' style="display:none"'; ?>>
			<?php esc_html_e( 'Clear', 'google-news-sitemap' ); ?>
		</button>
	</div>
	<p class="gns-embargo-status<?php echo $embargo_active ? ' gns-embargo-status--active' : ( $embargo_val ? ' gns-embargo-status--lifted' : ' gns-embargo-status--none' ); ?>" id="gns-embargo-status">
		<?php if ( $embargo_active ) : ?>
		<span class="dashicons dashicons-lock" aria-hidden="true"></span>
		<?php
		printf(
			/* translators: %s: embargo lift datetime */
			esc_html__( 'Active — feed suppressed until %s UTC', 'google-news-sitemap' ),
			'<strong>' . esc_html( $embargo_val ) . '</strong>'
		);
		?>
		<?php elseif ( $embargo_val ) : ?>
		<span class="dashicons dashicons-unlock" aria-hidden="true"></span>
		<?php esc_html_e( 'Embargo has lifted — post is in feed.', 'google-news-sitemap' ); ?>
		<?php else : ?>
		<?php esc_html_e( 'No embargo set.', 'google-news-sitemap' ); ?>
		<?php endif; ?>
	</p>
</div>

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
		<?php disabled( $embargo_active ); ?>
		<?php if ( $embargo_active ) : ?>title="<?php esc_attr_e( 'Cannot ping while embargo is active.', 'google-news-sitemap' ); ?>"<?php endif; ?>
	>
		<?php esc_html_e( 'Ping now', 'google-news-sitemap' ); ?>
	</button>
	<?php if ( $embargo_active ) : ?>
	<p class="description gns-ping-embargo-note">
		<?php esc_html_e( 'Pings are suppressed while embargo is active.', 'google-news-sitemap' ); ?>
	</p>
	<?php endif; ?>
	<span class="gns-ping-feedback" id="gns-ping-feedback" aria-live="polite"></span>
</div>
<?php endif; ?>
