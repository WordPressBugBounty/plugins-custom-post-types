<?php

namespace TotalPress\CustomPostTypes;

defined( 'ABSPATH' ) || exit;

final class Shortcodes extends Component {
	/**
	 * @return void
	 */
	public function init_hooks() {
		add_shortcode( 'cpt-field', array( $this, 'get_post_field' ) );
		add_shortcode( 'cpt-terms', array( $this, 'get_post_terms' ) );
		add_shortcode( 'cpt-term-field', array( $this, 'get_term_field' ) );
		add_shortcode( 'cpt-option-field', array( $this, 'get_option_field' ) );

		add_filter( 'cpt_shortcode_field_output', array( $this, 'sanitize_shortcode_output' ) );
		add_filter( 'cpt_shortcode_term_field_output', array( $this, 'sanitize_shortcode_output' ) );
		add_filter( 'cpt_shortcode_option_field_output', array( $this, 'sanitize_shortcode_output' ) );
	}

	/**
	 * @param $atts
	 *
	 * @return mixed|string|null
	 */
	public function get_post_field( $atts ) {
		$a      = shortcode_atts(
			array(
				'key'           => false,
				'post-id'       => false,
				'output-filter' => true,
			),
			$atts
		);
		$errors = array();
		if ( ! $a['key'] ) {
			$errors[] = __( 'Missing field "key".', 'custom-post-types' );
		}
		if ( $errors ) {
			return current_user_can( 'edit_posts' ) ? '<pre>' . implode( '</pre><pre>', $errors ) . '</pre>' : '';
		}
		$post = $a['post-id'] ? get_post( (int) $a['post-id'] ) : get_post();
		if ( ! $post || ! $this->can_read_post( $post ) || $this->is_private_field( $a['key'], FieldGroups::SUPPORT_TYPE_CPT, $post->post_type ) ) {
			return '';
		}
		$output = cpt_get_post_meta( $a['key'], $post->ID, $this->parse_bool( $a['output-filter'] ) );
		return apply_filters( 'cpt_shortcode_field_output', $output, $a );
	}

	/**
	 * @param $atts
	 *
	 * @return mixed|string|null
	 */
	public function get_post_terms( $atts ) {
		$a      = shortcode_atts(
			array(
				'key'         => false,
				'post-id'     => false,
				'output-type' => 'links',
				'separator'   => ', ',
			),
			$atts
		);
		$errors = array();
		if ( ! $a['key'] ) {
			$errors[] = __( 'Missing field "key".', 'custom-post-types' );
		}
		if ( $errors ) {
			return current_user_can( 'edit_posts' ) ? '<pre>' . implode( '</pre><pre>', $errors ) . '</pre>' : '';
		}
		$post = $a['post-id'] ? get_post( (int) $a['post-id'] ) : get_post();
		if ( ! $post || ! $this->can_read_post( $post ) ) {
			return '';
		}
		$output = cpt_get_post_terms( $a['key'], $post->ID, $a['output-type'], $a['separator'] );
		return apply_filters( 'cpt_shortcode_terms_output', $output, $a );
	}

	/**
	 * @param $atts
	 *
	 * @return mixed|string|null
	 */
	public function get_term_field( $atts ) {
		$a      = shortcode_atts(
			array(
				'key'           => false,
				'term-id'       => false,
				'output-filter' => true,
			),
			$atts
		);
		$errors = array();
		if ( ! $a['key'] ) {
			$errors[] = __( 'Missing field "key".', 'custom-post-types' );
		}
		if ( ! $a['term-id'] ) {
			$errors[] = __( 'Missing field "term-id".', 'custom-post-types' );
		}
		if ( $errors ) {
			return current_user_can( 'edit_posts' ) ? '<pre>' . implode( '</pre><pre>', $errors ) . '</pre>' : '';
		}
		$term = get_term( (int) $a['term-id'] );
		if ( ! $term || is_wp_error( $term ) || $this->is_private_field( $a['key'], FieldGroups::SUPPORT_TYPE_TAX, $term->taxonomy ) ) {
			return '';
		}
		$output = cpt_get_term_meta( $a['key'], $term->term_id, $this->parse_bool( $a['output-filter'] ) );
		return apply_filters( 'cpt_shortcode_term_field_output', $output, $a );
	}

	/**
	 * @param $atts
	 *
	 * @return mixed|string|null
	 */
	public function get_option_field( $atts ) {
		$a      = shortcode_atts(
			array(
				'key'           => false,
				'option-id'     => false,
				'output-filter' => true,
			),
			$atts
		);
		$errors = array();
		if ( ! $a['key'] ) {
			$errors[] = __( 'Missing field "key".', 'custom-post-types' );
		}
		if ( ! $a['option-id'] ) {
			$errors[] = __( 'Missing field "option-id".', 'custom-post-types' );
		}
		if ( $errors ) {
			return current_user_can( 'edit_posts' ) ? '<pre>' . implode( '</pre><pre>', $errors ) . '</pre>' : '';
		}
		if ( $this->is_private_field( $a['key'], FieldGroups::SUPPORT_TYPE_OPTIONS, $a['option-id'] ) ) {
			return '';
		}
		$output = cpt_get_option_meta( $a['key'], $a['option-id'], $this->parse_bool( $a['output-filter'] ) );
		return apply_filters( 'cpt_shortcode_option_field_output', $output, $a );
	}

	/**
	 * Shortcode attributes are strings: "false", "0", "no" and "off" disable the option.
	 *
	 * @param $value
	 *
	 * @return bool
	 */
	private function parse_bool( $value ) {
		return is_bool( $value ) ? $value : false !== filter_var( $value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE );
	}

	/**
	 * Anyone can write a shortcode in a post: fields of posts that are not public
	 * are shown only to users who can read them.
	 *
	 * @param \WP_Post $post
	 *
	 * @return bool
	 */
	private function can_read_post( $post ) {
		if ( is_post_publicly_viewable( $post ) && ! post_password_required( $post ) ) {
			return true;
		}
		return current_user_can( 'read_post', $post->ID );
	}

	/**
	 * Fields that must never be printed in the frontend (ex: passwords).
	 *
	 * @param $meta_key
	 * @param $content_type
	 * @param $content_type_id
	 *
	 * @return bool
	 */
	private function is_private_field( $meta_key, $content_type, $content_type_id ) {
		$field = cpt_fields()->get_field_object( $meta_key, $content_type, $content_type_id );
		$type  = isset( $field['type'] ) ? $field['type'] : '';
		return (bool) apply_filters( 'cpt_shortcode_private_field', in_array( $type, array( 'password' ), true ), $meta_key, $type, $content_type, $content_type_id );
	}

	/**
	 * @param $output
	 *
	 * @return mixed|string|null
	 */
	public function sanitize_shortcode_output( $output ) {
		return wp_kses_post( $output );
	}
}
