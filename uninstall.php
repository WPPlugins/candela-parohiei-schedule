<?php
/**
 * Removes the plugin's data when it is deleted from the Plugins screen.
 *
 * @package ProgramSlujbe
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'program_slujbe_ortodoxe_settings' );

if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids' ) ) as $program_slujbe_ortodoxe_site_id ) {
		switch_to_blog( $program_slujbe_ortodoxe_site_id );
		delete_option( 'program_slujbe_ortodoxe_settings' );
		restore_current_blog();
	}
}
