<?php
/**
 * Field: Post types
 *
 * @package GoogleNewsSitemap
 */

defined( 'WPINC' ) || die;

$post_types = apply_filters(
	'gns_news_post_types',
	get_post_types( array( 'public' => true, 'hierarchical' => false ) )
);

// Exclude attachment and other non-viewable types.
$post_types = array_filter( $post_types, 'is_post_type_viewable' );
unset( $post_types['attachment'] );

if ( empty( $post_types ) ) {
	echo '<p class="description">' . esc_html__( 'No eligible post types found.', 'google-news-sitemap' ) . '</p>';
	return;
}

$options        = (array) get_option( 'gns_news_tags', array() );
$selected_types = ! empty( $options['post_type'] ) ? (array) $options['post_type'] : array( 'post' );
?>
<fieldset>
	<legend class="screen-reader-text"><?php esc_html_e( 'Post types', 'google-news-sitemap' ); ?></legend>
	<?php foreach ( $post_types as $pt ) :
		$obj = get_post_type_object( $pt );
		if ( ! is_object( $obj ) ) continue;
	?>
	<label class="gns-checkbox-label">
		<input
			type="checkbox"
			name="gns_news_tags[post_type][]"
			value="<?php echo esc_attr( $obj->name ); ?>"
			<?php checked( in_array( $obj->name, $selected_types, true ) ); ?>
		>
		<?php echo esc_html( $obj->label ); ?>
	</label>
	<?php endforeach; ?>
	<p class="description">
		<?php esc_html_e( 'Select the post types whose content should appear in the Google News sitemap.', 'google-news-sitemap' ); ?>
	</p>
</fieldset>
