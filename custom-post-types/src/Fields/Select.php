<?php

namespace TotalPress\CustomPostTypes\Fields;

defined( 'ABSPATH' ) || exit;

class Select extends Field {
	/**
	 * @return string
	 */
	public static function get_type() {
		return 'select';
	}

	/**
	 * @return string|null
	 */
	public static function get_label() {
		return __( 'Dropdown', 'custom-post-types' );
	}

	/**
	 * @return array
	 */
	public static function get_extra() {
		return array(
			cpt_utils()->get_ui_placeholder_field( 50 ),
			cpt_utils()->get_ui_yesno_field( // multiple
				'multiple',
				__( 'Multiple', 'custom-post-types' ),
				false,
				'NO',
				'',
				'50',
				''
			),
			array( // options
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
	 * @return string
	 */
	public static function render( $input_name, $input_id, $field_config ) {
		$options = '';

		$multiple = ! empty( $field_config['extra']['multiple'] ) && true === filter_var( $field_config['extra']['multiple'], FILTER_VALIDATE_BOOLEAN );

		if ( ! $multiple ) {
			$options .= '<option value=""></option>';
		}
		$options_list = ! empty( $field_config['extra']['options'] ) && is_array( $field_config['extra']['options'] ) ? $field_config['extra']['options'] : array();
		foreach ( $options_list as $value => $label ) {
			if ( is_array( $label ) ) {
				$child_options = '';
				foreach ( $label as $child_value => $child_label ) {
					$child_options .= sprintf(
						'<option value="%s"%s>%s</option>',
						esc_attr( $child_value ),
						( is_array( $field_config['value'] ) && in_array( (string) $child_value, array_map( 'strval', $field_config['value'] ), true ) ) ||
						( ! is_array( $field_config['value'] ) && (string) $child_value === (string) $field_config['value'] ) ?
							'  selected="selected"' :
							'',
						esc_html( $child_label )
					);
				}
				$options .= sprintf(
					'<optgroup label="%s">%s</optgroup>',
					esc_attr( $value ),
					$child_options
				);
			} else {
				$options .= sprintf(
					'<option value="%s"%s>%s</option>',
					esc_attr( $value ),
					( is_array( $field_config['value'] ) && in_array( (string) $value, array_map( 'strval', $field_config['value'] ), true ) ) ||
					( ! is_array( $field_config['value'] ) && (string) $value === (string) $field_config['value'] ) ?
						'  selected="selected"' :
						'',
					esc_html( $label )
				);
			}
		}

		return sprintf(
			'<select name="%s" id="%s" autocomplete="off" aria-autocomplete="none" style="width: 100%%;"%s%s%s>%s</select>',
			esc_attr( $input_name . ( $multiple ? '[]' : '' ) ),
			esc_attr( $input_id ),
			self::html_attr( 'placeholder', self::extra( $field_config, 'placeholder' ) ),
			$multiple ? ' multiple' : '',
			! empty( $field_config['required'] ) ? ' required' : '',
			$options
		);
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
