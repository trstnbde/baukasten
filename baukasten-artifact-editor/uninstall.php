<?php
/**
 * Removes everything this plugin stored.
 *
 * @package Baukasten\ArtifactEditor
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Deletes the plugin's options, every artifact and every folder on one site.
 *
 * The trash included, which `post_status => any` leaves out. `wp_delete_post()`
 * takes the revisions and the meta along. Editor pages stay: they are the
 * site's own pages, and only hold the shortcode.
 *
 * @return void
 */
function baukasten_artifact_editor_uninstall_site() {
	delete_option( 'baukasten_artifact_editor_max_size' );
	delete_option( 'baukasten_artifact_editor_base' );
	delete_option( 'baukasten_artifact_editor_rewrite_stamp' );
	delete_transient( 'baukasten_artifact_editor_delivery' );

	$baukasten_ae_posts = get_posts(
		array(
			'post_type'              => array( 'baukasten_artifact', 'baukasten_art_folder' ),
			'post_status'            => array( 'any', 'trash' ),
			'numberposts'            => -1,
			'fields'                 => 'ids',
			'suppress_filters'       => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		)
	);

	foreach ( $baukasten_ae_posts as $baukasten_ae_post_id ) {
		wp_delete_post( (int) $baukasten_ae_post_id, true );
	}
}

if ( is_multisite() ) {
	$baukasten_ae_sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);

	foreach ( $baukasten_ae_sites as $baukasten_ae_site_id ) {
		switch_to_blog( (int) $baukasten_ae_site_id );
		baukasten_artifact_editor_uninstall_site();
		restore_current_blog();
	}
} else {
	baukasten_artifact_editor_uninstall_site();
}
