<?php
/**
 * OWBN Core — AccessSchema role patterns.
 *
 * A pattern is a role path where a `*` segment stands for exactly one path segment and a `**` segment for any number
 * of segments, none included. Matching ignores case and stray spaces or slashes around segments.
 *
 * @package OWBNCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Splits a role path or pattern into lower-case segments, dropping empty ones.
 *
 * @param string $path Role path or pattern.
 * @return string[]
 */
function owc_asc_split_role_path( $path ) {
	$segments = array();
	foreach ( explode( '/', strtolower( (string) $path ) ) as $segment ) {
		$segment = trim( $segment );
		if ( '' !== $segment ) {
			$segments[] = $segment;
		}
	}
	return $segments;
}

/**
 * Turns patterns typed one per line, or separated by commas, into a clean list.
 *
 * @param string|string[] $raw Patterns as typed, or a list of them.
 * @return string[] Normalised patterns, duplicates removed.
 */
function owc_asc_parse_patterns( $raw ) {
	if ( is_array( $raw ) ) {
		$raw = implode( "\n", array_map( 'strval', $raw ) );
	}
	$patterns = array();
	foreach ( preg_split( '/[\r\n,]+/', (string) $raw ) as $line ) {
		$segments = owc_asc_split_role_path( $line );
		if ( $segments ) {
			$patterns[] = implode( '/', $segments );
		}
	}
	return array_values( array_unique( $patterns ) );
}

/**
 * Matches pattern segments against role segments from the given positions.
 *
 * @param string[] $pattern Pattern segments.
 * @param int      $pi      Position in the pattern.
 * @param string[] $role    Role segments.
 * @param int      $ri      Position in the role.
 * @return bool
 */
function owc_asc_match_segments( array $pattern, $pi, array $role, $ri ) {
	$pattern_count = count( $pattern );
	$role_count    = count( $role );

	while ( $pi < $pattern_count ) {
		$segment = $pattern[ $pi ];

		if ( '**' === $segment ) {
			if ( $pi === $pattern_count - 1 ) {
				return true;
			}
			for ( $skip = $ri; $skip <= $role_count; $skip++ ) {
				if ( owc_asc_match_segments( $pattern, $pi + 1, $role, $skip ) ) {
					return true;
				}
			}
			return false;
		}

		if ( $ri >= $role_count ) {
			return false;
		}
		if ( '*' !== $segment && $segment !== $role[ $ri ] ) {
			return false;
		}
		++$pi;
		++$ri;
	}

	return $ri === $role_count;
}

/**
 * Whether a role path matches a pattern.
 *
 * @param string $pattern Role path, with `*` or `**` standing in for segments.
 * @param string $role    Role path such as `chronicle/kony/hst`.
 * @return bool
 */
function owc_asc_pattern_matches( $pattern, $role ) {
	$pattern_segments = owc_asc_split_role_path( $pattern );
	$role_segments    = owc_asc_split_role_path( $role );
	if ( ! $pattern_segments || ! $role_segments ) {
		return false;
	}
	return owc_asc_match_segments( $pattern_segments, 0, $role_segments, 0 );
}

/**
 * The role paths a user holds, read without asking the role server.
 *
 * On a site running the accessSchema server the roles come from its own tables; everywhere else from the roles this
 * site keeps for the user, however old.
 *
 * @param int $user_id WordPress user ID.
 * @return string[]
 */
function owc_asc_roles_for_user( $user_id ) {
	static $memo = array();

	$user_id = (int) $user_id;
	if ( $user_id <= 0 ) {
		return array();
	}
	if ( isset( $memo[ $user_id ] ) ) {
		return $memo[ $user_id ];
	}

	if ( function_exists( 'accessSchema_get_user_roles' ) ) {
		$roles = accessSchema_get_user_roles( $user_id );
	} else {
		$roles = get_user_meta( $user_id, defined( 'OWC_ASC_CACHE_KEY' ) ? OWC_ASC_CACHE_KEY : 'accessschema_cached_roles', true );
	}

	$clean = array();
	if ( is_array( $roles ) ) {
		foreach ( $roles as $role ) {
			if ( is_string( $role ) && '' !== trim( $role ) ) {
				$clean[] = $role;
			}
		}
	}

	$memo[ $user_id ] = $clean;
	return $clean;
}

/**
 * Whether a user holds a role matching any of the patterns. No patterns means no match.
 *
 * @param int             $user_id  WordPress user ID.
 * @param string|string[] $patterns Patterns as typed (one per line) or a list of them.
 * @return bool
 */
function owc_asc_user_matches_any( $user_id, $patterns ) {
	$patterns = owc_asc_parse_patterns( $patterns );
	if ( ! $patterns ) {
		return false;
	}
	foreach ( owc_asc_roles_for_user( $user_id ) as $role ) {
		foreach ( $patterns as $pattern ) {
			if ( owc_asc_pattern_matches( $pattern, $role ) ) {
				return true;
			}
		}
	}
	return false;
}
