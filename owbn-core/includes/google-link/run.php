<?php
/**
 * OWBN Core — Google Link: one run of one list.
 *
 * A preview computes everything and changes nothing, not even what the list remembers. A run reads the list from Google,
 * builds who should be on it, stops without a change when a source failed or the count fell too far, then (live lists only)
 * adds at once and removes only those who were also removals at the previous run. It posts the report to the list, logs the
 * run and remembers today's removals for tomorrow. Report-only runs remember them too, so the first live run removes those
 * already flagged the day before.
 *
 * @package OWBNCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Runs one list.
 *
 * @param string $id   List id.
 * @param string $kind 'preview' (changes nothing), 'scheduled' or 'manual'.
 * @return array|WP_Error array( 'status' => done|stopped, 'reason' => string, 'counts' => array, 'entries' => array[], 'lines' => string[], 'run_id' => int )
 */
function owc_gl_run_list( $id, $kind = 'manual' ) {
	$list = owc_gl_get_list( $id );
	if ( ! $list ) {
		return new WP_Error( 'owc_gl_no_list', 'No such list.' );
	}
	$preview = 'preview' === $kind;
	$live    = ! $preview && 'live' === $list['mode'];
	$lock    = 'owc_gl_running_' . $id;
	if ( ! $preview ) {
		if ( get_transient( $lock ) ) {
			return new WP_Error( 'owc_gl_busy', 'This list is already running.' );
		}
		set_transient( $lock, 1, 15 * MINUTE_IN_SECONDS );
	}
	$state = owc_gl_state( $id );

	$built   = owc_gl_build_should( $list );
	$should  = $built['should'];
	$errors  = $built['errors'];
	$members = owc_gl_get_members( $list['address'] );
	if ( is_wp_error( $members ) ) {
		$errors[] = $members->get_error_message();
		$members  = array();
	}
	$reason = owc_gl_stop_reason( $errors, count( $should ), $state['last_good'], (int) $list['drop_stop'] );
	$counts = array( 'should' => count( $should ), 'members' => count( $members ), 'sources' => $built['counts'] );

	if ( '' !== $reason ) {
		$result = array( 'status' => 'stopped', 'reason' => $reason, 'counts' => $counts, 'entries' => array(), 'lines' => array(), 'run_id' => 0 );
		if ( ! $preview ) {
			$result['run_id'] = owc_gl_log_run( array( 'list_id' => $id, 'address' => $list['address'], 'kind' => $kind, 'mode' => $list['mode'], 'status' => 'stopped', 'reason' => $reason, 'counts' => $counts, 'entries' => array() ) );
			owc_gl_send_stop_notice( $list, $reason );
			delete_transient( $lock );
		}
		return $result;
	}

	$diff  = owc_gl_diff( $should, $members );
	$split = owc_gl_split_removals( $diff['remove'], $state['last_remove'] );
	$names = owc_gl_names_for( $diff['remove'], $state['labels'] );

	$entries = array();
	foreach ( $diff['add'] as $email ) {
		$entry = array( 'action' => 'ADD', 'email' => $email, 'label' => $should[ $email ], 'error' => '' );
		if ( $live ) {
			$done = owc_gl_add_member( $list['address'], $email );
			if ( is_wp_error( $done ) ) {
				$entry['action'] = 'ADD FAILED';
				$entry['error']  = $done->get_error_message();
			}
		}
		$entries[] = $entry;
	}
	foreach ( $diff['remove'] as $email ) {
		$label = isset( $names[ $email ] ) ? $names[ $email ] : array( 'name' => '', 'where' => array() );
		if ( $live && ! in_array( $email, $split['now'], true ) ) {
			$entries[] = array( 'action' => 'REMOVE TOMORROW', 'email' => $email, 'label' => $label, 'error' => '' );
			continue;
		}
		$entry = array( 'action' => 'REMOVE', 'email' => $email, 'label' => $label, 'error' => '' );
		if ( $live ) {
			$done = owc_gl_remove_member( $list['address'], $email );
			if ( is_wp_error( $done ) ) {
				$entry['action'] = 'REMOVE FAILED';
				$entry['error']  = $done->get_error_message();
			}
		}
		$entries[] = $entry;
	}
	$lines = array();
	foreach ( $entries as $e ) {
		$lines[] = owc_gl_report_line( $e['action'], $e['email'], $e['label'] ) . ( '' !== $e['error'] ? ' (' . $e['error'] . ')' : '' );
	}
	$counts['add']    = count( $diff['add'] );
	$counts['remove'] = count( $diff['remove'] );
	$counts['admins'] = $diff['admins'];

	$result = array( 'status' => 'done', 'reason' => '', 'counts' => $counts, 'entries' => $entries, 'lines' => $lines, 'run_id' => 0 );
	if ( $preview ) {
		return $result;
	}

	$result['run_id'] = owc_gl_log_run( array( 'list_id' => $id, 'address' => $list['address'], 'kind' => $kind, 'mode' => $list['mode'], 'status' => 'done', 'reason' => '', 'counts' => $counts, 'entries' => $entries ) );
	$labels = $state['labels'];
	foreach ( $should as $email => $label ) {
		$labels[ $email ] = $label;
	}
	if ( count( $labels ) > 5000 ) {
		$labels = array_slice( $labels, -5000, null, true );
	}
	$state['last_good']   = count( $should );
	$state['last_remove'] = $diff['remove'];
	$state['last_date']   = owc_gl_eastern( time() )['date'];
	$state['labels']      = $labels;
	owc_gl_save_state( $id, $state );
	if ( $lines ) {
		owc_gl_send_report( $list, $lines, $live );
	}
	delete_transient( $lock );
	return $result;
}

/**
 * Posts a run's report to the list (when this site sends reports).
 *
 * @param array    $list  The list.
 * @param string[] $lines Report lines.
 * @param bool     $live  Whether the run changed the list.
 * @return void
 */
function owc_gl_send_report( array $list, array $lines, $live ) {
	$settings = owc_gl_settings();
	if ( ! $settings['send_reports'] || '' === $settings['sender'] ) {
		return;
	}
	$head    = $live ? '' : "Test run: nothing was changed.\n\n";
	$subject = ( $live ? 'List changes for ' : 'Test run, list changes for ' ) . $list['address'];
	wp_mail( $list['address'], $subject, $head . implode( "\n", $lines ) . "\n", array( 'From: OWBN Google Link <' . $settings['sender'] . '>' ) );
}

/**
 * Tells the site's change-notification address that a list's run stopped (never the whole list).
 *
 * @param array  $list   The list.
 * @param string $reason Why it stopped.
 * @return void
 */
function owc_gl_send_stop_notice( array $list, $reason ) {
	$to = trim( (string) get_option( owc_option_name( 'change_notify_email' ), '' ) );
	if ( '' === $to ) {
		return;
	}
	$settings = owc_gl_settings();
	$headers  = '' !== $settings['sender'] ? array( 'From: OWBN Google Link <' . $settings['sender'] . '>' ) : array();
	wp_mail( array_map( 'trim', explode( ',', $to ) ), 'Google Link stopped: ' . $list['address'], "Nothing was changed on " . $list['address'] . " today.\n\n" . $reason . "\n", $headers );
}

/**
 * Puts back everyone a live run removed.
 *
 * @param int $run_id Run id.
 * @return array|WP_Error array( 'restored' => int, 'failed' => string[] )
 */
function owc_gl_undo_run( $run_id ) {
	$run = owc_gl_get_run( $run_id );
	if ( ! $run || 'live' !== $run->mode || 'done' !== $run->status ) {
		return new WP_Error( 'owc_gl_undo', 'Only a live run that went through can be undone.' );
	}
	if ( (int) $run->undone_by ) {
		return new WP_Error( 'owc_gl_undo', 'This run was already undone.' );
	}
	$entries = json_decode( (string) $run->entries, true );
	$back    = array();
	$failed  = array();
	foreach ( is_array( $entries ) ? $entries : array() as $e ) {
		if ( 'REMOVE' !== $e['action'] ) {
			continue;
		}
		$done = owc_gl_add_member( $run->address, $e['email'] );
		if ( is_wp_error( $done ) ) {
			$failed[] = owc_gl_partial_email( $e['email'] ) . ' (' . $done->get_error_message() . ')';
			continue;
		}
		$back[] = array( 'action' => 'ADD BACK', 'email' => $e['email'], 'label' => $e['label'], 'error' => '' );
	}
	$undo_id = owc_gl_log_run( array( 'list_id' => $run->list_id, 'address' => $run->address, 'kind' => 'undo', 'mode' => 'live', 'status' => 'done', 'reason' => 'Undo of run ' . (int) $run_id, 'counts' => array( 'restored' => count( $back ) ), 'entries' => $back ) );
	global $wpdb;
	$wpdb->update( owc_gl_runs_table(), array( 'undone_by' => $undo_id ), array( 'id' => (int) $run_id ) );
	// Whoever was put back must not be removed again tomorrow just for having been a removal today.
	$state = owc_gl_state( $run->list_id );
	$state['last_remove'] = array_values( array_diff( $state['last_remove'], wp_list_pluck( $back, 'email' ) ) );
	owc_gl_save_state( $run->list_id, $state );
	return array( 'restored' => count( $back ), 'failed' => $failed );
}

/**
 * The scheduled run: every list once per Eastern day, only in the 4:00 AM Eastern hour (the server cron calls this at 08:00
 * and 09:00 UTC so EST and EDT both land on 4:00 AM).
 *
 * @param bool $now Run now whatever the time and whether a list already ran today.
 * @return string[] One line per list.
 */
function owc_gl_run_scheduled( $now = false ) {
	if ( ! owc_gl_enabled() ) {
		return array( 'Google Link is switched off on this site.' );
	}
	$eastern = owc_gl_eastern( time() );
	if ( ! $now && 4 !== $eastern['hour'] ) {
		return array( 'Not the 4 AM Eastern hour; nothing to do.' );
	}
	$out = array();
	foreach ( owc_gl_lists() as $id => $list ) {
		$state = owc_gl_state( $id );
		if ( ! $now && $state['last_date'] === $eastern['date'] ) {
			$out[] = $list['address'] . ': already ran today.';
			continue;
		}
		$r = owc_gl_run_list( $id, $now ? 'manual' : 'scheduled' );
		if ( is_wp_error( $r ) ) {
			$out[] = $list['address'] . ': ' . $r->get_error_message();
			continue;
		}
		$out[] = $list['address'] . ': ' . ( 'stopped' === $r['status'] ? 'STOPPED, ' . $r['reason'] : sprintf( '%s, %d to add, %d to remove, %d on the list', $list['mode'], $r['counts']['add'], $r['counts']['remove'], $r['counts']['members'] ) );
	}
	return $out ? $out : array( 'No lists on this site.' );
}
