<?php

defined( 'ABSPATH' ) || exit;

return array(
	/* translators: %s: plugin name. */
	'description'         => sprintf( __( 'Post type created with the "%s" plugin.', 'custom-post-types' ), CPT_NAME ),
	'public'              => true,
	'hierarchical'        => false,
	'exclude_from_search' => false,
	'show_ui'             => true,
	'show_in_menu'        => true,
	'show_in_rest'        => true,
	'menu_icon'           => 'dashicons-tag',
	'capability_type'     => 'post',
	'map_meta_cap'        => true,
	'supports'            => array( 'title' ),
	'has_archive'         => false,
	'rewrite'             => array(
		'with_front' => false,
	),
);
