<?php

/**
 * Request-page links to approved custom content (/oat-entry/?oat_entry=N) open the item on ccHub for anyone who cannot
 * open the request itself: signed out, or signed in with no part in it. ccHub's "Open in new tab" gave that link
 * before 1.3.70, and a Learn Custom Content request links the item it teaches the same way.
 */

defined( 'ABSPATH' ) || exit;

/**
 * A request's bundle fetched before the page drew, handed once to the request page's widget so it is not fetched twice.
 *
 * @param int                 $entry_id Request id.
 * @param array|WP_Error|null $bundle   The bundle to keep; null to take the kept one (which is then forgotten).
 * @return array|WP_Error|null The bundle, or null when none is kept.
 */
function owc_oat_entry_prefetch( $entry_id, $bundle = null ) {
	static $kept = array();
	$entry_id = (int) $entry_id;
	if ( null !== $bundle ) {
		$kept[ $entry_id ] = $bundle;
		return $bundle;
	}
	if ( ! array_key_exists( $entry_id, $kept ) ) {
		return null;
	}
	$out = $kept[ $entry_id ];
	unset( $kept[ $entry_id ] );
	return $out;
}

/**
 * Whether the page being served is the request page (the OAT Entry page).
 *
 * @return bool
 */
function owc_oat_is_entry_page() {
	if ( ! is_page() ) {
		return false;
	}
	$page = get_queried_object();
	if ( ! $page instanceof WP_Post ) {
		return false;
	}
	$id = (int) get_option( 'oat_page_entry' );
	return ( $id && (int) $page->ID === $id ) || 'oat-entry' === $page->post_name;
}

/**
 * This site's published page holding the ccHub Browse widget, the one named cchub-browse first. The cchub_page_browse
 * option is not used: it can name an empty page made on activation while the widget sits on another.
 *
 * @return WP_Post|null
 */
function owc_oat_cchub_browse_page() {
	global $wpdb;
	$id = (int) $wpdb->get_var(
		"SELECT p.ID FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_elementor_data'
		WHERE p.post_type = 'page' AND p.post_status = 'publish' AND m.meta_value LIKE '%\"widgetType\":\"owc_cchub_browse\"%'
		ORDER BY ( p.post_name = 'cchub-browse' ) DESC, p.ID ASC LIMIT 1"
	);
	return $id ? get_post( $id ) : null;
}

/**
 * Where a ccHub item opens: this site's ccHub Browse page, else archivist's (the site the OAT gateway is on), in the
 * current page's language.
 *
 * @param int    $entry_id Request id.
 * @param string $type     Its category ('' for none).
 * @return string Root-relative path or URL; '' when there is no ccHub page to send to.
 */
function owc_oat_cchub_item_url( $entry_id, $type = '' ) {
	$query = '?' . ( '' !== $type ? 'type=' . rawurlencode( $type ) . '&' : '' ) . 'entry=' . (int) $entry_id;
	$page  = owc_oat_cchub_browse_page();
	if ( $page ) {
		$path = wp_make_link_relative( get_permalink( $page ) );
		return owc_oat_localize_url( $path ) . $query;
	}
	if ( owc_oat_is_local() || ! function_exists( 'owc_get_remote_base' ) ) {
		return '';
	}
	$base = (string) owc_get_remote_base( 'oat' );
	$cut  = strpos( $base, '/wp-json/' );
	if ( false === $cut ) {
		return '';
	}
	return substr( $base, 0, $cut ) . owc_oat_localize_url( '/cchub-browse/' ) . $query;
}

/**
 * On the request page: an approved custom content request that the visitor cannot open goes to its ccHub page. Anyone
 * who can open the request still gets it; a visitor signing in (?auth=) is left to the request page.
 */
function owc_oat_entry_cchub_redirect() {
	if ( ! function_exists( 'owc_oat_get_entry' ) || ! function_exists( 'owc_oat_get_cchub_entry' ) || ! owc_oat_is_entry_page() ) {
		return;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read only.
	$entry_id = isset( $_GET['oat_entry'] ) ? absint( $_GET['oat_entry'] ) : 0;
	if ( ! $entry_id ) {
		return;
	}
	if ( is_user_logged_in() ) {
		$bundle = owc_oat_entry_prefetch( $entry_id, owc_oat_get_entry( $entry_id ) );
		if ( ! is_wp_error( $bundle ) && ! empty( $bundle['entry'] ) ) {
			return;
		}
	} elseif ( isset( $_GET['auth'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read only.
		return;
	}
	$item = owc_oat_get_cchub_entry( $entry_id );
	if ( ! is_array( $item ) || empty( $item['id'] ) ) {
		return;
	}
	$url = owc_oat_cchub_item_url( $entry_id, (string) ( $item['content_type'] ?? '' ) );
	if ( '' === $url ) {
		return;
	}
	wp_redirect( $url, 302, 'owbn-archivist' ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- built from this site's page or its OAT gateway setting.
	exit;
}
add_action( 'template_redirect', 'owc_oat_entry_cchub_redirect', 20 );
