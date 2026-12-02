<?php

namespace TotalPress\CustomPostTypes\Importers;

defined( 'ABSPATH' ) || exit;

/**
 * Meta Box (also Meta Box Lite / AIO): post types and taxonomies of MB Custom Post Type ("mb-post-type" and
 * "mb-taxonomy" posts, settings in JSON) and field groups of Meta Box Builder ("meta-box" posts, the "meta_box"
 * meta holds the meta box as registered with the "rwmb_meta_boxes" filter).
 * Field groups registered only from PHP code are not read.
 */
class MetaBox extends Source {
	/**
	 * @return string
	 */
	public function get_id() {
		return 'metabox';
	}

	/**
	 * @return string
	 */
	public function get_label() {
		return 'Meta Box';
	}

	/**
	 * @return bool
	 */
	public function is_plugin_active() {
		return defined( 'RWMB_VER' );
	}

	/**
	 * @return string[]
	 */
	public function get_limits() {
		return array(
			__( 'Field types: key value, fieldset text, text list, autocomplete, background, sidebar, button, icon, block editor, video, OpenStreetMap, image select (migrated as radio), slider (migrated as number).', 'custom-post-types' ),
			__( 'Multiple files and images (image advanced, file advanced, image upload...): only one file per field. The "taxonomy" field assigns terms, migrated as a terms relationship saved in the field.', 'custom-post-types' ),
			__( 'Cloneable fields (except cloneable groups, migrated as repeaters), non-cloneable groups (their sub fields are migrated as separate fields) and the values saved by Meta Box in separate rows (multiple selects, checkbox lists, multiple posts or users).', 'custom-post-types' ),
			__( 'Default values, validation rules, conditional logic (MB Conditional Logic), show / hide and include / exclude rules.', 'custom-post-types' ),
			__( 'Field groups of settings pages (MB Settings Page), blocks (MB Blocks), custom tables (MB Custom Table), custom models and relationships (MB Relationships).', 'custom-post-types' ),
			__( 'Post types: menu position, "show in menu", capabilities, REST API base, query var and custom archive slug. Taxonomies: REST API visibility and admin column settings.', 'custom-post-types' ),
			__( 'Field groups registered only from PHP code (rwmb_meta_boxes filter).', 'custom-post-types' ),
		);
	}

	/**
	 * Settings of MB Custom Post Type (JSON; meta "args_*" and "label_*" before version 2.0).
	 *
	 * @param \WP_Post $post
	 *
	 * @return array
	 */
	private function get_settings( $post ) {
		$settings = json_decode( $post->post_content, true );
		if ( is_array( $settings ) ) {
			return $settings;
		}
		$settings = array( 'labels' => array() );
		foreach ( get_post_meta( $post->ID ) as $key => $values ) {
			$value = maybe_unserialize( isset( $values[0] ) ? $values[0] : '' );
			if ( 0 === strpos( $key, 'label_' ) ) {
				$settings['labels'][ substr( $key, 6 ) ] = $value;
			} elseif ( 0 === strpos( $key, 'args_' ) ) {
				$settings[ substr( $key, 5 ) ] = $value;
			}
		}
		if ( isset( $settings['post_type'] ) ) {
			$settings['slug'] = $settings['post_type'];
		} elseif ( isset( $settings['taxonomy'] ) ) {
			$settings['slug'] = $settings['taxonomy'];
		}
		if ( isset( $settings['rewrite_slug'] ) ) {
			$settings['rewrite'] = array( 'slug' => $settings['rewrite_slug'] );
		}
		return $settings;
	}

	/**
	 * @param array  $settings
	 * @param string $key
	 * @param mixed  $fallback
	 *
	 * @return mixed
	 */
	private function get( $settings, $key, $fallback = '' ) {
		return isset( $settings[ $key ] ) && '' !== $settings[ $key ] ? $settings[ $key ] : $fallback;
	}

	/**
	 * @return array[]
	 */
	protected function read_items() {
		$items      = array();
		$taxonomies = array();

		foreach ( $this->get_raw_posts( 'mb-taxonomy' ) as $post ) {
			$settings           = $this->get_settings( $post );
			$key                = $this->text( $this->get( $settings, 'slug' ) );
			$taxonomies[ $key ] = (array) $this->get( $settings, 'types', array() );
			$labels             = is_array( $this->get( $settings, 'labels' ) ) ? $settings['labels'] : array();
			$notes              = array();
			$rewrite            = is_array( $this->get( $settings, 'rewrite' ) ) ? $settings['rewrite'] : array();
			if ( isset( $settings['show_in_rest'] ) && ! $settings['show_in_rest'] ) {
				$notes[] = __( 'The taxonomies of this plugin are always available in the REST API (block editor).', 'custom-post-types' );
			}
			$plural  = $this->get( $labels, 'name', $post->post_title );
			$items[] = array(
				'type'      => self::TYPE_TAXONOMY,
				'source_id' => $key,
				'label'     => $plural,
				'enabled'   => 'publish' === $post->post_status,
				'supported' => '' !== $key,
				'meta'      => $this->taxonomy_meta(
					array(
						'id'           => $key,
						'singular'     => $this->get( $labels, 'singular_name', $plural ),
						'plural'       => $plural,
						'slug'         => $this->get( $rewrite, 'slug', $key ),
						'post_types'   => $taxonomies[ $key ],
						'public'       => $this->get( $settings, 'public', true ),
						'hierarchical' => $this->get( $settings, 'hierarchical', false ),
						'labels'       => $labels,
					)
				),
				'notes'     => $notes,
			);
		}

		foreach ( $this->get_raw_posts( 'mb-post-type' ) as $post ) {
			$items[] = $this->read_post_type( $post, $taxonomies );
		}

		foreach ( $this->get_raw_posts( 'meta-box' ) as $post ) {
			$meta_box = get_post_meta( $post->ID, 'meta_box', true );
			if ( is_array( $meta_box ) ) {
				$items[] = $this->read_meta_box( $post, $meta_box );
			}
		}
		return $items;
	}

	/**
	 * @param \WP_Post $post
	 * @param array    $taxonomies Taxonomies defined in Meta Box: taxonomy => assigned post types.
	 *
	 * @return array
	 */
	private function read_post_type( $post, $taxonomies ) {
		$settings = $this->get_settings( $post );
		$key      = $this->text( $this->get( $settings, 'slug' ) );
		$labels   = is_array( $this->get( $settings, 'labels' ) ) ? $settings['labels'] : array();
		$rewrite  = is_array( $this->get( $settings, 'rewrite' ) ) ? $settings['rewrite'] : array();
		$supports = (array) $this->get( $settings, 'supports', array() );
		$notes    = array();

		$ignored = array_diff( $supports, self::POST_TYPE_SUPPORTS );
		if ( $ignored ) {
			/* translators: %s: list of features. */
			$notes[] = sprintf( __( 'Features not available in the settings of this plugin: %s.', 'custom-post-types' ), implode( ', ', $ignored ) );
		}
		if ( empty( $supports ) ) {
			$notes[] = __( 'No editor features in the source plugin: the title is enabled.', 'custom-post-types' );
		}
		foreach ( (array) $this->get( $settings, 'taxonomies', array() ) as $taxonomy ) {
			if ( ! isset( $taxonomies[ $taxonomy ] ) || ! in_array( $key, $taxonomies[ $taxonomy ], true ) ) {
				/* translators: %s: taxonomy key. */
				$notes[] = sprintf( __( 'The taxonomy "%s" is not assigned: assign it from the taxonomy settings.', 'custom-post-types' ), $taxonomy );
			}
		}
		if ( $this->get( $settings, 'has_archive' ) && '' !== $this->get( $settings, 'archive_slug' ) ) {
			/* translators: %s: archive slug. */
			$notes[] = sprintf( __( 'Custom archive slug "%s" not migrated: the archive uses the post type slug.', 'custom-post-types' ), $settings['archive_slug'] );
		}
		if ( '' !== $this->get( $settings, 'menu_position' ) || ( isset( $settings['show_in_menu'] ) && true !== $settings['show_in_menu'] ) || ( isset( $settings['show_ui'] ) && ! $settings['show_ui'] ) ) {
			$notes[] = __( 'Advanced settings (menu, capabilities, REST API base, query var...) are not migrated.', 'custom-post-types' );
		}

		$icon_type = $this->get( $settings, 'icon_type', 'dashicons' );
		$icons     = array(
			'dashicons' => $this->get( $settings, 'icon' ),
			'svg'       => $this->get( $settings, 'icon_svg' ),
			'custom'    => $this->get( $settings, 'icon_custom' ),
		);
		$icon      = isset( $icons[ $icon_type ] ) && '' !== $icons[ $icon_type ] ? $icons[ $icon_type ] : $this->get( $settings, 'menu_icon' );

		$plural = $this->get( $labels, 'name', $post->post_title );
		return array(
			'type'      => self::TYPE_POST_TYPE,
			'source_id' => $key,
			'label'     => $plural,
			'enabled'   => 'publish' === $post->post_status,
			'supported' => '' !== $key,
			'meta'      => $this->post_type_meta(
				array(
					'id'                  => $key,
					'singular'            => $this->get( $labels, 'singular_name', $plural ),
					'plural'              => $plural,
					'slug'                => $this->get( $rewrite, 'slug', $key ),
					'supports'            => empty( $supports ) ? array( 'title' ) : $supports,
					'menu_icon'           => $icon,
					'public'              => $this->get( $settings, 'public', true ),
					'hierarchical'        => $this->get( $settings, 'hierarchical', false ),
					'has_archive'         => $this->get( $settings, 'has_archive', false ),
					'exclude_from_search' => $this->get( $settings, 'exclude_from_search', false ),
					'show_in_rest'        => $this->get( $settings, 'show_in_rest', true ),
					'labels'              => $labels,
				)
			),
			'notes'     => $notes,
		);
	}

	/**
	 * @param \WP_Post $post
	 * @param array    $meta_box
	 *
	 * @return array
	 */
	private function read_meta_box( $post, $meta_box ) {
		$id       = $this->text( $this->get( $meta_box, 'id', $post->post_name ) );
		$notes    = array();
		$supports = array();
		$type     = $this->get( $meta_box, 'type' );

		if ( in_array( $type, array( 'user', 'comment' ), true ) ) {
			$supports[] = 'user' === $type ? 'extra/users' : 'extra/comments';
		} elseif ( '' !== $type ) {
			/* translators: %s: Meta Box object type. */
			$notes[] = sprintf( __( 'Field groups for "%s" are not available in this plugin.', 'custom-post-types' ), $type );
		} elseif ( $this->get( $meta_box, 'taxonomies' ) ) {
			foreach ( (array) $meta_box['taxonomies'] as $taxonomy ) {
				$supports[] = 'tax/' . $taxonomy;
			}
		} elseif ( $this->get( $meta_box, 'settings_pages' ) ) {
			/* translators: %s: list of settings pages. */
			$notes[] = sprintf( __( 'Settings pages are not available in this plugin: %s.', 'custom-post-types' ), implode( ', ', (array) $meta_box['settings_pages'] ) );
		} else {
			foreach ( (array) $this->get( $meta_box, 'post_types', array( 'post' ) ) as $post_type ) {
				$supports[] = 'attachment' === $post_type ? 'extra/media' : 'cpt/' . $post_type;
			}
		}
		foreach ( array( 'include', 'exclude', 'show', 'hide', 'visible', 'hidden' ) as $rule ) {
			if ( $this->get( $meta_box, $rule ) ) {
				/* translators: %s: list of location rules. */
				$notes[] = sprintf( __( 'Location rules not migrated: %s.', 'custom-post-types' ), $rule );
			}
		}
		if ( empty( $supports ) && '' === $type ) {
			$notes[] = __( 'No location rule can be converted: the field group is migrated without assignment, as a draft.', 'custom-post-types' );
		}

		$fields = $this->read_fields( (array) $this->get( $meta_box, 'fields', array() ), '', '', $notes );
		return array(
			'type'      => self::TYPE_FIELD_GROUP,
			'source_id' => $id,
			'label'     => $this->get( $meta_box, 'title', $post->post_title ),
			'enabled'   => 'publish' === $post->post_status,
			'supported' => '' === $type || ! empty( $supports ),
			'meta'      => $this->field_group_meta(
				array(
					'id'       => $id,
					'supports' => $supports,
					'position' => 'side' === $this->get( $meta_box, 'context' ) ? 'side' : 'normal',
					'order'    => $post->menu_order,
					'fields'   => $fields,
				)
			),
			'notes'     => $this->fields_notes( $fields, $notes ),
		);
	}

	/**
	 * @param array  $mb_fields
	 * @param string $key_prefix   Prefix of the keys of the sub fields of non-cloneable groups.
	 * @param string $label_prefix
	 * @param array  $notes
	 *
	 * @return array
	 */
	private function read_fields( $mb_fields, $key_prefix, $label_prefix, &$notes ) {
		$fields = array();
		foreach ( $mb_fields as $mb_field ) {
			if ( ! is_array( $mb_field ) ) {
				continue;
			}
			$type  = $this->get( $mb_field, 'type', 'text' );
			$label = $label_prefix . $this->text( $this->get( $mb_field, 'name', $this->get( $mb_field, 'id' ) ) );
			if ( 'group' === $type && ! $this->get( $mb_field, 'clone' ) ) {
				/* translators: %s: field label. */
				$notes[] = sprintf( __( '"%s": the sub fields of the group are migrated as separate fields, the values saved in the group are not read.', 'custom-post-types' ), $label );
				$fields  = array_merge( $fields, $this->read_fields( (array) $this->get( $mb_field, 'fields', array() ), $key_prefix . $this->get( $mb_field, 'id' ) . '_', $label . ' - ', $notes ) );
				continue;
			}
			$field = $this->convert_field( $mb_field, $key_prefix, $label, $notes );
			if ( $field ) {
				$fields[] = $field;
			}
		}
		return $fields;
	}

	/**
	 * @param array  $mb_field
	 * @param string $key_prefix
	 * @param string $label
	 * @param array  $notes
	 *
	 * @return array|null
	 */
	private function convert_field( $mb_field, $key_prefix, $label, &$notes ) {
		$type     = $this->get( $mb_field, 'type', 'text' );
		$multiple = (bool) $this->get( $mb_field, 'multiple', false ) || in_array( $type, array( 'checkbox_list', 'image_advanced', 'file_advanced', 'image_upload', 'file_upload', 'image', 'file', 'video' ), true );
		$columns  = (int) $this->get( $mb_field, 'columns', 0 );
		$field    = array(
			'label'    => $label,
			'key'      => $key_prefix . $this->text( $this->get( $mb_field, 'id' ) ),
			'required' => (bool) $this->get( $mb_field, 'required', false ),
			'info'     => $this->get( $mb_field, 'desc', $this->get( $mb_field, 'label_description' ) ),
			'wrap'     => array(
				'width' => $columns > 0 && $columns < 12 ? (string) round( $columns / 12 * 100 ) : '',
				'class' => $this->get( $mb_field, 'class' ),
			),
			'extra'    => array(),
		);
		/* translators: %s: field label. */
		$values_note = sprintf( __( '"%s": the values saved by the source plugin have a different format and are not read.', 'custom-post-types' ), $label );
		/* translators: %s: field label. */
		$rows_note = sprintf( __( '"%s": Meta Box saves the multiple values in separate rows, they are not read by this plugin.', 'custom-post-types' ), $label );
		$options   = is_array( $this->get( $mb_field, 'options' ) ) ? $mb_field['options'] : array();
		$post_type = array_values( array_filter( (array) $this->get( $mb_field, 'post_type', array( 'post' ) ) ) );
		$taxonomy  = array_values( array_filter( (array) $this->get( $mb_field, 'taxonomy', array( 'category' ) ) ) );

		switch ( $type ) {
			case 'text':
			case 'url':
			case 'hidden':
				$field['type']  = 'text';
				$field['extra'] = array(
					'placeholder' => $this->get( $mb_field, 'placeholder' ),
					'max'         => $this->get( $mb_field, 'maxlength' ),
					'prepend'     => $this->get( $mb_field, 'prepend' ),
					'append'      => $this->get( $mb_field, 'append' ),
				);
				if ( 'text' !== $type ) {
					/* translators: %s: field label. */
					$notes[] = sprintf( __( '"%s": migrated as a text field.', 'custom-post-types' ), $label );
				}
				break;
			case 'file_input':
				$field['type'] = 'text';
				/* translators: %s: field label. */
				$notes[] = sprintf( __( '"%s": migrated as a text field.', 'custom-post-types' ), $label );
				break;
			case 'textarea':
				$field['type']  = 'textarea';
				$field['extra'] = array(
					'placeholder' => $this->get( $mb_field, 'placeholder' ),
					'rows'        => $this->get( $mb_field, 'rows' ),
				);
				break;
			case 'number':
			case 'slider':
				$field['type']  = 'number';
				$field['extra'] = array(
					'placeholder' => $this->get( $mb_field, 'placeholder' ),
					'min'         => $this->get( $mb_field, 'min' ),
					'max'         => $this->get( $mb_field, 'max' ),
					'prepend'     => $this->get( $mb_field, 'prepend' ),
					'append'      => $this->get( $mb_field, 'append' ),
				);
				break;
			case 'range':
				$field['type']  = 'range';
				$field['extra'] = array(
					'min' => $this->get( $mb_field, 'min' ),
					'max' => $this->get( $mb_field, 'max' ),
				);
				break;
			case 'email':
				$field['type']  = 'email';
				$field['extra'] = array( 'placeholder' => $this->get( $mb_field, 'placeholder' ) );
				break;
			case 'tel':
				$field['type']  = 'tel';
				$field['extra'] = array( 'placeholder' => $this->get( $mb_field, 'placeholder' ) );
				break;
			case 'password':
				$field['type'] = 'password';
				/* translators: %s: field label. */
				$notes[] = sprintf( __( '"%s": Meta Box saves the passwords encrypted, the saved values are not readable.', 'custom-post-types' ), $label );
				break;
			case 'select':
			case 'select_advanced':
			case 'select_tree':
				$field['type']  = 'select';
				$field['extra'] = array(
					'placeholder' => $this->get( $mb_field, 'placeholder' ),
					'multiple'    => $this->yes_no( $multiple ),
					'options'     => $this->options( $options ),
				);
				break;
			case 'checkbox_list':
				$field['type']  = 'checkbox';
				$field['extra'] = array( 'options' => $this->options( $options ) );
				break;
			case 'radio':
			case 'button_group':
			case 'image_select':
				$field['type']  = 'radio';
				$field['extra'] = array( 'options' => $this->options( $options ) );
				if ( 'image_select' === $type ) {
					/* translators: %s: field label. */
					$notes[] = sprintf( __( '"%s": migrated as radio buttons, the images are not shown.', 'custom-post-types' ), $label );
				}
				break;
			case 'checkbox':
			case 'switch':
				$field['type']  = 'switch';
				$field['extra'] = array(
					'on'  => '1',
					'off' => '0',
				);
				break;
			case 'date':
				$field['type'] = 'date';
				if ( $this->get( $mb_field, 'timestamp' ) || '' !== $this->get( $mb_field, 'save_format' ) || ! in_array( $this->get( isset( $mb_field['js_options'] ) && is_array( $mb_field['js_options'] ) ? $mb_field['js_options'] : array(), 'dateFormat', 'yy-mm-dd' ), array( 'yy-mm-dd' ), true ) ) {
					$notes[] = $values_note;
				}
				break;
			case 'datetime':
				$field['type'] = 'text';
				/* translators: %s: field label. */
				$notes[] = sprintf( __( '"%s": migrated as a text field.', 'custom-post-types' ), $label );
				break;
			case 'time':
				$field['type'] = 'time';
				break;
			case 'color':
				$field['type']  = 'color';
				$field['extra'] = array( 'alpha' => $this->yes_no( $this->get( $mb_field, 'alpha_channel', false ) ) );
				break;
			case 'single_image':
			case 'image':
			case 'image_advanced':
			case 'image_upload':
			case 'file':
			case 'file_advanced':
			case 'file_upload':
			case 'video':
				$field['type']  = 'file';
				$is_image       = in_array( $type, array( 'single_image', 'image', 'image_advanced', 'image_upload' ), true );
				$field['extra'] = array( 'types' => $is_image ? array( 'image' ) : ( 'video' === $type ? array( 'video' ) : $this->file_types( $this->get( $mb_field, 'mime_type' ) ) ) );
				if ( 'single_image' !== $type ) {
					$notes[]  = $rows_note;
					$multiple = false;
				}
				break;
			case 'wysiwyg':
				$field['type'] = 'tinymce';
				break;
			case 'oembed':
				$field['type'] = 'embed';
				break;
			case 'map':
			case 'osm':
				$field['type'] = 'map';
				$notes[]       = $values_note;
				break;
			case 'post':
				$field['type']  = 'post_rel';
				$field['extra'] = array(
					'multiple'  => $this->yes_no( $multiple ),
					'post_type' => $post_type ? $post_type[0] : 'post',
				);
				if ( count( $post_type ) > 1 ) {
					/* translators: 1: field label, 2: post type. */
					$notes[] = sprintf( __( '"%1$s": only one post type can be selected, "%2$s" is used.', 'custom-post-types' ), $label, $field['extra']['post_type'] );
				}
				break;
			case 'taxonomy':
			case 'taxonomy_advanced':
				$field['type']  = 'tax_rel';
				$field['extra'] = array(
					'multiple' => $this->yes_no( $multiple ),
					'taxonomy' => $taxonomy ? $taxonomy[0] : 'category',
				);
				$notes[]        = 'taxonomy' === $type
					/* translators: %s: field label. */
					? sprintf( __( '"%s": the terms are saved as field values, they are not assigned to the content.', 'custom-post-types' ), $label )
					: $values_note;
				$multiple = false;
				break;
			case 'user':
				$query          = is_array( $this->get( $mb_field, 'query_args' ) ) ? $mb_field['query_args'] : array();
				$field['type']  = 'user_rel';
				$field['extra'] = array(
					'multiple' => $this->yes_no( $multiple ),
					'role'     => is_string( $this->get( $query, 'role' ) ) ? $this->get( $query, 'role' ) : '',
				);
				break;
			case 'custom_html':
				$field['type']     = 'html';
				$field['required'] = false;
				$field['extra']    = array( 'content' => wp_kses_post( $this->get( $mb_field, 'std' ) ) );
				break;
			case 'heading':
			case 'divider':
				if ( ! cpt_utils()->is_pro_version_active() ) {
					/* translators: %s: field label. */
					$notes[] = sprintf( __( '"%s": layout field not migrated.', 'custom-post-types' ), '' !== $label ? $label : $type );
					return null;
				}
				$field['type']     = 'separator';
				$field['required'] = false;
				break;
			case 'group':
				// Cloneable group: rows saved in one meta, like the repeater.
				$field['type']  = 'repeater';
				$field['extra'] = array( 'fields' => $this->read_fields( (array) $this->get( $mb_field, 'fields', array() ), '', '', $notes ) );
				break;
			default:
				/* translators: 1: field label, 2: field type. */
				$notes[] = sprintf( __( '"%1$s": the "%2$s" field type is not available, the field is not migrated.', 'custom-post-types' ), $label, $type );
				return null;
		}

		if ( $this->get( $mb_field, 'clone' ) && 'group' !== $type ) {
			/* translators: %s: field label. */
			$notes[] = sprintf( __( '"%s": cloneable field, only one value can be saved and the saved values are not read.', 'custom-post-types' ), $label );
		} elseif ( $multiple && in_array( $field['type'], array( 'select', 'checkbox', 'post_rel', 'user_rel' ), true ) ) {
			$notes[] = $rows_note;
		}
		foreach ( array( 'visible', 'hidden' ) as $rule ) {
			if ( $this->get( $mb_field, $rule ) ) {
				/* translators: %s: field label. */
				$notes[] = sprintf( __( '"%s": conditional logic not migrated.', 'custom-post-types' ), $label );
			}
		}

		if ( '' === $field['key'] ) {
			return null;
		}
		return $this->field( $field );
	}

	/**
	 * File types of the file field from the Meta Box mime types ("application/pdf", "image").
	 *
	 * @param mixed $mime_types
	 *
	 * @return string[]
	 */
	private function file_types( $mime_types ) {
		$allowed = array( 'image', 'audio', 'video', 'application/pdf', 'application/zip', 'text/plain', 'application/msword' );
		$types   = array();
		foreach ( array_filter( array_map( 'trim', explode( ',', is_array( $mime_types ) ? implode( ',', $mime_types ) : (string) $mime_types ) ) ) as $mime_type ) {
			$group = strstr( $mime_type, '/', true );
			if ( in_array( $mime_type, $allowed, true ) ) {
				$types[] = $mime_type;
			} elseif ( $group && in_array( $group, array( 'image', 'audio', 'video' ), true ) ) {
				$types[] = $group;
			}
		}
		return $types ? array_values( array_unique( $types ) ) : $allowed;
	}
}
