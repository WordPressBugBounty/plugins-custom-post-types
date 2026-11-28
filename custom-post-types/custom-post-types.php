<?php
/*
Plugin Name: Custom post types
Plugin URI: https://totalpress.org/plugins/custom-post-types?utm_source=wp-dashboard&utm_medium=installed-plugin&utm_campaign=custom-post-types
Description: Create / manage custom post types, custom taxonomies, custom admin pages, custom fields and custom templates easily, directly from the WordPress dashboard without writing code.
Author: TotalPress.org
Author URI: https://totalpress.org/?utm_source=wp-dashboard&utm_medium=installed-plugin&utm_campaign=custom-post-types
Text Domain: custom-post-types
Domain Path: /languages/
Version: 5.1.0
Requires at least: 6.0
Requires PHP: 7.4
*/

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'CPT_PLUGIN_FILE' ) ) {
	define( 'CPT_PLUGIN_FILE', __FILE__ );
}

require_once dirname( CPT_PLUGIN_FILE ) . '/src/autoload.php';

require_once dirname( CPT_PLUGIN_FILE ) . '/includes/functions.php';

try {
	cpt_core();
} catch ( \Exception | \Throwable $e ) {
	$cpt_feedback      = array(
		'message' => $e->getMessage(),
		'trace'   => $e->getTrace(),
	);
	$cpt_feedback_json = wp_json_encode( $cpt_feedback, JSON_UNESCAPED_SLASHES );
	$cpt_feedback_json = str_replace( ABSPATH, '*/', $cpt_feedback_json );
	cpt_ui()->send_feedback( $cpt_feedback_json );
	throw $e;
}
