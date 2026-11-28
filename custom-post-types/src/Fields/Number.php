<?php

namespace TotalPress\CustomPostTypes\Fields;

defined( 'ABSPATH' ) || exit;

class Number extends Field {
	/**
	 * @return string
	 */
	public static function get_type() {
		return 'number';
	}

	/**
	 * @return string|null
	 */
	public static function get_label() {
		return __( 'Number', 'custom-post-types' );
	}

	/**
	 * @return array
	 */
	public static function get_extra() {
		return array(
			cpt_utils()->get_ui_placeholder_field( 20 ),
			cpt_utils()->get_ui_min_field( 20 ),
			cpt_utils()->get_ui_max_field( 20 ),
			cpt_utils()->get_ui_prepend_field( 20 ),
			cpt_utils()->get_ui_append_field( 20 ),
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
		return sprintf(
			'%s<input type="number" name="%s" id="%s" value="%s" autocomplete="off" aria-autocomplete="none"%s%s%s%s>%s',
			self::addon( $field_config, 'prepend' ),
			esc_attr( $input_name ),
			esc_attr( $input_id ),
			esc_attr( self::scalar_value( $field_config ) ),
			self::html_attr( 'placeholder', self::extra( $field_config, 'placeholder' ) ),
			self::html_attr( 'min', self::extra( $field_config, 'min' ) ),
			self::html_attr( 'max', self::extra( $field_config, 'max' ) ),
			! empty( $field_config['required'] ) ? ' required' : '',
			self::addon( $field_config, 'append' )
		);
	}

	/**
	 * @param $meta_value
	 *
	 * @return string
	 */
	public static function sanitize( $meta_value ) {
		return sanitize_text_field( $meta_value );
	}
}
