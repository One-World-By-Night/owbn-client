<?php
/**
 * OWBN Core — Google Link: talking to Google (Admin SDK Directory API), or to test data when this site has no key file.
 *
 * The key is a service account's JSON key file whose path is the OWC_GOOGLE_LINK_KEY_FILE constant (wp-config.php, outside
 * the web root). The service account acts, through domain-wide delegation, as the admin account set on the Google Link page.
 * Reading asks only for the read-only member scope; only a live change asks for the member scope.
 *
 * @package OWBNCore
 */

defined( 'ABSPATH' ) || exit;

const OWC_GL_SCOPE_READ  = 'https://www.googleapis.com/auth/admin.directory.group.member.readonly';
const OWC_GL_SCOPE_WRITE = 'https://www.googleapis.com/auth/admin.directory.group.member';
const OWC_GL_API         = 'https://admin.googleapis.com/admin/directory/v1/groups/';

/**
 * Whether this site talks to Google, rather than to test data.
 *
 * @return bool
 */
function owc_gl_uses_google() {
	return defined( 'OWC_GOOGLE_LINK_KEY_FILE' ) && '' !== (string) OWC_GOOGLE_LINK_KEY_FILE;
}

/**
 * The test members of a list (this site has no key file), as the page edits them.
 *
 * @param string $address List address.
 * @return array[] Each array( 'email' => string, 'role' => string ).
 */
function owc_gl_test_members( $address ) {
	$all = get_option( owc_option_name( 'google_link_test_members' ), array() );
	$raw = is_array( $all ) && isset( $all[ $address ] ) ? (string) $all[ $address ] : '';
	$out = array();
	foreach ( preg_split( '/[\r\n]+/', $raw ) as $line ) {
		$bits  = array_map( 'trim', explode( ',', $line ) );
		$email = owc_gl_norm_email( $bits[0] );
		if ( '' === $email ) {
			continue;
		}
		$role  = isset( $bits[1] ) ? strtoupper( $bits[1] ) : 'MEMBER';
		$out[] = array( 'email' => $email, 'role' => in_array( $role, array( 'OWNER', 'MANAGER' ), true ) ? $role : 'MEMBER' );
	}
	return $out;
}

/**
 * Saves test members after a test-data change, one "email[,role]" per line.
 *
 * @param string   $address List address.
 * @param array[]  $members Each array( 'email', 'role' ).
 * @return void
 */
function owc_gl_save_test_members( $address, array $members ) {
	$all = get_option( owc_option_name( 'google_link_test_members' ), array() );
	$all = is_array( $all ) ? $all : array();
	$lines = array();
	foreach ( $members as $m ) {
		$lines[] = 'MEMBER' === $m['role'] ? $m['email'] : $m['email'] . ',' . strtolower( $m['role'] );
	}
	$all[ $address ] = implode( "\n", $lines );
	update_option( owc_option_name( 'google_link_test_members' ), $all, false );
}

/**
 * An access token for a scope, made from the key file; held for this request only, never stored.
 *
 * @param string $scope OWC_GL_SCOPE_READ or OWC_GL_SCOPE_WRITE.
 * @return string|WP_Error
 */
function owc_gl_token( $scope ) {
	static $tokens = array();
	if ( isset( $tokens[ $scope ] ) ) {
		return $tokens[ $scope ];
	}
	$file = (string) OWC_GOOGLE_LINK_KEY_FILE;
	if ( ! is_readable( $file ) ) {
		return new WP_Error( 'owc_gl_key', 'The Google key file cannot be read.' );
	}
	$key = json_decode( (string) file_get_contents( $file ), true );
	if ( ! is_array( $key ) || empty( $key['client_email'] ) || empty( $key['private_key'] ) ) {
		return new WP_Error( 'owc_gl_key', 'The Google key file is not a service account key.' );
	}
	$settings = owc_gl_settings();
	if ( '' === $settings['subject'] ) {
		return new WP_Error( 'owc_gl_subject', 'No Google admin account is set on the Google Link page.' );
	}
	$now     = time();
	$b64     = function ( $s ) {
		return rtrim( strtr( base64_encode( $s ), '+/', '-_' ), '=' );
	};
	$header  = $b64( wp_json_encode( array( 'alg' => 'RS256', 'typ' => 'JWT' ) ) );
	$claims  = $b64( wp_json_encode( array(
		'iss'   => $key['client_email'],
		'sub'   => $settings['subject'],
		'scope' => $scope,
		'aud'   => 'https://oauth2.googleapis.com/token',
		'iat'   => $now,
		'exp'   => $now + 3600,
	) ) );
	$signature = '';
	if ( ! openssl_sign( $header . '.' . $claims, $signature, $key['private_key'], 'sha256WithRSAEncryption' ) ) {
		return new WP_Error( 'owc_gl_sign', 'The Google key could not sign the request.' );
	}
	$response = wp_remote_post( 'https://oauth2.googleapis.com/token', array(
		'body' => array(
			'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
			'assertion'  => $header . '.' . $claims . '.' . $b64( $signature ),
		),
	) );
	if ( is_wp_error( $response ) ) {
		return new WP_Error( 'owc_gl_token', 'Google did not answer the sign-in: ' . $response->get_error_message() );
	}
	$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );
	if ( empty( $body['access_token'] ) ) {
		$why = isset( $body['error_description'] ) ? $body['error_description'] : ( isset( $body['error'] ) ? $body['error'] : 'HTTP ' . wp_remote_retrieve_response_code( $response ) );
		return new WP_Error( 'owc_gl_token', 'Google refused the sign-in: ' . sanitize_text_field( (string) $why ) );
	}
	$tokens[ $scope ] = (string) $body['access_token'];
	return $tokens[ $scope ];
}

/**
 * Calls the Directory API.
 *
 * @param string     $method GET, POST or DELETE.
 * @param string     $path   After .../groups/.
 * @param string     $scope  Scope to ask for.
 * @param array|null $json   Body to send as JSON.
 * @return array|WP_Error array( 'code' => int, 'body' => array ).
 */
function owc_gl_api( $method, $path, $scope, $json = null ) {
	$token = owc_gl_token( $scope );
	if ( is_wp_error( $token ) ) {
		return $token;
	}
	$args = array(
		'method'  => $method,
		'headers' => array( 'Authorization' => 'Bearer ' . $token ),
	);
	if ( null !== $json ) {
		$args['headers']['Content-Type'] = 'application/json';
		$args['body']                    = wp_json_encode( $json );
	}
	$response = wp_remote_request( OWC_GL_API . $path, $args );
	if ( is_wp_error( $response ) ) {
		return new WP_Error( 'owc_gl_http', 'Google did not answer: ' . $response->get_error_message() );
	}
	$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );
	return array( 'code' => (int) wp_remote_retrieve_response_code( $response ), 'body' => is_array( $body ) ? $body : array() );
}

/**
 * The Google message in an error answer.
 *
 * @param array $r From owc_gl_api().
 * @return string
 */
function owc_gl_api_error( array $r ) {
	$msg = isset( $r['body']['error']['message'] ) ? (string) $r['body']['error']['message'] : '';
	return 'HTTP ' . $r['code'] . ( '' !== $msg ? ': ' . sanitize_text_field( $msg ) : '' );
}

/**
 * Everyone on a list.
 *
 * @param string $address List address.
 * @return array[]|WP_Error Each array( 'email' => string, 'role' => string ).
 */
function owc_gl_get_members( $address ) {
	if ( ! owc_gl_uses_google() ) {
		return owc_gl_test_members( $address );
	}
	$out   = array();
	$token = '';
	do {
		$path = rawurlencode( $address ) . '/members?maxResults=200' . ( '' !== $token ? '&pageToken=' . rawurlencode( $token ) : '' );
		$r    = owc_gl_api( 'GET', $path, OWC_GL_SCOPE_READ );
		if ( is_wp_error( $r ) ) {
			return $r;
		}
		if ( 200 !== $r['code'] ) {
			return new WP_Error( 'owc_gl_list', 'Google would not list ' . $address . ' (' . owc_gl_api_error( $r ) . ').' );
		}
		foreach ( isset( $r['body']['members'] ) ? (array) $r['body']['members'] : array() as $m ) {
			if ( ! empty( $m['email'] ) ) {
				$out[] = array( 'email' => (string) $m['email'], 'role' => isset( $m['role'] ) ? (string) $m['role'] : 'MEMBER' );
			}
		}
		$token = isset( $r['body']['nextPageToken'] ) ? (string) $r['body']['nextPageToken'] : '';
	} while ( '' !== $token );
	return $out;
}

/**
 * Adds one member. Someone already on the list counts as done.
 *
 * @param string $address List address.
 * @param string $email   Email.
 * @return true|WP_Error
 */
function owc_gl_add_member( $address, $email ) {
	if ( ! owc_gl_uses_google() ) {
		$members = owc_gl_test_members( $address );
		foreach ( $members as $m ) {
			if ( $m['email'] === $email ) {
				return true;
			}
		}
		$members[] = array( 'email' => $email, 'role' => 'MEMBER' );
		owc_gl_save_test_members( $address, $members );
		return true;
	}
	$r = owc_gl_api( 'POST', rawurlencode( $address ) . '/members', OWC_GL_SCOPE_WRITE, array( 'email' => $email, 'role' => 'MEMBER' ) );
	if ( is_wp_error( $r ) ) {
		return $r;
	}
	if ( in_array( $r['code'], array( 200, 409 ), true ) ) {
		return true;
	}
	return new WP_Error( 'owc_gl_add', owc_gl_api_error( $r ) );
}

/**
 * Removes one member. Someone already gone counts as done.
 *
 * @param string $address List address.
 * @param string $email   Email.
 * @return true|WP_Error
 */
function owc_gl_remove_member( $address, $email ) {
	if ( ! owc_gl_uses_google() ) {
		$kept = array();
		foreach ( owc_gl_test_members( $address ) as $m ) {
			if ( $m['email'] !== $email ) {
				$kept[] = $m;
			}
		}
		owc_gl_save_test_members( $address, $kept );
		return true;
	}
	$r = owc_gl_api( 'DELETE', rawurlencode( $address ) . '/members/' . rawurlencode( $email ), OWC_GL_SCOPE_WRITE );
	if ( is_wp_error( $r ) ) {
		return $r;
	}
	if ( in_array( $r['code'], array( 200, 204, 404 ), true ) ) {
		return true;
	}
	return new WP_Error( 'owc_gl_remove', owc_gl_api_error( $r ) );
}
