<?php

namespace TotalPress\CustomPostTypes\Fields;

defined( 'ABSPATH' ) || exit;

abstract class Field {
	/**
	 * @param $meta_value
	 * @param $meta_key
	 * @param $meta_type
	 *
	 * @return mixed
	 */
	public static function sanitize_value( $meta_value, $meta_key, $meta_type ) {
		/** @var Field $field_class */
		$field_class = get_called_class();
		if ( $field_class::get_type() === $meta_type ) {
			return $field_class::sanitize( $meta_value );
		}
		return $meta_value;
	}

	/**
	 * @param $meta_value
	 * @param $meta_key
	 * @param $meta_type
	 *
	 * @return mixed
	 */
	public static function get_value( $meta_value, $meta_key, $meta_type ) {
		/** @var Field $field_class */
		$field_class = get_called_class();
		if ( $field_class::get_type() === $meta_type ) {
			return $field_class::get( $meta_value );
		}
		return $meta_value;
	}

	/**
	 * @return mixed
	 */
	abstract public static function get_type();

	/**
	 * @return mixed
	 */
	abstract public static function get_label();

	/**
	 * @return mixed
	 */
	abstract public static function get_extra();

	/**
	 * @param $input_name
	 * @param $input_id
	 * @param $field_config
	 *
	 * @return mixed
	 */
	abstract public static function render( $input_name, $input_id, $field_config );

	/**
	 * @param $meta_value
	 *
	 * @return mixed
	 */
	public static function sanitize( $meta_value ) {
		return $meta_value;
	}

	/**
	 * @param $meta_value
	 *
	 * @return mixed
	 */
	public static function get( $meta_value ) {
		return $meta_value;
	}

	/**
	 * Sanitizes a value (or a list of values) as plain text.
	 *
	 * @param $meta_value
	 *
	 * @return array|string
	 */
	public static function sanitize_text_values( $meta_value ) {
		if ( is_array( $meta_value ) ) {
			return array_values( array_map( array( __CLASS__, 'sanitize_text_values' ), $meta_value ) );
		}
		return sanitize_text_field( (string) $meta_value );
	}

	/**
	 * Whether render() escapes its output. When false (fields of older add-ons) the value and
	 * the placeholder are escaped before render() is called.
	 *
	 * @return bool
	 */
	public static function escapes_output() {
		return false;
	}

	/**
	 * False for field types without an input (ex: the PRO placeholders): no empty value is
	 * submitted for them, so saving a content keeps their saved values.
	 *
	 * @return bool
	 */
	public static function has_input() {
		return true;
	}

	/**
	 * Write-only fields (ex: passwords) are never printed back: an empty submission keeps
	 * the saved value, the "meta-fields-clear" list removes it, and they are not in REST.
	 *
	 * @return bool
	 */
	public static function is_write_only() {
		return false;
	}

	/**
	 * @param array  $field_config
	 * @param string $key
	 * @param mixed  $default_value
	 *
	 * @return mixed
	 */
	protected static function extra( $field_config, $key, $default_value = '' ) {
		return isset( $field_config['extra'][ $key ] ) && '' !== $field_config['extra'][ $key ] && null !== $field_config['extra'][ $key ] ? $field_config['extra'][ $key ] : $default_value;
	}

	/**
	 * @param array $field_config
	 *
	 * @return string
	 */
	protected static function scalar_value( $field_config ) {
		return isset( $field_config['value'] ) && is_scalar( $field_config['value'] ) ? (string) $field_config['value'] : '';
	}

	/**
	 * Escaped HTML attribute, empty when the value is empty.
	 *
	 * @param string $name
	 * @param mixed  $value
	 *
	 * @return string
	 */
	protected static function html_attr( $name, $value ) {
		if ( null === $value || false === $value || '' === $value || is_array( $value ) ) {
			return '';
		}
		return ' ' . $name . '="' . esc_attr( $value ) . '"';
	}

	/**
	 * Prepend/append text of the input.
	 *
	 * @param array  $field_config
	 * @param string $position prepend or append.
	 *
	 * @return string
	 */
	protected static function addon( $field_config, $position ) {
		$content = self::extra( $field_config, $position );
		return '' === $content ? '' : '<span class="' . esc_attr( $position ) . '">' . wp_kses_post( $content ) . '</span>';
	}

	/**
	 * Hooks of the field type (AJAX actions, filters). Called once when the type is registered.
	 *
	 * @return void
	 */
	public static function init_hooks() {
	}

	/**
	 * @return string
	 */
	public static function get_pro_label() {
		return ' <sup>[' . __( 'PRO only', 'custom-post-types' ) . ']</sup>';
	}
}
