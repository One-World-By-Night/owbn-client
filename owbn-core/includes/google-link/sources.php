<?php
/**
 * OWBN Core — Google Link: who should be on a list, from what this site can see.
 *
 * Built-in sources read the emails filled in on the records, the private (actual_email) or public (display_email) one as the list
 * says, so anyone listed is included whether or not they have an owbn account. Role patterns read role holders, who are accounts by nature. Chronicle staff (AST) rows and
 * sub-coordinators are kept only where those records are local (chronicles and council); a site without them cannot use those
 * sources, and a list that asks for one stops instead of dropping those people.
 *
 * @package OWBNCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether this site keeps the chronicle records themselves.
 *
 * @return bool
 */
function owc_gl_chronicles_local() {
	return function_exists( 'owc_get_mode' ) && 'local' === owc_get_mode( 'chronicles' ) && post_type_exists( 'owbn_chronicle' );
}

/**
 * Whether this site keeps the coordinator records themselves.
 *
 * @return bool
 */
function owc_gl_coordinators_local() {
	return function_exists( 'owc_get_mode' ) && 'local' === owc_get_mode( 'coordinators' ) && post_type_exists( 'owbn_coordinator' );
}

/**
 * Why a record role cannot be used on this site, or '' when it can.
 *
 * @param string $role Role key (or a "role:field" source).
 * @return string
 */
function owc_gl_source_unavailable( $role ) {
	$role  = explode( ':', (string) $role, 2 )[0];
	$chron = function_exists( 'owc_chronicles_enabled' ) && owc_chronicles_enabled();
	$coord = function_exists( 'owc_coordinators_enabled' ) && owc_coordinators_enabled();
	switch ( $role ) {
		case 'chronicle_hst':
		case 'chronicle_cm':
			return $chron ? '' : 'Chronicles are switched off on this site.';
		case 'chronicle_ast':
			return owc_gl_chronicles_local() ? '' : 'AST rows are kept only on the site that holds the chronicle records.';
		case 'coordinator':
			return $coord ? '' : 'Coordinators are switched off on this site.';
		case 'subcoordinators':
			return owc_gl_coordinators_local() ? '' : 'Sub-coordinators are kept only on the site that holds the coordinator records.';
	}
	return 'Unknown source.';
}

/**
 * Adds a record's person to "should be" for each email field the list asked for.
 *
 * @param array    $should Email => label.
 * @param array    $counts Source => count.
 * @param string   $role   Role key.
 * @param string[] $fields Email fields asked for (actual, display).
 * @param mixed    $person The record row (display_name, actual_email, display_email).
 * @param string   $where  Chronicle slug or office.
 * @return void
 */
function owc_gl_take( array &$should, array &$counts, $role, array $fields, $person, $where ) {
	if ( ! is_array( $person ) ) {
		return;
	}
	$name = isset( $person['display_name'] ) ? (string) $person['display_name'] : '';
	foreach ( $fields as $field ) {
		$key = $field . '_email';
		if ( owc_gl_should_add( $should, isset( $person[ $key ] ) ? $person[ $key ] : '', $name, $where ) ) {
			$label            = owc_gl_source_label( $role . ':' . $field );
			$counts[ $label ] = ( isset( $counts[ $label ] ) ? $counts[ $label ] : 0 ) + 1;
		}
	}
}

/**
 * Chronicle records as plain arrays: from this site's own posts, or from the chronicle feed.
 *
 * @param bool $all Also decommissioned and draft records (for naming), not only Active ones.
 * @return array[]|WP_Error
 */
function owc_gl_chronicle_records( $all = false ) {
	if ( owc_gl_chronicles_local() ) {
		$posts = get_posts( array(
			'post_type'      => 'owbn_chronicle',
			'post_status'    => $all ? array( 'publish', 'decommissioned', 'draft' ) : array( 'publish' ),
			'posts_per_page' => -1,
		) );
		update_postmeta_cache( wp_list_pluck( $posts, 'ID' ) );
		$out = array();
		foreach ( $posts as $p ) {
			$out[] = array(
				'status'                 => $p->post_status,
				'slug'                   => get_post_meta( $p->ID, 'chronicle_slug', true ) ?: $p->post_name,
				'chronicle_probationary' => get_post_meta( $p->ID, 'chronicle_probationary', true ),
				'chronicle_satellite'    => get_post_meta( $p->ID, 'chronicle_satellite', true ),
				'genres'                 => get_post_meta( $p->ID, 'genres', true ) ?: array(),
				'hst_info'               => get_post_meta( $p->ID, 'hst_info', true ) ?: array(),
				'cm_info'                => get_post_meta( $p->ID, 'cm_info', true ) ?: array(),
				'ast_list'               => get_post_meta( $p->ID, 'ast_list', true ) ?: array(),
				'staff_history'          => get_post_meta( $p->ID, 'staff_history', true ) ?: array(),
			);
		}
		return $out;
	}
	if ( ! function_exists( 'owc_get_chronicles' ) ) {
		return new WP_Error( 'owc_gl_chron', 'Chronicles cannot be read on this site.' );
	}
	$data = owc_get_chronicles( true );
	if ( is_wp_error( $data ) ) {
		return new WP_Error( 'owc_gl_chron', 'The chronicle feed failed: ' . $data->get_error_message() );
	}
	$out = array();
	foreach ( (array) $data as $c ) {
		$c = (array) $c;
		if ( ! $all && 'publish' !== ( isset( $c['status'] ) ? $c['status'] : 'publish' ) ) {
			continue;
		}
		$out[] = $c;
	}
	return $out;
}

/**
 * Coordinator records as plain arrays: from this site's own posts (with sub-coordinators and history), or from the feed.
 *
 * @return array[]|WP_Error
 */
function owc_gl_coordinator_records() {
	if ( owc_gl_coordinators_local() ) {
		$posts = get_posts( array( 'post_type' => 'owbn_coordinator', 'post_status' => 'publish', 'posts_per_page' => -1 ) );
		update_postmeta_cache( wp_list_pluck( $posts, 'ID' ) );
		$out = array();
		foreach ( $posts as $p ) {
			$out[] = array(
				'title'               => $p->post_title,
				'slug'                => get_post_meta( $p->ID, 'coordinator_slug', true ) ?: $p->post_name,
				'coordinator_title'   => get_post_meta( $p->ID, 'coordinator_title', true ),
				'coord_info'          => get_post_meta( $p->ID, 'coord_info', true ) ?: array(),
				'subcoord_list'       => get_post_meta( $p->ID, 'subcoord_list', true ) ?: array(),
				'coordinator_history' => get_post_meta( $p->ID, 'coordinator_history', true ) ?: array(),
			);
		}
		return $out;
	}
	if ( ! function_exists( 'owc_get_coordinators' ) ) {
		return new WP_Error( 'owc_gl_coord', 'Coordinators cannot be read on this site.' );
	}
	$data = owc_get_coordinators( true );
	if ( is_wp_error( $data ) ) {
		return new WP_Error( 'owc_gl_coord', 'The coordinator feed failed: ' . $data->get_error_message() );
	}
	return array_map( function ( $c ) {
		return (array) $c;
	}, (array) $data );
}

/**
 * A coordinator record's office name, e.g. "Sabbat Coordinator".
 *
 * @param array $c Record.
 * @return string
 */
function owc_gl_office_name( array $c ) {
	$t = isset( $c['coordinator_title'] ) ? trim( (string) $c['coordinator_title'] ) : '';
	return '' !== $t ? $t : ( isset( $c['title'] ) ? (string) $c['title'] : '' );
}

/**
 * Whether a chronicle passes a list's filters.
 *
 * @param array $c    Chronicle record.
 * @param array $list The list.
 * @return bool
 */
function owc_gl_chronicle_passes( array $c, array $list ) {
	if ( empty( $list['probationary'] ) && ! empty( $c['chronicle_probationary'] ) ) {
		return false;
	}
	if ( empty( $list['satellites'] ) && ! empty( $c['chronicle_satellite'] ) ) {
		return false;
	}
	$want = array_filter( array_map( 'strtolower', array_map( 'trim', explode( ',', (string) $list['genres'] ) ) ) );
	if ( $want ) {
		$have = array_map( 'strtolower', array_map( 'trim', array_map( 'strval', (array) ( isset( $c['genres'] ) ? $c['genres'] : array() ) ) ) );
		if ( ! array_intersect( $want, $have ) ) {
			return false;
		}
	}
	return true;
}

/**
 * Everyone who should be on a list today.
 *
 * @param array $list The list.
 * @return array( 'should' => array email => label, 'errors' => string[], 'counts' => array source => int )
 */
function owc_gl_build_should( array $list ) {
	$should = array();
	$errors = array();
	$counts = array();
	$want   = array();
	foreach ( owc_gl_clean_sources( (array) $list['sources'] ) as $source ) {
		list( $role, $field ) = explode( ':', $source, 2 );
		$want[ $role ][]      = $field;
	}
	foreach ( array_keys( $want ) as $role ) {
		$why = owc_gl_source_unavailable( $role );
		if ( '' !== $why ) {
			$errors[] = owc_gl_source_labels()[ $role ] . ': ' . $why;
		}
	}
	if ( $errors ) {
		return array( 'should' => array(), 'errors' => $errors, 'counts' => array() );
	}

	if ( array_intersect( array_keys( $want ), array( 'chronicle_hst', 'chronicle_ast', 'chronicle_cm' ) ) ) {
		$records = owc_gl_chronicle_records( false );
		if ( is_wp_error( $records ) ) {
			$errors[] = $records->get_error_message();
		} elseif ( ! $records ) {
			$errors[] = 'No Active chronicle records were found.';
		} else {
			foreach ( $records as $c ) {
				if ( ! owc_gl_chronicle_passes( $c, $list ) ) {
					continue;
				}
				$where = strtoupper( (string) $c['slug'] );
				if ( isset( $want['chronicle_hst'] ) ) {
					owc_gl_take( $should, $counts, 'chronicle_hst', $want['chronicle_hst'], isset( $c['hst_info'] ) ? $c['hst_info'] : array(), $where );
				}
				if ( isset( $want['chronicle_cm'] ) ) {
					owc_gl_take( $should, $counts, 'chronicle_cm', $want['chronicle_cm'], isset( $c['cm_info'] ) ? $c['cm_info'] : array(), $where );
				}
				if ( isset( $want['chronicle_ast'] ) ) {
					foreach ( (array) ( isset( $c['ast_list'] ) ? $c['ast_list'] : array() ) as $row ) {
						owc_gl_take( $should, $counts, 'chronicle_ast', $want['chronicle_ast'], $row, $where );
					}
				}
			}
		}
	}

	if ( isset( $want['coordinator'] ) || isset( $want['subcoordinators'] ) ) {
		$records = owc_gl_coordinator_records();
		if ( is_wp_error( $records ) ) {
			$errors[] = $records->get_error_message();
		} elseif ( ! $records ) {
			$errors[] = 'No coordinator records were found.';
		} else {
			foreach ( $records as $c ) {
				$office = owc_gl_office_name( $c );
				if ( isset( $want['coordinator'] ) ) {
					owc_gl_take( $should, $counts, 'coordinator', $want['coordinator'], isset( $c['coord_info'] ) ? $c['coord_info'] : array(), $office );
				}
				if ( isset( $want['subcoordinators'] ) ) {
					foreach ( (array) ( isset( $c['subcoord_list'] ) ? $c['subcoord_list'] : array() ) as $row ) {
						owc_gl_take( $should, $counts, 'subcoordinators', $want['subcoordinators'], $row, $office );
					}
				}
			}
		}
	}

	$patterns = function_exists( 'owc_asc_parse_patterns' ) ? owc_asc_parse_patterns( (string) $list['patterns'] ) : array();
	foreach ( $patterns as $pattern ) {
		if ( ! function_exists( 'owc_asc_get_holders_by_pattern' ) ) {
			$errors[] = 'Role patterns need accessSchema, which is not loaded on this site.';
			break;
		}
		$holders = owc_asc_get_holders_by_pattern( 'google-link', owc_gl_like_for_pattern( $pattern ) );
		if ( is_wp_error( $holders ) ) {
			$errors[] = 'Role pattern ' . $pattern . ': ' . $holders->get_error_message();
			continue;
		}
		$found = 0;
		foreach ( (array) $holders as $path => $users ) {
			if ( ! owc_asc_pattern_matches( $pattern, (string) $path ) ) {
				continue;
			}
			foreach ( (array) $users as $u ) {
				$u = (array) $u;
				if ( owc_gl_should_add( $should, isset( $u['email'] ) ? $u['email'] : '', isset( $u['display_name'] ) ? $u['display_name'] : '', (string) $path ) ) {
					$found++;
				}
			}
		}
		$counts[ 'pattern ' . $pattern ] = $found;
	}

	foreach ( preg_split( '/[\r\n,]+/', (string) $list['keep'] ) as $email ) {
		if ( owc_gl_should_add( $should, $email, '', '' ) ) {
			$counts['always keep'] = ( isset( $counts['always keep'] ) ? $counts['always keep'] : 0 ) + 1;
		}
	}

	return array( 'should' => $should, 'errors' => $errors, 'counts' => $counts );
}

/**
 * Names for people no longer in a list's sources, from all data this site has: earlier runs, every chronicle record
 * (decommissioned too) and its history, the coordinator records and their history, and an account with that email.
 *
 * @param string[] $emails       Who needs a name.
 * @param array    $known_labels Email => label from earlier runs.
 * @return array Email => label (empty when nothing is known).
 */
function owc_gl_names_for( array $emails, array $known_labels ) {
	$out  = array();
	$need = array();
	foreach ( $emails as $email ) {
		if ( isset( $known_labels[ $email ] ) && ( '' !== $known_labels[ $email ]['name'] || $known_labels[ $email ]['where'] ) ) {
			$out[ $email ] = $known_labels[ $email ];
		} else {
			$need[ $email ] = true;
		}
	}
	if ( ! $need ) {
		return $out;
	}
	$seen = array();
	$chron = function_exists( 'owc_chronicles_enabled' ) && owc_chronicles_enabled() ? owc_gl_chronicle_records( true ) : array();
	foreach ( is_wp_error( $chron ) ? array() : $chron as $c ) {
		$where = strtoupper( (string) ( isset( $c['slug'] ) ? $c['slug'] : '' ) );
		$rows  = array();
		foreach ( array( 'hst_info', 'cm_info' ) as $k ) {
			if ( ! empty( $c[ $k ] ) && is_array( $c[ $k ] ) ) {
				$rows[] = $c[ $k ];
			}
		}
		foreach ( array( 'ast_list', 'staff_history' ) as $k ) {
			foreach ( (array) ( isset( $c[ $k ] ) ? $c[ $k ] : array() ) as $row ) {
				if ( is_array( $row ) ) {
					$rows[] = $row;
				}
			}
		}
		foreach ( $rows as $row ) {
			foreach ( array( 'actual_email', 'display_email' ) as $k ) {
				owc_gl_should_add( $seen, isset( $row[ $k ] ) ? $row[ $k ] : '', isset( $row['display_name'] ) ? $row['display_name'] : '', $where );
			}
		}
	}
	$coord = function_exists( 'owc_coordinators_enabled' ) && owc_coordinators_enabled() ? owc_gl_coordinator_records() : array();
	foreach ( is_wp_error( $coord ) ? array() : $coord as $c ) {
		$office = owc_gl_office_name( $c );
		$rows   = array( isset( $c['coord_info'] ) && is_array( $c['coord_info'] ) ? $c['coord_info'] : array() );
		foreach ( array( 'subcoord_list', 'coordinator_history' ) as $k ) {
			foreach ( (array) ( isset( $c[ $k ] ) ? $c[ $k ] : array() ) as $row ) {
				if ( is_array( $row ) ) {
					$rows[] = $row;
				}
			}
		}
		foreach ( $rows as $row ) {
			foreach ( array( 'actual_email', 'display_email' ) as $k ) {
				owc_gl_should_add( $seen, isset( $row[ $k ] ) ? $row[ $k ] : '', isset( $row['display_name'] ) ? $row['display_name'] : '', $office );
			}
		}
	}
	foreach ( array_keys( $need ) as $email ) {
		if ( isset( $seen[ $email ] ) ) {
			$out[ $email ] = $seen[ $email ];
			continue;
		}
		$user = get_user_by( 'email', $email );
		$out[ $email ] = $user ? array( 'name' => (string) $user->display_name, 'where' => array() ) : array( 'name' => '', 'where' => array() );
	}
	return $out;
}
