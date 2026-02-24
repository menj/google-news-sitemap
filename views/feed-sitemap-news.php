<?php
/**
 * Google News Sitemap Feed Template
 *
 * @package GoogleNewsSitemap
 */

defined( 'WPINC' ) || die;

$options = get_option( 'gns_news_tags' );

// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
echo '<?xml version="1.0" encoding="' . esc_xml( esc_attr( get_bloginfo( 'charset' ) ) ) . '"?>' . PHP_EOL;
echo '<?xml-stylesheet type="text/xsl" href="' . esc_url( wp_make_link_relative( GNS\get_stylesheet_url( 'news' ) ) ) . '?ver=' . esc_xml( GNS_VERSION ) . '"?>' . PHP_EOL;
do_action( 'gns_generator' );
?>
<urlset
	xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"
	xmlns:news="http://www.google.com/schemas/sitemap-news/0.9"
	xmlns:image="http://www.google.com/schemas/sitemap-image/1.1"
	<?php do_action( 'gns_urlset', 'news' ); ?>
>
<?php
global $wp_query, $post;

setlocale( LC_TIME, 'C' );

if ( have_posts() ) :
	$wp_query->in_the_loop = true;

	while ( have_posts() ) :
		$post = $wp_query->next_post(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$url  = apply_filters( 'gns_news_entry_url', get_permalink(), $post );

		if ( empty( $url ) ) {
			continue;
		}

		if ( apply_filters( 'gns_news_excluded', get_post_meta( $post->ID, '_gns_news_exclude', true ), $post->ID ) ) {
			continue;
		}

		$did_posts = true;

		echo '<url>' . PHP_EOL;
		echo "\t" . '<loc>' . esc_xml( esc_url( $url ) ) . '</loc>' . PHP_EOL;

		$post_age = strtotime( $post->post_date_gmt );

		if ( $post_age && $post_age >= strtotime( '-48 hours' ) ) {

			$pub_name = defined( 'GNS_PUBLICATION_NAME' ) && GNS_PUBLICATION_NAME
				? GNS_PUBLICATION_NAME
				: get_bloginfo( 'name' );

			// Use last-modified date if newer (corrections/updates surfaced to Google faster).
			$pub_date = $post->post_modified_gmt && $post->post_modified_gmt > $post->post_date_gmt
				? get_date_from_gmt( $post->post_modified_gmt, DATE_W3C )
				: get_date_from_gmt( $post->post_date_gmt, DATE_W3C );

			echo "\t" . '<news:news>' . PHP_EOL;

			echo "\t\t" . '<news:publication>' . PHP_EOL;
			echo "\t\t\t" . '<news:name>'     . esc_xml( apply_filters( 'gns_news_publication_name', $pub_name, $post->ID, $post->post_type ) ) . '</news:name>' . PHP_EOL;
			echo "\t\t\t" . '<news:language>' . esc_xml( apply_filters( 'gns_news_language', get_bloginfo( 'language' ), $post->ID, $post->post_type ) ) . '</news:language>' . PHP_EOL;
			echo "\t\t" . '</news:publication>' . PHP_EOL;

			echo "\t\t" . '<news:publication_date>' . esc_xml( $pub_date ) . '</news:publication_date>' . PHP_EOL;
			echo "\t\t" . '<news:title>'            . esc_xml( apply_filters( 'gns_news_title', get_the_title() ) ) . '</news:title>' . PHP_EOL;

			// Keywords from post tags — improves topical relevance signals.
			$tags = get_the_terms( $post->ID, 'post_tag' );
			if ( $tags && ! is_wp_error( $tags ) ) {
				$keyword_list = implode( ', ', wp_list_pluck( $tags, 'name' ) );
				echo "\t\t" . '<news:keywords>' . esc_xml( $keyword_list ) . '</news:keywords>' . PHP_EOL;
			}

			do_action( 'gns_news_tags_inner', $post );

			echo "\t" . '</news:news>' . PHP_EOL;

			do_action( 'gns_news_tags_after', $post );
		}

		// Featured image block — helps Google News surface visually rich results.
		if ( has_post_thumbnail( $post->ID ) ) {
			$img = wp_get_attachment_image_src( get_post_thumbnail_id( $post->ID ), 'large' );
			if ( $img ) {
				echo "\t" . '<image:image>' . PHP_EOL;
				echo "\t\t" . '<image:loc>' . esc_xml( esc_url( $img[0] ) ) . '</image:loc>' . PHP_EOL;
				$img_title = get_the_title( get_post_thumbnail_id( $post->ID ) );
				if ( $img_title ) {
					echo "\t\t" . '<image:title>' . esc_xml( $img_title ) . '</image:title>' . PHP_EOL;
				}
				echo "\t" . '</image:image>' . PHP_EOL;
			}
		}

		echo '</url>' . PHP_EOL;

		do_action( 'gns_news_url_after', $post );

	endwhile;

	$wp_query->in_the_loop = false;
endif;

// Google Search Console expects at least the homepage if no recent posts exist.
if ( empty( $did_posts ) ) {
	echo '<url><loc>' . esc_xml( esc_url( home_url() ) ) . '</loc></url>' . PHP_EOL;
}
?>
</urlset>
