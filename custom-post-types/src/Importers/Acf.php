<?php

namespace TotalPress\CustomPostTypes\Importers;

defined( 'ABSPATH' ) || exit;

/**
 * Advanced Custom Fields (and ACF PRO): post types, taxonomies (ACF 6.1+) and field groups saved in the database.
 * Field groups registered only from PHP code or local JSON files are not read.
 */
class Acf extends Source {
	/**
	 * Taxonomies defined in ACF: taxonomy => assigned post types.
	 *
	 * @var array|null
	 */
	private $taxonomies = null;

	/**
	 * @return string
	 */
	public function get_id() {
		return 'acf';
	}

	/**
	 * @return string
	 */
	public function get_label() {
		return 'Advanced Custom Fields';
	}

	/**
	 * @return bool
	 */
	public function is_plugin_active() {
		return class_exists( 'ACF' );
	}

	/**
	 * @return string[]
	 */
	public function get_limits() {
		return array(
			__( 'Field types: gallery, flexible content, clone, icon picker (date time picker migrated as text). The Google Map field (PRO) does not read the saved locations.', 'custom-post-types' ),
			__( 'Repeater values: ACF saves every row in separate meta, this plugin saves the rows in one meta.', 'custom-post-types' ),
			__( 'Conditional logic, default values, validation (min / max rows, character limits except for text), return formats and the "group" field (its sub fields are migrated as separate fields).', 'custom-post-types' ),
			__( 'Location rules other than post type, taxonomy, user, media, comment, menu item and page (post status, format, category, template, user role...).', 'custom-post-types' ),
			__( 'Field group settings: style, label and instruction placement, hide on screen.', 'custom-post-types' ),
			__( 'Options pages and blocks (ACF PRO), field groups registered from PHP code or local JSON, bidirectional relationships.', 'custom-post-types' ),
			__( 'Post types: menu position, "show in menu", capabilities, REST API base and namespace, query var and custom archive slug. Taxonomies: REST API visibility, default term, admin column and meta box settings.', 'custom-post-types' ),
		);
	}

	/**
	 * @return array[]
	 */
	protected function read_items() {
		$items = array();
		foreach ( $this->get_raw_posts( 'acf-taxonomy' ) as $post ) {
			$items[] = $this->read_taxonomy( $post );
		}
		foreach ( $this->get_raw_posts( 'acf-post-type' ) as $post ) {
			$items[] = $this->read_post_type( $post );
		}
		foreach ( $this->get_raw_posts( 'acf-field-group' ) as $post ) {
			$items[] = $this->read_field_group( $post );
		}
		return $items;
	}

	/**
	 * @param \WP_Post $post
	 *
	 * @return array
	 */
	private function get_settings( $post ) {
		$settings = maybe_unserialize( $post->post_content );
		return is_array( $settings ) ? $settings : array();
	}

	/**
	 * Rewrite slug used by ACF: the post type / taxonomy key, a custom slug or none.
	 *
	 * @param array  $settings
	 * @param string $key
	 * @param array  $notes
	 *
	 * @return string
	 */
	private function get_slug( $settings, $key, &$notes ) {
		$rewrite = isset( $settings['rewrite'] ) && is_array( $settings['rewrite'] ) ? $settings['rewrite'] : array();
		$mode    = isset( $rewrite['permalink_rewrite'] ) ? $rewrite['permalink_rewrite'] : '';
		if ( 'custom_permalink' === $mode && ! empty( $rewrite['slug'] ) ) {
			return $this->text( $rewrite['slug'] );
		}
		if ( 'no_permalink' === $mode ) {
			$notes[] = __( 'Permalinks disabled in the source plugin: the definition uses the permalinks of this plugin.', 'custom-post-types' );
		}
		return $key;
	}

	/**
	 * @return array
	 */
	private function get_taxonomies() {
		if ( null === $this->taxonomies ) {
			$this->taxonomies = array();
			foreach ( $this->get_raw_posts( 'acf-taxonomy' ) as $post ) {
				$settings = $this->get_settings( $post );
				if ( ! empty( $settings['taxonomy'] ) ) {
					$this->taxonomies[ $settings['taxonomy'] ] = isset( $settings['object_type'] ) ? (array) $settings['object_type'] : array();
				}
			}
		}
		return $this->taxonomies;
	}

	/**
	 * @param \WP_Post $post
	 *
	 * @return array
	 */
	private function read_post_type( $post ) {
		$settings = $this->get_settings( $post );
		$key      = isset( $settings['post_type'] ) ? $this->text( $settings['post_type'] ) : '';
		$labels   = isset( $settings['labels'] ) && is_array( $settings['labels'] ) ? $settings['labels'] : array();
		$notes    = array();

		$icon = isset( $settings['menu_icon'] ) ? $settings['menu_icon'] : '';
		if ( is_array( $icon ) ) { // ACF 6.3+: array( type, value ).
			$type = isset( $icon['type'] ) ? $icon['type'] : '';
			$icon = isset( $icon['value'] ) ? $icon['value'] : '';
			if ( 'media_library' === $type ) {
				$icon = (string) wp_get_attachment_url( (int) $icon );
			}
		}

		$supports = isset( $settings['supports'] ) ? (array) $settings['supports'] : array();
		$ignored  = array_diff( $supports, self::POST_TYPE_SUPPORTS );
		if ( $ignored ) {
			/* translators: %s: list of features. */
			$notes[] = sprintf( __( 'Features not available in the settings of this plugin: %s.', 'custom-post-types' ), implode( ', ', $ignored ) );
		}

		$taxonomies = $this->get_taxonomies();
		foreach ( isset( $settings['taxonomies'] ) ? (array) $settings['taxonomies'] : array() as $taxonomy ) {
			if ( ! isset( $taxonomies[ $taxonomy ] ) || ! in_array( $key, $taxonomies[ $taxonomy ], true ) ) {
				/* translators: %s: taxonomy key. */
				$notes[] = sprintf( __( 'The taxonomy "%s" is not assigned: assign it from the taxonomy settings.', 'custom-post-types' ), $taxonomy );
			}
		}

		if ( ! empty( $settings['has_archive'] ) && ! empty( $settings['has_archive_slug'] ) ) {
			/* translators: %s: archive slug. */
			$notes[] = sprintf( __( 'Custom archive slug "%s" not migrated: the archive uses the post type slug.', 'custom-post-types' ), $settings['has_archive_slug'] );
		}
		if ( ! empty( $settings['advanced_configuration'] ) ) {
			$notes[] = __( 'Advanced settings (menu, capabilities, REST API base, query var...) are not migrated.', 'custom-post-types' );
		}

		$plural   = ! empty( $labels['name'] ) ? $labels['name'] : $post->post_title;
		$singular = ! empty( $labels['singular_name'] ) ? $labels['singular_name'] : $plural;

		return array(
			'type'      => self::TYPE_POST_TYPE,
			'source_id' => $key,
			'id'        => $key,
			'label'     => $plural,
			'enabled'   => 'publish' === $post->post_status,
			'supported' => '' !== $key,
			'meta'      => $this->post_type_meta(
				array(
					'id'                  => $key,
					'singular'            => $singular,
					'plural'              => $plural,
					'slug'                => $this->get_slug( $settings, $key, $notes ),
					'supports'            => $supports,
					'menu_icon'           => $icon,
					'public'              => isset( $settings['public'] ) ? $settings['public'] : true,
					'hierarchical'        => ! empty( $settings['hierarchical'] ),
					'has_archive'         => ! empty( $settings['has_archive'] ),
					'exclude_from_search' => ! empty( $settings['exclude_from_search'] ),
					'show_in_rest'        => isset( $settings['show_in_rest'] ) ? $settings['show_in_rest'] : true,
					'labels'              => $labels,
				)
			),
			'notes'     => $notes,
		);
	}

	/**
	 * @param \WP_Post $post
	 *
	 * @return array
	 */
	private function read_taxonomy( $post ) {
		$settings = $this->get_settings( $post );
		$key      = isset( $settings['taxonomy'] ) ? $this->text( $settings['taxonomy'] ) : '';
		$labels   = isset( $settings['labels'] ) && is_array( $settings['labels'] ) ? $settings['labels'] : array();
		$notes    = array();
		if ( isset( $settings['show_in_rest'] ) && ! $settings['show_in_rest'] ) {
			$notes[] = __( 'The taxonomies of this plugin are always available in the REST API (block editor).', 'custom-post-types' );
		}
		if ( ! empty( $settings['advanced_configuration'] ) ) {
			$notes[] = __( 'Advanced settings (menu, capabilities, REST API base, query var...) are not migrated.', 'custom-post-types' );
		}
		$plural   = ! empty( $labels['name'] ) ? $labels['name'] : $post->post_title;
		$singular = ! empty( $labels['singular_name'] ) ? $labels['singular_name'] : $plural;

		return array(
			'type'      => self::TYPE_TAXONOMY,
			'source_id' => $key,
			'id'        => $key,
			'label'     => $plural,
			'enabled'   => 'publish' === $post->post_status,
			'supported' => '' !== $key,
			'meta'      => $this->taxonomy_meta(
				array(
					'id'           => $key,
					'singular'     => $singular,
					'plural'       => $plural,
					'slug'         => $this->get_slug( $settings, $key, $notes ),
					'post_types'   => isset( $settings['object_type'] ) ? $settings['object_type'] : array(),
					'public'       => isset( $settings['public'] ) ? $settings['public'] : true,
					'hierarchical' => ! empty( $settings['hierarchical'] ),
					'labels'       => $labels,
				)
			),
			'notes'     => $notes,
		);
	}

	/**
	 * @param \WP_Post $post
	 *
	 * @return array
	 */
	private function read_field_group( $post ) {
		$settings = $this->get_settings( $post );
		$notes    = array();
		$supports = $this->get_supports( isset( $settings['location'] ) ? $settings['location'] : array(), $notes );
		$fields   = $this->read_fields( $post->ID, '', '', $notes );
		$position = isset( $settings['position'] ) ? $settings['position'] : 'normal';

		if ( empty( $supports ) ) {
			$notes[] = __( 'No location rule can be converted: the field group is migrated without assignment, as a draft.', 'custom-post-types' );
		}

		return array(
			'type'      => self::TYPE_FIELD_GROUP,
			'source_id' => $post->post_name,
			'id'        => sanitize_title( $post->post_name ),
			'label'     => $post->post_title,
			'enabled'   => 'publish' === $post->post_status,
			'meta'      => $this->field_group_meta(
				array(
					'id'           => $post->post_name,
					'supports'     => $supports,
					'position'     => 'side' === $position ? 'side' : 'normal',
					'order'        => $post->menu_order,
					'show_in_rest' => ! empty( $settings['show_in_rest'] ),
					'fields'       => $fields,
				)
			),
			'notes'     => $this->fields_notes( $fields, $notes ),
		);
	}

	/**
	 * Location rules: every "OR" group with a supported "==" rule becomes an assignment, the other rules are ignored.
	 *
	 * @param array $location
	 * @param array $notes
	 *
	 * @return string[]
	 */
	private function get_supports( $location, &$notes ) {
		$supports = array();
		$extra    = array(
			'user_form'     => 'extra/users',
			'user_role'     => 'extra/users',
			'current_user'  => '',
			'attachment'    => 'extra/media',
			'comment'       => 'extra/comments',
			'nav_menu_item' => 'extra/menu-items',
		);
		foreach ( (array) $location as $rules ) {
			$assigned = false;
			$ignored  = array();
			foreach ( (array) $rules as $rule ) {
				$param    = isset( $rule['param'] ) ? $rule['param'] : '';
				$operator = isset( $rule['operator'] ) ? $rule['operator'] : '==';
				$value    = isset( $rule['value'] ) ? $this->text( $rule['value'] ) : '';
				$support  = '';
				if ( '==' === $operator && ! $assigned ) {
					if ( 'post_type' === $param && 'all' !== $value && '' !== $value ) {
						$support = 'cpt/' . $value;
					} elseif ( 'taxonomy' === $param && 'all' !== $value && '' !== $value ) {
						$support = 'tax/' . $value;
					} elseif ( ! empty( $extra[ $param ] ) ) {
						$support = $extra[ $param ];
					} elseif ( in_array( $param, array( 'page_template', 'page_type', 'page_parent', 'page' ), true ) ) {
						$support = 'cpt/page';
						/* translators: %s: location rule. */
						$notes[] = sprintf( __( 'The rule "%s" is converted to an assignment to all the pages.', 'custom-post-types' ), $param . ' ' . $operator . ' ' . $value );
					}
				}
				if ( $support ) {
					$supports[] = $support;
					$assigned   = true;
				} else {
					$ignored[] = $param . ' ' . $operator . ' ' . $value;
				}
			}
			if ( $ignored ) {
				/* translators: %s: list of location rules. */
				$notes[] = sprintf( __( 'Location rules not migrated: %s.', 'custom-post-types' ), implode( ', ', $ignored ) );
			}
		}
		return array_values( array_unique( $supports ) );
	}

	/**
	 * Fields of a group (or sub fields of a field).
	 *
	 * @param int    $parent_id
	 * @param string $key_prefix   Prefix of the keys, for the sub fields of an ACF "group" field (saved as "group_sub").
	 * @param string $label_prefix
	 * @param array  $notes
	 *
	 * @return array
	 */
	private function read_fields( $parent_id, $key_prefix, $label_prefix, &$notes ) {
		$fields = array();
		foreach ( $this->get_raw_posts( 'acf-field', $parent_id ) as $post ) {
			$settings = $this->get_settings( $post );
			$type     = isset( $settings['type'] ) ? $settings['type'] : '';
			$name     = $this->text( $post->post_excerpt );
			$label    = $label_prefix . $post->post_title;
			$key      = $key_prefix . $name;

			if ( ! empty( $settings['conditional_logic'] ) ) {
				/* translators: %s: field label. */
				$notes[] = sprintf( __( '"%s": conditional logic not migrated.', 'custom-post-types' ), $label );
			}

			if ( 'group' === $type ) {
				/* translators: %s: field label. */
				$notes[] = sprintf( __( '"%s": the sub fields of the group are migrated as separate fields (same saved values).', 'custom-post-types' ), $label );
				$fields  = array_merge( $fields, $this->read_fields( $post->ID, $key . '_', $label . ' - ', $notes ) );
				continue;
			}

			$field = $this->convert_field( $post, $settings, $key, $label, $notes );
			if ( $field ) {
				$fields[] = $field;
			}
		}
		return $fields;
	}

	/**
	 * @param \WP_Post $post
	 * @param array    $settings
	 * @param string   $key
	 * @param string   $label
	 * @param array    $notes
	 *
	 * @return array|null
	 */
	private function convert_field( $post, $settings, $key, $label, &$notes ) {
		$type  = isset( $settings['type'] ) ? $settings['type'] : '';
		$get   = function ( $name, $fallback = '' ) use ( $settings ) {
			return isset( $settings[ $name ] ) ? $settings[ $name ] : $fallback;
		};
		$field = array(
			'label'    => $label,
			'key'      => $key,
			'required' => ! empty( $settings['required'] ),
			'info'     => $get( 'instructions' ),
			'wrap'     => is_array( $get( 'wrapper' ) ) ? $get( 'wrapper' ) : array(),
			'extra'    => array(),
		);
		/* translators: %s: field label. */
		$values_note = sprintf( __( '"%s": the values saved by the source plugin have a different format and are not read.', 'custom-post-types' ), $label );

		switch ( $type ) {
			case 'text':
				$field['type']  = 'text';
				$field['extra'] = array(
					'placeholder' => $get( 'placeholder' ),
					'max'         => $get( 'maxlength' ),
					'prepend'     => $get( 'prepend' ),
					'append'      => $get( 'append' ),
				);
				break;
			case 'url':
				$field['type']  = 'text';
				$field['extra'] = array( 'placeholder' => $get( 'placeholder' ) );
				/* translators: %s: field label. */
				$notes[] = sprintf( __( '"%s": migrated as a text field.', 'custom-post-types' ), $label );
				break;
			case 'textarea':
				$field['type']  = 'textarea';
				$field['extra'] = array(
					'placeholder' => $get( 'placeholder' ),
					'rows'        => $get( 'rows' ),
				);
				break;
			case 'number':
				$field['type']  = 'number';
				$field['extra'] = array(
					'placeholder' => $get( 'placeholder' ),
					'min'         => $get( 'min' ),
					'max'         => $get( 'max' ),
					'prepend'     => $get( 'prepend' ),
					'append'      => $get( 'append' ),
				);
				break;
			case 'range':
				$field['type']  = 'range';
				$field['extra'] = array(
					'min' => $get( 'min' ),
					'max' => $get( 'max' ),
				);
				break;
			case 'email':
				$field['type']  = 'email';
				$field['extra'] = array(
					'placeholder' => $get( 'placeholder' ),
					'prepend'     => $get( 'prepend' ),
					'append'      => $get( 'append' ),
				);
				break;
			case 'password':
				$field['type']  = 'password';
				$field['extra'] = array( 'placeholder' => $get( 'placeholder' ) );
				break;
			case 'image':
			case 'file':
				$field['type']  = 'file';
				$field['extra'] = array( 'types' => 'image' === $type ? array( 'image' ) : $this->file_types( $get( 'mime_types' ), $label, $notes ) );
				break;
			case 'wysiwyg':
				$field['type'] = 'tinymce';
				break;
			case 'oembed':
				$field['type'] = 'embed';
				break;
			case 'select':
				$field['type']  = 'select';
				$field['extra'] = array(
					'placeholder' => $get( 'placeholder' ),
					'multiple'    => $this->yes_no( $get( 'multiple' ) ),
					'options'     => $this->options( $get( 'choices', array() ) ),
				);
				break;
			case 'checkbox':
				$field['type']  = 'checkbox';
				$field['extra'] = array( 'options' => $this->options( $get( 'choices', array() ) ) );
				break;
			case 'radio':
			case 'button_group':
				$field['type']  = 'radio';
				$field['extra'] = array( 'options' => $this->options( $get( 'choices', array() ) ) );
				break;
			case 'true_false':
				$field['type']  = 'switch';
				$field['extra'] = array(
					'on'  => '1',
					'off' => '0',
				);
				break;
			case 'link':
				$field['type'] = 'link';
				break;
			case 'post_object':
			case 'relationship':
			case 'page_link':
				$post_types     = array_values( array_filter( (array) $get( 'post_type', array() ) ) );
				$field['type']  = 'post_rel';
				$field['extra'] = array(
					'multiple'  => $this->yes_no( 'relationship' === $type || $get( 'multiple' ) ),
					'post_type' => $post_types ? $post_types[0] : ( 'page_link' === $type ? 'page' : 'post' ),
				);
				if ( count( $post_types ) !== 1 ) {
					/* translators: 1: field label, 2: post type. */
					$notes[] = sprintf( __( '"%1$s": only one post type can be selected, "%2$s" is used.', 'custom-post-types' ), $label, $field['extra']['post_type'] );
				}
				if ( 'page_link' === $type ) {
					/* translators: %s: field label. */
					$notes[] = sprintf( __( '"%s": migrated as a post relationship, links to archives are not read.', 'custom-post-types' ), $label );
				}
				break;
			case 'taxonomy':
				$field['type']  = 'tax_rel';
				$field['extra'] = array(
					'multiple' => $this->yes_no( in_array( $get( 'field_type' ), array( 'checkbox', 'multi_select' ), true ) ),
					'taxonomy' => $get( 'taxonomy', 'category' ),
				);
				if ( $get( 'load_terms' ) || $get( 'save_terms' ) ) {
					/* translators: %s: field label. */
					$notes[] = sprintf( __( '"%s": the terms are saved as field values, they are not assigned to the content.', 'custom-post-types' ), $label );
				}
				break;
			case 'user':
				$roles          = array_values( array_filter( (array) $get( 'role', array() ) ) );
				$field['type']  = 'user_rel';
				$field['extra'] = array(
					'multiple' => $this->yes_no( $get( 'multiple' ) ),
					'role'     => $roles ? $roles[0] : '',
				);
				break;
			case 'google_map':
				$field['type'] = 'map';
				$notes[]       = $values_note;
				break;
			case 'date_picker':
				$field['type'] = 'date';
				$notes[]       = $values_note;
				break;
			case 'date_time_picker':
				$field['type'] = 'text';
				/* translators: %s: field label. */
				$notes[] = sprintf( __( '"%s": migrated as a text field.', 'custom-post-types' ), $label );
				break;
			case 'time_picker':
				$field['type'] = 'time';
				/* translators: %s: field label. */
				$notes[] = sprintf( __( '"%s": the values saved with the seconds (H:i:s) are not valid for this plugin (H:i).', 'custom-post-types' ), $label );
				break;
			case 'color_picker':
				$field['type']  = 'color';
				$field['extra'] = array( 'alpha' => $this->yes_no( $get( 'enable_opacity' ) ) );
				break;
			case 'message':
				$field['type']     = 'html';
				$field['key']      = '' !== $field['key'] ? $field['key'] : sanitize_title( $post->post_name );
				$field['required'] = false;
				$field['extra']    = array( 'content' => wp_kses_post( $get( 'message' ) ) );
				break;
			case 'tab':
			case 'accordion':
				if ( ! cpt_utils()->is_pro_version_active() ) {
					/* translators: %s: field label. */
					$notes[] = sprintf( __( '"%s": layout field not migrated.', 'custom-post-types' ), $label );
					return null;
				}
				$field['type']     = 'separator';
				$field['key']      = sanitize_title( $post->post_name );
				$field['required'] = false;
				break;
			case 'repeater':
				$field['type']  = 'repeater';
				$field['extra'] = array( 'fields' => $this->read_fields( $post->ID, '', '', $notes ) );
				$notes[]        = $values_note;
				break;
			default:
				/* translators: 1: field label, 2: field type. */
				$notes[] = sprintf( __( '"%1$s": the "%2$s" field type is not available, the field is not migrated.', 'custom-post-types' ), $label, $type );
				return null;
		}

		if ( '' === $field['key'] ) {
			return null;
		}
		return $this->field( $field );
	}

	/**
	 * File types of the file field from ACF allowed extensions ("pdf, zip").
	 *
	 * @param string $extensions
	 * @param string $label
	 * @param array  $notes
	 *
	 * @return string[]
	 */
	private function file_types( $extensions, $label, &$notes ) {
		$map   = array(
			'pdf' => 'application/pdf',
			'zip' => 'application/zip',
			'txt' => 'text/plain',
			'doc' => 'application/msword',
		);
		$types = array();
		foreach ( array_filter( array_map( 'trim', explode( ',', strtolower( (string) $extensions ) ) ) ) as $extension ) {
			$extension = ltrim( $extension, '.' );
			if ( isset( $map[ $extension ] ) ) {
				$types[] = $map[ $extension ];
			} else {
				/* translators: 1: field label, 2: file extension. */
				$notes[] = sprintf( __( '"%1$s": the file type "%2$s" cannot be selected.', 'custom-post-types' ), $label, $extension );
			}
		}
		if ( empty( $types ) ) {
			$types = array( 'image', 'audio', 'video', 'application/pdf', 'application/zip', 'text/plain', 'application/msword' );
		}
		return array_values( array_unique( $types ) );
	}
}
