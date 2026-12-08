<?php
/**
 * Account list for the archivist's daily account sync: every account's login, email, names, player id and AccessSchema
 * roles (the same list the /roles route gives for that account), answered only to a request that carries the sync key.
 * The key opens this route and nothing else.
 */

defined( 'ABSPATH' ) || exit;

const OWBN_WWW_ACCOUNTS_SYNC_KEY_HASH   = 'owbn_www_accounts_sync_key_hash';
const OWBN_WWW_ACCOUNTS_SYNC_KEY_HASHES = 'owbn_www_accounts_sync_key_hashes';

add_action( 'rest_api_init', function () {
	register_rest_route( 'owbn/v1', '/accounts/sync-list', array(
		'methods'             => 'POST',
		'callback'            => 'owbn_www_accounts_sync_list',
		'permission_callback' => 'owbn_www_accounts_sync_authorized',
	) );
} );

/**
 * Whether the request carries a sync key: its SHA-256 matches the one stored on this site, or one of the per-site keys
 * (option owbn_www_accounts_sync_key_hashes, label to SHA-256, one key for each site that syncs accounts).
 *
 * @param WP_REST_Request $request The request.
 * @return bool
 */
function owbn_www_accounts_sync_authorized( $request ) {
	$key = (string) $request->get_header( 'x-api-key' );
	if ( '' === $key ) {
		return false;
	}
	$sent   = hash( 'sha256', $key );
	$stored = array( (string) get_option( OWBN_WWW_ACCOUNTS_SYNC_KEY_HASH, '' ) );
	$more   = get_option( OWBN_WWW_ACCOUNTS_SYNC_KEY_HASHES, array() );
	if ( is_array( $more ) ) {
		$stored = array_merge( $stored, array_values( array_map( 'strval', $more ) ) );
	}
	foreach ( $stored as $hash ) {
		if ( '' !== $hash && hash_equals( $hash, $sent ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Every account on this site.
 *
 * @return WP_REST_Response
 */
function owbn_www_accounts_sync_list() {
	global $wpdb;
	$meta = array();
	$rows = $wpdb->get_results( "SELECT user_id, meta_key, meta_value FROM {$wpdb->usermeta} WHERE meta_key IN ('first_name','last_name','player_id')" );
	foreach ( $rows as $r ) {
		$meta[ (int) $r->user_id ][ $r->meta_key ] = (string) $r->meta_value;
	}
	$roles    = function_exists( 'accessSchema_get_user_roles' );
	$accounts = array();
	foreach ( $wpdb->get_results( "SELECT ID, user_login, user_email, display_name FROM {$wpdb->users} ORDER BY ID" ) as $u ) {
		$id         = (int) $u->ID;
		$accounts[] = array(
			'id'           => $id,
			'login'        => $u->user_login,
			'email'        => $u->user_email,
			'display_name' => $u->display_name,
			'first_name'   => isset( $meta[ $id ]['first_name'] ) ? $meta[ $id ]['first_name'] : '',
			'last_name'    => isset( $meta[ $id ]['last_name'] ) ? $meta[ $id ]['last_name'] : '',
			'player_id'    => isset( $meta[ $id ]['player_id'] ) ? $meta[ $id ]['player_id'] : '',
		);
		if ( $roles ) {
			$r = accessSchema_get_user_roles( $id );
			$accounts[ count( $accounts ) - 1 ]['roles'] = is_array( $r ) ? array_values( $r ) : array();
		}
	}
	$response = new WP_REST_Response( array( 'total' => count( $accounts ), 'accounts' => $accounts ) );
	$response->header( 'Cache-Control', 'no-store' );
	return $response;
}
