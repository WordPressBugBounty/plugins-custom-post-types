<?php

namespace TotalPress\CustomPostTypes\Fields;

defined( 'ABSPATH' ) || exit;

class Textarea extends Field {
	/**
	 * @return string
	 */
	public static function get_type() {
		return 'textarea';
	}

	/**
	 * @return string|null
	 */
	public static function get_label() {
		return __( 'Textarea', 'custom-post-types' );
	}

	/**
	 * @return array
	 */
	public static function get_extra() {
		return array(
			cpt_utils()->get_ui_placeholder_field( 50 ),
			array( //min
				'key'      => 'rows',
				'label'    => __( 'Rows', 'custom-post-types' ),
				'info'     => false,
				'required' => false,
				'type'     => 'number',
				'extra'    => array(
					'placeholder' => '5',
					'min'         => '0',
				),
				'wrap'     => array(
					'width'  => 25,
					'class'  => '',
					'id'     => '',
					'layout' => '',
				),
			),
			array( //max
				'key'      => 'cols',
				'label'    => __( 'Columns', 'custom-post-types' ),
				'info'     => false,
				'required' => false,
				'type'     => 'number',
				'extra'    => array(
					'placeholder' => '50',
					'min'         => '0',
				),
				'wrap'     => array(
					'width'  => 25,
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
		return sprintf(
			'<textarea name="%s" id="%s" autocomplete="off" aria-autocomplete="none" rows="%s" cols="%s"%s%s>%s</textarea>',
			esc_attr( $input_name ),
			esc_attr( $input_id ),
			esc_attr( self::extra( $field_config, 'rows', 5 ) ),
			esc_attr( self::extra( $field_config, 'cols', 50 ) ),
			self::html_attr( 'placeholder', self::extra( $field_config, 'placeholder' ) ),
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
		return sanitize_textarea_field( $meta_value );
	}
}
