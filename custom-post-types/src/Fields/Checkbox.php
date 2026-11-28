<?php

namespace TotalPress\CustomPostTypes\Fields;

defined( 'ABSPATH' ) || exit;

class Checkbox extends Field {
	/**
	 * @return string
	 */
	public static function get_type() {
		return 'checkbox';
	}

	/**
	 * @return string|null
	 */
	public static function get_label() {
		return __( 'Checkbox', 'custom-post-types' );
	}

	/**
	 * @return array[]
	 */
	public static function get_extra() {
		return array(
			array( //options
				'key'      => 'options',
				'label'    => __( 'Options', 'custom-post-types' ),
				'info'     => __( 'One per row (value|label).', 'custom-post-types' ),
				'required' => true,
				'type'     => 'textarea',
				'extra'    => array(),
				'wrap'     => array(
					'width'  => '',
					'class'  => '',
					'id'     => '',
					'layout' => '',
				),
			),
		);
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
		ob_start();
		$options = ! empty( $field_config['extra']['options'] ) && is_array( $field_config['extra']['options'] ) ? $field_config['extra']['options'] : array();
		foreach ( $options as $value => $label ) {
			printf(
				'<label><input type="checkbox" name="%s[]" value="%s"%s%s>%s</label><br>',
				esc_attr( $input_name ),
				esc_attr( $value ),
				is_array( $field_config['value'] ) && in_array( (string) $value, array_map( 'strval', $field_config['value'] ), true ) ? ' checked="checked"' : '',
				! empty( $field_config['required'] ) ? ' required' : '',
				esc_html( $label )
			);
		}
		return ob_get_clean();
	}

	/**
	 * @param $meta_value
	 *
	 * @return string
	 */
	public static function get( $meta_value ) {
		if ( empty( $meta_value ) ) {
			return '';
		}
		return is_array( $meta_value ) ? implode( ', ', $meta_value ) : $meta_value;
	}

	/**
	 * @param $meta_value
	 *
	 * @return array|string
	 */
	public static function sanitize( $meta_value ) {
		return self::sanitize_text_values( $meta_value );
	}
}
