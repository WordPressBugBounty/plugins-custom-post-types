<?php

namespace TotalPress\CustomPostTypes\Importers;

defined( 'ABSPATH' ) || exit;

/**
 * Custom Post Type UI: post types and taxonomies (options "cptui_post_types" and "cptui_taxonomies").
 */
class CptUi extends Source {
	/**
	 * @return string
	 */
	public function get_id() {
		return 'cptui';
	}

	/**
	 * @return string
	 */
	public function get_label() {
		return 'Custom Post Type UI';
	}

	/**
	 * @return bool
	 */
	public function is_plugin_active() {
		return defined( 'CPTUI_VERSION' );
	}

	/**
	 * @return string[]
	 */
	public function get_limits() {
		return array(
			__( 'Custom fields: Custom Post Type UI creates only post types and taxonomies.', 'custom-post-types' ),
			__( 'Post types: menu position, "show in menu", "show UI", capability type, custom supports, query var, REST API base / controller / namespace, custom archive slug, "with front", "delete with user", "can export" and the "enter title here" text.', 'custom-post-types' ),
			__( 'Built-in taxonomies (categories, tags) assigned from the post type settings.', 'custom-post-types' ),
			__( 'Taxonomies: REST API visibility, admin column, quick edit, sort, default term and meta box settings.', 'custom-post-types' ),
		);
	}

	/**
	 * @param string $option
	 *
	 * @return array
	 */
	private function get_option( $option ) {
		$value = get_option( $option, array() );
		if ( is_string( $value ) ) { // Very old versions.
			$value = maybe_unserialize( $value );
		}
		return is_array( $value ) ? $value : array();
	}

	/**
	 * @return array[]
	 */
	protected function read_items() {
		$items      = array();
		$taxonomies = $this->get_option( 'cptui_taxonomies' );

		foreach ( $taxonomies as $key => $settings ) {
			if ( ! is_array( $settings ) ) {
				continue;
			}
			$key    = $this->text( ! empty( $settings['name'] ) ? $settings['name'] : $key );
			$notes  = array();
			$plural = ! empty( $settings['label'] ) ? $settings['label'] : $key;
			if ( isset( $settings['show_in_rest'] ) && 'false' === $settings['show_in_rest'] ) {
				$notes[] = __( 'The taxonomies of this plugin are always available in the REST API (block editor).', 'custom-post-types' );
			}
			if ( isset( $settings['rewrite'] ) && 'false' === $settings['rewrite'] ) {
				$notes[] = __( 'Permalinks disabled in the source plugin: the definition uses the permalinks of this plugin.', 'custom-post-types' );
			}
			$items[] = array(
				'type'      => self::TYPE_TAXONOMY,
				'source_id' => $key,
				'id'        => $key,
				'label'     => $plural,
				'supported' => '' !== $key,
				'meta'      => $this->taxonomy_meta(
					array(
						'id'           => $key,
						'singular'     => ! empty( $settings['singular_label'] ) ? $settings['singular_label'] : $plural,
						'plural'       => $plural,
						'slug'         => ! empty( $settings['rewrite_slug'] ) ? $settings['rewrite_slug'] : $key,
						'post_types'   => isset( $settings['object_types'] ) ? $settings['object_types'] : array(),
						'public'       => isset( $settings['public'] ) ? $settings['public'] : true,
						'hierarchical' => isset( $settings['hierarchical'] ) ? $settings['hierarchical'] : false,
						'labels'       => isset( $settings['labels'] ) ? $settings['labels'] : array(),
					)
				),
				'notes'     => $notes,
			);
		}

		foreach ( $this->get_option( 'cptui_post_types' ) as $key => $settings ) {
			if ( ! is_array( $settings ) ) {
				continue;
			}
			$key      = $this->text( ! empty( $settings['name'] ) ? $settings['name'] : $key );
			$notes    = array();
			$plural   = ! empty( $settings['label'] ) ? $settings['label'] : $key;
			$supports = isset( $settings['supports'] ) ? (array) $settings['supports'] : array();

			$ignored = array_diff( $supports, self::POST_TYPE_SUPPORTS, array( 'none' ) );
			if ( ! empty( $settings['custom_supports'] ) ) {
				$ignored = array_merge( $ignored, array_map( 'trim', explode( ',', $settings['custom_supports'] ) ) );
			}
			if ( $ignored ) {
				/* translators: %s: list of features. */
				$notes[] = sprintf( __( 'Features not available in the settings of this plugin: %s.', 'custom-post-types' ), implode( ', ', $ignored ) );
			}
			if ( in_array( 'none', $supports, true ) ) {
				$notes[] = __( 'No editor features in the source plugin: the title is enabled.', 'custom-post-types' );
			}
			foreach ( isset( $settings['taxonomies'] ) ? (array) $settings['taxonomies'] : array() as $taxonomy ) {
				$assigned = isset( $taxonomies[ $taxonomy ]['object_types'] ) && in_array( $key, (array) $taxonomies[ $taxonomy ]['object_types'], true );
				if ( ! $assigned ) {
					/* translators: %s: taxonomy key. */
					$notes[] = sprintf( __( 'The taxonomy "%s" is not assigned: assign it from the taxonomy settings.', 'custom-post-types' ), $taxonomy );
				}
			}
			if ( ! empty( $settings['has_archive_string'] ) && isset( $settings['has_archive'] ) && 'true' === $settings['has_archive'] ) {
				/* translators: %s: archive slug. */
				$notes[] = sprintf( __( 'Custom archive slug "%s" not migrated: the archive uses the post type slug.', 'custom-post-types' ), $settings['has_archive_string'] );
			}
			if ( isset( $settings['rewrite'] ) && 'false' === $settings['rewrite'] ) {
				$notes[] = __( 'Permalinks disabled in the source plugin: the definition uses the permalinks of this plugin.', 'custom-post-types' );
			}
			if ( ( isset( $settings['show_ui'] ) && 'false' === $settings['show_ui'] ) || ( isset( $settings['show_in_menu'] ) && 'false' === $settings['show_in_menu'] ) || ! empty( $settings['show_in_menu_string'] ) || ! empty( $settings['menu_position'] ) ) {
				$notes[] = __( 'Advanced settings (menu, capabilities, REST API base, query var...) are not migrated.', 'custom-post-types' );
			}

			$items[] = array(
				'type'      => self::TYPE_POST_TYPE,
				'source_id' => $key,
				'id'        => $key,
				'label'     => $plural,
				'supported' => '' !== $key,
				'meta'      => $this->post_type_meta(
					array(
						'id'                  => $key,
						'singular'            => ! empty( $settings['singular_label'] ) ? $settings['singular_label'] : $plural,
						'plural'              => $plural,
						'slug'                => ! empty( $settings['rewrite_slug'] ) ? $settings['rewrite_slug'] : $key,
						'supports'            => in_array( 'none', $supports, true ) ? array( 'title' ) : $supports,
						'menu_icon'           => isset( $settings['menu_icon'] ) ? $settings['menu_icon'] : '',
						'public'              => isset( $settings['public'] ) ? $settings['public'] : true,
						'hierarchical'        => isset( $settings['hierarchical'] ) ? $settings['hierarchical'] : false,
						'has_archive'         => isset( $settings['has_archive'] ) ? $settings['has_archive'] : false,
						'exclude_from_search' => isset( $settings['exclude_from_search'] ) ? $settings['exclude_from_search'] : false,
						'show_in_rest'        => isset( $settings['show_in_rest'] ) ? $settings['show_in_rest'] : true,
						'labels'              => isset( $settings['labels'] ) ? $settings['labels'] : array(),
					)
				),
				'notes'     => $notes,
			);
		}

		return $items;
	}
}
