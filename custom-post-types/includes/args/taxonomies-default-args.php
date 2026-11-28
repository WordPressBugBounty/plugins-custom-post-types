<?php

defined( 'ABSPATH' ) || exit;

return array(
	/* translators: %s: plugin name. */
	'description'       => sprintf( __( 'Taxonomy created with the "%s" plugin.', 'custom-post-types' ), CPT_NAME ),
	'public'            => true,
	'hierarchical'      => false,
	'show_ui'           => true,
	'show_in_menu'      => true,
	'show_in_rest'      => true,
	'show_admin_column' => true,
	'rewrite'           => array(
		'with_front'   => false,
		'hierarchical' => true,
	),
);
