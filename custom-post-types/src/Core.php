<?php

namespace TotalPress\CustomPostTypes;

defined( 'ABSPATH' ) || exit;

final class Core extends Component {
	public function __construct() {
		$this->define_constants();
		$this->includes();
		$this->init_hooks();
	}

	/**
	 * @return void
	 */
	public function define_constants() {
		if ( ! defined( 'CPT_VERSION' ) ) {
			define( 'CPT_VERSION', get_file_data( CPT_PLUGIN_FILE, array( 'Version' => 'Version' ), false )['Version'] );
		}
		if ( ! defined( 'CPT_NAME' ) ) {
			define( 'CPT_NAME', get_file_data( CPT_PLUGIN_FILE, array( 'Plugin Name' => 'Plugin Name' ), false )['Plugin Name'] );
		}
		if ( ! defined( 'CPT_PRO_MIN_VERSION' ) ) {
			define( 'CPT_PRO_MIN_VERSION', '4.0.0' );
		}
		if ( ! defined( 'CPT_PATH' ) ) {
			define( 'CPT_PATH', plugin_dir_path( CPT_PLUGIN_FILE ) );
		}
		if ( ! defined( 'CPT_URL' ) ) {
			define( 'CPT_URL', plugin_dir_url( CPT_PLUGIN_FILE ) );
		}
		if ( ! defined( 'CPT_PLUGIN_URL' ) ) {
			define( 'CPT_PLUGIN_URL', 'https://totalpress.org/plugins/custom-post-types?utm_source=wp-dashboard&utm_medium=installed-plugin&utm_campaign=custom-post-types' );
		}
		if ( ! defined( 'CPT_PLUGIN_DEV_URL' ) ) {
			define( 'CPT_PLUGIN_DEV_URL', 'https://www.andreadegiovine.it/?utm_source=wp-dashboard&utm_medium=installed-plugin&utm_campaign=custom-post-types' );
		}
		if ( ! defined( 'CPT_PLUGIN_DOC_URL' ) ) {
			define( 'CPT_PLUGIN_DOC_URL', 'https://totalpress.org/docs/custom-post-types.html?utm_source=wp-dashboard&utm_medium=installed-plugin&utm_campaign=custom-post-types' );
		}
		if ( ! defined( 'CPT_PLUGIN_DONATE_URL' ) ) {
			define( 'CPT_PLUGIN_DONATE_URL', 'https://totalpress.org/donate?utm_source=wp-dashboard&utm_medium=installed-plugin&utm_campaign=custom-post-types' );
		}
		if ( ! defined( 'CPT_PLUGIN_WPORG_URL' ) ) {
			define( 'CPT_PLUGIN_WPORG_URL', 'https://wordpress.org/plugin/custom-post-types' );
		}
		if ( ! defined( 'CPT_PLUGIN_SUPPORT_URL' ) ) {
			define( 'CPT_PLUGIN_SUPPORT_URL', 'https://wordpress.org/support/plugin/custom-post-types' );
		}
		if ( ! defined( 'CPT_PLUGIN_REVIEW_URL' ) ) {
			define( 'CPT_PLUGIN_REVIEW_URL', 'https://wordpress.org/support/plugin/custom-post-types/reviews/#new-post' );
		}
		if ( ! defined( 'CPT_HOOK_PREFIX' ) ) {
			define( 'CPT_HOOK_PREFIX', 'cpt_' );
		}
		if ( ! defined( 'CPT_UI_PREFIX' ) ) {
			define( 'CPT_UI_PREFIX', 'manage_cpt' );
		}
		if ( ! defined( 'CPT_OPTIONS_PREFIX' ) ) {
			define( 'CPT_OPTIONS_PREFIX', 'custom_post_types_' );
		}
		if ( ! defined( 'CPT_NONCE_KEY' ) ) {
			define( 'CPT_NONCE_KEY', 'cpt-nonce' );
		}
	}

	/**
	 * Field types available in the plugin (the PRO ones show the PRO banner until the PRO plugin replaces them).
	 *
	 * @var string[]
	 */
	const FIELD_TYPES = array(
		Fields\Text::class,
		Fields\Number::class,
		Fields\Textarea::class,
		Fields\Tinymce::class,
		Fields\Range::class,
		Fields\Checkbox::class,
		Fields\Radio::class,
		Fields\Select::class,
		Fields\SwitchField::class,
		Fields\Tel::class,
		Fields\Email::class,
		Fields\Password::class,
		Fields\Link::class,
		Fields\Date::class,
		Fields\Time::class,
		Fields\Color::class,
		Fields\File::class,
		Fields\Embed::class,
		Fields\Map::class,
		Fields\PostRel::class,
		Fields\TaxRel::class,
		Fields\UserRel::class,
		Fields\Html::class,
		Fields\Separator::class,
		Fields\Repeater::class,
	);

	/**
	 * @var bool
	 */
	private $included = false;

	/**
	 * Registers the field types and loads the compatibility layers (classes are autoloaded).
	 *
	 * @return void
	 */
	public function includes() {
		if ( $this->included ) {
			return;
		}
		$this->included = true;
		foreach ( self::FIELD_TYPES as $field_class ) {
			cpt_fields()->add_field_type( $field_class );
			$field_class::init_hooks();
		}
		include_once CPT_PATH . 'includes/compatibilities/v4.php';
	}

	/**
	 * @return void
	 */
	public function init_hooks() {
		cpt_config()->init_hooks();
		cpt_plugin()->init_hooks();
		cpt_ajax()->init_hooks();
		cpt_ui()->init_hooks();
		cpt_admin_pages()->init_hooks();
		cpt_admin_notices()->init_hooks();
		cpt_post_types()->init_hooks();
		cpt_taxonomies()->init_hooks();
		cpt_field_groups()->init_hooks();
		cpt_shortcodes()->init_hooks();
		cpt_importer()->init_hooks();
	}
}
