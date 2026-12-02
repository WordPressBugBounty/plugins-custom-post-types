<?php

namespace TotalPress\CustomPostTypes\Importers;

defined( 'ABSPATH' ) || exit;

/**
 * WCK - Custom Fields and Custom Post Types Creator: post types (option "wck_cptc"), taxonomies (option "wck_ctc")
 * and meta boxes ("wck-meta-box" posts with the "wck_cfc_args" and "wck_cfc_fields" meta).
 *
 * WCK saves the values of a meta box in one meta (its group name, a list of entries) and, by default, every field
 * also in its own meta (field slug): the fields of single boxes are read from these meta, repeater boxes become
 * a repeater field with the group name as key (same format of the rows).
 */
class Wck extends Source {
	/**
	 * @return string
	 */
	public function get_id() {
		return 'wck';
	}

	/**
	 * @return string
	 */
	public function get_label() {
		return 'WCK - Custom Fields and Custom Post Types Creator';
	}

	/**
	 * @return bool
	 */
	public function is_plugin_active() {
		return function_exists( 'wck_cfc_create_boxes_args' ) || function_exists( 'wck_cptc_create_cpts' ) || class_exists( 'Wordpress_Creation_Kit' );
	}

	/**
	 * @return string[]
	 */
	public function get_limits() {
		return array(
			__( 'Field types: country select, currency select. The map field (PRO) does not read the saved pins.', 'custom-post-types' ),
			__( 'Meta box restrictions to specific post IDs or page templates, seamless box style, sortable option and nested repeaters (WCK PRO).', 'custom-post-types' ),
			__( 'Default values, phone formats, number steps, readonly fields and the options of the upload field.', 'custom-post-types' ),
			__( 'Values of checkboxes and multiple selects (saved by WCK as text separated by commas) and dates saved in a format other than yy-mm-dd.', 'custom-post-types' ),
			__( 'Post types: menu name and position, "show in menu", "show in nav menus", capability type, "with front" and custom archive slug.', 'custom-post-types' ),
			__( 'Taxonomies: REST API visibility, admin column, tag cloud and quick edit settings.', 'custom-post-types' ),
			__( 'WCK PRO modules: option pages, front-end posting, Swift templates.', 'custom-post-types' ),
		);
	}

	/**
	 * @param string $option
	 *
	 * @return array[]
	 */
	private function get_entries( $option ) {
		$entries = get_option( $option, array() );
		return is_array( $entries ) ? array_filter( $entries, 'is_array' ) : array();
	}

	/**
	 * "a, b" lists saved by WCK.
	 *
	 * @param mixed $value
	 *
	 * @return string[]
	 */
	private function split( $value ) {
		return array_values( array_filter( array_map( 'trim', explode( ',', $this->text( $value ) ) ) ) );
	}

	/**
	 * @param array  $entry
	 * @param string $key
	 *
	 * @return string
	 */
	private function get( $entry, $key ) {
		return isset( $entry[ $key ] ) ? $this->text( $entry[ $key ] ) : '';
	}

	/**
	 * @return array[]
	 */
	protected function read_items() {
		$items      = array();
		$taxonomies = array();

		foreach ( $this->get_entries( 'wck_ctc' ) as $entry ) {
			$key                = $this->get( $entry, 'taxonomy' );
			$taxonomies[ $key ] = $this->split( $this->get( $entry, 'attach-to' ) );
			$notes              = array();
			if ( 'false' === $this->get( $entry, 'show-in-rest' ) ) {
				$notes[] = __( 'The taxonomies of this plugin are always available in the REST API (block editor).', 'custom-post-types' );
			}
			if ( 'false' === $this->get( $entry, 'rewrite' ) ) {
				$notes[] = __( 'Permalinks disabled in the source plugin: the definition uses the permalinks of this plugin.', 'custom-post-types' );
			}
			$labels = array();
			foreach ( self::TAXONOMY_LABELS as $label ) {
				$labels[ $label ] = $this->get( $entry, str_replace( '_', '-', $label ) );
			}
			$plural  = '' !== $this->get( $entry, 'plural-label' ) ? $this->get( $entry, 'plural-label' ) : $key;
			$items[] = array(
				'type'      => self::TYPE_TAXONOMY,
				'source_id' => $key,
				'label'     => $plural,
				'supported' => '' !== $key,
				'meta'      => $this->taxonomy_meta(
					array(
						'id'           => $key,
						'singular'     => '' !== $this->get( $entry, 'singular-label' ) ? $this->get( $entry, 'singular-label' ) : $plural,
						'plural'       => $plural,
						'slug'         => '' !== $this->get( $entry, 'rewrite-slug' ) ? $this->get( $entry, 'rewrite-slug' ) : $key,
						'post_types'   => $taxonomies[ $key ],
						'public'       => 'false' !== $this->get( $entry, 'public' ),
						'hierarchical' => 'true' === $this->get( $entry, 'hierarchical' ),
						'labels'       => $labels,
					)
				),
				'notes'     => $notes,
			);
		}

		foreach ( $this->get_entries( 'wck_cptc' ) as $entry ) {
			$key      = $this->get( $entry, 'post-type' );
			$notes    = array();
			$supports = $this->split( $this->get( $entry, 'supports' ) );
			$ignored  = array_diff( $supports, self::POST_TYPE_SUPPORTS );
			if ( $ignored ) {
				/* translators: %s: list of features. */
				$notes[] = sprintf( __( 'Features not available in the settings of this plugin: %s.', 'custom-post-types' ), implode( ', ', $ignored ) );
			}
			foreach ( $this->split( $this->get( $entry, 'taxonomies' ) ) as $taxonomy ) {
				if ( ! isset( $taxonomies[ $taxonomy ] ) || ! in_array( $key, $taxonomies[ $taxonomy ], true ) ) {
					/* translators: %s: taxonomy key. */
					$notes[] = sprintf( __( 'The taxonomy "%s" is not assigned: assign it from the taxonomy settings.', 'custom-post-types' ), $taxonomy );
				}
			}
			if ( 'false' === $this->get( $entry, 'rewrite' ) ) {
				$notes[] = __( 'Permalinks disabled in the source plugin: the definition uses the permalinks of this plugin.', 'custom-post-types' );
			}
			if ( '' !== $this->get( $entry, 'menu-position' ) || '' !== $this->get( $entry, 'menu-name' ) || 'false' === $this->get( $entry, 'show-ui' ) || ! in_array( $this->get( $entry, 'show-in-menu' ), array( '', 'true' ), true ) ) {
				$notes[] = __( 'Advanced settings (menu, capabilities, REST API base, query var...) are not migrated.', 'custom-post-types' );
			}
			$labels = array();
			foreach ( self::POST_TYPE_LABELS as $label ) {
				$labels[ $label ] = $this->get( $entry, 'archives' === $label ? 'archives' : str_replace( '_', '-', $label ) );
			}
			$plural  = '' !== $this->get( $entry, 'plural-label' ) ? $this->get( $entry, 'plural-label' ) : $key;
			$items[] = array(
				'type'      => self::TYPE_POST_TYPE,
				'source_id' => $key,
				'label'     => $plural,
				'supported' => '' !== $key,
				'meta'      => $this->post_type_meta(
					array(
						'id'                  => $key,
						'singular'            => '' !== $this->get( $entry, 'singular-label' ) ? $this->get( $entry, 'singular-label' ) : $plural,
						'plural'              => $plural,
						'slug'                => '' !== $this->get( $entry, 'rewrite-slug' ) ? $this->get( $entry, 'rewrite-slug' ) : $key,
						'supports'            => $supports,
						'menu_icon'           => $this->get( $entry, 'menu-icon' ),
						'public'              => 'false' !== $this->get( $entry, 'public' ),
						'hierarchical'        => 'true' === $this->get( $entry, 'hierarchical' ),
						'has_archive'         => 'true' === $this->get( $entry, 'has-archive' ),
						'exclude_from_search' => false,
						'show_in_rest'        => 'true' === $this->get( $entry, 'show-in-rest' ),
						'labels'              => $labels,
					)
				),
				'notes'     => $notes,
			);
		}

		foreach ( $this->get_raw_posts( 'wck-meta-box' ) as $post ) {
			$items[] = $this->read_meta_box( $post );
		}
		return $items;
	}

	/**
	 * @param \WP_Post $post
	 *
	 * @return array
	 */
	private function read_meta_box( $post ) {
		$args       = get_post_meta( $post->ID, 'wck_cfc_args', true );
		$args       = is_array( $args ) && isset( $args[0] ) && is_array( $args[0] ) ? $args[0] : array();
		$wck_fields = get_post_meta( $post->ID, 'wck_cfc_fields', true );
		$group      = $this->get( $args, 'meta-name' );
		$post_type  = $this->get( $args, 'post-type' );
		$label      = '' !== $post->post_title ? $post->post_title : $group;
		$notes      = array();

		if ( '' !== $this->get( $args, 'post-id' ) || '' !== $this->get( $args, 'page-template' ) ) {
			/* translators: %s: post type. */
			$notes[] = sprintf( __( 'Restrictions to post IDs or page templates are not migrated: the fields are shown in all the contents of "%s".', 'custom-post-types' ), $post_type );
		}

		$fields = array();
		foreach ( is_array( $wck_fields ) ? $wck_fields : array() as $wck_field ) {
			if ( is_array( $wck_field ) ) {
				$field = $this->convert_field( $wck_field, $notes );
				if ( $field ) {
					$fields[] = $field;
				}
			}
		}

		if ( 'true' === $this->get( $args, 'repeater' ) ) {
			// WCK saves the entries in the group meta with the same format of the repeater rows.
			$fields = array(
				$this->field(
					array(
						'label' => $label,
						'key'   => $group,
						'type'  => 'repeater',
						'extra' => array( 'fields' => $fields ),
					)
				),
			);
		}

		return array(
			'type'      => self::TYPE_FIELD_GROUP,
			'source_id' => '' !== $group ? $group : (string) $post->ID,
			'label'     => $label,
			'enabled'   => 'publish' === $post->post_status,
			'supported' => '' !== $group,
			'meta'      => $this->field_group_meta(
				array(
					'id'       => 'wck-' . $group,
					'supports' => '' !== $post_type ? array( 'cpt/' . $post_type ) : array(),
					'fields'   => $fields,
				)
			),
			'notes'     => $this->fields_notes( $fields, $notes ),
		);
	}

	/**
	 * Options of select, checkbox and radio fields: "a, b" values with "A, B" labels, or "%Label%value".
	 *
	 * @param array $wck_field
	 *
	 * @return array
	 */
	private function get_choices( $wck_field ) {
		$values  = $this->split( $this->get( $wck_field, 'options' ) );
		$labels  = $this->split( $this->get( $wck_field, 'labels' ) );
		$choices = array();
		foreach ( $values as $index => $value ) {
			if ( false !== strpos( $value, '%' ) ) {
				$parts = explode( '%', $value );
				if ( count( $parts ) >= 3 ) {
					$choices[ $parts[2] ] = $parts[1];
					continue;
				}
			}
			$choices[ $value ] = isset( $labels[ $index ] ) ? $labels[ $index ] : $value;
		}
		return $choices;
	}

	/**
	 * @param array $wck_field
	 * @param array $notes
	 *
	 * @return array|null
	 */
	private function convert_field( $wck_field, &$notes ) {
		$type  = $this->get( $wck_field, 'field-type' );
		$label = $this->get( $wck_field, 'field-title' );
		$key   = $this->get( $wck_field, 'field-slug' );
		if ( '' === $key ) {
			$key = sanitize_title( $label );
		}
		$field = array(
			'label'    => $label,
			'key'      => $key,
			'required' => 'true' === $this->get( $wck_field, 'required' ),
			'info'     => $this->get( $wck_field, 'description' ),
			'extra'    => array(),
		);
		/* translators: %s: field label. */
		$values_note = sprintf( __( '"%s": the values saved by the source plugin have a different format and are not read.', 'custom-post-types' ), $label );

		switch ( $type ) {
			case 'text':
				$field['type'] = 'text';
				break;
			case 'number':
				$field['type']  = 'number';
				$field['extra'] = array(
					'min' => $this->get( $wck_field, 'min-number-value' ),
					'max' => $this->get( $wck_field, 'max-number-value' ),
				);
				break;
			case 'textarea':
				$field['type']  = 'textarea';
				$field['extra'] = array( 'rows' => $this->get( $wck_field, 'number-of-rows' ) );
				break;
			case 'select':
				$field['type']  = 'select';
				$field['extra'] = array( 'options' => $this->options( $this->get_choices( $wck_field ) ) );
				break;
			case 'select multiple':
				$field['type']  = 'select';
				$field['extra'] = array(
					'multiple' => 'true',
					'options'  => $this->options( $this->get_choices( $wck_field ) ),
				);
				$notes[]        = $values_note;
				break;
			case 'checkbox':
				$field['type']  = 'checkbox';
				$field['extra'] = array( 'options' => $this->options( $this->get_choices( $wck_field ) ) );
				$notes[]        = $values_note;
				break;
			case 'radio':
				$field['type']  = 'radio';
				$field['extra'] = array( 'options' => $this->options( $this->get_choices( $wck_field ) ) );
				break;
			case 'phone':
				$field['type'] = 'tel';
				break;
			case 'upload':
				$field['type']  = 'file';
				$field['extra'] = array( 'types' => array( 'image', 'audio', 'video', 'application/pdf', 'application/zip', 'text/plain', 'application/msword' ) );
				break;
			case 'wysiwyg editor':
				$field['type'] = 'tinymce';
				break;
			case 'datepicker':
				$field['type'] = 'date';
				if ( 'yy-mm-dd' !== $this->get( $wck_field, 'date-format' ) ) {
					$notes[] = $values_note;
				}
				break;
			case 'timepicker':
				$field['type'] = 'time';
				break;
			case 'colorpicker':
				$field['type'] = 'color';
				break;
			case 'user select':
				$field['type']  = 'user_rel';
				$field['extra'] = array( 'multiple' => 'false' );
				break;
			case 'cpt select':
				$field['type']  = 'post_rel';
				$field['extra'] = array(
					'multiple'  => 'false',
					'post_type' => '' !== $this->get( $wck_field, 'cpt' ) ? $this->get( $wck_field, 'cpt' ) : 'post',
				);
				break;
			case 'html':
				$field['type']     = 'html';
				$field['required'] = false;
				$field['extra']    = array( 'content' => wp_kses_post( $this->get( $wck_field, 'html-content' ) ) );
				break;
			case 'heading':
				if ( ! cpt_utils()->is_pro_version_active() ) {
					/* translators: %s: field label. */
					$notes[] = sprintf( __( '"%s": layout field not migrated.', 'custom-post-types' ), $label );
					return null;
				}
				$field['type']     = 'separator';
				$field['required'] = false;
				break;
			case 'map':
				$field['type'] = 'map';
				$notes[]       = $values_note;
				break;
			default:
				/* translators: 1: field label, 2: field type. */
				$notes[] = sprintf( __( '"%1$s": the "%2$s" field type is not available, the field is not migrated.', 'custom-post-types' ), $label, $type );
				return null;
		}
		return $this->field( $field );
	}
}
