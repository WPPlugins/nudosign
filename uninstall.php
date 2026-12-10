<?php
/**
 * Uninstall routine for NudoSign.
 *
 * @package NudoSign
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'nudosign_settings' );
delete_option( 'nudosign_db_version' );
delete_option( 'nudosign_wizard_completed' );
delete_transient( 'nudosign_activation_redirect' );
