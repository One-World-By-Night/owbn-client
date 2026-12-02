<?php
/**
 * Makes the Delete Cache button in the admin bar, which WP Super Cache adds, clear the rest of what serves a page.
 * WP Super Cache deletes only its own files, so SiteGround's page cache, which sits in front of it, kept serving
 * visitors the old copy.
 *
 * On a page of the site the button deletes that page: SiteGround's copy of that one path goes too. In wp-admin the
 * button empties the whole cache: SiteGround's cache for the whole domain goes, and so does the object cache (the
 * site's Memcached, where it uses one).
 *
 * @package owbn-core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Where SiteGround's Site Tools listens for requests from the site's own PHP.
 *
 * @return string Empty when the socket is turned off by a filter.
 */
function owc_site_tools_socket() {
	return (string) apply_filters( 'owc_site_tools_socket', '/chroot/tmp/site-tools.sock' );
}

/**
 * Asks SiteGround to clear its page cache for this site. Sends the same request SiteGround's own plugin sends, so it
 * works with or without that plugin.
 *
 * @param string $path One path such as /en/charter-bylaws/ (the pages below it stay); empty for the whole domain.
 * @return array { ok: bool, skipped: bool, message: string } `skipped` is true where there is no socket (not on SiteGround).
 */
function owc_site_tools_flush( $path = '' ) {
	$socket = owc_site_tools_socket();
	if ( '' === $socket || ! file_exists( $socket ) ) {
		return array(
			'ok'      => false,
			'skipped' => true,
			'message' => 'no Site Tools socket',
		);
	}
	$fp = @stream_socket_client( 'unix://' . $socket, $errno, $errstr );
	if ( false === $fp ) {
		return array(
			'ok'      => false,
			'skipped' => false,
			'message' => 'socket: ' . $errstr,
		);
	}
	$params = array(
		'flush_cache' => '1',
		'id'          => preg_replace( '/^www\./', '', (string) wp_parse_url( home_url(), PHP_URL_HOST ) ),
	);
	if ( '' !== $path ) {
		$params['path'] = $path;
	}
	$request = array(
		'api'      => 'domain-all',
		'cmd'      => 'update',
		'params'   => $params,
		'settings' => array( 'json' => 1 ),
	);
	fwrite( $fp, wp_json_encode( $request, JSON_FORCE_OBJECT ) . "\n" );
	$line = fgets( $fp, 32 * 1024 );
	fclose( $fp );

	$reply = json_decode( (string) $line, true );
	if ( ! is_array( $reply ) ) {
		return array(
			'ok'      => false,
			'skipped' => false,
			'message' => 'no answer',
		);
	}
	if ( isset( $reply['err_code'] ) || ( isset( $reply['msg'] ) && 'OK' !== $reply['msg'] ) ) {
		$why = isset( $reply['message'] ) ? $reply['message'] : ( isset( $reply['msg'] ) ? $reply['msg'] : (string) $reply['err_code'] );
		return array(
			'ok'      => false,
			'skipped' => false,
			'message' => (string) $why,
		);
	}
	return array(
		'ok'      => true,
		'skipped' => false,
		'message' => 'OK',
	);
}

/**
 * Clears what sits behind the Delete Cache button once WP Super Cache has deleted its own files.
 *
 * @param string $scope 'page' for one path of the site, 'site' for everything.
 * @param string $path  The page's path below the site's address, for the 'page' scope.
 * @return array The Site Tools answer and whether the object cache was flushed.
 */
function owc_delete_cache_flush( $scope, $path = '' ) {
	$whole = ( 'site' === $scope );
	$full  = '';
	if ( ! $whole ) {
		$path = (string) strtok( (string) $path, '?#' );
		$full = (string) ( wp_parse_url( home_url( '' === $path ? '/' : $path ), PHP_URL_PATH ) ?: '/' );
	}
	$result = array(
		'site_tools'   => owc_site_tools_flush( $full ),
		'object_cache' => false,
	);

	/**
	 * Whether the button also flushes the object cache. On by default for the whole-site button only: a page's button
	 * should not make every other page rebuild what it keeps there.
	 *
	 * @param bool   $flush Whether to flush.
	 * @param string $scope 'page' or 'site'.
	 * @param string $path  The page's path, empty for 'site'.
	 */
	if ( apply_filters( 'owc_delete_cache_flush_object_cache', $whole, $scope, $path ) ) {
		$result['object_cache'] = (bool) wp_cache_flush();
	}

	if ( ! $result['site_tools']['ok'] && ! $result['site_tools']['skipped'] ) {
		error_log( 'owbn-core: SiteGround cache not cleared for the ' . $scope . ' Delete Cache button (' . $result['site_tools']['message'] . ')' );
	}

	/**
	 * Fires after the Delete Cache button has cleared SiteGround's cache and the object cache.
	 *
	 * @param string $scope  'page' or 'site'.
	 * @param string $path   The page's path, empty for 'site'.
	 * @param array  $result The Site Tools answer and whether the object cache was flushed.
	 */
	do_action( 'owc_delete_cache_flushed', $scope, $path, $result );
	return $result;
}

/**
 * The button as a link: WP Super Cache has deleted its files and checked the nonce, then fires this with the page's
 * path. A page's link carries admin=0; the wp-admin link, when its script did not load, carries admin=1.
 *
 * @param string $req_path The page's path below the site's address.
 */
function owc_delete_cache_after_link( $req_path ) {
	if ( ! current_user_can( 'delete_others_posts' ) ) {
		return;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WP Super Cache copied its GET values here and verified the nonce before this hook fired.
	$whole = ! empty( $_POST['admin'] );
	owc_delete_cache_flush( $whole ? 'site' : 'page', $whole ? '' : (string) $req_path );
}
add_action( 'wpsc_after_delete_cache_admin_bar', 'owc_delete_cache_after_link', 10, 1 );

/**
 * The button in wp-admin: its script posts to admin-ajax and WP Super Cache's own handler (priority 10) deletes the
 * files and returns without ending the request, so this runs after it. The nonce is checked here the way WP Super
 * Cache checks it.
 */
function owc_delete_cache_after_ajax() {
	if ( ! current_user_can( 'delete_others_posts' ) ) {
		return;
	}
	// phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- the nonce is verified on the next lines, exactly as WP Super Cache verifies it.
	$raw_path  = isset( $_POST['path'] ) ? $_POST['path'] : '';
	$raw_admin = isset( $_POST['admin'] ) ? $_POST['admin'] : '0';
	$nonce     = isset( $_POST['nonce'] ) ? $_POST['nonce'] : '';
	// phpcs:enable
	if ( ! is_string( $raw_path ) || ! is_string( $raw_admin ) || ! is_string( $nonce ) || ! wp_verify_nonce( $nonce, 'delete-cache-' . $raw_path . '_' . $raw_admin ) ) {
		return;
	}
	$whole = ( '1' === $raw_admin );
	owc_delete_cache_flush( $whole ? 'site' : 'page', $whole ? '' : wp_unslash( $raw_path ) );
}
add_action( 'wp_ajax_ajax-delete-cache', 'owc_delete_cache_after_ajax', 20 );
