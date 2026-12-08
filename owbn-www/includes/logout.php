<?php
/**
 * Log Out in the header menu. The WordPress toolbar, where Log Out lives, shows only to people who can edit the site, so a
 * signed-in member had no way to sign out. The menu has one custom item with the class owbn-logout, shown to signed-in
 * visitors only (Nav Menu Roles); here it gets a real log-out address (with its nonce, so no "are you sure" page) and, on the
 * Portuguese pages, its Portuguese name.
 *
 * @package owbn-www
 */

defined( 'ABSPATH' ) || exit;

/**
 * Points the owbn-logout menu item at the log-out address, and drops it for anyone not signed in, whatever the menu plugin does.
 *
 * @param array $items The menu's items.
 * @return array
 */
function owbn_www_logout_menu_item( $items ) {
	foreach ( $items as $key => $item ) {
		if ( ! in_array( 'owbn-logout', (array) $item->classes, true ) ) {
			continue;
		}
		if ( ! is_user_logged_in() ) {
			unset( $items[ $key ] );
			continue;
		}
		$item->url = wp_logout_url( home_url( '/' ) );
		if ( 0 === strpos( determine_locale(), 'pt' ) ) {
			$item->title = 'Sair';
		}
	}
	return $items;
}
add_filter( 'wp_nav_menu_objects', 'owbn_www_logout_menu_item' );
