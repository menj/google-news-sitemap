<?php
/**
 * Google News Sitemap — Schema.org JSON-LD
 *
 * Injects a NewsArticle (or sub-type) structured data block into the <head>
 * of singular posts that belong to the tracked Google News post types.
 *
 * Supported @types:
 *   - NewsArticle            (default — broadest compatibility)
 *   - ReportageNewsArticle   (investigative / original reporting)
 *   - AnalysisNewsArticle    (commentary, opinion)
 *   - ReviewNewsArticle      (product/event reviews)
 *   - OpinionNewsArticle     (editorial opinion)
 *   - BackgroundNewsArticle  (in-depth explainers)
 *
 * @package GoogleNewsSitemap
 */

namespace GNS;

/**
 * Injects JSON-LD structured data on singular post pages.
 */
class Schema {

	/**
	 * Allowed NewsArticle sub-types.
	 *
	 * @var string[]
	 */
	const TYPES = array(
		'NewsArticle',
		'ReportageNewsArticle',
		'AnalysisNewsArticle',
		'ReviewNewsArticle',
		'OpinionNewsArticle',
		'BackgroundNewsArticle',
	);

	/**
	 * Boot hooks.
	 */
	public function __construct() {
		add_action( 'wp_head', array( $this, 'inject' ), 5 );
	}

	// -------------------------------------------------------------------------
	// Output
	// -------------------------------------------------------------------------

	/**
	 * Inject JSON-LD on applicable singular posts.
	 */
	public function inject() {
		$schema_opts = (array) get_option( 'gns_schema', array() );

		if ( empty( $schema_opts['enabled'] ) ) {
			return;
		}

		if ( ! is_singular() ) {
			return;
		}

		global $post;

		$news_opts  = (array) get_option( 'gns_news_tags', array() );
		$post_types = ! empty( $news_opts['post_type'] ) ? (array) $news_opts['post_type'] : array( 'post' );

		if ( ! in_array( $post->post_type, $post_types, true ) ) {
			return;
		}

		// Skip posts excluded from the sitemap.
		if ( apply_filters( 'gns_news_excluded', get_post_meta( $post->ID, '_gns_news_exclude', true ), $post->ID ) ) {
			return;
		}

		$data = $this->build( $post, $schema_opts );

		echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT ) . '</script>' . PHP_EOL;
	}

	// -------------------------------------------------------------------------
	// Schema builder
	// -------------------------------------------------------------------------

	/**
	 * Build the JSON-LD data array for a post.
	 *
	 * @param \WP_Post $post        Post object.
	 * @param array    $schema_opts Plugin schema settings.
	 * @return array
	 */
	private function build( $post, $schema_opts ) {
		// Determine @type — validate against allowlist.
		$type = ! empty( $schema_opts['type'] ) && in_array( $schema_opts['type'], self::TYPES, true )
			? $schema_opts['type']
			: 'NewsArticle';

		// Publication name (same logic as feed template).
		$pub_name = defined( 'GNS_PUBLICATION_NAME' ) && GNS_PUBLICATION_NAME
			? GNS_PUBLICATION_NAME
			: get_bloginfo( 'name' );
		$pub_name = apply_filters( 'gns_news_publication_name', $pub_name, $post->ID, $post->post_type );

		// Logo.
		$logo_url  = ! empty( $schema_opts['logo_url'] ) ? esc_url_raw( $schema_opts['logo_url'] ) : '';
		$logo_data = $logo_url ? array( '@type' => 'ImageObject', 'url' => $logo_url ) : array( '@type' => 'ImageObject', 'url' => '' );

		// Publisher.
		$publisher = array(
			'@type' => 'Organization',
			'name'  => $pub_name,
			'logo'  => $logo_data,
		);

		// Author(s).
		$authors = array();
		$author  = get_userdata( $post->post_author );
		if ( $author ) {
			$authors[] = array(
				'@type' => 'Person',
				'name'  => $author->display_name,
				'url'   => get_author_posts_url( $author->ID ),
			);
		}

		// Featured image.
		$image_data = array();
		if ( has_post_thumbnail( $post->ID ) ) {
			$img = wp_get_attachment_image_src( get_post_thumbnail_id( $post->ID ), 'full' );
			if ( $img ) {
				$image_data = array(
					'@type'  => 'ImageObject',
					'url'    => $img[0],
					'width'  => $img[1],
					'height' => $img[2],
				);
			}
		}

		// Description: use SEO meta if available, otherwise excerpt, then auto-excerpt.
		$description = $this->get_description( $post );

		// Keywords: post tags.
		$keywords = $this->get_keywords( $post );

		// Dates.
		$date_published = get_date_from_gmt( $post->post_date_gmt, DATE_W3C );
		$date_modified  = get_date_from_gmt( $post->post_modified_gmt, DATE_W3C );

		// Build schema array — omit empty optional fields.
		$data = array(
			'@context'         => 'https://schema.org',
			'@type'            => $type,
			'headline'         => apply_filters( 'gns_schema_headline', get_the_title( $post->ID ), $post ),
			'url'              => apply_filters( 'gns_schema_url', get_permalink( $post->ID ), $post ),
			'datePublished'    => $date_published,
			'dateModified'     => $date_modified,
			'publisher'        => $publisher,
			'author'           => count( $authors ) === 1 ? $authors[0] : $authors,
			'inLanguage'       => apply_filters( 'gns_news_language', get_bloginfo( 'language' ), $post->ID, $post->post_type ),
		);

		if ( $description ) {
			$data['description'] = $description;
		}

		if ( $image_data ) {
			$data['image'] = $image_data;
		}

		if ( $keywords ) {
			$data['keywords'] = $keywords;
		}

		return apply_filters( 'gns_schema_data', $data, $post, $type );
	}

	// -------------------------------------------------------------------------
	// Helpers
	// -------------------------------------------------------------------------

	/**
	 * Resolve a usable description string for the post.
	 *
	 * Priority: explicit excerpt → auto-trimmed content.
	 *
	 * @param \WP_Post $post Post object.
	 * @return string
	 */
	private function get_description( $post ) {
		// Use Yoast/RankMath meta description if available.
		$meta = get_post_meta( $post->ID, '_yoast_wpseo_metadesc', true );
		if ( ! $meta ) {
			$meta = get_post_meta( $post->ID, 'rank_math_description', true );
		}
		if ( $meta ) {
			return sanitize_text_field( $meta );
		}

		// Use the post excerpt if set.
		if ( $post->post_excerpt ) {
			return wp_strip_all_tags( apply_filters( 'the_excerpt', $post->post_excerpt ) );
		}

		// Auto-generate from content (first 160 chars).
		$content = wp_strip_all_tags( apply_filters( 'the_content', $post->post_content ) );
		$content = preg_replace( '/\s+/', ' ', trim( $content ) );
		if ( strlen( $content ) > 160 ) {
			$content = rtrim( substr( $content, 0, 160 ) ) . '…';
		}

		return $content;
	}

	/**
	 * Collect post tags as a comma-separated keywords string.
	 *
	 * @param \WP_Post $post Post object.
	 * @return string
	 */
	private function get_keywords( $post ) {
		$tags = get_the_terms( $post->ID, 'post_tag' );
		if ( ! $tags || is_wp_error( $tags ) ) {
			return '';
		}
		return implode( ', ', wp_list_pluck( $tags, 'name' ) );
	}
}
