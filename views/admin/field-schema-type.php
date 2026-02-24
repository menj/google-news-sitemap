<?php
/**
 * Field: Schema — Article @type
 *
 * @package GoogleNewsSitemap
 */

defined( 'WPINC' ) || die;

$schema_opts = (array) get_option( 'gns_schema', array() );
$current     = ! empty( $schema_opts['type'] ) ? $schema_opts['type'] : 'NewsArticle';

$types = array(
	'NewsArticle'            => array(
		'label' => __( 'NewsArticle', 'google-news-sitemap' ),
		'desc'  => __( 'General news content. Broadest compatibility — recommended for most newsrooms.', 'google-news-sitemap' ),
	),
	'ReportageNewsArticle'   => array(
		'label' => __( 'ReportageNewsArticle', 'google-news-sitemap' ),
		'desc'  => __( 'Original investigative or in-depth reporting based on primary sources.', 'google-news-sitemap' ),
	),
	'AnalysisNewsArticle'    => array(
		'label' => __( 'AnalysisNewsArticle', 'google-news-sitemap' ),
		'desc'  => __( 'Commentary or analysis of news events.', 'google-news-sitemap' ),
	),
	'ReviewNewsArticle'      => array(
		'label' => __( 'ReviewNewsArticle', 'google-news-sitemap' ),
		'desc'  => __( 'News-context reviews of products, films, events, or performances.', 'google-news-sitemap' ),
	),
	'OpinionNewsArticle'     => array(
		'label' => __( 'OpinionNewsArticle', 'google-news-sitemap' ),
		'desc'  => __( 'Clearly labelled editorial opinion or column.', 'google-news-sitemap' ),
	),
	'BackgroundNewsArticle'  => array(
		'label' => __( 'BackgroundNewsArticle', 'google-news-sitemap' ),
		'desc'  => __( 'Explainer or background piece providing context around a topic.', 'google-news-sitemap' ),
	),
);
?>
<fieldset>
	<legend class="screen-reader-text"><?php esc_html_e( 'Article type', 'google-news-sitemap' ); ?></legend>

	<div class="gns-type-list">
		<?php foreach ( $types as $value => $info ) : ?>
		<label class="gns-type-option<?php echo $value === $current ? ' gns-type-option--selected' : ''; ?>">
			<input
				type="radio"
				name="gns_schema[type]"
				value="<?php echo esc_attr( $value ); ?>"
				<?php checked( $current, $value ); ?>
			>
			<span class="gns-type-name"><?php echo esc_html( $info['label'] ); ?></span>
			<span class="gns-type-desc"><?php echo esc_html( $info['desc'] ); ?></span>
		</label>
		<?php endforeach; ?>
	</div>

	<p class="description">
		<?php
		printf(
			/* translators: %s: schema.org documentation link */
			esc_html__( 'All types are subtypes of %s on schema.org. Choose the type that best reflects your editorial approach.', 'google-news-sitemap' ),
			'<a href="https://schema.org/NewsArticle" target="_blank" rel="noopener noreferrer">NewsArticle</a>'
		);
		?>
	</p>
</fieldset>
