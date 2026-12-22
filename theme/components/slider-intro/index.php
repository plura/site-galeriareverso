<?php

define('RG_HOME_SLIDE_CONTEXT', 'rg-theme-slider-intro');
define('RG_HOME_SLIDE_SHOP_CONTEXT', RG_HOME_SLIDE_CONTEXT . '-shop');

/**
 * Whether a plura_wp_* filter context belongs to the intro slider (main slides or thumbs).
 *
 * @param string|null $context Filter context.
 *
 * @return bool
 */
function rg_slider_intro_context(?string $context): bool {

	return in_array($context, [RG_HOME_SLIDE_CONTEXT, RG_HOME_SLIDE_CONTEXT . '-thumbs'], true);

}


add_shortcode('rg-theme-slider-intro', function( $args ) {

	$atts = shortcode_atts(['thumbs' => false], $args);

	$atts['thumbs'] = filter_var($atts['thumbs'], FILTER_VALIDATE_BOOLEAN);

	$context = RG_HOME_SLIDE_CONTEXT;

	if( $atts['thumbs'] ) {

		$context .= '-thumbs';

	}

	$ids = [RG_PAGE_SHOP_ID];

	return implode('', [

		//individual pages: shop
		plura_wp_posts(type: 'page', ids: $ids, context: $context, wrap: 0, link: -1),

		//exhibitions
		plura_wp_posts(type: 'rg_exhibition', terms: 14, taxonomy: "rg_exhibitions_category", context: $context, wrap: 0, link: -1),

	]);

} );


add_filter('plura_wp_post', function (array $entry, WP_Post $post, ?string $context = null, ?int $index = null, array $original = []): array {

	if ( rg_slider_intro_context($context) && in_array( get_post_type($post), ['rg_exhibition', 'page'] ) ) {

		$a = [];

		if( $context === RG_HOME_SLIDE_CONTEXT ) {

			// Shop slide: inject objects grid instead of standard entry
			if( plura_wpml_id(id: $post->ID) === RG_PAGE_SHOP_ID ) {

				return [
					'featured-image' => $original['featured-image'] ?? null,
					'title' => $original['title'] ?? null,
					'posts' => plura_wp_posts(
						type: 'rg_object',
						params: ['shop' => true],
						rand: true,
						limit: 24,
						context: RG_HOME_SLIDE_SHOP_CONTEXT,
						link: -1,
						wrap: true
					),
				];

			}

			// Exhibition / page slides: featured image, linked title, optional datetime
			$a = array_intersect_key($original, array_flip(['featured-image', 'title']));

			if( isset( $a['title'] ) ) {

				$a['title'] = plura_wp_link(html: $a['title'], target: $post);

			}

			if( get_post_type( $post ) === "rg_exhibition" ) {

				$a['datetime'] = rg_exhibition_datetime(id: $post->ID, opening: false);

			}

		} else {

			// Thumbs context: featured image only
			$a = array_intersect_key($original, array_flip(['featured-image']));

		}

		return $a;
	}

	return $entry;
}, 10, 5);


add_filter('plura_wp_post_meta', function( array $meta, WP_Post $_post, ?string $context ): array {

	if( $context === RG_HOME_SLIDE_SHOP_CONTEXT ) {
		return array_intersect_key( $meta, array_flip(['title', 'type', 'artist', 'price', 'value']) );
	}

	return $meta;

}, 10, 3);


add_filter('plura_wp_post_featured_image', function( ?string $result, WP_Post $post, string $size, array $atts, ?string $context = null ) {  

	if( !rg_slider_intro_context($context) && $context !== RG_HOME_SLIDE_SHOP_CONTEXT ) {

		return $result;

	}

	// The renderer's default size is 'large'; slides want 'full', thumbs and the small shop grid 'medium'.
	$size = $context === RG_HOME_SLIDE_CONTEXT ? 'full' : 'medium';

	// The nested call is context-less, so this filter doesn't recurse.
	return $result
		? plura_wp_post_featured_image(post: $post, size: $size, atts: $atts)
		: plura_wp_image(attachment: RG_THEME_IMAGE_DEFAULT_ID, size: $size, atts: $atts);

}, 10, 5);


add_filter('plura_wp_post_atts', function(array $atts, WP_Post $post, ?string $context ) {

	if( rg_slider_intro_context($context) ) {

		if( plura_wpml_id(id: $post->ID) === RG_PAGE_SHOP_ID ) {

			$atts['data-slide-type'] = 'shop';

		} else if( get_post_type($post) === 'rg_exhibition' ) {

			$atts['data-slide-type'] = 'exhibition';

		}

	}

	return $atts;

}, 10, 3);