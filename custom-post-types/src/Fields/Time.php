<?php

namespace TotalPress\CustomPostTypes\Fields;

defined( 'ABSPATH' ) || exit;

class Time extends Field {
	/**
	 * @return string
	 */
	public static function get_type() {
		return 'time';
	}

	/**
	 * @return string|null
	 */
	public static function get_label() {
		return __( 'Time picker', 'custom-post-types' );
	}

	/**
	 * @return array
	 */
	public static function get_extra() {
		return array(
			cpt_utils()->get_ui_placeholder_field( 50 ),
			cpt_utils()->get_ui_min_field( 25, 'time' ),
			cpt_utils()->get_ui_max_field( 25, 'time' ),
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
		$value = '' !== $value && \DateTime::createFromFormat( 'H:i', $value ) ? $value : '';
		return sprintf(
			'<div class="cpt-time-section"><select name="%s" id="%s" autocomplete="off" aria-autocomplete="none" style="width: 100%%;"%s%s%s%s%s><option value=""></option></select></div>',
			esc_attr( $input_name ),
			esc_attr( $input_id ),
			self::html_attr( 'data-value', $value ),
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
		$date = is_string( $meta_value ) ? \DateTime::createFromFormat( 'H:i', $meta_value ) : false;
		return $date ? $meta_value : '';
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
		$config_format = get_option( 'time_format' );
		$time          = date_create_immutable_from_format( '!H:i', $meta_value, wp_timezone() );
		return ! empty( $config_format ) && $time ? wp_date( $config_format, $time->getTimestamp(), wp_timezone() ) : $meta_value;
	}
}
