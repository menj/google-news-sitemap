<?php
/**
 * Google News Sitemap — Settings Page
 *
 * @package GoogleNewsSitemap
 */

defined( 'WPINC' ) || die;

$tabs = array(
	'general' => __( 'General', 'google-news-sitemap' ),
	'pinging' => __( 'Pinging', 'google-news-sitemap' ),
	'schema'  => __( 'Schema', 'google-news-sitemap' ),
	'advanced'=> __( 'Advanced', 'google-news-sitemap' ),
);
?>
<div class="wrap gns-wrap">

	<div class="gns-page-header">
		<h1><?php esc_html_e( 'Google News Sitemap', 'google-news-sitemap' ); ?></h1>
		<?php
		$sitemap_url = gns()->sitemap_news->get_sitemap_url();
		printf(
			'<a class="gns-view-link" href="%s" target="_blank" rel="noopener noreferrer">%s <span class="dashicons dashicons-external"></span></a>',
			esc_url( $sitemap_url ),
			esc_html__( 'View sitemap', 'google-news-sitemap' )
		);
		?>
	</div>

	<nav class="gns-tab-nav" aria-label="<?php esc_attr_e( 'Settings sections', 'google-news-sitemap' ); ?>">
		<?php foreach ( $tabs as $slug => $label ) : ?>
		<a
			class="gns-tab<?php echo $slug === $active_tab ? ' gns-tab--active' : ''; ?>"
			href="<?php echo esc_url( admin_url( 'options-general.php?page=gns_news&tab=' . $slug ) ); ?>"
		>
			<?php echo esc_html( $label ); ?>
		</a>
		<?php endforeach; ?>
	</nav>

	<div class="gns-settings-body">
		<?php settings_errors(); ?>

		<form id="gns-settings-form" method="post" action="options.php">
			<?php settings_fields( 'gns_news_' . $active_tab ); ?>
			<?php do_settings_sections( 'gns_news_' . $active_tab ); ?>
			<?php submit_button( __( 'Save Changes', 'google-news-sitemap' ) ); ?>
		</form>
	</div>

</div>
