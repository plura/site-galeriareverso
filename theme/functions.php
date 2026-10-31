<?php

define("RG_PAGE_ARTISTS_ID", 7384);
define("RG_PAGE_EXHIBITIONS_ID", 7488);
define("RG_PAGE_SHOP_ID", 7435);
define("RG_THEME_IMAGE_DEFAULT_ID", 1721);


function rg_theme_enqueue_styles() {

    $dir = get_stylesheet_directory();

    $scripts = [
        $dir . '/includes/css/base.css'       => ['handle' => 'rg-theme-base'],
        $dir . '/includes/css/layout.css'     => ['handle' => 'rg-theme-layout'],
        $dir . '/includes/css/posts.css'      => ['handle' => 'rg-theme-posts'],
        $dir . '/includes/css/divi.css'       => ['handle' => 'rg-theme-divi'],
        $dir . '/includes/css/deprecated.css' => ['handle' => 'rg-theme-deprecated'],
        $dir . '/includes/js/scripts.js'      => ['handle' => 'rg-theme-core', 'deps' => ['jquery'], 'module' => true],
    ];

    if( is_page( [1732, 1743] ) ) {

        $scripts = [
            ...$scripts,
            'https://unpkg.com/leaflet@1.7.1/dist/leaflet.css' => ['handle' => 'leaflet'],
            'https://unpkg.com/leaflet@1.7.1/dist/leaflet.js'  => ['handle' => 'leaflet'],
            $dir . '/includes/js/leaflet-providers.js'         => ['handle' => 'leaflet-providers', 'deps' => ['leaflet']],
        ];

    }

    plura_wp_enqueue(scripts: $scripts, admin: false);

}

add_action( 'wp_enqueue_scripts', 'rg_theme_enqueue_styles' );



// Exhibitions year archive URLs (/exhibitions/2026/) are built from this page's slug in each language.
add_filter('rg_exhibitions_page_id', fn() => RG_PAGE_EXHIBITIONS_ID);



/**
 * Artists get the Artists page as parent; exhibitions and the exhibitions year archive get the
 * Exhibitions page, plus the exhibition's year archive on single exhibitions.
 * IDs are cast to int: plura_wp_breadcrumbs() treats string crumbs as plain labels.
 *
 * @param array                $crumbs  Breadcrumb groups built by the plugin.
 * @param WP_Post|WP_Term|null $object  Object the breadcrumbs are for.
 * @param string|null          $context Caller's context.
 *
 * @return array Breadcrumb groups.
 */
add_filter('plura_wp_breadcrumbs', function( array $crumbs, WP_Post|WP_Term|null $object, ?string $context ): array {

    if( !$object instanceof WP_Post ) {

        return $crumbs;

    }

    if( $object->post_type === 'rg_artist' ) {

        return [ [ (int) plura_wpml_id(id: RG_PAGE_ARTISTS_ID, default: false) ] ];

    }

    $is_exhibition = $object->post_type === 'rg_exhibition';
    $is_year_page  = (int) plura_wpml_id(id: $object->ID) === RG_PAGE_EXHIBITIONS_ID && get_query_var('rg_exhibition_year');

    if( $is_exhibition || $is_year_page ) {

        $page  = (int) plura_wpml_id(id: RG_PAGE_EXHIBITIONS_ID, default: false);
        $group = [ $page ];

        // Single exhibition: add its year archive. Skipped if the start date is empty.
        if( $is_exhibition ) {

            $date = DateTime::createFromFormat('d/m/Y', (string) get_field('rg_exhibition_date_start', plura_wpml_id(id: $object->ID)));

            if( $date ) {

                $year = $date->format('Y');
                $link = rg_exhibitions_year_link(link: get_permalink($page), year: $year);

                $group[] = ['name' => $year, 'link' => $link, 'obj' => $link];

            }

        }

        return [ $group ];

    }

    return $crumbs;

}, 10, 3 );



add_filter('plura_wp_title', function( string $text, WP_Term|WP_Post|int $object, ?string $context ) {

    global $wp_query;

    if( $context === 'plura-wp-component-banner' && is_page() && plura_wpml_id() === RG_PAGE_EXHIBITIONS_ID && $wp_query->get('rg_exhibition_year') ) {

        return $wp_query->get('rg_exhibition_year');

    }

    return $text;

}, 10, 3);



add_filter('plura_wp_post_featured_image', function( ?string $result, WP_Post $post, string $size, array $atts, ?string $context = null ) {  

    if( !$result && $context === 'plura-wp-component-banner' ) {

        return plura_wp_image(attachment: RG_THEME_IMAGE_DEFAULT_ID, size: 'full', atts: $atts);

    }

    return $result;

}, 10, 5);




