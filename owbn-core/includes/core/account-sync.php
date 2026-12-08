<?php
/**
 * Account sync for a client site: every account on www gets an account here, matched by email only, so a member who has
 * not signed in on this site yet is already known to it (a role holder, a council voter).
 *
 * The list comes from www's accounts/sync-list route (owbn-www), asked with a key that belongs to this site alone, held in
 * the options <client>_owc_accounts_remote_url and <client>_owc_accounts_remote_api_key. A www account whose email already
 * belongs to an account here is matched and left exactly as it is. One whose email is new gets a subscriber account the way
 * the SSO client makes it: random password, names and player id copied, AccessSchema roles written into the role cache.
 * One whose email is new but whose login belongs to another email here is a conflict, reported and never created.
 * Nothing is changed on an existing account and nothing is deleted. No mail is sent.
 *
 * The daily run is off until <client>_owc_account_sync_enabled is 1, and creates at most 100 accounts a run
 * (filter owc_account_sync_max_create); the rest wait for the next run. owc_account_sync_run( $apply, $only ) with an
 * email or login in $only handles that one www account only, which is how a single account is brought across.
 *
 * @package owbn-core
 */

defined( 'ABSPATH' ) || exit;

const OWC_ACCOUNT_SYNC_EVENT = 'owc_account_sync_daily';

/**
 * Option holding the last report.
 *
 * @return string
 */
function owc_account_sync_report_option() {
	return owc_option_name( 'account_sync_report' );
}

/**
 * Whether the daily run is switched on.
 *
 * @return bool
 */
function owc_account_sync_enabled() {
	return '1' === (string) get_option( owc_option_name( 'account_sync_enabled' ), '0' );
}

/**
 * Whether the www source is set.
 *
 * @return bool
 */
function owc_account_sync_is_configured() {
	return '' !== trim( (string) get_option( owc_option_name( 'accounts_remote_url' ), '' ) )
		&& '' !== (string) get_option( owc_option_name( 'accounts_remote_api_key' ), '' );
}

/**
 * Keeps the daily event scheduled while the sync is switched on, and unscheduled while it is off.
 */
function owc_account_sync_schedule() {
	$next = wp_next_scheduled( OWC_ACCOUNT_SYNC_EVENT );
	if ( owc_account_sync_enabled() && owc_account_sync_is_configured() ) {
		if ( ! $next ) {
			wp_schedule_event( time() + 600, 'daily', OWC_ACCOUNT_SYNC_EVENT );
		}
	} elseif ( $next ) {
		wp_clear_scheduled_hook( OWC_ACCOUNT_SYNC_EVENT );
	}
}
add_action( 'init', 'owc_account_sync_schedule' );
add_action( OWC_ACCOUNT_SYNC_EVENT, 'owc_account_sync_cron' );

/**
 * The scheduled run.
 */
function owc_account_sync_cron() {
	if ( owc_account_sync_enabled() ) {
		owc_account_sync_run( true );
	}
}

/**
 * The www account list.
 *
 * @return array|WP_Error Accounts with id, login, email, display_name, first_name, last_name, player_id, roles.
 */
function owc_account_sync_fetch() {
	if ( ! owc_account_sync_is_configured() ) {
		return new WP_Error( 'owc_sync_not_configured', 'The www account source is not set.' );
	}
	$base = owc_get_remote_base( 'accounts' );
	if ( '' === $base ) {
		return new WP_Error( 'owc_sync_bad_url', 'The www account source address is not valid.' );
	}
	$result = owc_remote_request( $base . 'accounts/sync-list', owc_get_remote_key( 'accounts' ), array() );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	$accounts = isset( $result['accounts'] ) && is_array( $result['accounts'] ) ? $result['accounts'] : array();
	if ( ! $accounts || ( isset( $result['total'] ) && (int) $result['total'] !== count( $accounts ) ) ) {
		return new WP_Error( 'owc_sync_bad_list', 'www sent an empty or incomplete account list.' );
	}
	return $accounts;
}

/**
 * Sorts www accounts by what this site holds, by email only.
 *
 * @param array $accounts www accounts.
 * @return array matched, create, conflict (with 'why' and 'holder_id'), skipped.
 */
function owc_account_sync_classify( array $accounts ) {
	$out    = array( 'matched' => array(), 'create' => array(), 'conflict' => array(), 'skipped' => array() );
	$queued = array();
	foreach ( $accounts as $a ) {
		$login = isset( $a['login'] ) ? (string) $a['login'] : '';
		$email = isset( $a['email'] ) ? (string) $a['email'] : '';
		if ( 1 === (int) ( isset( $a['id'] ) ? $a['id'] : 0 ) || '' === $login || ! is_email( $email ) ) {
			$out['skipped'][] = $a;
			continue;
		}
		if ( email_exists( $email ) ) {
			$out['matched'][] = $a;
			continue;
		}
		$holder = username_exists( $login );
		if ( $holder ) {
			$a['holder_id']    = (int) $holder;
			$a['why']          = 'the login belongs to another account here (#' . (int) $holder . ') with a different email';
			$out['conflict'][] = $a;
			continue;
		}
		$key = strtolower( trim( $email ) );
		if ( isset( $queued[ $key ] ) ) {
			// A second www account with an email already queued for creation: one account per email.
			$out['skipped'][] = $a;
			continue;
		}
		$queued[ $key ]  = true;
		$out['create'][] = $a;
	}
	return $out;
}

/**
 * Makes one account the way the SSO client does: random password, subscriber, names and player id copied, and the roles
 * www holds for it written into this site's role cache (stamped now), so it is not left without roles until its owner signs in.
 *
 * @param array $a        The www account.
 * @param bool  $has_roles Whether the email belongs to one www account only (a shared email gets no roles).
 * @return int|WP_Error The new user id.
 */
function owc_account_sync_create( array $a, $has_roles = true ) {
	$id = wp_create_user( $a['login'], wp_generate_password( 12, false ), $a['email'] );
	if ( is_wp_error( $id ) ) {
		return $id;
	}
	$id = (int) $id;
	foreach ( array( 'first_name', 'last_name', 'player_id' ) as $key ) {
		if ( ! empty( $a[ $key ] ) ) {
			update_user_meta( $id, $key, sanitize_text_field( $a[ $key ] ) );
		}
	}
	if ( ! empty( $a['display_name'] ) && $a['display_name'] !== $a['login'] ) {
		wp_update_user( array( 'ID' => $id, 'display_name' => $a['display_name'] ) );
	}
	if ( $has_roles && isset( $a['roles'] ) && is_array( $a['roles'] ) && defined( 'OWC_ASC_CACHE_KEY' ) && defined( 'OWC_ASC_CACHE_TS_KEY' ) ) {
		update_user_meta( $id, OWC_ASC_CACHE_KEY, array_values( array_map( 'strval', $a['roles'] ) ) );
		update_user_meta( $id, OWC_ASC_CACHE_TS_KEY, time() );
	}
	return $id;
}

/**
 * Fetches, sorts, and (when $apply) creates what is missing.
 *
 * @param bool   $apply False sorts and reports without creating anything.
 * @param string $only  An email or login: only that www account is looked at.
 * @return array|WP_Error The report.
 */
function owc_account_sync_run( $apply, $only = '' ) {
	$start    = time();
	$accounts = owc_account_sync_fetch();
	if ( is_wp_error( $accounts ) ) {
		update_option( owc_account_sync_report_option(), array( 'at' => $start, 'ok' => false, 'error' => $accounts->get_error_message() ), false );
		return $accounts;
	}
	$www_total = count( $accounts );

	// How many www accounts hold each email: a shared email gets no roles written.
	$holders = array();
	foreach ( $accounts as $a ) {
		$e = strtolower( trim( (string) ( isset( $a['email'] ) ? $a['email'] : '' ) ) );
		if ( '' !== $e ) {
			$holders[ $e ] = ( isset( $holders[ $e ] ) ? $holders[ $e ] : 0 ) + 1;
		}
	}

	$only = strtolower( trim( (string) $only ) );
	if ( '' !== $only ) {
		$accounts = array_values( array_filter( $accounts, function ( $a ) use ( $only ) {
			return strtolower( (string) ( isset( $a['email'] ) ? $a['email'] : '' ) ) === $only
				|| strtolower( (string) ( isset( $a['login'] ) ? $a['login'] : '' ) ) === $only;
		} ) );
	}

	$mails = 0;
	$block = function () use ( &$mails ) {
		++$mails;
		return true;
	};
	add_filter( 'pre_wp_mail', $block );
	$sorted   = owc_account_sync_classify( $accounts );
	$max      = max( 0, (int) apply_filters( 'owc_account_sync_max_create', 100 ) );
	$todo     = array_slice( $sorted['create'], 0, $max );
	$created  = array();
	$errors   = array();
	if ( $apply ) {
		foreach ( $todo as $a ) {
			$e  = strtolower( trim( $a['email'] ) );
			$id = owc_account_sync_create( $a, isset( $holders[ $e ] ) && 1 === $holders[ $e ] );
			if ( is_wp_error( $id ) ) {
				$errors[] = $a['login'] . ': ' . $id->get_error_message();
			} else {
				$created[] = $a['login'];
			}
		}
	}
	remove_filter( 'pre_wp_mail', $block );

	$conflicts = array();
	foreach ( $sorted['conflict'] as $c ) {
		$conflicts[] = array( 'login' => $c['login'], 'email' => $c['email'], 'holder_id' => $c['holder_id'], 'why' => $c['why'] );
	}
	$report = array(
		'at'             => $start,
		'ok'             => ! $errors,
		'applied'        => (bool) $apply,
		'only'           => $only,
		'www_total'      => $www_total,
		'looked_at'      => count( $accounts ),
		'matched'        => count( $sorted['matched'] ),
		'created'        => count( $created ),
		'would_create'   => count( $sorted['create'] ),
		'deferred'       => max( 0, count( $sorted['create'] ) - $max ),
		'skipped'        => count( $sorted['skipped'] ),
		'conflicts'      => $conflicts,
		'errors'         => $errors,
		'created_logins' => array_slice( $created, 0, 100 ),
		'mail_blocked'   => $mails,
		'seconds'        => time() - $start,
	);
	update_option( owc_account_sync_report_option(), $report, false );
	return $report;
}

/**
 * A notice for administrators when the daily run is on but the last run failed, or none succeeded in 36 hours.
 */
function owc_account_sync_notice() {
	if ( ! owc_account_sync_enabled() || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$report = get_option( owc_account_sync_report_option(), array() );
	$at     = isset( $report['at'] ) ? (int) $report['at'] : 0;
	$bad    = empty( $report ) ? false : ( empty( $report['ok'] ) || ( time() - $at ) > 36 * HOUR_IN_SECONDS );
	if ( ! $bad ) {
		return;
	}
	echo '<div class="notice notice-warning"><p>' . esc_html__( 'The daily account sync from www has not succeeded lately.', 'owbn-core' ) . '</p></div>';
}
add_action( 'admin_notices', 'owc_account_sync_notice' );
