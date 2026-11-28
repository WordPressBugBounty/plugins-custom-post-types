<?php

namespace TotalPress\CustomPostTypes;

defined( 'ABSPATH' ) || exit;

/**
 * Cache of the plugin definitions (post types, taxonomies, field groups, admin pages, notices...).
 *
 * The definitions are posts of the plugin UI post types: they are read with a single query,
 * stored in an autoloaded option and rebuilt only when one of them changes, so a normal
 * request does not query them. The cached posts and meta are loaded in the object cache,
 * so get_post() and get_post_meta() keep working as before.
 */
final class Config extends Component {
	/**
	 * @var string
	 */
	const OPTION = 'custom_post_types_config_cache';

	/**
	 * @var array|null
	 */
	private $data = null;

	/**
	 * @var bool
	 */
	private $flushed = false;

	/**
	 * @return void
	 */
	public function init_hooks() {
		foreach ( array( 'save_post', 'deleted_post', 'trashed_post', 'untrashed_post' ) as $action ) {
			add_action( $action, array( $this, 'flush_on_post_change' ) );
		}
		add_action( 'transition_post_status', array( $this, 'flush_on_status_change' ), 10, 3 );
		foreach ( array( 'added_post_meta', 'updated_post_meta', 'deleted_post_meta' ) as $action ) {
			add_action( $action, array( $this, 'flush_on_meta_change' ), 10, 2 );
		}
	}

	/**
	 * Post types holding the plugin definitions.
	 *
	 * @return string[]
	 */
	public function get_post_types() {
		return (array) apply_filters( 'cpt_config_post_types', cpt_utils()->get_ui_post_types() );
	}

	/**
	 * Published definitions of a plugin UI post type.
	 *
	 * @param string $post_type
	 *
	 * @return \WP_Post[]
	 */
	public function get_posts( $post_type ) {
		$data  = $this->get_data();
		$posts = array();
		foreach ( isset( $data['posts'][ $post_type ] ) ? $data['posts'][ $post_type ] : array() as $post_id ) {
			$post = get_post( $post_id );
			if ( $post ) {
				$posts[] = $post;
			}
		}
		return $posts;
	}

	/**
	 * Forgets the definitions loaded in this request (the cache option is kept).
	 *
	 * @return void
	 */
	public function reset() {
		$this->data    = null;
		$this->flushed = false;
	}

	/**
	 * @return void
	 */
	public function flush() {
		cpt_utils()->flush_fields_cache();
		if ( $this->flushed && null === $this->data ) {
			return; // Already flushed in this request (ex: many meta saved at once).
		}
		$this->data    = null;
		$this->flushed = true;
		delete_option( self::OPTION );
	}

	/**
	 * @param int $post_id
	 *
	 * @return void
	 */
	public function flush_on_post_change( $post_id ) {
		if ( in_array( get_post_type( $post_id ), $this->get_post_types(), true ) ) {
			$this->flush();
		}
	}

	/**
	 * @param string   $new_status
	 * @param string   $old_status
	 * @param \WP_Post $post
	 *
	 * @return void
	 */
	public function flush_on_status_change( $new_status, $old_status, $post ) {
		if ( $new_status !== $old_status && in_array( $post->post_type, $this->get_post_types(), true ) ) {
			$this->flush();
		}
	}

	/**
	 * @param int|int[] $meta_ids
	 * @param int       $object_id
	 *
	 * @return void
	 */
	public function flush_on_meta_change( $meta_ids, $object_id ) {
		$this->flush_on_post_change( $object_id );
	}

	/**
	 * @return array
	 */
	private function get_data() {
		if ( null !== $this->data ) {
			return $this->data;
		}

		$cached = apply_filters( 'cpt_config_cache_enabled', true ) ? get_option( self::OPTION ) : false;
		if (
			is_array( $cached ) &&
			isset( $cached['version'], $cached['post_types'], $cached['posts'], $cached['objects'] ) &&
			CPT_VERSION === $cached['version'] &&
			$this->get_post_types() === $cached['post_types']
		) {
			$this->data = $cached;
			$this->prime_cache( $cached['objects'] );
			return $this->data;
		}

		$this->data    = $this->build();
		$this->flushed = false;
		if ( apply_filters( 'cpt_config_cache_enabled', true ) ) {
			update_option( self::OPTION, $this->data, true );
		}
		return $this->data;
	}

	/**
	 * @return array
	 */
	private function build() {
		$data  = array(
			'version'    => CPT_VERSION,
			'post_types' => $this->get_post_types(),
			'posts'      => array(),
			'objects'    => array(),
		);
		$posts = get_posts(
			array(
				'posts_per_page'   => -1,
				'post_type'        => $data['post_types'],
				'post_status'      => 'publish',
				'orderby'          => 'date',
				'order'            => 'DESC',
				'suppress_filters' => true,
			)
		);
		foreach ( $posts as $post ) {
			$data['posts'][ $post->post_type ][] = $post->ID;
			$data['objects'][ $post->ID ]        = array(
				'post' => $post->to_array(),
				'meta' => get_post_meta( $post->ID ),
			);
		}
		return $data;
	}

	/**
	 * Loads the cached definitions in the object cache (no queries for get_post() and get_post_meta()).
	 *
	 * @param array $objects
	 *
	 * @return void
	 */
	private function prime_cache( $objects ) {
		foreach ( $objects as $post_id => $object ) {
			if ( false === wp_cache_get( $post_id, 'posts' ) ) {
				$post = (object) $object['post'];
				unset( $post->ancestors, $post->page_template, $post->post_category, $post->tags_input );
				wp_cache_add( $post_id, $post, 'posts' );
			}
			if ( false === wp_cache_get( $post_id, 'post_meta' ) ) {
				wp_cache_add( $post_id, $object['meta'], 'post_meta' );
			}
		}
	}
}
