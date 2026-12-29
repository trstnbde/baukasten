<?php
/**
 * Removes everything this plugin stored.
 *
 * @package OwnPremises\BusinessCards
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Deletes the plugin's options and every card on one site.
 *
 * `wp_delete_post( $id, true )` rather than a pair of DELETE queries: it takes
 * the post meta, the term relationships and the attachment links with it, and
 * gives other plugins the hooks they expect.
 *
 * @return void
 */
function ownpremises_business_cards_uninstall_site() {
	delete_option( 'ownpremises_business_cards_base' );
	delete_option( 'ownpremises_business_cards_rewrite_stamp' );
	delete_option( 'ownpremises_business_cards_form_id' );

	$ownpremises_bc_cards = get_posts(
		array(
			'post_type'              => 'ownpremises_card',
			// 'any' alone leaves the trash behind.
			'post_status'            => array( 'any', 'trash' ),
			'numberposts'            => -1,
			'fields'                 => 'ids',
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		)
	);

	foreach ( $ownpremises_bc_cards as $ownpremises_bc_card_id ) {
		wp_delete_post( (int) $ownpremises_bc_card_id, true );
	}
}

if ( is_multisite() ) {
	$ownpremises_bc_sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);

	foreach ( $ownpremises_bc_sites as $ownpremises_bc_site_id ) {
		switch_to_blog( (int) $ownpremises_bc_site_id );
		ownpremises_business_cards_uninstall_site();
		restore_current_blog();
	}
} else {
	ownpremises_business_cards_uninstall_site();
}
