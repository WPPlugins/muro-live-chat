<?php
/**
 * Removes the plugin's options when the plugin is deleted, on every site of a
 * network too. Nothing else is stored: no table, no file, no cron.
 *
 * @package MuroLiveChat
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Deletes the options of the current site.
 */
function muro_live_chat_delete_options() {
	delete_option( 'muro_live_chat_widget_id' );
	delete_option( 'muro_live_chat_enabled' );
	delete_option( 'muro_live_chat_cleared' );
}

if ( is_multisite() ) {
	$muro_live_chat_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $muro_live_chat_site_ids as $muro_live_chat_site_id ) {
		switch_to_blog( $muro_live_chat_site_id );
		muro_live_chat_delete_options();
		restore_current_blog();
	}
} else {
	muro_live_chat_delete_options();
}
