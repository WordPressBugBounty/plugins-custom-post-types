<?php

namespace TotalPress\CustomPostTypes\Importers;

defined( 'ABSPATH' ) || exit;

/**
 * A plugin whose definitions (post types, taxonomies, field groups) can be imported.
 *
 * The data is read from the database, so it can be imported also when the plugin is not active.
 * Every item is converted to the settings saved by this plugin (post meta of the definition).
 */
abstract class Source {
	const TYPE_POST_TYPE   = 'post_type';
	const TYPE_TAXONOMY    = 'taxonomy';
	const TYPE_FIELD_GROUP = 'field_group';
	const TYPE_OTHER       = 'other';

	/**
	 * "supports" values of the post type settings.
	 */
	const POST_TYPE_SUPPORTS = array( 'title', 'editor', 'comments', 'revisions', 'trackbacks', 'author', 'excerpt', 'page-attributes', 'thumbnail', 'custom-fields', 'post-formats' );

	/**
	 * Labels of the post type settings.
	 */
	const POST_TYPE_LABELS = array( 'add_new_item', 'edit_item', 'new_item', 'view_item', 'view_items', 'search_items', 'not_found', 'not_found_in_trash', 'parent_item_colon', 'all_items', 'archives' );

	/**
	 * Labels of the taxonomy settings.
	 */
	const TAXONOMY_LABELS = array( 'add_new_item', 'edit_item', 'new_item_name', 'view_item', 'update_item', 'search_items', 'not_found', 'parent_item', 'parent_item_colon', 'all_items' );

	/**
	 * Field types that exist only in the PRO version (placeholders in the free version).
	 */
	const PRO_FIELD_TYPES = array( 'embed', 'link', 'map', 'range', 'switch', 'user_rel', 'separator', 'password' );

	/**
	 * Unique id of the source (used in the import form).
	 *
	 * @return string
	 */
	abstract public function get_id();

	/**
	 * Plugin name.
	 *
	 * @return string
	 */
	abstract public function get_label();

	/**
	 * Whether the plugin is active.
	 *
	 * @return bool
	 */
	abstract public function is_plugin_active();

	/**
	 * What cannot be migrated because it is not available in this plugin (shown in the import page).
	 *
	 * @return string[]
	 */
	public function get_limits() {
		return array();
	}

	/**
	 * Definitions found in the database, converted to the settings of this plugin.
	 *
	 * Every item:
	 * - type:      self::TYPE_POST_TYPE, self::TYPE_TAXONOMY, self::TYPE_FIELD_GROUP
	 *              or self::TYPE_OTHER (content types that cannot be imported);
	 * - source_id: id of the item in the source plugin (unique for the type);
	 * - id:        id of the definition in this plugin;
	 * - label:     title of the definition;
	 * - enabled:   false if the item is disabled in the source plugin;
	 * - supported: false if the item cannot be imported (reason in notes);
	 * - meta:      settings saved as post meta of the definition;
	 * - notes:     what is not migrated or behaves differently.
	 *
	 * @return array[]
	 */
	abstract protected function read_items();

	/**
	 * @return array[]
	 */
	public function get_items() {
		$items = array();
		foreach ( $this->read_items() as $item ) {
			$item = wp_parse_args(
				$item,
				array(
					'type'      => '',
					'source_id' => '',
					'id'        => '',
					'label'     => '',
					'enabled'   => true,
					'supported' => true,
					'meta'      => array(),
					'notes'     => array(),
				)
			);
			if ( isset( $item['meta']['id'] ) ) {
				$item['id'] = $item['meta']['id'];
			}
			if ( empty( $item['label'] ) ) {
				$item['label'] = $item['id'];
			}
			$item['label']  = wp_strip_all_tags( $item['label'] );
			$item['notes']  = array_values( array_unique( array_filter( $item['notes'] ) ) );
			$item['source'] = $this->get_id();
			$item['key']    = $this->get_id() . ':' . $item['type'] . ':' . $item['source_id'];
			$items[]        = $item;
		}
		return $items;
	}

	/**
	 * Posts of an internal post type of the source plugin, with any status
	 * (the post types and statuses are not registered when the plugin is not active).
	 *
	 * @param string|string[] $post_type
	 * @param int|null        $parent_id Only children of this post.
	 *
	 * @return \WP_Post[]
	 */
	protected function get_raw_posts( $post_type, $parent_id = null ) {
		global $wpdb;
		$post_types   = (array) $post_type;
		$placeholders = implode( ', ', array_fill( 0, count( $post_types ), '%s' ) );
		$args         = $post_types;
		$where_parent = '';
		if ( null !== $parent_id ) {
			$where_parent = ' AND post_parent = %d';
			$args[]       = (int) $parent_id;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- placeholders built above, read only.
		$ids   = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type IN ( {$placeholders} ) AND post_status NOT IN ( 'trash', 'auto-draft', 'inherit' ){$where_parent} ORDER BY menu_order ASC, ID ASC", $args ) );
		$posts = array();
		foreach ( $ids as $id ) {
			$post = get_post( (int) $id );
			if ( $post ) {
				$posts[] = $post;
			}
		}
		return $posts;
	}

	/**
	 * "true" / "false", the values of the YES / NO settings.
	 *
	 * @param mixed $value
	 *
	 * @return string
	 */
	protected function yes_no( $value ) {
		return true === filter_var( $value, FILTER_VALIDATE_BOOLEAN ) ? 'true' : 'false';
	}

	/**
	 * @param mixed $value
	 *
	 * @return string
	 */
	protected function text( $value ) {
		return is_scalar( $value ) ? trim( (string) $value ) : '';
	}

	/**
	 * Settings of a post type.
	 *
	 * @param array $args id, singular, plural, slug, supports, menu_icon, public, hierarchical, has_archive,
	 *                    exclude_from_search, show_in_rest, labels.
	 *
	 * @return array
	 */
	protected function post_type_meta( $args ) {
		$meta   = array(
			'id'                  => sanitize_title( $this->text( $args['id'] ) ),
			'singular'            => sanitize_text_field( $this->text( $args['singular'] ) ),
			'plural'              => sanitize_text_field( $this->text( $args['plural'] ) ),
			'slug'                => ! empty( $args['slug'] ) ? sanitize_title( $args['slug'] ) : '',
			'supports'            => array_values( array_intersect( self::POST_TYPE_SUPPORTS, (array) ( isset( $args['supports'] ) ? $args['supports'] : array() ) ) ),
			'menu_icon'           => $this->menu_icon( isset( $args['menu_icon'] ) ? $args['menu_icon'] : '' ),
			'public'              => $this->yes_no( isset( $args['public'] ) ? $args['public'] : true ),
			'admin_only'          => 'false',
			'hierarchical'        => $this->yes_no( isset( $args['hierarchical'] ) ? $args['hierarchical'] : false ),
			'has_archive'         => $this->yes_no( isset( $args['has_archive'] ) ? $args['has_archive'] : false ),
			'exclude_from_search' => $this->yes_no( isset( $args['exclude_from_search'] ) ? $args['exclude_from_search'] : false ),
			'show_in_rest'        => $this->yes_no( isset( $args['show_in_rest'] ) ? $args['show_in_rest'] : true ),
		);
		$labels = isset( $args['labels'] ) && is_array( $args['labels'] ) ? $args['labels'] : array();
		foreach ( self::POST_TYPE_LABELS as $label ) {
			if ( ! empty( $labels[ $label ] ) && is_string( $labels[ $label ] ) ) {
				$meta[ 'labels_' . $label ] = sanitize_text_field( $labels[ $label ] );
			}
		}
		return $meta;
	}

	/**
	 * Menu icon: dashicon, URL or data URI.
	 *
	 * @param mixed $icon
	 *
	 * @return string
	 */
	protected function menu_icon( $icon ) {
		$icon = $this->text( $icon );
		if ( 0 === strpos( $icon, 'dashicons-' ) ) {
			return sanitize_html_class( $icon );
		}
		if ( 0 === strpos( $icon, 'data:image/' ) ) {
			return preg_replace( '/[^A-Za-z0-9+\/=:;,.\-]/', '', $icon );
		}
		return wp_http_validate_url( $icon ) ? esc_url_raw( $icon ) : '';
	}

	/**
	 * Settings of a taxonomy.
	 *
	 * @param array $args id, singular, plural, slug, post_types, public, hierarchical, labels.
	 *
	 * @return array
	 */
	protected function taxonomy_meta( $args ) {
		$meta   = array(
			'id'           => sanitize_title( $this->text( $args['id'] ) ),
			'singular'     => sanitize_text_field( $this->text( $args['singular'] ) ),
			'plural'       => sanitize_text_field( $this->text( $args['plural'] ) ),
			'slug'         => ! empty( $args['slug'] ) ? sanitize_title( $args['slug'] ) : '',
			'supports'     => array_values( array_unique( array_filter( array_map( 'sanitize_key', array_filter( (array) ( isset( $args['post_types'] ) ? $args['post_types'] : array() ), 'is_string' ) ) ) ) ),
			'public'       => $this->yes_no( isset( $args['public'] ) ? $args['public'] : true ),
			'admin_only'   => 'false',
			'hierarchical' => $this->yes_no( isset( $args['hierarchical'] ) ? $args['hierarchical'] : false ),
		);
		$labels = isset( $args['labels'] ) && is_array( $args['labels'] ) ? $args['labels'] : array();
		foreach ( self::TAXONOMY_LABELS as $label ) {
			if ( ! empty( $labels[ $label ] ) && is_string( $labels[ $label ] ) ) {
				$meta[ 'labels_' . $label ] = sanitize_text_field( $labels[ $label ] );
			}
		}
		return $meta;
	}

	/**
	 * Settings of a field group.
	 *
	 * @param array $args id, supports, position, order, show_in_rest, fields.
	 *
	 * @return array
	 */
	protected function field_group_meta( $args ) {
		$position = isset( $args['position'] ) && in_array( $args['position'], array( 'normal', 'side', 'advanced' ), true ) ? $args['position'] : 'normal';
		return array(
			'id'           => sanitize_title( $args['id'] ),
			'supports'     => array_values( array_unique( (array) ( isset( $args['supports'] ) ? $args['supports'] : array() ) ) ),
			'position'     => $position,
			'order'        => isset( $args['order'] ) && is_numeric( $args['order'] ) ? (string) (int) $args['order'] : '',
			'admin_only'   => 'false',
			'show_in_rest' => $this->yes_no( isset( $args['show_in_rest'] ) ? $args['show_in_rest'] : false ),
			'fields'       => isset( $args['fields'] ) ? array_values( $args['fields'] ) : array(),
		);
	}

	/**
	 * A field of a field group, as saved by the field group settings.
	 *
	 * @param array $args label, key, type, required, info, extra, wrap (width, class, id).
	 *
	 * @return array
	 */
	protected function field( $args ) {
		$wrap  = isset( $args['wrap'] ) && is_array( $args['wrap'] ) ? $args['wrap'] : array();
		$width = isset( $wrap['width'] ) && is_numeric( $wrap['width'] ) ? (int) $wrap['width'] : 0;
		$extra = isset( $args['extra'] ) && is_array( $args['extra'] ) ? $args['extra'] : array();
		foreach ( $extra as $key => $value ) {
			if ( '' === $value || null === $value || array() === $value || false === $value ) {
				unset( $extra[ $key ] );
			} elseif ( 'content' === $key && is_scalar( $value ) ) {
				$extra[ $key ] = wp_kses_post( (string) $value );
			} elseif ( 'options' === $key && is_scalar( $value ) ) {
				$extra[ $key ] = sanitize_textarea_field( (string) $value );
			} elseif ( is_scalar( $value ) ) {
				$extra[ $key ] = sanitize_text_field( (string) $value ); // Saved as strings, like the field group settings.
			}
		}
		return array(
			'label'       => sanitize_text_field( $this->text( isset( $args['label'] ) ? $args['label'] : '' ) ),
			'key'         => sanitize_text_field( $this->text( isset( $args['key'] ) ? $args['key'] : '' ) ),
			'required'    => $this->yes_no( ! empty( $args['required'] ) ),
			'type'        => $args['type'],
			'info'        => isset( $args['info'] ) ? wp_kses_post( $this->text( $args['info'] ) ) : '',
			'wrap_width'  => $width > 0 && $width < 100 ? (string) $width : '',
			'wrap_layout' => '',
			'wrap_class'  => isset( $wrap['class'] ) ? sanitize_text_field( $this->text( $wrap['class'] ) ) : '',
			'wrap_id'     => isset( $wrap['id'] ) ? sanitize_text_field( $this->text( $wrap['id'] ) ) : '',
			'extra'       => $extra,
		);
	}

	/**
	 * Options of select, checkbox and radio fields ("value|Label" rows).
	 *
	 * @param array $choices value => label.
	 *
	 * @return string
	 */
	protected function options( $choices ) {
		$rows = array();
		foreach ( (array) $choices as $value => $label ) {
			$value = sanitize_text_field( str_replace( '|', '', $this->text( $value ) ) );
			$label = sanitize_text_field( $this->text( $label ) );
			if ( '' === $value ) {
				continue;
			}
			$rows[] = $value === $label || '' === $label ? $value : $value . '|' . $label;
		}
		return implode( "\n", $rows );
	}

	/**
	 * Notes valid for every field of a group: PRO field types and keys changed by the field group settings.
	 *
	 * @param array $fields
	 * @param array $notes
	 *
	 * @return array
	 */
	protected function fields_notes( $fields, $notes = array() ) {
		$keys = array();
		foreach ( $fields as $field ) {
			if ( in_array( $field['type'], self::PRO_FIELD_TYPES, true ) && ! cpt_utils()->is_pro_version_active() ) {
				/* translators: 1: field label, 2: field type. */
				$notes[] = sprintf( __( '"%1$s": the "%2$s" field type requires the PRO version (the saved values are kept).', 'custom-post-types' ), $field['label'], $field['type'] );
			}
			if ( sanitize_title( $field['key'] ) !== $field['key'] ) {
				/* translators: %s: field key. */
				$notes[] = sprintf( __( 'The key "%s" contains uppercase letters or special characters: it is changed if the field group is saved from its settings, and the values saved with the original key are no longer read.', 'custom-post-types' ), $field['key'] );
			}
			if ( isset( $keys[ $field['key'] ] ) ) {
				/* translators: %s: field key. */
				$notes[] = sprintf( __( 'The key "%s" is used by more than one field.', 'custom-post-types' ), $field['key'] );
			}
			$keys[ $field['key'] ] = true;
		}
		return $notes;
	}
}
