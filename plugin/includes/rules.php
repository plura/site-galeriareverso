<?php

/**
 * Exhibitions year archive URLs: /exhibitions/2024/ shows the exhibitions page with rg_exhibition_year=2024.
 * The rewrite rules flush themselves once whenever they change (see wp_loaded below).
 *
 * https://halfelf.org/2017/when-a-page-is-an-endpoint/
 * https://second-cup-of-coffee.com/creating-a-rewrite-rule-in-wordpress/
 */


/**
 * Paths of the exhibitions archive page, one per language, read from the page ID the theme passes
 * through the 'rg_exhibitions_page_id' filter. Renaming the page needs no code change: the new
 * paths change the rules' hash, which triggers the flush below.
 *
 * @return array<string, string> Language code => page path; empty when no page ID is set.
 */
function rg_exhibitions_year_pages(): array {

	static $pages = null;

	if( $pages !== null ) {
		return $pages;
	}

	$pages = [];
	$id    = (int) apply_filters( 'rg_exhibitions_page_id', 0 );

	if( !$id ) {
		return $pages;
	}

	if( !plura_wpml() ) {
		return $pages = [ get_page_uri( $id ) ];
	}

	$languages = apply_filters( 'wpml_active_languages', null, ['skip_missing' => 0] ) ?: [];

	foreach( array_keys( $languages ) as $lang ) {

		if( $path = get_page_uri( plura_wpml_id(id: $id, default: $lang) ) ) {
			$pages[ $lang ] = $path;
		}

	}

	return $pages;

}


/**
 * Rewrite rules for the year archive, one per page slug.
 *
 * @return array<string, string> Regex => query, as passed to add_rewrite_rule().
 */
function rg_exhibitions_year_rewrite_rules(): array {

	$rules = [];

	foreach( rg_exhibitions_year_pages() as $page ) {

		$rules["^{$page}/([0-9]{4})/?$"] = "index.php?pagename={$page}&rg_exhibition_year=\$matches[1]";

	}

	return $rules;

}


add_action('init', function() {

	foreach( rg_exhibitions_year_rewrite_rules() as $regex => $query ) {

		add_rewrite_rule( $regex, $query, 'top' );

	}

});


// Flushes once whenever the rules change, replacing the flush_rewrite_rules() call toggled by hand.
// Runs on wp_loaded so every plugin's init rules are registered before the flush.
add_action('wp_loaded', function() {

	$hash = md5( serialize( rg_exhibitions_year_rewrite_rules() ) );

	if( get_option( 'rg_rewrite_rules_hash' ) !== $hash ) {

		flush_rewrite_rules( false ); // Soft flush: rebuilds the rules option, leaves .htaccess alone.

		update_option( 'rg_rewrite_rules_hash', $hash );

	}

});


add_filter('query_vars', function( array $vars ): array {

	$vars[] = 'rg_exhibition_year';

	return $vars;

});


/**
 * Keeps the year on the other languages' URLs in the WPML language switcher and hreflang tags.
 * https://barebones.dev/articles/wpml-hide-or-rewrite-language-urls-in-language-switcher-and-hreflang-tags/
 *
 * @param array $languages WPML languages keyed by language code, each with a 'url'.
 *
 * @return array Languages with the year added to the archive URLs.
 */
function rg_wpml_lang_switcher_rewrite_fix( $languages ) {

	$year  = get_query_var( 'rg_exhibition_year' );
	$pages = rg_exhibitions_year_pages();

	// The var also works as ?rg_exhibition_year=, so make sure this is the archive page itself.
	if( !$year || !is_array( $languages ) || !is_page( array_values( $pages ) ) ) {

		return $languages;

	}

	foreach( array_keys( $pages ) as $lang ) {

		if( isset( $languages[ $lang ]['url'] ) ) {

			$languages[ $lang ]['url'] = rg_exhibitions_year_link( link: $languages[ $lang ]['url'], year: $year );

		}

	}

	return $languages;

}

add_filter('wpml_head_langs', 'rg_wpml_lang_switcher_rewrite_fix');
add_filter('icl_ls_languages', 'rg_wpml_lang_switcher_rewrite_fix');
