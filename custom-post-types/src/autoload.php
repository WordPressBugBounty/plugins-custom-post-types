<?php
/**
 * Autoloader: PSR-4 for the TotalPress\CustomPostTypes namespace and the legacy
 * class names (CPT_*) kept as aliases for the PRO plugin and third party code.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Legacy class names => classes of the TotalPress\CustomPostTypes namespace.
 *
 * @return string[]
 */
function cpt_legacy_class_names() {
	return array(
		'CPT_Component'       => 'Component',
		'CPT_Core'            => 'Core',
		'CPT_Plugin'          => 'Plugin',
		'CPT_Ajax'            => 'Ajax',
		'CPT_Ui'              => 'Ui',
		'CPT_Utils'           => 'Utils',
		'CPT_Admin_Pages'     => 'AdminPages',
		'CPT_Admin_Notices'   => 'AdminNotices',
		'CPT_Field_Groups'    => 'FieldGroups',
		'CPT_Fields'          => 'Fields',
		'CPT_Post_Types'      => 'PostTypes',
		'CPT_Taxonomies'      => 'Taxonomies',
		'CPT_Shortcodes'      => 'Shortcodes',
		'CPT_Config'          => 'Config',
		'CPT_Field'           => 'Fields\Field',
		'CPT_Field_Checkbox'  => 'Fields\Checkbox',
		'CPT_Field_Color'     => 'Fields\Color',
		'CPT_Field_Date'      => 'Fields\Date',
		'CPT_Field_Email'     => 'Fields\Email',
		'CPT_Field_Embed'     => 'Fields\Embed',
		'CPT_Field_File'      => 'Fields\File',
		'CPT_Field_Html'      => 'Fields\Html',
		'CPT_Field_Link'      => 'Fields\Link',
		'CPT_Field_Map'       => 'Fields\Map',
		'CPT_Field_Number'    => 'Fields\Number',
		'CPT_Field_Password'  => 'Fields\Password',
		'CPT_Field_Post_Rel'  => 'Fields\PostRel',
		'CPT_Field_Radio'     => 'Fields\Radio',
		'CPT_Field_Range'     => 'Fields\Range',
		'CPT_Field_Repeater'  => 'Fields\Repeater',
		'CPT_Field_Select'    => 'Fields\Select',
		'CPT_Field_Separator' => 'Fields\Separator',
		'CPT_Field_Switch'    => 'Fields\SwitchField',
		'CPT_Field_Tax_Rel'   => 'Fields\TaxRel',
		'CPT_Field_Tel'       => 'Fields\Tel',
		'CPT_Field_Text'      => 'Fields\Text',
		'CPT_Field_Textarea'  => 'Fields\Textarea',
		'CPT_Field_Time'      => 'Fields\Time',
		'CPT_Field_Tinymce'   => 'Fields\Tinymce',
		'CPT_Field_User_Rel'  => 'Fields\UserRel',
	);
}

spl_autoload_register(
	static function ( $class_name ) {
		$prefix = 'TotalPress\\CustomPostTypes\\';

		if ( 0 !== strpos( $class_name, $prefix ) ) {
			return;
		}
		$file = __DIR__ . '/' . str_replace( '\\', '/', substr( $class_name, strlen( $prefix ) ) ) . '.php';
		if ( is_readable( $file ) ) {
			require $file;
		}
	}
);

// Legacy names are defined up front so checks like is_a( $class, 'CPT_Field', true ) keep working.
foreach ( cpt_legacy_class_names() as $cpt_legacy_name => $cpt_class_name ) {
	if ( ! class_exists( $cpt_legacy_name, false ) && class_exists( 'TotalPress\\CustomPostTypes\\' . $cpt_class_name ) ) {
		class_alias( 'TotalPress\\CustomPostTypes\\' . $cpt_class_name, $cpt_legacy_name );
	}
}
unset( $cpt_legacy_name, $cpt_class_name );
