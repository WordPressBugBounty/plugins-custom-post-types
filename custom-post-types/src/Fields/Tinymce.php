<?php

namespace TotalPress\CustomPostTypes\Fields;

defined( 'ABSPATH' ) || exit;

class Tinymce extends Field {
	/**
	 * @return string
	 */
	public static function get_type() {
		return 'tinymce';
	}

	/**
	 * @return string|null
	 */
	public static function get_label() {
		return __( 'WYSIWYG editor', 'custom-post-types' );
	}

	/**
	 * @return array
	 */
	public static function get_extra() {
		return array(
			cpt_utils()->get_ui_placeholder_field( 50 ),
			cpt_utils()->get_ui_yesno_field(
				'autoresize',
				__( 'Auto-resize', 'custom-post-types' ),
				false,
				'NO',
				'',
				'50',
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
			'<textarea name="%s" id="%s" autocomplete="off" aria-autocomplete="none"%s%s%s>%s</textarea>',
			esc_attr( $input_name ),
			esc_attr( $input_id ),
			self::html_attr( 'placeholder', self::extra( $field_config, 'placeholder' ) ),
			! empty( $field_config['extra']['autoresize'] ) ? ' autoresize' : '',
			! empty( $field_config['required'] ) ? ' required' : '',
			esc_textarea( self::scalar_value( $field_config ) )
		);
	}

	/**
	 * @param $meta_value
	 *
	 * @return string
	 */
	public static function sanitize( $meta_value ) {
		return wp_kses_post( $meta_value );
	}
}
