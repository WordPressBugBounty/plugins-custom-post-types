<?php

namespace TotalPress\CustomPostTypes\Fields;

defined( 'ABSPATH' ) || exit;

class Password extends Field {
	/**
	 * @return string
	 */
	public static function get_type() {
		return 'password';
	}

	/**
	 * @return string
	 */
	public static function get_label() {
		return __( 'Password', 'custom-post-types' ) . self::get_pro_label();
	}

	/**
	 * @return array
	 */
	public static function get_extra() {
		return array();
	}

	/**
	 * @return bool
	 */
	public static function is_write_only() {
		return true;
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
	 * PRO placeholder: no input, the saved value is kept.
	 *
	 * @return bool
	 */
	public static function has_input() {
		return false;
	}

	/**
	 * @param $input_name
	 * @param $input_id
	 * @param $field_config
	 *
	 * @return string
	 */
	public static function render( $input_name, $input_id, $field_config ) {
		return cpt_utils()->get_pro_banner();
	}
}
