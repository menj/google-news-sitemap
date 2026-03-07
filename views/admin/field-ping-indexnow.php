<?php
/**
 * Field: Ping — IndexNow
 *
 * @package GoogleNewsSitemap
 */

defined( 'WPINC' ) || die;

$ping_opts = (array) get_option( 'gns_ping', array() );
$enabled   = ! empty( $ping_opts['indexnow'] );
$api_key   = ! empty( $ping_opts['indexnow_key'] ) ? $ping_opts['indexnow_key'] : '';
?>
<label class="gns-toggle">
	<input
		type="checkbox"
		name="gns_ping[indexnow]"
		id="gns_ping_indexnow"
		value="1"
		<?php checked( $enabled ); ?>
	>
	<span class="gns-toggle__track" aria-hidden="true"><span class="gns-toggle__thumb"></span></span>
	<span class="gns-toggle__label">
		<?php esc_html_e( 'Enable IndexNow submissions', 'google-news-sitemap' ); ?>
		<span class="gns-toggle__sublabel"><?php esc_html_e( 'Notifies Bing, Yandex, and participating engines instantly.', 'google-news-sitemap' ); ?></span>
	</span>
</label>

<div class="gns-indexnow-key" id="gns-indexnow-key-wrap" style="<?php echo $enabled ? '' : 'display:none'; ?>">
	<label for="gns_ping_indexnow_key" class="gns-sub-label">
		<?php esc_html_e( 'API Key', 'google-news-sitemap' ); ?>
	</label>
	<div class="gns-key-row">
		<input
			type="text"
			name="gns_ping[indexnow_key]"
			id="gns_ping_indexnow_key"
			value="<?php echo esc_attr( $api_key ); ?>"
			class="regular-text gns-mono"
			placeholder="<?php esc_attr_e( 'Paste or generate a key…', 'google-news-sitemap' ); ?>"
			autocomplete="off"
			spellcheck="false"
		>
		<button type="button" class="button button-secondary" id="gns-generate-indexnow-key">
			<?php esc_html_e( 'Generate', 'google-news-sitemap' ); ?>
		</button>
		<button type="button" class="button button-secondary" id="gns-copy-indexnow-key" <?php echo $api_key ? '' : 'disabled'; ?>>
			<?php esc_html_e( 'Copy', 'google-news-sitemap' ); ?>
		</button>
	</div>
	<p class="description">
		<?php
		printf(
			/* translators: %s: IndexNow docs link */
			esc_html__( 'Your key must also be published at %s. %sLearn more%s', 'google-news-sitemap' ),
			'<code>' . esc_html( trailingslashit( home_url() ) ) . esc_html( $api_key ?: '{your-key}' ) . '.txt</code>',
			'<a href="https://www.indexnow.org/documentation" target="_blank" rel="noopener noreferrer">',
			'</a>'
		);
		?>
	</p>
</div>
