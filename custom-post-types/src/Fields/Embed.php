<?php

namespace TotalPress\CustomPostTypes\Fields;

defined( 'ABSPATH' ) || exit;

class Embed extends Field {
	/**
	 * @return string
	 */
	public static function get_type() {
		return 'embed';
	}

	/**
	 * @return string
	 */
	public static function get_label() {
		return __( 'Embed', 'custom-post-types' ) . self::get_pro_label();
	}

	/**
	 * @return array
	 */
	public static function get_extra() {
		return array();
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
