<?php

/**
 * Plugin Name:       Algolia Custom Integration
 * Description:       Add Algolia Search To The Website
 * Version:           1.0.9
 * Requires at least: 5.2
 * Requires PHP:      7.2
 * Tested up to:      6.3
 * Author:            Illustrate Digital
 * Author URI:        https://illustrate.digital
 * License:           GPL v3
 * Text Domain:       algolia-custom-integration
 *
 * @package   Algolia_Custom_Integration
 * @author    Illustrate Digital
 * @copyright Copyright (c) 2023, Illustrate Digital
 * @license   http://www.gnu.org/licenses/gpl-3.0.html GNU General Public License v3.0
 */

/**
 * Algolia Documentation:
 *
 * Import: https://www.algolia.com/doc/integration/wordpress/indexing/importing-content/?client=php
 * Data: https://www.algolia.com/apps/A92BUWM28P/explorer/browse/all_post_types?searchMode=search
 * Display: https://www.algolia.com/doc/guides/getting-started/quick-start/tutorials/quick-start-with-the-api-client/php/?client=php
 */

/**
 * If you're using Composer, require the Composer autoload.
 */
require_once __DIR__ . '/vendor/autoload.php';

/**
 * Set Global.
 */
global $algolia;

/**
 * Add Algolia settings page.
 *
 * @return void
 */
function add_algolia_options_page() {
	// Create new top-level menu.
	add_menu_page( 'Algolia Search', 'Algolia Search', 'manage_options', 'algolia-settings', 'algolia_settings_page', 'dashicons-search' );
	add_submenu_page( 'algolia-settings', 'Toggle Search Display', 'Toggle Search Display', 'manage_options', 'algolia-toggle-search-display', 'algolia_toggle_search_display_page' );
	// Only allow reindexing on the actual "live" site.
	if ( get_option( 'live_algolia_site_url' ) === get_site_url() ) :
		add_submenu_page( 'algolia-settings', 'Production - reindex', 'Production - reindex', 'manage_options', 'algolia-reindex-live', 'algolia_reindex_page' );
	endif;
	
}
add_action( 'admin_menu', 'add_algolia_options_page' );

/**
 * Permit access.
 * If url is not for the search page or admin area, stop here.
 * Public Pages.
 *  - search.
 * Admin Pages.
 *  - algolia-staging.
 *  - algolia-reindex-staging.
 *  - algolia-live.
 *  - algolia-reindex-live.
 */
$url_params = array(
	'search',
	'admin.php?page=algolia-settings',
	'admin.php?page=algolia-reindex-live',
);

function get_current_url() {
	$protocol = is_ssl() ? 'https://' : 'http://';
	return ( $protocol ) . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
}

if ( str_ireplace( $url_params, '', get_current_url() ) === get_current_url() ) {
	return;
}

/**
 * Get App ID and Admin API Key from options.
 */
function create_algolia_instance() {

	// Get the WP Option values.
	$algolia_application_id = get_option( 'live_algolia_application_id' ) ? get_option( 'live_algolia_application_id' ) : false;
	$algolia_admin_api_key  = get_option( 'live_algolia_admin_api_key' ) ? get_option( 'live_algolia_admin_api_key' ) : false;

	// If no values stop.
	if ( ! $algolia_application_id || ! $algolia_admin_api_key ) :
		return false;
	endif;

	// Now create the algolia search client.
	global $algolia;
	$algolia = \Algolia\AlgoliaSearch\SearchClient::create(
		$algolia_application_id,
		$algolia_admin_api_key
	);
}
add_action( 'init', 'create_algolia_instance' );

/**
 * Load admin section.
 */
if ( is_admin() ) {
	include 'admin/index.php';
	include 'admin/toggle.php';
}

/**
 * Algolia load assets
 */
function algolia_load_assets() {
	global $post;

	// Is required shortcode not displayed in post content? and is this not the people archive.
	if ( ! empty( $post ) && ! has_shortcode( $post->post_content, 'algolia_search' ) ) :
		return;
	endif;

	// Set JS file paths.
	$algolia        = 'js/algolia-search.js';
	$client         = 'js/algoliasearch-lite.umd.js';
	$instant_search = 'js/instantsearch.production.min.js';

	// Create a version number based on the last time the file(s) was modified.
	$algolia_version        = gmdate( 'ymd-Gis', filemtime( plugin_dir_path( __FILE__ ) . $algolia ) );
	$client_version         = gmdate( 'ymd-Gis', filemtime( plugin_dir_path( __FILE__ ) . $client ) );
	$instant_search_version = gmdate( 'ymd-Gis', filemtime( plugin_dir_path( __FILE__ ) . $instant_search ) );

	wp_enqueue_script( 'algolia-client', plugin_dir_url( __FILE__ ) . $client, array(), $client_version, true );
	wp_enqueue_script( 'algolia-instant-search', plugin_dir_url( __FILE__ ) . $instant_search, array( 'algolia-client' ), $instant_search_version, true );

	$site_type = 'live';
	// Build up the algolia string.
	$algolia  = 'js/algolia-search.js';
	$algolia .= '?appId=' . get_option( $site_type . '_algolia_application_id' );
	$algolia .= '&searchKey=' . get_option( $site_type . '_algolia_search_only_api_key' );
	$algolia .= '&indexName=' . get_option( $site_type . '_algolia_index_name' );
	$algolia .= '&maxPostTypes=' . get_option( $site_type . '_algolia_max_post_types_index' );
	$algolia .= '&noImagePost=' . get_option( $site_type . '_algolia_noimage_post' );
	$algolia .= '&noImagePage=' . get_option( $site_type . '_algolia_noimage_page' );

	if ( ! empty( get_option( $site_type . '_algolia_index_post_types_post' ) ) ) {
		$algolia .= '&postSection=' . get_option( $site_type . '_algolia_index_post_types_post' );
	}
	if ( ! empty( get_option( $site_type . '_algolia_index_post_types_page' ) ) ) {
		$algolia .= '&pageSection=' . get_option( $site_type . '_algolia_index_post_types_page' );
	}
	if ( ! empty( get_option( $site_type . '_algolia_index_post_types_third_party_plugins' ) ) ) {
		$algolia .= '&allSections=' . get_option( $site_type . '_algolia_index_post_types_third_party_plugins' );
	}

	wp_enqueue_script( 'algolia-search', plugin_dir_url( __FILE__ ) . $algolia, array(), '1.0.0', true );

	// Load CSS.
	wp_enqueue_style( 'algolia-theme', plugin_dir_url( __FILE__ ) . 'css/satellite-min.css', array(), filemtime( plugin_dir_path( __FILE__ ) . 'css/satellite-min.css' ), false );
	wp_enqueue_style( 'algolia-theme-custom', plugin_dir_url( __FILE__ ) . 'css/custom.css', array(), filemtime( plugin_dir_path( __FILE__ ) . 'css/custom.css' ), false );
}
add_action( 'wp_enqueue_scripts', 'algolia_load_assets' );

/**
 * Convert JS file into a JS module.
 */
add_filter( 'script_loader_tag', 'algolia_change_script_tags', 10, 3 );
function algolia_change_script_tags( $tag, $handle, $src ) {
	if ( 'algolia-search' == $handle ) {
		$tag = '<script type="module" src="' . $src . '" id="' . $handle . '-js"></script>'; //phpcs:ignore
	}
	return $tag;
}

/**
 * Add MySQL request to default WP query.
 */
function algolia_filter_where( $where = '' ) {
	if ( ! is_admin() ) {
		return $where .= "AND trim(coalesce(post_content, '')) <>''";
	}
}
add_filter( 'posts_where', 'algolia_filter_where' );

/**
 * The HTML for the search box
 *
 * @param string $search_title the title for the search box.
 * @param string $header the heading type, eg h1, h2 etc...
 * @return html code
 */
function algolia_search_html( $search_title = 'How can we help you?', $header = 'h2' ) {

	$html  = '<div class="search__heading"><' . $header . '>' . $search_title . ' </' . $header . '></div>';
	$html .= '<div id="searchbox" class="search__search-bar"></div>';
	$html .= '<div style="display:inline-block"></div>';
	$html .= '<div id="hits"></div>';
	$html .= '<div id="tags-list"></div>';

	return $html;
}

/**
 * Display search fields menu.
 */
function algolia_search_fields_menu() {

	$html  = '<ul class="menu-algolia-section">';
	$html .= '<li class="menu-algolia-section-all">All</li>';
	$html .= '</ul>';

	return $html;
}

/**
 * Display search fields mobile menu.
 */
function algolia_search_fields_mobile_menu() {

	$html  = '<div class="mobile-menu-algolia-section-title">Category</div>';
	$html .= '<select class="mobile-menu-algolia-section">';
	$html .= '<option value="menu-algolia-section-all" selected="selected">All</option>';
	$html .= '</select>';
	$html .= '<div class="mobile-menu-algolia-wrapper"></div>';

	return $html;
}

/**
 * Short code for display search box.
 *
 * @return html code
 */
function algolia_search_func() {
	return algolia_search_html();
}
add_shortcode( 'algolia_search', 'algolia_search_func' );

/**
 * Disable params ?s= as WP search so we can use it instead.
 *  ( let's replace ?=s with ?search_query= instead )
 */
add_filter(
	'init',
	function () {
		global $wp;
		$wp->add_query_var( 'search_query' );
		$wp->remove_query_var( 's' );
	}
);
add_filter(
	'request',
	function ( $request ) {
		if ( isset( $_REQUEST['search_query'] ) ) {
			$request['s'] = $_REQUEST['search_query'];
		}
		return $request;
	}
);
