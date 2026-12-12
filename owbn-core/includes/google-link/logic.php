<?php
/**
 * OWBN Core — Google Link: the rules of a run, with no WordPress in them (tested on their own).
 *
 * @package OWBNCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * An email as Google Link compares it: trimmed and lower-case, or '' when it is not an email.
 *
 * @param mixed $email Raw value.
 * @return string
 */
function owc_gl_norm_email( $email ) {
	$email = strtolower( trim( (string) $email ) );
	return false === filter_var( $email, FILTER_VALIDATE_EMAIL ) ? '' : $email;
}

/**
 * The part of an email a report shows: everything before the @, then the first three letters of the domain and "...".
 *
 * @param string $email Email.
 * @return string
 */
function owc_gl_partial_email( $email ) {
	$email = (string) $email;
	$at    = strpos( $email, '@' );
	if ( false === $at ) {
		return $email;
	}
	return substr( $email, 0, $at + 1 ) . substr( $email, $at + 1, 3 ) . '...';
}

/**
 * Adds one person to a "should be" set; a second label for the same email is merged into the first.
 *
 * @param array  $should Email => array( 'name' => string, 'where' => string[] ).
 * @param mixed  $email  Raw email.
 * @param string $name   Name as the record gives it.
 * @param string $where  Chronicle slug, office or role path.
 * @return bool Whether the email was usable.
 */
function owc_gl_should_add( array &$should, $email, $name, $where ) {
	$email = owc_gl_norm_email( $email );
	if ( '' === $email ) {
		return false;
	}
	$name  = trim( (string) $name );
	$where = trim( (string) $where );
	if ( ! isset( $should[ $email ] ) ) {
		$should[ $email ] = array( 'name' => $name, 'where' => array() );
	} elseif ( '' === $should[ $email ]['name'] ) {
		$should[ $email ]['name'] = $name;
	}
	if ( '' !== $where && ! in_array( $where, $should[ $email ]['where'], true ) ) {
		$should[ $email ]['where'][] = $where;
	}
	return true;
}

/**
 * What to add and what to remove.
 *
 * Every member counts as present, whatever their role; only plain members (role MEMBER) can be removed, so a list's owners and
 * managers are never touched. Addresses on the list's Always keep are part of "should be" already.
 *
 * @param array $should  Email => label.
 * @param array $members Each array( 'email' => string, 'role' => OWNER|MANAGER|MEMBER ).
 * @return array( 'add' => string[], 'remove' => string[], 'admins' => int )
 */
function owc_gl_diff( array $should, array $members ) {
	$present   = array();
	$removable = array();
	$admins    = 0;
	foreach ( $members as $m ) {
		$email = owc_gl_norm_email( isset( $m['email'] ) ? $m['email'] : '' );
		if ( '' === $email ) {
			continue;
		}
		$present[ $email ] = true;
		$role              = strtoupper( isset( $m['role'] ) ? (string) $m['role'] : 'MEMBER' );
		if ( 'MEMBER' === $role ) {
			$removable[ $email ] = true;
		} else {
			$admins++;
		}
	}
	$add = array_values( array_diff( array_keys( $should ), array_keys( $present ) ) );
	$remove = array_values( array_diff( array_keys( $removable ), array_keys( $should ) ) );
	sort( $add );
	sort( $remove );
	return array( 'add' => $add, 'remove' => $remove, 'admins' => $admins );
}

/**
 * Why a run must change nothing today, or '' when it may go on.
 *
 * @param string[] $source_errors Messages from sources that failed or are not available on this site.
 * @param int      $should_count  How many should be on the list today.
 * @param int      $last_good     How many should have been on it at the last run that went through (0 = no such run yet).
 * @param int      $drop_pct      The share of the last good count below which the run stops (e.g. 90).
 * @return string
 */
function owc_gl_stop_reason( array $source_errors, $should_count, $last_good, $drop_pct ) {
	if ( $source_errors ) {
		return 'A source failed: ' . implode( '; ', $source_errors );
	}
	if ( (int) $should_count < 1 ) {
		return 'The sources gave nobody.';
	}
	$last_good = (int) $last_good;
	$drop_pct  = max( 0, min( 100, (int) $drop_pct ) );
	if ( $last_good > 0 && $drop_pct > 0 && (int) $should_count * 100 < $last_good * $drop_pct ) {
		return sprintf( 'The sources gave %d people, below %d%% of the %d at the last run.', (int) $should_count, $drop_pct, $last_good );
	}
	return '';
}

/**
 * Which removals go through today: only those that were also removals at the previous run.
 *
 * @param string[] $remove      Today's removals.
 * @param string[] $last_remove The previous run's removals.
 * @return array( 'now' => string[], 'pending' => string[] )
 */
function owc_gl_split_removals( array $remove, array $last_remove ) {
	$last = array_flip( $last_remove );
	$now  = array();
	$wait = array();
	foreach ( $remove as $email ) {
		if ( isset( $last[ $email ] ) ) {
			$now[] = $email;
		} else {
			$wait[] = $email;
		}
	}
	return array( 'now' => $now, 'pending' => $wait );
}

/**
 * One report line: "<ACTION>: <Name>, <Where>, <partial email>", leaving out what is not known.
 *
 * @param string $action ADD, REMOVE and so on.
 * @param string $email  Email.
 * @param array  $label  array( 'name' => string, 'where' => string[] ), or empty.
 * @return string
 */
function owc_gl_report_line( $action, $email, array $label ) {
	$parts = array();
	if ( ! empty( $label['name'] ) ) {
		$parts[] = $label['name'];
	}
	if ( ! empty( $label['where'] ) ) {
		$parts[] = implode( '/', (array) $label['where'] );
	}
	$parts[] = owc_gl_partial_email( $email );
	return $action . ': ' . implode( ', ', $parts );
}

/**
 * The hour (0-23) and date (Y-m-d) in Eastern time for a moment.
 *
 * @param int $timestamp Unix time.
 * @return array( 'hour' => int, 'date' => string )
 */
function owc_gl_eastern( $timestamp ) {
	$dt = new DateTime( '@' . (int) $timestamp );
	$dt->setTimezone( new DateTimeZone( 'America/New_York' ) );
	return array( 'hour' => (int) $dt->format( 'G' ), 'date' => $dt->format( 'Y-m-d' ) );
}

/**
 * The SQL LIKE pattern to ask the role server with for a role pattern: the fixed part before the first wildcard, then "%".
 * The answer is then filtered with the exact pattern, so the LIKE only has to be wide enough.
 *
 * @param string $pattern Role pattern such as coordinator/sabbat/** or chronicle/* /hst.
 * @return string
 */
function owc_gl_like_for_pattern( $pattern ) {
	$fixed = array();
	foreach ( explode( '/', strtolower( (string) $pattern ) ) as $segment ) {
		$segment = trim( $segment );
		if ( '' === $segment ) {
			continue;
		}
		if ( '*' === $segment || '**' === $segment ) {
			break;
		}
		$fixed[] = $segment;
	}
	return $fixed ? implode( '/', $fixed ) . '%' : '%';
}
