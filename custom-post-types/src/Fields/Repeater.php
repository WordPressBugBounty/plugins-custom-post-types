<?php

namespace TotalPress\CustomPostTypes\Fields;

defined( 'ABSPATH' ) || exit;

class Repeater extends Field {
	/**
	 * @return string
	 */
	public static function get_type() {
		return 'repeater';
	}

	/**
	 * @return string|null
	 */
	public static function get_label() {
		return __( 'Repeater', 'custom-post-types' );
	}

	/**
	 * @return array
	 */
	public static function get_extra() {
		return array( cpt_utils()->get_args( 'fields-repeater' ) );
	}

	/**
	 * The render() output is escaped by this class (late escaping).
	 *
	 * @return bool
	 */
	public static function escapes_output() {
		return true;
	}

	/**
	 * @param $input_name
	 * @param $input_id
	 * @param $field_config
	 *
	 * @return false|string
	 */
	public static function render( $input_name, $input_id, $field_config ) {
		$fields          = ! empty( $field_config['extra']['fields'] ) && is_array( $field_config['extra']['fields'] ) ? $field_config['extra']['fields'] : array();
		$values          = ! empty( $field_config['value'] ) && is_array( $field_config['value'] ) ? $field_config['value'] : array();
		$parent_base     = ( ! empty( $field_config['parent'] ) ? $field_config['parent'] : '' ) . '[' . $field_config['key'] . ']';
		$fields_group_id = $field_config['fields_group_id'];
		ob_start();
		?>
		<div class="cpt-repeater-section"
			data-fields="<?php echo esc_attr( wp_json_encode( $fields ) ); ?>"
			data-parent="<?php echo esc_attr( $parent_base ); ?>"
			data-fields-group="<?php echo esc_attr( $fields_group_id ); ?>"
		>
			<?php
			foreach ( $values as $i => $value ) {
				$parent = $parent_base . '[' . $i . ']';
				echo self::render_group( $fields, $parent, $fields_group_id, $value ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			?>
		</div>
		<button class="cpt-repeater-add" title="<?php esc_attr_e( 'Add', 'custom-post-types' ); ?>">
			<span class="dashicons dashicons-insert"></span>
		</button>
		<?php
		return ob_get_clean();
	}

	/**
	 * @param $fields
	 * @param $parent_field
	 * @param $fields_group_id
	 * @param $value
	 *
	 * @return false|string
	 */
	public static function render_group( $fields, $parent_field, $fields_group_id, $value = array() ) {
		ob_start();
		?>
		<div class="cpt-repeater-group">
			<div class="cpt-repeater-buttons">
				<div class="order"></div>
				<button class="button cpt-repeater-button button-secondary move"
						title="<?php esc_attr_e( 'Reorder', 'custom-post-types' ); ?>"
						aria-label="<?php esc_attr_e( 'Reorder', 'custom-post-types' ); ?>">
					<span class="dashicons dashicons-move"></span>
				</button>
				<button class="button cpt-repeater-button button-secondary remove"
						title="<?php esc_attr_e( 'Remove', 'custom-post-types' ); ?>"
						aria-label="<?php esc_attr_e( 'Remove', 'custom-post-types' ); ?>">
					<span class="dashicons dashicons-remove"></span>
				</button>
			</div>
			<div class="cpt-repeater-fields">
				<?php
				foreach ( $fields as $i => $field ) {
					if ( CPT_UI_PREFIX . '_field' === $fields_group_id && 5 === $i ) {
						?>
						<div class="cpt-repeater-extra">
							<?php
							$field_type  = ! empty( $value['type'] ) ? $value['type'] : false;
							$field_class = $field_type ? cpt_fields()->get_field( $field_type ) : false;
							if ( $field_class ) {
								foreach ( $field_class::get_extra() as $extra_field ) {
									$extra_field['value']           = isset( $value['extra'][ $extra_field['key'] ] ) ? $value['extra'][ $extra_field['key'] ] : '';
									$extra_field['parent']          = $parent_field . '[extra]';
									$extra_field['fields_group_id'] = $fields_group_id;
									echo cpt_fields()->get_field_template( $extra_field ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
								}
							}
							?>
						</div>
						<?php
					}
					$field['value']           = isset( $value[ $field['key'] ] ) ? $value[ $field['key'] ] : '';
					$field['parent']          = $parent_field;
					$field['fields_group_id'] = $fields_group_id;
					echo cpt_fields()->get_field_template( $field ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}
				?>
			</div>
			<div class="cpt-repeater-remove" aria-hidden="true">
				<button class="button button-secondary abort"
						title="<?php esc_attr_e( 'Cancel', 'custom-post-types' ); ?>"
						aria-label="<?php esc_attr_e( 'Cancel', 'custom-post-types' ); ?>">
					<?php esc_attr_e( 'Cancel', 'custom-post-types' ); ?>
				</button>
				<button class="button button-primary confirm"
						title="<?php esc_attr_e( 'Confirm', 'custom-post-types' ); ?>"
						aria-label="<?php esc_attr_e( 'Confirm', 'custom-post-types' ); ?>">
					<?php esc_attr_e( 'Confirm', 'custom-post-types' ); ?>
				</button>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * @param $fields
	 *
	 * @return array
	 */
	public static function get_repeater_fields_map( $fields ) {
		$result = array();

		foreach ( $fields as $field ) {
			if ( empty( $field['key'] ) ) {
				continue;
			}
			$result[ $field['key'] ] = array( 'type' => isset( $field['type'] ) ? $field['type'] : '' );
			if ( 'repeater' === $result[ $field['key'] ]['type'] ) {
				$result[ $field['key'] ]['fields'] = self::get_repeater_fields_map( ! empty( $field['extra']['fields'] ) && is_array( $field['extra']['fields'] ) ? $field['extra']['fields'] : array() );
			}
		}

		return $result;
	}

	/**
	 * @param $meta_value
	 * @param $meta_key
	 * @param $meta_type
	 * @param $field_group
	 * @param $content_type
	 * @param $content_id
	 * @param $fields
	 *
	 * @return array|mixed
	 */
	public static function sanitize_recursive( $meta_value, $meta_key, $meta_type, $field_group, $content_type, $content_id, $fields ) {
		if ( empty( $meta_value ) ) {
			return $meta_value;
		}

		if ( 'extra' === $meta_key && CPT_UI_PREFIX . '_field' === $field_group['id'] ) {
			$field_class = cpt_fields()->get_field( $meta_type );
			if ( ! $field_class || ! is_array( $meta_value ) ) {
				return array();
			}
			$fields     = self::get_repeater_fields_map( $field_class::get_extra() );
			$meta_value = array( $meta_value );
		}

		if ( ! is_array( $meta_value ) ) {
			return array();
		}

		foreach ( $meta_value as $i => $meta_group ) {
			if ( ! is_array( $meta_group ) ) {
				unset( $meta_value[ $i ] );
				continue;
			}
			foreach ( $meta_group as $key => $value ) {
				if ( 'extra' === $key && CPT_UI_PREFIX . '_field' === $field_group['id'] ) {
					$meta_value[ $i ][ $key ] = self::sanitize_recursive( $value, $key, isset( $meta_group['type'] ) ? $meta_group['type'] : '', $field_group, $content_type, $content_id, $fields );
				} elseif ( ! isset( $fields[ $key ]['type'] ) ) {
					// Values of fields that do not exist are not saved.
					unset( $meta_value[ $i ][ $key ] );
				} elseif ( 'repeater' === $fields[ $key ]['type'] ) {
					$meta_value[ $i ][ $key ] = self::sanitize_recursive( $value, $key, 'repeater', $field_group, $content_type, $content_id, isset( $fields[ $key ]['fields'] ) ? $fields[ $key ]['fields'] : array() );
				} else {
					$meta_value[ $i ][ $key ] = apply_filters( 'cpt_field_sanitize', $value, $key, $fields[ $key ]['type'], $field_group, $content_type, $content_id );
				}
			}
		}

		return ( 'extra' === $meta_key && CPT_UI_PREFIX . '_field' === $field_group['id'] ) ? $meta_value[0] : $meta_value;
	}

	/**
	 * Hooks of the field type (AJAX actions, sanitization).
	 *
	 * @return void
	 */
	public static function init_hooks() {
		add_filter(
			'cpt_ajax_actions_register',
			function ( $actions ) {
				$actions['cpt-get-repeater-group']        = array(
					'required'   => array( 'fields', 'fields-group-id' ),
					'capability' => 'read',
					'callback'   => function ( $params ) {
						$fields_group_id = sanitize_key( $params['fields-group-id'] );
						$fields          = json_decode( $params['fields'], true );
						$fields          = is_array( $fields ) ? $fields : array();
						if ( empty( $fields ) ) {
							return new \WP_Error( 'cpt_invalid_fields', 'Invalid fields.', array( 'status' => 400 ) );
						}
						$parent = ! empty( $params['parent'] ) ? preg_replace( '/[^a-zA-Z0-9_\-\[\]]/', '', $params['parent'] ) : '';

						return Repeater::render_group( $fields, $parent, $fields_group_id );
					},
				);
				$actions['cpt-get-repeater-extra-fields'] = array(
					'required'   => array( 'field-type', 'fields-group-id' ),
					'capability' => \TotalPress\CustomPostTypes\Utils::CAPABILITY,
					'callback'   => function ( $params ) {
						$field_type      = sanitize_key( $params['field-type'] );
						$fields_group_id = sanitize_key( $params['fields-group-id'] );
						$parent          = ! empty( $params['parent'] ) ? preg_replace( '/[^a-zA-Z0-9_\-\[\]]/', '', $params['parent'] ) : '';
						$field_class     = cpt_fields()->get_field( $field_type );
						if ( ! $field_class ) {
							return new \WP_Error( 'cpt_invalid_field_type', 'Invalid field type.', array( 'status' => 400 ) );
						}
						$fields = $field_class::get_extra();
						ob_start();
						foreach ( $fields as $field ) {
							$field['value']           = '';
							$field['parent']          = $parent . '[extra]';
							$field['fields_group_id'] = $fields_group_id;
							echo cpt_fields()->get_field_template( $field ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
						}

						return ob_get_clean();
					},
				);

				return $actions;
			}
		);

		add_filter(
			'cpt_field_sanitize',
			function ( $meta_value, $meta_key, $meta_type, $field_group, $content_type, $content_id ) {
				$field_group_id = $field_group['id'];
				if (
					'fields' === $meta_key &&
					CPT_UI_PREFIX . '_field' === $field_group_id &&
					! empty( $meta_value )
				) {
					foreach ( $meta_value as $i => $meta_args ) {
						$meta_value[ $i ]['key']     = sanitize_title( isset( $meta_args['key'] ) ? $meta_args['key'] : '' );
						$meta_value[ $i ]['wrap_id'] = sanitize_title( isset( $meta_args['wrap_id'] ) ? $meta_args['wrap_id'] : '' );
					}
				}

				if ( 'repeater' === $meta_type ) {
					$fields_map = Repeater::get_repeater_fields_map( $field_group['fields'] );
					$fields     = isset( $fields_map[ $meta_key ]['fields'] ) ? $fields_map[ $meta_key ]['fields'] : array();
					$meta_value = Repeater::sanitize_recursive( $meta_value, $meta_key, $meta_type, $field_group, $content_type, $content_id, $fields );
				}

				return $meta_value;
			},
			10,
			6
		);
	}
}
