<?php

namespace TotalPress\CustomPostTypes;

use TotalPress\CustomPostTypes\Importers\Source;

defined( 'ABSPATH' ) || exit;

/**
 * Import of post types, taxonomies and field groups from other plugins ("Tools & Infos" > "Migrate from").
 *
 * The definitions of the source plugins are only read, never changed or deleted.
 * Definitions with an id already used by this plugin are not migrated (never overwritten).
 */
final class Importer extends Component {
	const ACTION = 'cpt-migrate';

	/**
	 * @var Source[]|null
	 */
	private $sources = null;

	/**
	 * @return void
	 */
	public function init_hooks() {
		add_action( 'admin_init', array( $this, 'handle_request' ) );
	}

	/**
	 * Supported plugins, extensible with the "cpt_importer_sources" filter (instances of Importers\Source).
	 *
	 * @return Source[]
	 */
	public function get_sources() {
		if ( null === $this->sources ) {
			$sources       = apply_filters(
				'cpt_importer_sources',
				array(
					new Importers\Acf(),
					new Importers\CptUi(),
					new Importers\MetaBox(),
					new Importers\Pods(),
					new Importers\Wck(),
				)
			);
			$this->sources = array();
			foreach ( (array) $sources as $source ) {
				if ( $source instanceof Source ) {
					$this->sources[ $source->get_id() ] = $source;
				}
			}
		}
		return $this->sources;
	}

	/**
	 * @return void
	 */
	public function reset() {
		$this->sources = null;
	}

	/**
	 * @param string $type Source::TYPE_*.
	 *
	 * @return string|false
	 */
	public function get_definition_post_type( $type ) {
		$post_types = array(
			Source::TYPE_POST_TYPE   => CPT_UI_PREFIX,
			Source::TYPE_TAXONOMY    => CPT_UI_PREFIX . '_tax',
			Source::TYPE_FIELD_GROUP => CPT_UI_PREFIX . '_field',
		);
		return isset( $post_types[ $type ] ) ? $post_types[ $type ] : false;
	}

	/**
	 * @param string $type Source::TYPE_*.
	 *
	 * @return string
	 */
	public function get_type_label( $type ) {
		$labels = array(
			Source::TYPE_POST_TYPE   => __( 'Post type', 'custom-post-types' ),
			Source::TYPE_TAXONOMY    => __( 'Taxonomy', 'custom-post-types' ),
			Source::TYPE_FIELD_GROUP => __( 'Field group', 'custom-post-types' ),
		);
		return isset( $labels[ $type ] ) ? $labels[ $type ] : __( 'Content type', 'custom-post-types' );
	}

	/**
	 * Definition of this plugin with the same type and id (any status).
	 *
	 * @param string $type Source::TYPE_*.
	 * @param string $id
	 *
	 * @return int Post ID, 0 if not found.
	 */
	public function find_definition( $type, $id ) {
		$post_type = $this->get_definition_post_type( $type );
		if ( ! $post_type || '' === (string) $id ) {
			return 0;
		}
		$posts = get_posts(
			array(
				'post_type'        => $post_type,
				'post_status'      => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'posts_per_page'   => 1,
				'fields'           => 'ids',
				'meta_key'         => 'id', //phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'       => (string) $id, //phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				'suppress_filters' => true,
			)
		);
		return ! empty( $posts ) ? (int) $posts[0] : 0;
	}

	/**
	 * Items of a source, with "exists" (ID of the definition with the same id) and "importable".
	 *
	 * @param Source $source
	 *
	 * @return array[]
	 */
	public function get_items( Source $source ) {
		$items = array();
		foreach ( $source->get_items() as $item ) {
			$item['exists']     = $item['supported'] ? $this->find_definition( $item['type'], $item['id'] ) : 0;
			$item['importable'] = $item['supported'] && ! $item['exists'] && false !== $this->get_definition_post_type( $item['type'] );
			$items[]            = $item;
		}
		return $items;
	}

	/**
	 * Imports the selected items.
	 *
	 * @param string[] $keys   Keys of the items (source:type:source_id).
	 * @param string   $status "publish" or "draft".
	 *
	 * @return array imported, skipped, errors: lists of array( label, type, id, source, post_id, status, message ).
	 */
	public function import( $keys, $status = 'publish' ) {
		$status  = 'draft' === $status ? 'draft' : 'publish';
		$keys    = array_values( array_unique( array_filter( array_map( 'strval', (array) $keys ) ) ) );
		$sources = $this->get_sources();
		$result  = array(
			'imported' => array(),
			'skipped'  => array(),
			'errors'   => array(),
		);

		$selected = array();
		foreach ( $keys as $key ) {
			$source_id = strstr( $key, ':', true );
			if ( false !== $source_id && isset( $sources[ $source_id ] ) ) {
				$selected[ $source_id ][ $key ] = true;
			}
		}

		// Post types and taxonomies first: field groups may be assigned to them.
		$order = array( Source::TYPE_POST_TYPE, Source::TYPE_TAXONOMY, Source::TYPE_FIELD_GROUP, Source::TYPE_OTHER );
		$items = array();
		foreach ( $selected as $source_id => $source_keys ) {
			foreach ( $sources[ $source_id ]->get_items() as $item ) {
				if ( isset( $source_keys[ $item['key'] ] ) ) {
					$items[] = $item;
				}
			}
		}
		usort(
			$items,
			function ( $a, $b ) use ( $order ) {
				return (int) array_search( $a['type'], $order, true ) - (int) array_search( $b['type'], $order, true );
			}
		);

		foreach ( $items as $item ) {
			$entry     = array(
				'label'   => $item['label'],
				'type'    => $item['type'],
				'id'      => $item['id'],
				'source'  => $item['source'],
				'post_id' => 0,
				'status'  => '',
				'message' => '',
			);
			$post_type = $this->get_definition_post_type( $item['type'] );
			if ( ! $item['supported'] || ! $post_type ) {
				$entry['message']    = __( 'Not supported.', 'custom-post-types' );
				$result['skipped'][] = $entry;
				continue;
			}
			$existing = $this->find_definition( $item['type'], $item['id'] );
			if ( $existing ) {
				$entry['post_id']    = $existing;
				$entry['message']    = __( 'A definition with the same ID already exists.', 'custom-post-types' );
				$result['skipped'][] = $entry;
				continue;
			}

			$item_status = $status;
			if ( ! $item['enabled'] || ( Source::TYPE_FIELD_GROUP === $item['type'] && empty( $item['meta']['supports'] ) ) ) {
				$item_status = 'draft';
			}
			$title   = wp_strip_all_tags( $item['label'] );
			$post_id = wp_insert_post(
				array(
					'post_type'   => $post_type,
					'post_title'  => $title,
					'post_status' => $item_status,
				),
				true
			);
			if ( is_wp_error( $post_id ) ) {
				$entry['message']   = $post_id->get_error_message();
				$result['errors'][] = $entry;
				continue;
			}
			// Ui::generate_post_title() replaces the title of post types and taxonomies without the form data.
			if ( get_post_field( 'post_title', $post_id ) !== $title ) {
				global $wpdb;
				$wpdb->update( $wpdb->posts, array( 'post_title' => $title ), array( 'ID' => $post_id ) ); //phpcs:ignore WordPress.DB.DirectDatabaseQuery
				clean_post_cache( $post_id );
			}
			foreach ( $item['meta'] as $meta_key => $meta_value ) {
				if ( '' === $meta_value || array() === $meta_value ) {
					continue;
				}
				update_post_meta( $post_id, $meta_key, wp_slash( $meta_value ) );
			}
			$entry['post_id']     = $post_id;
			$entry['status']      = $item_status;
			$result['imported'][] = $entry;
		}

		if ( ! empty( $result['imported'] ) ) {
			cpt_config()->flush(); // Definitions and fields cache (rewrite rules are refreshed on the next request).
		}

		do_action( 'cpt_importer_imported', $result );

		return $result;
	}

	/**
	 * URL of the import page.
	 *
	 * @param array $args Extra query args.
	 *
	 * @return string
	 */
	public function get_page_url( $args = array() ) {
		return add_query_arg(
			array_merge(
				array(
					'post_type' => CPT_UI_PREFIX,
					'page'      => 'tools',
					'action'    => 'migrate',
				),
				$args
			),
			admin_url( 'edit.php' )
		);
	}

	/**
	 * Import form submission.
	 *
	 * @return void
	 */
	public function handle_request() {
		if ( ! isset( $_POST['cpt_action'] ) || self::ACTION !== $_POST['cpt_action'] ) { //phpcs:ignore WordPress.Security.NonceVerification.Missing
			return;
		}
		check_admin_referer( self::ACTION );
		if ( ! current_user_can( Utils::CAPABILITY ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to manage options for this site.', 'default' ), 403 );
		}

		$keys   = isset( $_POST['items'] ) && is_array( $_POST['items'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['items'] ) ) : array();
		$status = isset( $_POST['status'] ) && 'draft' === $_POST['status'] ? 'draft' : 'publish';
		$result = $this->import( $keys, $status );

		$token = wp_generate_password( 12, false );
		set_transient( 'cpt_importer_' . get_current_user_id() . '_' . $token, $result, 10 * MINUTE_IN_SECONDS );

		wp_safe_redirect( $this->get_page_url( array( 'result' => $token ) ) );
		exit;
	}

	/**
	 * Result of the last import of the current user (from the "result" query arg).
	 *
	 * @return array|null
	 */
	public function get_request_result() {
		$token = isset( $_GET['result'] ) ? sanitize_key( wp_unslash( $_GET['result'] ) ) : ''; //phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( '' === $token ) {
			return null;
		}
		$result = get_transient( 'cpt_importer_' . get_current_user_id() . '_' . $token );
		return is_array( $result ) ? $result : null;
	}
}
