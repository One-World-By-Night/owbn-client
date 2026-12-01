<?php
/**
 * The log-in screen opens with "Don't have an account? Request one here." linking to the account request page
 * (/account-registration/), in Portuguese when the screen is in Portuguese.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Adds the request-an-account line above the log-in form. The lost-password, reset and pop-up log-in screens are left alone.
 *
 * @param string $message Messages already shown above the form.
 * @return string
 */
function owbn_www_login_request_account( $message ) {
	$action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : 'login'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read only.
	if ( 'login' !== $action || isset( $_REQUEST['interim-login'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read only.
		return $message;
	}
	$pt = 0 === strpos( determine_locale(), 'pt' );
	return $message . sprintf(
		'<p class="message owbn-request-account">%s <a href="%s">%s</a>.</p>',
		esc_html( $pt ? 'Não tem uma conta?' : "Don't have an account?" ),
		esc_url( home_url( '/account-registration/' ) ),
		esc_html( $pt ? 'Solicite uma aqui' : 'Request one here' )
	);
}
add_filter( 'login_message', 'owbn_www_login_request_account' );
