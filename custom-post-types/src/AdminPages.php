<?php

namespace TotalPress\CustomPostTypes;

defined( 'ABSPATH' ) || exit;

final class AdminPages extends Component {
	/**
	 * Option groups of the registered admin pages saved with a capability other than "manage_options".
	 *
	 * @var string[] Option group => capability.
	 */
	private $option_groups = array();

	/**
	 * @return void
	 */
	public function init_hooks() {
		add_action( 'admin_menu', array( $this, 'init_admin_pages' ) );
		add_filter( 'allowed_options', array( $this, 'restrict_allowed_options' ), PHP_INT_MAX );
	}

	/**
	 * Users without "manage_options" can save only the plugin fields of the admin pages (options.php),
	 * also when another plugin registers its settings in the same option group.
	 *
	 * @param array $allowed_options
	 *
	 * @return array
	 */
	public function restrict_allowed_options( $allowed_options ) {
		if ( empty( $this->option_groups ) || ! is_array( $allowed_options ) || current_user_can( 'manage_options' ) ) {
			return $allowed_options;
		}
		foreach ( array_keys( $this->option_groups ) as $group ) {
			if ( isset( $allowed_options[ $group ] ) ) {
				$allowed_options[ $group ] = in_array( 'meta-fields', (array) $allowed_options[ $group ], true ) ? array( 'meta-fields' ) : array();
			}
		}
		return $allowed_options;
	}

	/**
	 * @param $id
	 * @param $title
	 * @param $content
	 *
	 * @return void
	 */
	private function render_callback( $id, $title, $content = false ) {
		?>
		<div class="wrap cpt-admin-page">
			<h1 class="cpt-admin-page-title"><?php echo esc_html( $title ); ?></h1>
			<?php
			if ( ! empty( $content ) ) {
				printf(
					'<div class="cpt-admin-page-content">%s</div>',
					'tools' === $id ? $content : apply_filters( 'the_content', $content ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped,WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core hook.
				);
			}
			ob_start();
			do_settings_sections( $id );
			$fields = ob_get_clean();
			if ( ! empty( $fields ) ) {
				?>
				<form method="post" action="options.php" novalidate="novalidate">
					<?php settings_fields( $id ); ?>
					<?php echo $fields; //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php submit_button(); ?>
				</form>
			<?php } ?>
		</div>
		<?php
	}

	/**
	 * @return array
	 */
	public function get_registered_admin_pages() {
		$admin_pages = cpt_config()->get_posts( CPT_UI_PREFIX . '_page' );

		$registered_admin_pages = array();

		foreach ( $admin_pages as $page ) {
			$page_id     = ! empty( get_post_meta( $page->ID, 'id', true ) ) ? sanitize_title( get_post_meta( $page->ID, 'id', true ) ) : sanitize_title( $page->post_title );
			$page_parent = ! empty( get_post_meta( $page->ID, 'parent', true ) ) ? get_post_meta( $page->ID, 'parent', true ) : null;
			$page_order  = is_numeric( get_post_meta( $page->ID, 'order', true ) ) ? get_post_meta( $page->ID, 'order', true ) : null;
			$page_icon   = ! empty( get_post_meta( $page->ID, 'menu_icon', true ) ) ? get_post_meta( $page->ID, 'menu_icon', true ) : '';
			$admin_only  = true === filter_var( get_post_meta( $page->ID, 'admin_only', true ), FILTER_VALIDATE_BOOLEAN );
			if ( $page_parent && stripos( $page_parent, '/' ) !== false ) {
				$page_parent = explode( '/', $page_parent );
				$page_parent = end( $page_parent );
			}
			$registered_admin_pages[] = array(
				'id'         => $page_id,
				'parent'     => $page_parent,
				'order'      => $page_order,
				'menu_icon'  => $page_icon,
				'title'      => $page->post_title,
				'content'    => $page->post_content,
				'admin_only' => $admin_only,
			);
		}

		unset( $admin_pages );

		return (array) apply_filters( 'cpt_admin_pages_register', $registered_admin_pages );
	}

	/**
	 * @return void
	 */
	public function init_admin_pages() {
		$this->option_groups = array();
		$admin_pages         = $this->get_registered_admin_pages();

		$admin_pages = array_merge( cpt_utils()->get_args( 'core-admin-pages' ), $admin_pages );

		foreach ( $admin_pages as $i => $page ) {
			$id         = ! empty( $page['id'] ) && is_string( $page['id'] ) ? $page['id'] : false;
			$parent     = ! empty( $page['parent'] ) && is_string( $page['parent'] ) ? $page['parent'] : false;
			$order      = ! empty( $page['order'] ) && is_numeric( $page['order'] ) ? $page['order'] : null;
			$icon       = ! empty( $page['menu_icon'] ) && is_string( $page['menu_icon'] ) ? $page['menu_icon'] : '';
			$title      = ! empty( $page['title'] ) && is_string( $page['title'] ) ? wp_kses_post( $page['title'] ) : false;
			$content    = ! empty( $page['content'] ) && is_string( $page['content'] ) ? $page['content'] : false;
			$capability = ! empty( $page['capability'] ) && is_string( $page['capability'] ) ? $page['capability'] : ( ! empty( $page['admin_only'] ) ? 'manage_options' : 'edit_posts' );

			// Not an error: the current user cannot see this page.
			if ( ! current_user_can( $capability ) || ( $parent && ! cpt_utils()->current_user_can_access_parent_page( $parent ) ) ) {
				continue;
			}

			$notice_title = cpt_utils()->get_notices_title();
			$error_info   = cpt_utils()->get_registration_error_notice_info( $page, 'page' );

			if ( ! $id || ! $title ) {
				add_filter(
					'cpt_admin_notices_register',
					function ( $args ) use ( $error_info, $notice_title ) {
						$args[] = array(
							'id'          => $error_info['id'],
							'title'       => $notice_title,
							'message'     => __( 'Admin page registration was not successful ("id" and "title" args are required).', 'custom-post-types' ) . $error_info['details'],
							'type'        => 'error',
							'dismissible' => 3,
							'admin_only'  => 'true',
							'buttons'     => false,
						);
						return $args;
					}
				);
				unset( $admin_pages[ $i ] );
				continue;
			}

			if ( in_array( $id, cpt_utils()->get_admin_pages_blacklist(), true ) ) {
				add_filter(
					'cpt_admin_notices_register',
					function ( $args ) use ( $error_info, $notice_title ) {
						$args[] = array(
							'id'          => $error_info['id'],
							'title'       => $notice_title,
							'message'     => __( 'Admin page reserved or already registered, try a different "id".', 'custom-post-types' ) . $error_info['details'],
							'type'        => 'error',
							'dismissible' => 3,
							'admin_only'  => 'true',
							'buttons'     => false,
						);
						return $args;
					}
				);
				unset( $admin_pages[ $i ] );
				continue;
			}

			$callback = function () use ( $id, $title, $content ) {
				$this->render_callback( $id, $title, $content );
			};

			$registered_admin_page = $parent ? add_submenu_page( $parent, $title, $title, $capability, $id, $callback, $order ) : add_menu_page( $title, $title, $capability, $id, $callback, $icon, $order );

			// The page fields are saved by options.php: allow the same users who can see the page.
			if ( 'manage_options' !== $capability ) {
				$this->option_groups[ $id ] = $capability;
				add_filter(
					'option_page_capability_' . $id,
					function () use ( $capability ) {
						return $capability;
					}
				);
			}

			if ( ! $registered_admin_page ) {
				add_filter(
					'cpt_admin_notices_register',
					function ( $args ) use ( $error_info, $notice_title ) {
						$args[] = array(
							'id'          => $error_info['id'] . '_core',
							'title'       => $notice_title,
							'message'     => __( 'Admin page registration was not successful.', 'custom-post-types' ) . $error_info['details'],
							'type'        => 'error',
							'dismissible' => 3,
							'admin_only'  => 'true',
							'buttons'     => false,
						);
						return $args;
					}
				);
				unset( $admin_pages[ $i ] );
			}
		}

		unset( $admin_pages );
	}
}
