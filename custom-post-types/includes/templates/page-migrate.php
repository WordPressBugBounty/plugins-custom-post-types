<?php
/**
 * "Tools & Infos" > "Migrate from": import from other plugins.
 */

defined( 'ABSPATH' ) || exit;

// The template of the tools page is built for every admin page: the sources are read only on this tab.
if ( ! isset( $_GET['page'] ) || 'tools' !== $_GET['page'] || ! current_user_can( \TotalPress\CustomPostTypes\Utils::CAPABILITY ) ) { //phpcs:ignore WordPress.Security.NonceVerification.Recommended
	return;
}

$cpt_migrate  = cpt_importer();
$cpt_result   = $cpt_migrate->get_request_result();
$cpt_sources  = $cpt_migrate->get_sources();
$cpt_has_data = false;
$cpt_active   = false; // A source plugin with data is active: the definitions are migrated as drafts by default.

$cpt_edit_link = static function ( $post_id, $label ) {
	$url = get_edit_post_link( $post_id, 'raw' );
	return $url ? sprintf( '<a href="%s">%s</a>', esc_url( $url ), esc_html( $label ) ) : esc_html( $label );
};

$cpt_source_label = static function ( $source_id ) use ( $cpt_sources ) {
	return isset( $cpt_sources[ $source_id ] ) ? $cpt_sources[ $source_id ]->get_label() : $source_id;
};

// Name, status and what cannot be migrated (not available in this plugin).
$cpt_source_header = static function ( $source, $tag = 'h2' ) {
	printf(
		'<%1$s>%2$s <span class="cpt-importer-badge%3$s">%4$s</span></%1$s>',
		tag_escape( $tag ),
		esc_html( $source->get_label() ),
		$source->is_plugin_active() ? ' --active' : '',
		$source->is_plugin_active() ? esc_html__( 'Active', 'custom-post-types' ) : esc_html__( 'Not active', 'custom-post-types' )
	);
	$limits = $source->get_limits();
	if ( $limits ) {
		echo '<details class="cpt-importer-limits"><summary>' . esc_html__( 'What cannot be migrated (not available in this plugin)', 'custom-post-types' ) . '</summary><ul class="ul-disc">';
		foreach ( $limits as $limit ) {
			echo '<li>' . esc_html( $limit ) . '</li>';
		}
		echo '</ul></details>';
	}
};
$cpt_empty_sources = array();
?>
<p><?php esc_html_e( 'This tool migrates the post types, taxonomies and field groups created with other plugins. The data is read from the database, also if the plugin is not active, and it is never changed or deleted.', 'custom-post-types' ); ?></p>
<p><?php esc_html_e( 'The values already saved in the contents are not moved: the migrated fields use the same keys, so the values are read as they are. The notes list the differences, including the fields whose values have a different format.', 'custom-post-types' ); ?></p>
<?php
if ( $cpt_result ) {
	$cpt_type = ! empty( $cpt_result['errors'] ) ? 'error' : ( ! empty( $cpt_result['imported'] ) ? 'success' : 'warning' );
	?>
	<div class="notice notice-<?php echo esc_attr( $cpt_type ); ?> inline cpt-importer-result">
		<p><strong>
			<?php
			echo esc_html(
				sprintf(
					/* translators: 1: number of imported definitions, 2: number of skipped definitions, 3: number of errors. */
					__( 'Migration completed: %1$d migrated, %2$d skipped, %3$d errors.', 'custom-post-types' ),
					count( $cpt_result['imported'] ),
					count( $cpt_result['skipped'] ),
					count( $cpt_result['errors'] )
				)
			);
			?>
		</strong></p>
		<?php
		$cpt_groups = array(
			'imported' => __( 'Migrated', 'custom-post-types' ),
			'skipped'  => __( 'Skipped', 'custom-post-types' ),
			'errors'   => __( 'Errors', 'custom-post-types' ),
		);
		foreach ( $cpt_groups as $cpt_group => $cpt_group_label ) {
			if ( empty( $cpt_result[ $cpt_group ] ) ) {
				continue;
			}
			echo '<p>' . esc_html( $cpt_group_label ) . ':</p><ul class="ul-disc">';
			foreach ( $cpt_result[ $cpt_group ] as $cpt_entry ) {
				$cpt_name = $cpt_entry['post_id'] ? $cpt_edit_link( $cpt_entry['post_id'], $cpt_entry['label'] ) : esc_html( $cpt_entry['label'] );
				printf(
					'<li>%1$s (%2$s, <code>%3$s</code>, %4$s)%5$s%6$s</li>',
					$cpt_name, //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
					esc_html( $cpt_migrate->get_type_label( $cpt_entry['type'] ) ),
					esc_html( $cpt_entry['id'] ),
					esc_html( $cpt_source_label( $cpt_entry['source'] ) ),
					'draft' === $cpt_entry['status'] ? ' &ndash; ' . esc_html__( 'Draft', 'custom-post-types' ) : '',
					$cpt_entry['message'] ? ' &ndash; ' . esc_html( $cpt_entry['message'] ) : ''
				);
			}
			echo '</ul>';
		}
		if ( ! empty( $cpt_result['imported'] ) ) {
			echo '<p>' . esc_html__( 'Check the migrated definitions, then deactivate the source plugin (or disable the migrated definitions in its settings): if both plugins register the same post types and taxonomies, the second registration fails, and the same fields are shown twice.', 'custom-post-types' ) . '</p>';
		}
		?>
	</div>
	<?php
}
?>
<form method="post" action="<?php echo esc_url( $cpt_migrate->get_page_url() ); ?>" class="cpt-importer-form">
	<?php wp_nonce_field( \TotalPress\CustomPostTypes\Importer::ACTION ); ?>
	<input type="hidden" name="cpt_action" value="<?php echo esc_attr( \TotalPress\CustomPostTypes\Importer::ACTION ); ?>">
	<?php
	foreach ( $cpt_sources as $cpt_source ) {
		$cpt_items = $cpt_migrate->get_items( $cpt_source );
		if ( empty( $cpt_items ) ) {
			$cpt_empty_sources[] = $cpt_source;
			continue;
		}
		$cpt_has_data = true;
		$cpt_active   = $cpt_active || $cpt_source->is_plugin_active();
		?>
		<div class="cpt-importer-source" id="cpt-importer-<?php echo esc_attr( $cpt_source->get_id() ); ?>">
			<?php $cpt_source_header( $cpt_source ); ?>
			<?php if ( $cpt_source->is_plugin_active() ) { ?>
				<p class="description"><?php esc_html_e( 'The plugin is active: after the migration, deactivate it or disable the migrated definitions in its settings.', 'custom-post-types' ); ?></p>
			<?php } ?>
			<table class="widefat striped cpt-importer-table">
				<thead>
					<tr>
						<td class="manage-column column-cb check-column">
							<label class="screen-reader-text" for="cpt-importer-all-<?php echo esc_attr( $cpt_source->get_id() ); ?>"><?php esc_html_e( 'Select all', 'custom-post-types' ); ?></label>
							<input type="checkbox" id="cpt-importer-all-<?php echo esc_attr( $cpt_source->get_id() ); ?>">
						</td>
						<th scope="col"><?php esc_html_e( 'Name', 'custom-post-types' ); ?></th>
						<th scope="col" class="cpt-importer-column-desktop"><?php esc_html_e( 'Type', 'custom-post-types' ); ?></th>
						<th scope="col" class="cpt-importer-column-desktop"><?php esc_html_e( 'ID', 'custom-post-types' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Notes', 'custom-post-types' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php
					foreach ( $cpt_items as $cpt_item ) {
						$cpt_input_id = 'cpt-importer-' . md5( $cpt_item['key'] );
						$cpt_status   = array();
						if ( ! $cpt_item['supported'] ) {
							$cpt_status[] = esc_html__( 'Cannot be migrated.', 'custom-post-types' );
						} elseif ( $cpt_item['exists'] ) {
							/* translators: %s: link to the existing definition. */
							$cpt_status[] = sprintf( esc_html__( 'Already migrated or created with the same ID: %s.', 'custom-post-types' ), $cpt_edit_link( $cpt_item['exists'], __( 'edit', 'custom-post-types' ) ) );
						} elseif ( ! $cpt_item['enabled'] ) {
							$cpt_status[] = esc_html__( 'Disabled in the source plugin: migrated as a draft.', 'custom-post-types' );
						}
						?>
						<tr class="<?php echo $cpt_item['importable'] ? '' : 'cpt-importer-disabled'; ?>">
							<th scope="row" class="check-column">
								<label class="screen-reader-text" for="<?php echo esc_attr( $cpt_input_id ); ?>"><?php echo esc_html( $cpt_item['label'] ); ?></label>
								<input type="checkbox" name="items[]" id="<?php echo esc_attr( $cpt_input_id ); ?>" value="<?php echo esc_attr( $cpt_item['key'] ); ?>"<?php checked( $cpt_item['importable'] && $cpt_item['enabled'] ); ?><?php disabled( ! $cpt_item['importable'] ); ?>>
							</th>
							<td>
								<strong><?php echo esc_html( $cpt_item['label'] ); ?></strong>
								<span class="cpt-importer-column-mobile"><?php echo esc_html( $cpt_migrate->get_type_label( $cpt_item['type'] ) ); ?><br><code><?php echo esc_html( $cpt_item['id'] ); ?></code></span>
							</td>
							<td class="cpt-importer-column-desktop"><?php echo esc_html( $cpt_migrate->get_type_label( $cpt_item['type'] ) ); ?></td>
							<td class="cpt-importer-column-desktop"><code><?php echo esc_html( $cpt_item['id'] ); ?></code></td>
							<td class="cpt-importer-notes">
								<?php
								foreach ( $cpt_status as $cpt_line ) {
									echo '<p><strong>' . $cpt_line . '</strong></p>'; //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
								}
								if ( $cpt_item['notes'] ) {
									echo '<ul class="ul-disc">';
									foreach ( $cpt_item['notes'] as $cpt_note ) {
										echo '<li>' . esc_html( $cpt_note ) . '</li>';
									}
									echo '</ul>';
								} elseif ( ! $cpt_status ) {
									echo '&mdash;';
								}
								?>
							</td>
						</tr>
						<?php
					}
					?>
				</tbody>
			</table>
		</div>
		<?php
	}

	if ( ! $cpt_has_data ) {
		$cpt_names = array();
		foreach ( $cpt_sources as $cpt_source ) {
			$cpt_names[] = $cpt_source->get_label();
		}
		/* translators: %s: list of plugins. */
		echo '<div class="notice notice-info inline"><p>' . esc_html( sprintf( __( 'No post types, taxonomies or field groups of the supported plugins were found (%s).', 'custom-post-types' ), implode( ', ', $cpt_names ) ) ) . '</p></div>';
	} else {
		?>
		<p>
			<label for="cpt-importer-status"><?php esc_html_e( 'Status of the migrated definitions', 'custom-post-types' ); ?></label>
			<select name="status" id="cpt-importer-status">
				<option value="publish"<?php selected( ! $cpt_active ); ?>><?php esc_html_e( 'Published (active)', 'custom-post-types' ); ?></option>
				<option value="draft"<?php selected( $cpt_active ); ?>><?php esc_html_e( 'Draft (to be checked and published)', 'custom-post-types' ); ?></option>
			</select>
		</p>
		<?php if ( $cpt_active ) { ?>
			<p class="description"><?php esc_html_e( 'A source plugin is active: migrate the definitions as drafts and publish them after deactivating it. While both plugins are active, the published field groups also check the values saved by the source plugin, and the values in a different format (for example the dates) are emptied.', 'custom-post-types' ); ?></p>
		<?php } ?>
		<p class="description"><?php esc_html_e( 'The definitions with an ID already used by this plugin are never overwritten. Field groups without assignment are migrated as drafts.', 'custom-post-types' ); ?></p>
		<?php
		submit_button( __( 'Migrate selected', 'custom-post-types' ), 'primary', 'cpt-importer-submit' );
	}

	if ( $cpt_empty_sources && $cpt_has_data ) {
		echo '<h2>' . esc_html__( 'Other supported plugins', 'custom-post-types' ) . '</h2>';
		echo '<p>' . esc_html__( 'No definitions of these plugins were found in the database.', 'custom-post-types' ) . '</p>';
	}
	foreach ( $cpt_empty_sources as $cpt_source ) {
		echo '<div class="cpt-importer-source --empty" id="cpt-importer-' . esc_attr( $cpt_source->get_id() ) . '">';
		$cpt_source_header( $cpt_source, 'h3' );
		echo '</div>';
	}
	?>
</form>
