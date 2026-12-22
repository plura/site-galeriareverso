<?php

/**
 * Homepage intro slider: server side. Loaded by plura_wp_component() before index.html is rendered.
 * Each slide is a post (the shop page, then exhibitions); the filters below shape what each one outputs.
 */

// Filter contexts: main slides, their thumbs and the objects grid inside the shop slide.
define('RG_HOME_SLIDE_CONTEXT', 'rg-theme-slider-intro');
define('RG_HOME_SLIDE_THUMBS_CONTEXT', RG_HOME_SLIDE_CONTEXT . '-thumbs');
define('RG_HOME_SLIDE_SHOP_CONTEXT', RG_HOME_SLIDE_CONTEXT . '-shop');

/**
 * Whether a plura_wp_* filter context belongs to the intro slider (main slides or thumbs).
 *
 * @param string|null $context Filter context.
 *
 * @return bool
 */
function rg_slider_intro_context(?string $context): bool {

	return in_array($context, [RG_HOME_SLIDE_CONTEXT, RG_HOME_SLIDE_THUMBS_CONTEXT], true);

}


// [rg-theme-slider-intro thumbs=0|1]: the slides, or with thumbs=1 the matching thumbnail strip.
add_shortcode('rg-theme-slider-intro', function( $args ) {

	$atts = shortcode_atts(['thumbs' => false], $args);

	$atts['thumbs'] = filter_var($atts['thumbs'], FILTER_VALIDATE_BOOLEAN);

	$context = $atts['thumbs'] ? RG_HOME_SLIDE_THUMBS_CONTEXT : RG_HOME_SLIDE_CONTEXT;

	$ids = [RG_PAGE_SHOP_ID];

	return implode('', [

		// Shop page first
		plura_wp_posts(type: 'page', ids: $ids, context: $context, wrap: 0, link: -1),

		// Then the exhibitions in term 14 of rg_exhibitions_category
		plura_wp_posts(type: 'rg_exhibition', terms: 14, taxonomy: "rg_exhibitions_category", context: $context, wrap: 0, link: -1),

	]);

} );


// Slide content: which parts of each post to render (the plugin default has more than a slide needs).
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


// Shop grid items show only these meta fields.
add_filter('plura_wp_post_meta', function( array $meta, WP_Post $_post, ?string $context ): array {

	if( $context === RG_HOME_SLIDE_SHOP_CONTEXT ) {
		return array_intersect_key( $meta, array_flip(['title', 'type', 'artist', 'price', 'value']) );
	}

	return $meta;

}, 10, 3);


// Image size per context, plus the default image for posts without a featured one.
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


// Slide wrapper attributes: data-slide-type (read by init.js and the CSS), and data-title on thumbs only (tooltip).
add_filter('plura_wp_post_atts', function(array $atts, WP_Post $post, ?string $context ) {

	if( rg_slider_intro_context($context) ) {

		if( $context === RG_HOME_SLIDE_THUMBS_CONTEXT ) {

			// get_the_title() returns entities (&#8211;) and plura_attributes() escapes again, so decode first
			$atts['data-title'] = html_entity_decode(get_the_title($post), ENT_QUOTES, 'UTF-8');

		}

		if( plura_wpml_id(id: $post->ID) === RG_PAGE_SHOP_ID ) {

			$atts['data-slide-type'] = 'shop';

		} else if( get_post_type($post) === 'rg_exhibition' ) {

			$atts['data-slide-type'] = 'exhibition';

		}

	}

	return $atts;

}, 10, 3);