<?php

namespace TotalPress\CustomPostTypes\Importers;

defined( 'ABSPATH' ) || exit;

/**
 * Pods (2.8+): post types, taxonomies and the fields of post types, taxonomies, users, media and comments.
 */
class Pods extends Source {
	/**
	 * @return string
	 */
	public function get_id() {
		return 'pods';
	}

	/**
	 * @return string
	 */
	public function get_label() {
		return 'Pods';
	}

	/**
	 * @return bool
	 */
	public function is_plugin_active() {
		return defined( 'PODS_VERSION' );
	}

	/**
	 * @return string[]
	 */
	public function get_limits() {
		return array(
			__( 'Advanced content types ("pod"), settings pages and Pods templates, pages and helpers.', 'custom-post-types' ),
			__( 'Values saved in custom tables (table storage) and the multiple values of relationships, files and multi-select lists (saved by Pods in separate rows).', 'custom-post-types' ),
			__( 'Field types: avatar, slug, relationships to other pods, comments, menus, roles and other objects. Multiple files: only one file per field.', 'custom-post-types' ),
			__( 'Conditional logic, default values, validation, display formats, bidirectional relationships and the roles / capabilities restrictions of the fields.', 'custom-post-types' ),
			__( 'Post types: menu position and location, capabilities, REST API base, query var, custom archive slug. Taxonomies: REST API visibility.', 'custom-post-types' ),
		);
	}

	/**
	 * @param \WP_Post $post
	 * @param string   $key
	 * @param mixed    $fallback
	 *
	 * @return mixed
	 */
	private function option( $post, $key, $fallback = '' ) {
		$value = get_post_meta( $post->ID, $key, true );
		return '' === $value || null === $value ? $fallback : $value;
	}

	/**
	 * Names of the options set to "1" with a prefix: "built_in_post_types_book" => "book".
	 *
	 * @param \WP_Post $post
	 * @param string   $prefix
	 *
	 * @return string[]
	 */
	private function enabled_options( $post, $prefix ) {
		$names = array();
		foreach ( get_post_meta( $post->ID ) as $key => $values ) {
			if ( 0 === strpos( $key, $prefix ) && isset( $values[0] ) && true === filter_var( $values[0], FILTER_VALIDATE_BOOLEAN ) ) {
				$names[] = substr( $key, strlen( $prefix ) );
			}
		}
		return $names;
	}

	/**
	 * @return array[]
	 */
	protected function read_items() {
		$pods     = $this->get_raw_posts( '_pods_pod' );
		$items    = array();
		$taxonomy = array();
		foreach ( $pods as $pod ) {
			if ( 'taxonomy' === $this->option( $pod, 'type' ) && '' === $this->option( $pod, 'object' ) ) {
				$taxonomy[ $pod->post_name ] = $this->enabled_options( $pod, 'built_in_post_types_' );
			}
		}

		foreach ( $pods as $pod ) {
			$type     = $this->option( $pod, 'type' );
			$extended = '' !== $this->option( $pod, 'object' );
			if ( 'post_type' === $type && ! $extended ) {
				$items[] = $this->read_post_type( $pod, $taxonomy );
			} elseif ( 'taxonomy' === $type && ! $extended ) {
				$items[] = $this->read_taxonomy( $pod );
			} elseif ( ! in_array( $type, array( 'post_type', 'taxonomy', 'user', 'media', 'comment' ), true ) ) {
				$items[] = array(
					'type'      => self::TYPE_OTHER,
					'source_id' => $pod->post_name,
					'id'        => $pod->post_name,
					'label'     => $pod->post_title,
					'supported' => false,
					/* translators: %s: Pods content type. */
					'notes'     => array( sprintf( __( 'The "%s" content type is not available in this plugin.', 'custom-post-types' ), $type ) ),
				);
				continue;
			}
			$items = array_merge( $items, $this->read_field_groups( $pod, $type ) );
		}
		return $items;
	}

	/**
	 * @param \WP_Post $pod
	 * @param array    $taxonomies Taxonomies defined in Pods: taxonomy => assigned post types.
	 *
	 * @return array
	 */
	private function read_post_type( $pod, $taxonomies ) {
		$key    = $pod->post_name;
		$notes  = array();
		$labels = array();
		foreach ( self::POST_TYPE_LABELS as $label ) {
			$labels[ $label ] = $this->option( $pod, 'label_' . $label );
		}
		$supports = array();
		foreach ( self::POST_TYPE_SUPPORTS as $support ) {
			if ( true === filter_var( $this->option( $pod, 'supports_' . str_replace( '-', '_', $support ) ), FILTER_VALIDATE_BOOLEAN ) ) {
				$supports[] = $support;
			}
		}
		if ( '' !== $this->option( $pod, 'supports_custom' ) ) {
			/* translators: %s: list of features. */
			$notes[] = sprintf( __( 'Features not available in the settings of this plugin: %s.', 'custom-post-types' ), $this->option( $pod, 'supports_custom' ) );
		}
		foreach ( $this->enabled_options( $pod, 'built_in_taxonomies_' ) as $taxonomy ) {
			if ( ! isset( $taxonomies[ $taxonomy ] ) || ! in_array( $key, $taxonomies[ $taxonomy ], true ) ) {
				/* translators: %s: taxonomy key. */
				$notes[] = sprintf( __( 'The taxonomy "%s" is not assigned: assign it from the taxonomy settings.', 'custom-post-types' ), $taxonomy );
			}
		}
		if ( ! filter_var( $this->option( $pod, 'rewrite', '1' ), FILTER_VALIDATE_BOOLEAN ) ) {
			$notes[] = __( 'Permalinks disabled in the source plugin: the definition uses the permalinks of this plugin.', 'custom-post-types' );
		}
		if ( filter_var( $this->option( $pod, 'has_archive' ), FILTER_VALIDATE_BOOLEAN ) && '' !== $this->option( $pod, 'has_archive_slug' ) ) {
			/* translators: %s: archive slug. */
			$notes[] = sprintf( __( 'Custom archive slug "%s" not migrated: the archive uses the post type slug.', 'custom-post-types' ), $this->option( $pod, 'has_archive_slug' ) );
		}
		$icon   = $this->option( $pod, 'menu_icon' );
		$plural = '' !== $pod->post_title ? $pod->post_title : $key;
		$public = $this->option( $pod, 'public', '1' );

		return array(
			'type'      => self::TYPE_POST_TYPE,
			'source_id' => $key,
			'id'        => $key,
			'label'     => $plural,
			'meta'      => $this->post_type_meta(
				array(
					'id'                  => $key,
					'singular'            => $this->option( $pod, 'label_singular', $plural ),
					'plural'              => $plural,
					'slug'                => $this->option( $pod, 'rewrite_custom_slug', str_replace( '_', '-', $key ) ),
					'supports'            => $supports,
					'menu_icon'           => $icon,
					'public'              => $public,
					'hierarchical'        => $this->option( $pod, 'hierarchical', '0' ),
					'has_archive'         => $this->option( $pod, 'has_archive', '0' ),
					'exclude_from_search' => $this->option( $pod, 'exclude_from_search', filter_var( $public, FILTER_VALIDATE_BOOLEAN ) ? '0' : '1' ),
					'show_in_rest'        => $this->option( $pod, 'rest_enable', '0' ),
					'labels'              => $labels,
				)
			),
			'notes'     => $notes,
		);
	}

	/**
	 * @param \WP_Post $pod
	 *
	 * @return array
	 */
	private function read_taxonomy( $pod ) {
		$key    = $pod->post_name;
		$notes  = array();
		$labels = array();
		foreach ( self::TAXONOMY_LABELS as $label ) {
			$labels[ $label ] = $this->option( $pod, 'label_' . $label );
		}
		if ( ! filter_var( $this->option( $pod, 'rest_enable', '0' ), FILTER_VALIDATE_BOOLEAN ) ) {
			$notes[] = __( 'The taxonomies of this plugin are always available in the REST API (block editor).', 'custom-post-types' );
		}
		if ( ! filter_var( $this->option( $pod, 'rewrite', '1' ), FILTER_VALIDATE_BOOLEAN ) ) {
			$notes[] = __( 'Permalinks disabled in the source plugin: the definition uses the permalinks of this plugin.', 'custom-post-types' );
		}
		$plural = '' !== $pod->post_title ? $pod->post_title : $key;

		return array(
			'type'      => self::TYPE_TAXONOMY,
			'source_id' => $key,
			'id'        => $key,
			'label'     => $plural,
			'meta'      => $this->taxonomy_meta(
				array(
					'id'           => $key,
					'singular'     => $this->option( $pod, 'label_singular', $plural ),
					'plural'       => $plural,
					'slug'         => $this->option( $pod, 'rewrite_custom_slug', str_replace( '_', '-', $key ) ),
					'post_types'   => $this->enabled_options( $pod, 'built_in_post_types_' ),
					'public'       => $this->option( $pod, 'public', '1' ),
					'hierarchical' => $this->option( $pod, 'hierarchical', '0' ),
					'labels'       => $labels,
				)
			),
			'notes'     => $notes,
		);
	}

	/**
	 * One field group for every group of fields of the pod (Pods 2.8+), plus one for the fields without a group.
	 *
	 * @param \WP_Post $pod
	 * @param string   $type
	 *
	 * @return array[]
	 */
	private function read_field_groups( $pod, $type ) {
		$name    = $pod->post_name;
		$support = array(
			'post_type' => 'cpt/' . $name,
			'taxonomy'  => 'tax/' . $name,
			'user'      => 'extra/users',
			'media'     => 'extra/media',
			'comment'   => 'extra/comments',
		);
		$groups  = array();
		foreach ( $this->get_raw_posts( '_pods_group', $pod->ID ) as $group ) {
			$groups[ $group->ID ] = array(
				'post'   => $group,
				'fields' => array(),
			);
		}
		$ungrouped = array();
		foreach ( $this->get_raw_posts( '_pods_field', $pod->ID ) as $field ) {
			$group_id = (int) $this->option( $field, 'group', 0 );
			if ( isset( $groups[ $group_id ] ) ) {
				$groups[ $group_id ]['fields'][] = $field;
			} else {
				$ungrouped[] = $field;
			}
		}

		$items = array();
		if ( $ungrouped ) {
			$groups[0] = array(
				'post'   => null,
				'fields' => $ungrouped,
			);
		}
		foreach ( $groups as $group_id => $group ) {
			if ( empty( $group['fields'] ) ) {
				continue;
			}
			$notes = array();
			if ( 'table' === $this->option( $pod, 'storage' ) ) {
				$notes[] = __( 'The values are saved by Pods in its own database table: they are not read by this plugin.', 'custom-post-types' );
			}
			$fields = array();
			foreach ( $group['fields'] as $field_post ) {
				$field = $this->convert_field( $field_post, $notes );
				if ( $field ) {
					$fields[] = $field;
				}
			}
			$source_id = $name . ( $group_id ? '-' . $group['post']->post_name : '' );
			$label     = $group_id ? $pod->post_title . ' - ' . $group['post']->post_title : $pod->post_title;
			$items[]   = array(
				'type'      => self::TYPE_FIELD_GROUP,
				'source_id' => $source_id,
				'id'        => 'pods-' . sanitize_title( $source_id ),
				'label'     => $label,
				'meta'      => $this->field_group_meta(
					array(
						'id'           => 'pods-' . $source_id,
						'supports'     => array( $support[ $type ] ),
						'order'        => $group_id ? $group['post']->menu_order : '',
						'show_in_rest' => $this->option( $pod, 'rest_enable', '0' ),
						'fields'       => $fields,
					)
				),
				'notes'     => $this->fields_notes( $fields, $notes ),
			);
		}
		return $items;
	}

	/**
	 * @param \WP_Post $post
	 * @param array    $notes
	 *
	 * @return array|null
	 */
	private function convert_field( $post, &$notes ) {
		$type    = $this->option( $post, 'type' );
		$label   = $post->post_title;
		$multi   = 'multi' === $this->option( $post, 'pick_format_type', 'single' ) || 'multi' === $this->option( $post, 'file_format_type', 'single' );
		$field   = array(
			'label'    => $label,
			'key'      => $post->post_name,
			'required' => filter_var( $this->option( $post, 'required', '0' ), FILTER_VALIDATE_BOOLEAN ),
			'info'     => $post->post_content,
			'extra'    => array(),
		);
		$text    = function ( $type ) use ( $post ) {
			return array(
				'placeholder' => $this->option( $post, $type . '_placeholder' ),
				'max'         => $this->option( $post, $type . '_max_length' ) > 0 ? $this->option( $post, $type . '_max_length' ) : '',
			);
		};
		$as_text = function () use ( $label, &$notes ) {
			/* translators: %s: field label. */
			$notes[] = sprintf( __( '"%s": migrated as a text field.', 'custom-post-types' ), $label );
			return 'text';
		};
		/* translators: %s: field label. */
		$multi_note = sprintf( __( '"%s": Pods saves the multiple values in separate rows, they are not read by this plugin.', 'custom-post-types' ), $label );

		switch ( $type ) {
			case 'text':
				$field['type']  = 'text';
				$field['extra'] = $text( 'text' );
				break;
			case 'website':
				$field['type']  = $as_text();
				$field['extra'] = $text( 'website' );
				break;
			case 'phone':
				$field['type']  = 'tel';
				$field['extra'] = array( 'placeholder' => $this->option( $post, 'phone_placeholder' ) );
				break;
			case 'email':
				$field['type']  = 'email';
				$field['extra'] = array( 'placeholder' => $this->option( $post, 'email_placeholder' ) );
				break;
			case 'password':
				$field['type'] = 'password';
				break;
			case 'paragraph':
			case 'code':
				$field['type']  = 'textarea';
				$field['extra'] = array( 'placeholder' => $this->option( $post, $type . '_placeholder' ) );
				break;
			case 'wysiwyg':
				$field['type'] = 'tinymce';
				break;
			case 'number':
			case 'currency':
				$field['type']  = 'number';
				$field['extra'] = array(
					'placeholder' => $this->option( $post, $type . '_placeholder' ),
					'min'         => $this->option( $post, $type . '_min' ),
					'max'         => $this->option( $post, $type . '_max' ),
				);
				break;
			case 'date':
				$field['type'] = 'date';
				break;
			case 'datetime':
				$field['type'] = $as_text();
				break;
			case 'time':
				$field['type'] = 'time';
				/* translators: %s: field label. */
				$notes[] = sprintf( __( '"%s": the values saved with the seconds (H:i:s) are not valid for this plugin (H:i).', 'custom-post-types' ), $label );
				break;
			case 'boolean':
				$field['type']  = 'switch';
				$field['extra'] = array(
					'on'  => '1',
					'off' => '0',
				);
				break;
			case 'color':
				$field['type'] = 'color';
				break;
			case 'oembed':
				$field['type'] = 'embed';
				break;
			case 'file':
				if ( $multi ) {
					$notes[] = $multi_note;
				}
				$types          = array(
					'images' => array( 'image' ),
					'video'  => array( 'video' ),
					'audio'  => array( 'audio' ),
				);
				$file_type      = $this->option( $post, 'file_type', 'images' );
				$field['type']  = 'file';
				$field['extra'] = array( 'types' => isset( $types[ $file_type ] ) ? $types[ $file_type ] : array( 'image', 'audio', 'video', 'application/pdf', 'application/zip', 'text/plain', 'application/msword' ) );
				break;
			case 'pick':
				$object = $this->option( $post, 'pick_object' );
				if ( $multi ) {
					$notes[] = $multi_note;
				}
				if ( 'custom-simple' === $object ) {
					$format         = $multi ? $this->option( $post, 'pick_format_multi', 'checkbox' ) : $this->option( $post, 'pick_format_single', 'dropdown' );
					$options        = implode( "\n", array_filter( array_map( 'sanitize_text_field', preg_split( '/\r\n|\r|\n/', (string) $this->option( $post, 'pick_custom' ) ) ) ) );
					$field['extra'] = array( 'options' => $options );
					if ( $multi ) {
						$field['type'] = 'checkbox' === $format ? 'checkbox' : 'select';
					} else {
						$field['type'] = 'radio' === $format ? 'radio' : 'select';
					}
					if ( 'select' === $field['type'] ) {
						$field['extra']['multiple'] = $this->yes_no( $multi );
					}
				} elseif ( 'post_type' === $object ) {
					$field['type']  = 'post_rel';
					$field['extra'] = array(
						'multiple'  => $this->yes_no( $multi ),
						'post_type' => $this->option( $post, 'pick_val', 'post' ),
					);
				} elseif ( 'taxonomy' === $object ) {
					$field['type']  = 'tax_rel';
					$field['extra'] = array(
						'multiple' => $this->yes_no( $multi ),
						'taxonomy' => $this->option( $post, 'pick_val', 'category' ),
					);
				} elseif ( 'user' === $object ) {
					$roles          = $this->option( $post, 'pick_user_role', array() );
					$roles          = array_values( array_filter( (array) $roles ) );
					$field['type']  = 'user_rel';
					$field['extra'] = array(
						'multiple' => $this->yes_no( $multi ),
						'role'     => $roles ? $roles[0] : '',
					);
				} else {
					/* translators: 1: field label, 2: field type. */
					$notes[] = sprintf( __( '"%1$s": the "%2$s" field type is not available, the field is not migrated.', 'custom-post-types' ), $label, 'pick: ' . $object );
					return null;
				}
				break;
			case 'html':
				$field['type']     = 'html';
				$field['required'] = false;
				$field['extra']    = array( 'content' => wp_kses_post( $this->option( $post, 'html_content' ) ) );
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
}
