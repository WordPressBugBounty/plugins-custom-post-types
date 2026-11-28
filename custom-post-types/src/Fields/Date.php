<?php

namespace TotalPress\CustomPostTypes\Fields;

defined( 'ABSPATH' ) || exit;

class Date extends Field {
	/**
	 * @return string
	 */
	public static function get_type() {
		return 'date';
	}

	/**
	 * @return string|null
	 */
	public static function get_label() {
		return __( 'Date picker', 'custom-post-types' );
	}

	/**
	 * @return array
	 */
	public static function get_extra() {
		return array(
			cpt_utils()->get_ui_placeholder_field( 50 ),
			cpt_utils()->get_ui_min_field( 25, 'date' ),
			cpt_utils()->get_ui_max_field( 25, 'date' ),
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
		$value = self::scalar_value( $field_config );
		$date  = '' !== $value ? \DateTime::createFromFormat( '!Y-m-d', $value ) : false;
		return sprintf(
			'<div class="cpt-date-section"><input type="text" name="%s" id="%s" value="%s" autocomplete="off" aria-autocomplete="none"%s%s%s%s></div>',
			esc_attr( $input_name ),
			esc_attr( $input_id ),
			esc_attr( $date ? $date->format( 'd/m/Y' ) : $value ),
			self::html_attr( 'placeholder', self::extra( $field_config, 'placeholder' ) ),
			self::html_attr( 'data-min', self::extra( $field_config, 'min' ) ),
			self::html_attr( 'data-max', self::extra( $field_config, 'max' ) ),
			! empty( $field_config['required'] ) ? ' required' : ''
		);
	}

	/**
	 * @param $meta_value
	 *
	 * @return string
	 */
	public static function sanitize( $meta_value ) {
		if ( ! is_string( $meta_value ) ) {
			return '';
		}
		// Date picker format (d/m/Y) or the stored format (Y-m-d) for values saved by code.
		$date = \DateTime::createFromFormat( '!d/m/Y', $meta_value );
		$date = $date ? $date : \DateTime::createFromFormat( '!Y-m-d', $meta_value );
		return $date ? $date->format( 'Y-m-d' ) : '';
	}

	/**
	 * @param $meta_value
	 *
	 * @return false|string|void
	 */
	public static function get( $meta_value ) {
		if ( empty( $meta_value ) ) {
			return;
		}
		$config_format = get_option( 'date_format' );
		$date          = date_create_immutable_from_format( '!Y-m-d', $meta_value, wp_timezone() );
		return ! empty( $config_format ) && $date ? wp_date( $config_format, $date->getTimestamp() ) : $meta_value;
	}
}
