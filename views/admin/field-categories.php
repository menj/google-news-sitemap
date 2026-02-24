<?php
/**
 * Field: Category filter
 *
 * @package GoogleNewsSitemap
 */

defined( 'WPINC' ) || die;

$options             = (array) get_option( 'gns_news_tags', array() );
$selected_categories = ! empty( $options['categories'] ) && is_array( $options['categories'] )
	? $options['categories']
	: array();

$cat_list = str_replace(
	'name="post_category[]"',
	'name="gns_news_tags[categories][]"',
	wp_terms_checklist(
		null,
		array(
			'taxonomy'      => 'category',
			'selected_cats' => $selected_categories,
			'echo'          => false,
		)
	)
);
?>
<fieldset>
	<legend class="screen-reader-text"><?php esc_html_e( 'Categories', 'google-news-sitemap' ); ?></legend>
	<p class="description">
		<?php esc_html_e( 'Limit the sitemap to posts in these categories. Leave all unchecked to include all categories.', 'google-news-sitemap' ); ?>
	</p>
	<ul class="gns-cat-list">
		<?php echo $cat_list; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	</ul>
</fieldset>
