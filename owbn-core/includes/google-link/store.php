<?php
/**
 * OWBN Core — Google Link: the site's settings, its lists, each list's state between runs, and the run log.
 *
 * @package OWBNCore
 */

defined( 'ABSPATH' ) || exit;

const OWC_GL_DB_VERSION = '1';

/**
 * Whether Google Link is switched on for this site (OWBN Core > Settings > General).
 *
 * @return bool
 */
function owc_gl_enabled() {
	return (bool) get_option( owc_option_name( 'enable_google_link' ), false );
}

/**
 * Who may open the Google Link page, change lists and switch one live: administrators, Exec and Web.
 *
 * @param int $user_id User, default the current one.
 * @return bool
 */
function owc_gl_can_manage( $user_id = 0 ) {
	$user = $user_id ? get_userdata( (int) $user_id ) : wp_get_current_user();
	if ( ! $user || ! $user->exists() ) {
		return false;
	}
	if ( user_can( $user, 'manage_options' ) ) {
		return true;
	}
	return (bool) array_intersect( array( 'administrator', 'exec_team', 'web_team' ), (array) $user->roles );
}

/**
 * The site's Google Link settings.
 *
 * @return array( 'sender' => string, 'subject' => string, 'send_reports' => bool )
 */
function owc_gl_settings() {
	$s = get_option( owc_option_name( 'google_link_settings' ), array() );
	$s = is_array( $s ) ? $s : array();
	return array(
		'sender'       => isset( $s['sender'] ) ? (string) $s['sender'] : '',
		'subject'      => isset( $s['subject'] ) ? (string) $s['subject'] : '',
		'send_reports' => ! empty( $s['send_reports'] ),
	);
}

/**
 * The record roles a list can draw from: key => label.
 *
 * @return array
 */
function owc_gl_source_labels() {
	return array(
		'chronicle_hst'   => 'Chronicle HST',
		'chronicle_ast'   => 'Chronicle staff (AST)',
		'chronicle_cm'    => 'Chronicle CM',
		'coordinator'     => 'Coordinator',
		'subcoordinators' => 'Sub-coordinators',
	);
}

/**
 * Which email of a record a source takes: key => label. A person's private email reaches them; a public email may be a group
 * (a coordinator's public email is the office address).
 *
 * @return array
 */
function owc_gl_email_fields() {
	return array(
		'actual'  => 'Private email',
		'display' => 'Public email',
	);
}

/**
 * A source's label, e.g. "Chronicle HST, private email".
 *
 * @param string $source "role:field".
 * @return string
 */
function owc_gl_source_label( $source ) {
	list( $role, $field ) = array_pad( explode( ':', (string) $source, 2 ), 2, '' );
	$roles  = owc_gl_source_labels();
	$fields = owc_gl_email_fields();
	return ( isset( $roles[ $role ] ) ? $roles[ $role ] : $role ) . ', ' . strtolower( isset( $fields[ $field ] ) ? $fields[ $field ] : $field );
}

/**
 * Keeps only real "role:field" sources.
 *
 * @param array $raw Sources as posted or stored.
 * @return string[]
 */
function owc_gl_clean_sources( array $raw ) {
	$out = array();
	foreach ( $raw as $source ) {
		list( $role, $field ) = array_pad( explode( ':', (string) $source, 2 ), 2, '' );
		if ( isset( owc_gl_source_labels()[ $role ] ) && isset( owc_gl_email_fields()[ $field ] ) ) {
			$out[] = $role . ':' . $field;
		}
	}
	return array_values( array_unique( $out ) );
}

/**
 * A list with every setting filled in.
 *
 * @param array $list Stored list.
 * @return array
 */
function owc_gl_list_defaults( array $list ) {
	return array_merge( array(
		'address'      => '',
		'sources'      => array(),
		'probationary' => true,
		'satellites'   => true,
		'genres'       => '',
		'patterns'     => '',
		'keep'         => '',
		'mode'         => 'report',
		'drop_stop'    => 90,
	), $list );
}

/**
 * Every list on this site, by id.
 *
 * @return array id => list.
 */
function owc_gl_lists() {
	$lists = get_option( owc_option_name( 'google_link_lists' ), array() );
	$out   = array();
	foreach ( is_array( $lists ) ? $lists : array() as $id => $list ) {
		if ( is_array( $list ) ) {
			$out[ (string) $id ] = owc_gl_list_defaults( $list );
		}
	}
	return $out;
}

/**
 * One list, or null.
 *
 * @param string $id List id.
 * @return array|null
 */
function owc_gl_get_list( $id ) {
	$lists = owc_gl_lists();
	return isset( $lists[ (string) $id ] ) ? $lists[ (string) $id ] : null;
}

/**
 * A list's id: from its address, so a site holds one list per address.
 *
 * @param string $address List address.
 * @return string
 */
function owc_gl_list_id( $address ) {
	return substr( md5( strtolower( trim( (string) $address ) ) ), 0, 10 );
}

/**
 * Saves a list (new or changed).
 *
 * @param array $list The list.
 * @return string Its id.
 */
function owc_gl_save_list( array $list ) {
	$lists        = owc_gl_lists();
	$id           = owc_gl_list_id( $list['address'] );
	$lists[ $id ] = owc_gl_list_defaults( $list );
	update_option( owc_option_name( 'google_link_lists' ), $lists, false );
	return $id;
}

/**
 * Deletes a list and its state (its run log stays).
 *
 * @param string $id List id.
 * @return void
 */
function owc_gl_delete_list( $id ) {
	$lists = owc_gl_lists();
	unset( $lists[ (string) $id ] );
	update_option( owc_option_name( 'google_link_lists' ), $lists, false );
	delete_option( owc_option_name( 'google_link_state_' . $id ) );
}

/**
 * What a list remembers between runs.
 *
 * @param string $id List id.
 * @return array( 'last_good' => int, 'last_remove' => string[], 'last_date' => string, 'labels' => array )
 */
function owc_gl_state( $id ) {
	$s = get_option( owc_option_name( 'google_link_state_' . $id ), array() );
	$s = is_array( $s ) ? $s : array();
	return array(
		'last_good'   => isset( $s['last_good'] ) ? (int) $s['last_good'] : 0,
		'last_remove' => isset( $s['last_remove'] ) ? (array) $s['last_remove'] : array(),
		'last_date'   => isset( $s['last_date'] ) ? (string) $s['last_date'] : '',
		'labels'      => isset( $s['labels'] ) && is_array( $s['labels'] ) ? $s['labels'] : array(),
	);
}

/**
 * Saves what a list remembers.
 *
 * @param string $id    List id.
 * @param array  $state From owc_gl_state(), changed.
 * @return void
 */
function owc_gl_save_state( $id, array $state ) {
	update_option( owc_option_name( 'google_link_state_' . $id ), $state, false );
}

/**
 * The run log table.
 *
 * @return string
 */
function owc_gl_runs_table() {
	global $wpdb;
	return $wpdb->prefix . 'owc_google_link_runs';
}

/**
 * Creates or updates the run log table when its version changed.
 *
 * @return void
 */
function owc_gl_install() {
	$opt = owc_option_name( 'google_link_db' );
	if ( OWC_GL_DB_VERSION === get_option( $opt ) ) {
		return;
	}
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$t = owc_gl_runs_table();
	dbDelta( "CREATE TABLE {$t} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		list_id varchar(16) NOT NULL DEFAULT '',
		address varchar(190) NOT NULL DEFAULT '',
		run_at datetime NOT NULL,
		kind varchar(16) NOT NULL DEFAULT '',
		mode varchar(16) NOT NULL DEFAULT '',
		status varchar(16) NOT NULL DEFAULT '',
		reason text NULL,
		counts text NULL,
		entries longtext NULL,
		undone_by bigint(20) unsigned NOT NULL DEFAULT 0,
		PRIMARY KEY  (id),
		KEY list_run (list_id, run_at)
	) " . $wpdb->get_charset_collate() . ';' );
	update_option( $opt, OWC_GL_DB_VERSION, false );
}

/**
 * Logs a run.
 *
 * @param array $row list_id, address, kind, mode, status, reason, counts (array), entries (array).
 * @return int Row id.
 */
function owc_gl_log_run( array $row ) {
	global $wpdb;
	owc_gl_install();
	$wpdb->insert( owc_gl_runs_table(), array(
		'list_id' => (string) $row['list_id'],
		'address' => (string) $row['address'],
		'run_at'  => current_time( 'mysql', true ),
		'kind'    => (string) $row['kind'],
		'mode'    => (string) $row['mode'],
		'status'  => (string) $row['status'],
		'reason'  => (string) $row['reason'],
		'counts'  => wp_json_encode( $row['counts'] ),
		'entries' => wp_json_encode( $row['entries'] ),
	) );
	$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . owc_gl_runs_table() . ' WHERE run_at < %s', gmdate( 'Y-m-d H:i:s', time() - 366 * DAY_IN_SECONDS ) ) );
	return (int) $wpdb->insert_id;
}

/**
 * Recent runs, newest first.
 *
 * @param string $list_id A list, or '' for all.
 * @param int    $limit   How many.
 * @return object[]
 */
function owc_gl_recent_runs( $list_id = '', $limit = 30 ) {
	global $wpdb;
	owc_gl_install();
	$t = owc_gl_runs_table();
	if ( '' !== $list_id ) {
		return (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t} WHERE list_id = %s ORDER BY id DESC LIMIT %d", $list_id, (int) $limit ) );
	}
	return (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t} ORDER BY id DESC LIMIT %d", (int) $limit ) );
}

/**
 * One logged run.
 *
 * @param int $id Run id.
 * @return object|null
 */
function owc_gl_get_run( $id ) {
	global $wpdb;
	owc_gl_install();
	return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . owc_gl_runs_table() . ' WHERE id = %d', (int) $id ) );
}
