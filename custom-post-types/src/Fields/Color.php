<?php

namespace TotalPress\CustomPostTypes\Fields;

defined( 'ABSPATH' ) || exit;

class Color extends Field {
	/**
	 * @return string
	 */
	public static function get_type() {
		return 'color';
	}

	/**
	 * @return string|null
	 */
	public static function get_label() {
		return __( 'Color picker', 'custom-post-types' );
	}

	/**
	 * @return array
	 */
	public static function get_extra() {
		return array(
			cpt_utils()->get_ui_yesno_field( //alpha
				'alpha',
				__( 'Alpha color', 'custom-post-types' ),
				false,
				'NO',
				'',
				'',
				''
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
		return sprintf(
			'<div class="cpt-color-section"><input type="text" name="%s" id="%s" value="%s" autocomplete="off" aria-autocomplete="none"%s%s></div>',
			esc_attr( $input_name ),
			esc_attr( $input_id ),
			esc_attr( self::scalar_value( $field_config ) ),
			! empty( $field_config['extra']['alpha'] ) && true === filter_var( $field_config['extra']['alpha'], FILTER_VALIDATE_BOOLEAN ) ? ' data-alpha-enabled="true" data-alpha-color-type="hex"' : '',
			! empty( $field_config['required'] ) ? ' required' : ''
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
