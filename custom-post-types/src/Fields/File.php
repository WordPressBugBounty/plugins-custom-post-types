<?php

namespace TotalPress\CustomPostTypes\Fields;

defined( 'ABSPATH' ) || exit;

class File extends Field {
	/**
	 * @return string
	 */
	public static function get_type() {
		return 'file';
	}

	/**
	 * @return string|null
	 */
	public static function get_label() {
		return __( 'File upload', 'custom-post-types' );
	}

	/**
	 * @return array[]
	 */
	public static function get_extra() {
		return array(
			array( //types
				'key'      => 'types',
				'label'    => __( 'Type', 'custom-post-types' ),
				'info'     => false,
				'required' => false,
				'type'     => 'select',
				'extra'    => array(
					'placeholder' => __( 'Image (all extensions)', 'custom-post-types' ) . ' - ' . __( 'Default', 'custom-post-types' ),
					'multiple'    => true,
					'options'     => array(
						'image'              => __( 'Image (all extensions)', 'custom-post-types' ) . ' - ' . __( 'Default', 'custom-post-types' ),
						'audio'              => __( 'Audio (all extensions)', 'custom-post-types' ),
						'video'              => __( 'Video (all extensions)', 'custom-post-types' ),
						'application/pdf'    => __( '.pdf', 'custom-post-types' ),
						'application/zip'    => __( '.zip', 'custom-post-types' ),
						'text/plain'         => __( '.txt', 'custom-post-types' ),
						'application/msword' => __( '.doc', 'custom-post-types' ),
					),
				),
				'wrap'     => array(
					'width'  => '',
					'class'  => '',
					'id'     => '',
					'layout' => '',
				),
			),
		);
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
	 * @param $input_name
	 * @param $input_id
	 * @param $field_config
	 *
	 * @return false|string
	 */
	public static function render( $input_name, $input_id, $field_config ) {
		$types = ! empty( $field_config['extra']['types'] ) ? $field_config['extra']['types'] : array( 'image' );
		ob_start();
		?>
		<div class="cpt-file-section"
			data-type="<?php echo esc_attr( wp_json_encode( $types ) ); ?>">
			<input name="<?php echo esc_attr( $input_name ); ?>" value="<?php echo esc_attr( self::scalar_value( $field_config ) ); ?>" class="cpt-hidden-input">
			<div class="cpt-file-wrap">
				<div class="cpt-file-preview">
					<?php
					$attachment_id = (int) self::scalar_value( $field_config );
					$file_name     = $attachment_id && get_post( $attachment_id ) ? wp_basename( (string) get_attached_file( $attachment_id ) ) : '';
					$image         = $attachment_id ? wp_get_attachment_image( $attachment_id, 'thumbnail', false, array() ) : '';
					echo $image ? $image : '<img src="" width="150" height="150" style="display: none;" class="attachment-thumbnail size-thumbnail" alt="" loading="lazy">'; //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core image markup.
					?>
				</div>
				<div class="cpt-file-actions"
					title="<?php echo esc_attr( $file_name ? $file_name : __( 'Choose', 'custom-post-types' ) ); ?>">
					<div class="file-name"
						dir="rtl"><?php echo esc_html( $file_name ); ?></div>
					<div class="buttons">
						<button class="button cpt-file-button button-primary cpt-file-upload" id="<?php echo esc_attr( $input_id ); ?>"
								title="<?php esc_attr_e( 'Choose', 'custom-post-types' ); ?>"
								aria-label="<?php esc_attr_e( 'Choose', 'custom-post-types' ); ?>">
							<span class="dashicons dashicons-upload"></span>
						</button>
						<button class="button cpt-file-button button-secondary cpt-file-remove" <?php echo empty( $field_config['value'] ) ? ' disabled="disabled"' : ''; ?>
								title="<?php esc_attr_e( 'Remove', 'custom-post-types' ); ?>"
								aria-label="<?php esc_attr_e( 'Remove', 'custom-post-types' ); ?>">
							<span class="dashicons dashicons-trash"></span>
						</button>
					</div>
				</div>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * @param $meta_value
	 *
	 * @return string
	 */
	public static function sanitize( $meta_value ) {
		return is_scalar( $meta_value ) && 'attachment' === get_post_type( (int) $meta_value ) ? (string) (int) $meta_value : '';
	}

	/**
	 * @param $meta_value
	 *
	 * @return false|string
	 */
	public static function get( $meta_value ) {
		$file_type  = get_post_mime_type( $meta_value );
		$file_types = explode( '/', $file_type );
		$main_type  = isset( $file_types[0] ) ? $file_types[0] : false;
		if ( $main_type && 'image' === $main_type ) {
			return wp_get_attachment_image( $meta_value, 'full' );
		}
		return wp_get_attachment_url( $meta_value );
	}
}

