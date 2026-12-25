<?php
/**
 * Takes over from the plugin this one used to be, `baukasten/baukasten.php`.
 *
 * Loaded instead of everything else while the old plugin is still active.
 *
 * @package Baukasten
 */

namespace Baukasten;

defined( 'ABSPATH' ) || exit;

/*
 * Silent, so the old plugin's deactivation hook does not run: it would take
 * the capability and the scheduled tasks away that this plugin carries on with.
 * Options, tables and post meta have the same names in both.
 */
add_action(
	'admin_init',
	static function (): void {
		if ( current_user_can( 'activate_plugins' ) ) {
			deactivate_plugins( 'baukasten/baukasten.php', true );
		}
	},
	1
);
