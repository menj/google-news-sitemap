<?php
/**
 * Google News Sitemap — Settings Page
 *
 * Uses a card-based layout with direct template includes.
 * settings_fields() provides nonce/action; sanitization runs via register_setting().
 *
 * @package GoogleNewsSitemap
 */

defined( 'WPINC' ) || die;

$tabs = array(
	'general'  => array( 'label' => __( 'General', 'google-news-sitemap' ),  'icon' => 'dashicons-admin-settings' ),
	'pinging'  => array( 'label' => __( 'Pinging', 'google-news-sitemap' ),  'icon' => 'dashicons-rss' ),
	'schema'   => array( 'label' => __( 'Schema', 'google-news-sitemap' ),   'icon' => 'dashicons-editor-code' ),
	'advanced'  => array( 'label' => __( 'Advanced', 'google-news-sitemap' ),  'icon' => 'dashicons-admin-tools' ),
	'ping-log'  => array( 'label' => __( 'Ping Log', 'google-news-sitemap' ),  'icon' => 'dashicons-list-view' ),
	'validator' => array( 'label' => __( 'Validator', 'google-news-sitemap' ), 'icon' => 'dashicons-yes-alt' ),
);
?>
<div class="wrap gns-root">

	<?php settings_errors(); ?>

	<!-- Header -->
	<div class="gns-header">
		<svg class="gns-header__icon" viewBox="0 0 24 24" fill="none" aria-hidden="true" focusable="false">
			<path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 14H9V8h2v8zm4 0h-2V8h2v8z" fill="currentColor"/>
		</svg>
		<div class="gns-header__text">
			<h1 class="gns-header__title"><?php esc_html_e( 'Google News Sitemap', 'google-news-sitemap' ); ?></h1>
			<p class="gns-header__desc"><?php esc_html_e( 'Optimise your site for Google News indexing and Top Stories.', 'google-news-sitemap' ); ?></p>
		</div>
		<div class="gns-header__actions">
			<?php
			$sitemap_url = gns()->sitemap_news->get_sitemap_url();
			printf(
				'<a class="gns-view-link" href="%s" target="_blank" rel="noopener noreferrer">%s <span class="dashicons dashicons-external" aria-hidden="true"></span></a>',
				esc_url( $sitemap_url ),
				esc_html__( 'View sitemap', 'google-news-sitemap' )
			);
			?>
		</div>
	</div>

	<!-- Tab navigation -->
	<?php do_action( 'gns_before_settings_tabs' ); ?>
	<nav class="gns-tab-nav" aria-label="<?php esc_attr_e( 'Settings sections', 'google-news-sitemap' ); ?>">
		<?php foreach ( $tabs as $slug => $tab ) : ?>
		<a
			class="gns-tab<?php echo $slug === $active_tab ? ' gns-tab--active' : ''; ?>"
			href="<?php echo esc_url( admin_url( 'options-general.php?page=gns_news&tab=' . $slug ) ); ?>"
			<?php echo $slug === $active_tab ? 'aria-current="page"' : ''; ?>
		>
			<span class="dashicons <?php echo esc_attr( $tab['icon'] ); ?>" aria-hidden="true"></span>
			<?php echo esc_html( $tab['label'] ); ?>
		</a>
		<?php endforeach; ?>
	</nav>

	<!-- Settings form -->
	<!-- Settings form (hidden on Validator and Ping Log tabs) -->
	<?php if ( 'validator' !== $active_tab && 'ping-log' !== $active_tab ) : ?>
	<div class="gns-settings-body">
		<form id="gns-settings-form" method="post" action="options.php">
			<?php settings_fields( 'gns_news_' . $active_tab ); ?>

			<?php if ( 'general' === $active_tab ) : ?>

				<div class="gns-card">
					<div class="gns-card__header">
						<h2 class="gns-card__title"><?php esc_html_e( 'Publication', 'google-news-sitemap' ); ?></h2>
						<p class="gns-card__desc"><?php esc_html_e( 'How your publication appears in the News sitemap feed.', 'google-news-sitemap' ); ?></p>
					</div>
					<div class="gns-card__body">
						<div class="gns-field">
							<div class="gns-field__label">
								<label for="gns_news_name"><?php esc_html_e( 'Publication name', 'google-news-sitemap' ); ?></label>
							</div>
							<div class="gns-field__control">
								<?php include GNS_DIR . '/views/admin/field-name.php'; ?>
							</div>
						</div>
					</div>
				</div>

				<div class="gns-card">
					<div class="gns-card__header">
						<h2 class="gns-card__title"><?php esc_html_e( 'Content', 'google-news-sitemap' ); ?></h2>
						<p class="gns-card__desc"><?php esc_html_e( 'Which content is included in the sitemap feed.', 'google-news-sitemap' ); ?></p>
					</div>
					<div class="gns-card__body">
						<div class="gns-field">
							<div class="gns-field__label">
								<?php esc_html_e( 'Post types', 'google-news-sitemap' ); ?>
							</div>
							<div class="gns-field__control">
								<?php include GNS_DIR . '/views/admin/field-post-type.php'; ?>
							</div>
						</div>
						<?php
						global $wp_taxonomies;
						$options         = (array) get_option( 'gns_news_tags', array() );
						$news_post_types = ! empty( $options['post_type'] ) ? (array) $options['post_type'] : array( 'post' );
						$cat_types       = isset( $wp_taxonomies['category'] ) ? $wp_taxonomies['category']->object_type : array();
						$show_cats       = false;
						foreach ( $news_post_types as $pt ) {
							if ( in_array( $pt, $cat_types, true ) ) {
								$show_cats = true;
								break;
							}
						}
						if ( $show_cats ) :
						?>
						<div class="gns-field">
							<div class="gns-field__label">
								<?php esc_html_e( 'Categories', 'google-news-sitemap' ); ?>
							</div>
							<div class="gns-field__control">
								<?php include GNS_DIR . '/views/admin/field-categories.php'; ?>
							</div>
						</div>
						<?php endif; ?>
					</div>
				</div>

			<?php elseif ( 'pinging' === $active_tab ) : ?>

				<div class="gns-card">
					<div class="gns-card__header">
						<h2 class="gns-card__title"><?php esc_html_e( 'Crawl notifications', 'google-news-sitemap' ); ?></h2>
						<p class="gns-card__desc"><?php esc_html_e( 'Notify search engines the moment a post is published.', 'google-news-sitemap' ); ?></p>
					</div>
					<div class="gns-card__body">
						<div class="gns-field">
							<div class="gns-field__label">
								<?php esc_html_e( 'Google', 'google-news-sitemap' ); ?>
								<small><?php esc_html_e( 'google.com/ping', 'google-news-sitemap' ); ?></small>
							</div>
							<div class="gns-field__control">
								<?php include GNS_DIR . '/views/admin/field-ping-google.php'; ?>
							</div>
						</div>
						<div class="gns-field">
							<div class="gns-field__label">
								<?php esc_html_e( 'IndexNow', 'google-news-sitemap' ); ?>
								<small><?php esc_html_e( 'Bing, Yandex &amp; others', 'google-news-sitemap' ); ?></small>
							</div>
							<div class="gns-field__control">
								<?php include GNS_DIR . '/views/admin/field-ping-indexnow.php'; ?>
							</div>
						</div>
					</div>
				</div>

			<?php elseif ( 'schema' === $active_tab ) : ?>

				<div class="gns-card">
					<div class="gns-card__header">
						<h2 class="gns-card__title"><?php esc_html_e( 'Structured data', 'google-news-sitemap' ); ?></h2>
						<p class="gns-card__desc"><?php esc_html_e( 'JSON-LD markup injected into singular posts to help Google surface content in Top Stories.', 'google-news-sitemap' ); ?></p>
					</div>
					<div class="gns-card__body">
						<div class="gns-field">
							<div class="gns-field__label">
								<?php esc_html_e( 'Enable schema', 'google-news-sitemap' ); ?>
							</div>
							<div class="gns-field__control">
								<?php include GNS_DIR . '/views/admin/field-schema-enabled.php'; ?>
							</div>
						</div>
						<div class="gns-field">
							<div class="gns-field__label">
								<?php esc_html_e( 'Article type', 'google-news-sitemap' ); ?>
							</div>
							<div class="gns-field__control">
								<?php include GNS_DIR . '/views/admin/field-schema-type.php'; ?>
							</div>
						</div>
						<div class="gns-field">
							<div class="gns-field__label">
								<label for="gns_schema_logo_url"><?php esc_html_e( 'Publisher logo', 'google-news-sitemap' ); ?></label>
							</div>
							<div class="gns-field__control">
								<?php include GNS_DIR . '/views/admin/field-schema-logo.php'; ?>
							</div>
						</div>
					</div>
				</div>

			<?php elseif ( 'advanced' === $active_tab ) : ?>

				<div class="gns-card">
					<div class="gns-card__header">
						<h2 class="gns-card__title"><?php esc_html_e( 'Feed options', 'google-news-sitemap' ); ?></h2>
						<p class="gns-card__desc"><?php esc_html_e( 'Fine-tune what the sitemap feed returns.', 'google-news-sitemap' ); ?></p>
					</div>
					<div class="gns-card__body">
						<div class="gns-field">
							<div class="gns-field__label">
								<label for="gns_news_hours"><?php esc_html_e( 'Post age window', 'google-news-sitemap' ); ?></label>
							</div>
							<div class="gns-field__control">
								<?php include GNS_DIR . '/views/admin/field-hours.php'; ?>
							</div>
						</div>
					</div>
				</div>

			<?php endif; ?>

			<div class="gns-save-row">
				<?php submit_button( __( 'Save Changes', 'google-news-sitemap' ), 'primary', 'submit', false ); ?>
			</div>

		</form>
	</div>
	<?php else : ?>
	<div class="gns-settings-body">
		<?php if ( 'ping-log' === $active_tab ) : ?>
			<?php include GNS_DIR . '/views/admin/page-ping-log.php'; ?>
		<?php else : ?>
			<?php wp_nonce_field( 'gns_run_validator', '_gns_validator_nonce', false ); ?>
			<?php include GNS_DIR . '/views/admin/page-validator.php'; ?>
		<?php endif; ?>
	</div>
	<?php endif; ?>
	</div>

	<!-- Footer -->
	<div class="gns-footer">
		<p class="gns-footer__credit">
			<?php
			printf(
				/* translators: %s: link to MENJ's GitHub profile */
				esc_html__( 'Developed by %s', 'google-news-sitemap' ),
				'<a href="https://github.com/menj" target="_blank" rel="noopener noreferrer">MENJ</a>'
			);
			?>
		</p>
	</div>

</div>
