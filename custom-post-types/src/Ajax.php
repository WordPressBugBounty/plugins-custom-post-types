<?php

namespace TotalPress\CustomPostTypes;

defined( 'ABSPATH' ) || exit;

/**
 * Plugin actions (field options, repeater rows, notices...) registered with the
 * "cpt_ajax_actions_register" filter. They are available as REST endpoints
 * (custom-post-types/v1/actions/{action}, used by the plugin scripts) and, for
 * compatibility, as admin-ajax actions.
 */
final class Ajax extends Component {
	/**
	 * @var string
	 */
	const REST_NAMESPACE = 'custom-post-types/v1';

	/**
	 * @var array|null
	 */
	private $actions = null;

	/**
	 * @return void
	 */
	public function init_hooks() {
		add_action( 'init', array( $this, 'init_ajax' ) );
		add_action( 'rest_api_init', array( $this, 'init_rest' ) );
	}

	/**
	 * @return array
	 */
	public function get_actions() {
		if ( null === $this->actions ) {
			$this->actions = (array) apply_filters( 'cpt_ajax_actions_register', array() );
		}
		return $this->actions;
	}

	/**
	 * Checks the capability and the required params, then runs the action.
	 *
	 * @param array $args Action config (capability, required, callback).
	 * @param array $data Request params (unslashed).
	 *
	 * @return mixed|\WP_Error
	 */
	public function run_action( $args, $data ) {
		$capability = ! empty( $args['capability'] ) ? $args['capability'] : 'edit_posts';
		if ( ! current_user_can( $capability ) ) {
			return new \WP_Error( 'cpt_forbidden', __( 'Sorry, you are not allowed to do that.', 'default' ), array( 'status' => rest_authorization_required_code() ) );
		}
		$required = ! empty( $args['required'] ) && is_array( $args['required'] ) ? $args['required'] : array();
		foreach ( $required as $param ) {
			if ( empty( $data[ $param ] ) ) {
				/* translators: %s: parameter name. */
				return new \WP_Error( 'cpt_missing_param', sprintf( __( 'Missing parameter: %s', 'default' ), $param ), array( 'status' => 400 ) );
			}
		}
		if ( empty( $args['callback'] ) || ! is_callable( $args['callback'] ) ) {
			return new \WP_Error( 'cpt_invalid_action', __( 'Invalid action.', 'default' ), array( 'status' => 400 ) );
		}
		return call_user_func( $args['callback'], $data );
	}

	/**
	 * @return void
	 */
	public function init_ajax() {
		foreach ( $this->get_actions() as $action => $args ) {
			add_action(
				'wp_ajax_' . $action,
				function () use ( $args ) {
					if ( empty( $_SERVER['REQUEST_METHOD'] ) ) {
						wp_send_json_error();
					}
					$data  = 'POST' === $_SERVER['REQUEST_METHOD'] ? wp_unslash( $_POST ) : wp_unslash( $_GET ); //phpcs:ignore WordPress.Security.NonceVerification
					$nonce = ! empty( $data['nonce'] ) && wp_verify_nonce( $data['nonce'], CPT_NONCE_KEY );
					if ( ! $nonce ) {
						wp_send_json_error();
					}
					$result = $this->run_action( $args, $data );
					if ( is_wp_error( $result ) ) {
						wp_send_json_error();
					}
					wp_send_json_success( $result );
				}
			);
		}
	}

	/**
	 * @return void
	 */
	public function init_rest() {
		register_rest_route(
			self::REST_NAMESPACE,
			'/actions/(?P<action>[a-zA-Z0-9_-]+)',
			array(
				'methods'             => array( 'GET', 'POST' ),
				'permission_callback' => function ( \WP_REST_Request $request ) {
					$actions = $this->get_actions();
					$action  = $request->get_param( 'action' );
					if ( ! isset( $actions[ $action ] ) ) {
						return new \WP_Error( 'rest_no_route', __( 'No route was found matching the URL and request method.', 'default' ), array( 'status' => 404 ) );
					}
					$capability = ! empty( $actions[ $action ]['capability'] ) ? $actions[ $action ]['capability'] : 'edit_posts';
					return current_user_can( $capability );
				},
				'callback'            => function ( \WP_REST_Request $request ) {
					$actions = $this->get_actions();
					$params  = $request->get_params();
					$action  = $params['action'];
					unset( $params['action'] );
					$result = $this->run_action( $actions[ $action ], $params );
					if ( is_wp_error( $result ) ) {
						return $result;
					}
					// Same shape as the admin-ajax responses.
					return rest_ensure_response(
						array(
							'success' => true,
							'data'    => $result,
						)
					);
				},
			)
		);
	}
}
