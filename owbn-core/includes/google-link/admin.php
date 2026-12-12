<?php
/**
 * OWBN Core — Google Link: the admin page (lists, preview, run log, undo, site settings).
 *
 * @package OWBNCore
 */

defined( 'ABSPATH' ) || exit;

const OWC_GL_PAGE = 'owc-google-link';

add_action( 'admin_menu', function () {
	if ( ! owc_gl_enabled() || ! owc_gl_can_manage() ) {
		return;
	}
	add_menu_page( 'Google Link', 'Google Link', 'read', OWC_GL_PAGE, 'owc_gl_render_page', 'dashicons-email-alt2', 31 );
} );

foreach ( array( 'save_settings', 'save_list', 'delete_list', 'preview', 'undo' ) as $owc_gl_action ) {
	add_action( 'admin_post_owc_gl_' . $owc_gl_action, 'owc_gl_handle_' . $owc_gl_action );
}

/**
 * Stops a request that is not from someone allowed, or has a bad nonce.
 *
 * @param string $action Nonce action.
 * @return void
 */
function owc_gl_guard( $action ) {
	if ( ! owc_gl_enabled() || ! owc_gl_can_manage() ) {
		wp_die( 'You cannot change Google Link.', 403 );
	}
	check_admin_referer( $action );
}

/**
 * Back to the page with a message.
 *
 * @param string $msg  Message.
 * @param array  $args More query args.
 * @return void
 */
function owc_gl_back( $msg, array $args = array() ) {
	wp_safe_redirect( add_query_arg( array_merge( array( 'page' => OWC_GL_PAGE, 'owc_gl_msg' => rawurlencode( $msg ) ), $args ), admin_url( 'admin.php' ) ) );
	exit;
}

function owc_gl_handle_save_settings() {
	owc_gl_guard( 'owc_gl_save_settings' );
	$sender  = owc_gl_norm_email( wp_unslash( $_POST['sender'] ?? '' ) );
	$subject = owc_gl_norm_email( wp_unslash( $_POST['subject'] ?? '' ) );
	update_option( owc_option_name( 'google_link_settings' ), array(
		'sender'       => $sender,
		'subject'      => $subject,
		'send_reports' => ! empty( $_POST['send_reports'] ),
	), false );
	owc_gl_back( 'Settings saved.' );
}

function owc_gl_handle_save_list() {
	owc_gl_guard( 'owc_gl_save_list' );
	$address = owc_gl_norm_email( wp_unslash( $_POST['address'] ?? '' ) );
	if ( '' === $address ) {
		owc_gl_back( 'The list address is not an email.' );
	}
	$old_id  = sanitize_key( wp_unslash( $_POST['old_id'] ?? '' ) );
	$sources = owc_gl_clean_sources( array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['sources'] ?? array() ) ) );
	$keep    = array();
	foreach ( preg_split( '/[\r\n,]+/', (string) wp_unslash( $_POST['keep'] ?? '' ) ) as $email ) {
		$email = owc_gl_norm_email( $email );
		if ( '' !== $email ) {
			$keep[] = $email;
		}
	}
	$patterns = function_exists( 'owc_asc_parse_patterns' ) ? owc_asc_parse_patterns( (string) wp_unslash( $_POST['patterns'] ?? '' ) ) : array();
	$list     = array(
		'address'      => $address,
		'sources'      => $sources,
		'probationary' => ! empty( $_POST['probationary'] ),
		'satellites'   => ! empty( $_POST['satellites'] ),
		'genres'       => sanitize_text_field( wp_unslash( $_POST['genres'] ?? '' ) ),
		'patterns'     => implode( "\n", $patterns ),
		'keep'         => implode( "\n", array_unique( $keep ) ),
		'mode'         => 'live' === ( $_POST['mode'] ?? '' ) ? 'live' : 'report',
		'drop_stop'    => max( 0, min( 100, absint( $_POST['drop_stop'] ?? 90 ) ) ),
	);
	if ( ! $sources && ! $patterns ) {
		owc_gl_back( 'Pick at least one source or role pattern.', array( 'edit' => '' !== $old_id ? $old_id : 'new' ) );
	}
	if ( owc_gl_list_id( $address ) !== $old_id && owc_gl_get_list( owc_gl_list_id( $address ) ) ) {
		owc_gl_back( 'There is already a list for ' . $address . '. Edit that one.', array( 'edit' => '' !== $old_id ? $old_id : 'new' ) );
	}
	$id = owc_gl_save_list( $list );
	if ( '' !== $old_id && $old_id !== $id ) {
		owc_gl_delete_list( $old_id );
	}
	if ( ! owc_gl_uses_google() && isset( $_POST['test_members'] ) ) {
		$all = get_option( owc_option_name( 'google_link_test_members' ), array() );
		$all = is_array( $all ) ? $all : array();
		$all[ $address ] = sanitize_textarea_field( wp_unslash( $_POST['test_members'] ) );
		update_option( owc_option_name( 'google_link_test_members' ), $all, false );
	}
	owc_gl_back( 'List saved.' );
}

function owc_gl_handle_delete_list() {
	owc_gl_guard( 'owc_gl_delete_list' );
	owc_gl_delete_list( sanitize_key( wp_unslash( $_POST['id'] ?? '' ) ) );
	owc_gl_back( 'List deleted. Its run log stays.' );
}

function owc_gl_handle_preview() {
	owc_gl_guard( 'owc_gl_preview' );
	$id = sanitize_key( wp_unslash( $_POST['id'] ?? '' ) );
	$r  = owc_gl_run_list( $id, 'preview' );
	set_transient( 'owc_gl_preview_' . get_current_user_id(), array( 'id' => $id, 'result' => is_wp_error( $r ) ? array( 'status' => 'stopped', 'reason' => $r->get_error_message(), 'counts' => array(), 'lines' => array() ) : $r ), 10 * MINUTE_IN_SECONDS );
	owc_gl_back( 'Preview ready: nothing was changed.', array( 'preview' => 1 ) );
}

function owc_gl_handle_undo() {
	owc_gl_guard( 'owc_gl_undo' );
	$r = owc_gl_undo_run( absint( $_POST['run'] ?? 0 ) );
	if ( is_wp_error( $r ) ) {
		owc_gl_back( $r->get_error_message() );
	}
	owc_gl_back( sprintf( 'Put back %d.', $r['restored'] ) . ( $r['failed'] ? ' Failed: ' . implode( '; ', $r['failed'] ) : '' ) );
}

/**
 * A UTC database time shown in Eastern time.
 *
 * @param string $utc Y-m-d H:i:s in UTC.
 * @return string
 */
function owc_gl_show_time( $utc ) {
	$dt = new DateTime( $utc, new DateTimeZone( 'UTC' ) );
	$dt->setTimezone( new DateTimeZone( 'America/New_York' ) );
	return $dt->format( 'M j, g:i A' ) . ' ET';
}

function owc_gl_render_page() {
	if ( ! owc_gl_enabled() || ! owc_gl_can_manage() ) {
		wp_die( 'You cannot open Google Link.', 403 );
	}
	$settings = owc_gl_settings();
	$lists    = owc_gl_lists();
	$edit_id  = isset( $_GET['edit'] ) ? sanitize_key( wp_unslash( $_GET['edit'] ) ) : null;
	$msg      = isset( $_GET['owc_gl_msg'] ) ? sanitize_text_field( rawurldecode( wp_unslash( $_GET['owc_gl_msg'] ) ) ) : '';
	$post_url = admin_url( 'admin-post.php' );
	?>
	<div class="wrap owc-gl">
		<h1>Google Link</h1>
		<p>Keeps owbn.net Google Groups lists in step with the records on this site. Each list runs once a day at 4:00 AM Eastern.</p>
		<?php if ( '' !== $msg ) : ?>
			<div class="notice notice-info is-dismissible"><p><?php echo esc_html( $msg ); ?></p></div>
		<?php endif; ?>
		<?php if ( ! owc_gl_uses_google() ) : ?>
			<div class="notice notice-warning"><p><strong>Test data.</strong> This site has no Google key file, so lists are read from and written to the test members you type below, never Google.</p></div>
		<?php endif; ?>

		<?php
		$preview = ! empty( $_GET['preview'] ) ? get_transient( 'owc_gl_preview_' . get_current_user_id() ) : false;
		if ( is_array( $preview ) && isset( $lists[ $preview['id'] ] ) ) :
			$r = $preview['result'];
			?>
			<h2>Preview: <?php echo esc_html( $lists[ $preview['id'] ]['address'] ); ?></h2>
			<?php if ( 'stopped' === $r['status'] ) : ?>
				<p><strong>A run today would stop and change nothing:</strong> <?php echo esc_html( $r['reason'] ); ?></p>
			<?php else : ?>
				<p><?php echo esc_html( sprintf( '%d should be on the list; %d are on it now; %d to add, %d to remove. Owners and managers left alone: %d.', $r['counts']['should'], $r['counts']['members'], $r['counts']['add'], $r['counts']['remove'], $r['counts']['admins'] ) ); ?></p>
				<?php if ( ! empty( $r['counts']['sources'] ) ) : ?>
					<p class="description"><?php echo esc_html( implode( '; ', array_map( function ( $k, $v ) { return $k . ': ' . $v; }, array_keys( $r['counts']['sources'] ), $r['counts']['sources'] ) ) ); ?></p>
				<?php endif; ?>
				<pre class="owc-gl-lines" style="background:#fff;border:1px solid #c3c4c7;padding:10px;max-height:420px;overflow:auto;"><?php echo esc_html( $r['lines'] ? implode( "\n", $r['lines'] ) : 'No changes.' ); ?></pre>
			<?php endif; ?>
		<?php endif; ?>

		<h2>Lists</h2>
		<?php if ( ! $lists ) : ?>
			<p>No lists yet.</p>
		<?php else : ?>
			<table class="widefat striped owc-gl-lists">
				<thead><tr><th>List</th><th>Sources</th><th>Mode</th><th>Last run</th><th></th></tr></thead>
				<tbody>
				<?php foreach ( $lists as $id => $list ) :
					$labels = array();
					foreach ( owc_gl_clean_sources( $list['sources'] ) as $s ) {
						$labels[] = owc_gl_source_label( $s );
					}
					foreach ( array_filter( explode( "\n", $list['patterns'] ) ) as $p ) {
						$labels[] = 'role ' . $p;
					}
					$runs = owc_gl_recent_runs( $id, 1 );
					?>
					<tr>
						<td><strong><?php echo esc_html( $list['address'] ); ?></strong></td>
						<td><?php echo esc_html( implode( ', ', $labels ) ); ?></td>
						<td><?php echo 'live' === $list['mode'] ? '<strong>Live</strong>' : 'Report only'; ?></td>
						<td><?php echo $runs ? esc_html( owc_gl_show_time( $runs[0]->run_at ) . ', ' . $runs[0]->status ) : '&mdash;'; ?></td>
						<td>
							<a class="button" href="<?php echo esc_url( add_query_arg( array( 'page' => OWC_GL_PAGE, 'edit' => $id ), admin_url( 'admin.php' ) ) ); ?>">Edit</a>
							<form method="post" action="<?php echo esc_url( $post_url ); ?>" style="display:inline">
								<?php wp_nonce_field( 'owc_gl_preview' ); ?>
								<input type="hidden" name="action" value="owc_gl_preview" />
								<input type="hidden" name="id" value="<?php echo esc_attr( $id ); ?>" />
								<button class="button">Preview</button>
							</form>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
		<p><a class="button button-primary" href="<?php echo esc_url( add_query_arg( array( 'page' => OWC_GL_PAGE, 'edit' => 'new' ), admin_url( 'admin.php' ) ) ); ?>">Add a list</a></p>

		<?php if ( null !== $edit_id ) {
			owc_gl_render_list_form( 'new' === $edit_id ? null : $edit_id );
		} ?>

		<h2>Recent runs</h2>
		<?php owc_gl_render_runs(); ?>

		<h2>Site settings</h2>
		<form method="post" action="<?php echo esc_url( $post_url ); ?>">
			<?php wp_nonce_field( 'owc_gl_save_settings' ); ?>
			<input type="hidden" name="action" value="owc_gl_save_settings" />
			<table class="form-table" role="presentation">
				<tr><th scope="row"><label for="owc-gl-sender">Report sender</label></th>
					<td><input type="email" id="owc-gl-sender" name="sender" class="regular-text" value="<?php echo esc_attr( $settings['sender'] ); ?>" />
					<p class="description">The owbn.net address reports come from. Each list must accept posts from it.</p></td></tr>
				<tr><th scope="row"><label for="owc-gl-subject">Google admin account</label></th>
					<td><input type="email" id="owc-gl-subject" name="subject" class="regular-text" value="<?php echo esc_attr( $settings['subject'] ); ?>" />
					<p class="description">The owbn.net admin the key acts as. Key file: <?php echo owc_gl_uses_google() ? 'set (OWC_GOOGLE_LINK_KEY_FILE)' : 'not set, so test data is used'; ?>.</p></td></tr>
				<tr><th scope="row">Send reports</th>
					<td><label><input type="checkbox" name="send_reports" value="1" <?php checked( $settings['send_reports'] ); ?> /> Post each run's report to its list</label>
					<p class="description">Off: reports are only kept in the run log here. A stopped run is mailed to this site's Notification Email instead, never to the list.</p></td></tr>
			</table>
			<?php submit_button( 'Save settings' ); ?>
		</form>
	</div>
	<?php
}

/**
 * The add or edit form for a list.
 *
 * @param string|null $id List id, or null for a new list.
 * @return void
 */
function owc_gl_render_list_form( $id ) {
	$list = $id ? owc_gl_get_list( $id ) : owc_gl_list_defaults( array() );
	if ( ! $list ) {
		echo '<p>No such list.</p>';
		return;
	}
	$test = '';
	if ( ! owc_gl_uses_google() && '' !== $list['address'] ) {
		$all  = get_option( owc_option_name( 'google_link_test_members' ), array() );
		$test = is_array( $all ) && isset( $all[ $list['address'] ] ) ? (string) $all[ $list['address'] ] : '';
	}
	?>
	<h2><?php echo $id ? 'Edit ' . esc_html( $list['address'] ) : 'Add a list'; ?></h2>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="owc-gl-list-form">
		<?php wp_nonce_field( 'owc_gl_save_list' ); ?>
		<input type="hidden" name="action" value="owc_gl_save_list" />
		<input type="hidden" name="old_id" value="<?php echo esc_attr( (string) $id ); ?>" />
		<table class="form-table" role="presentation">
			<tr><th scope="row"><label for="owc-gl-address">List address</label></th>
				<td><input type="email" id="owc-gl-address" name="address" class="regular-text" required value="<?php echo esc_attr( $list['address'] ); ?>" placeholder="owbn-st@owbn.net" /></td></tr>
			<tr><th scope="row">Sources</th>
				<td>
				<table class="widefat" style="max-width:640px;">
					<thead><tr><th>Record</th><?php foreach ( owc_gl_email_fields() as $field_label ) : ?><th><?php echo esc_html( $field_label ); ?></th><?php endforeach; ?></tr></thead>
					<tbody>
					<?php foreach ( owc_gl_source_labels() as $key => $label ) :
						$why = owc_gl_source_unavailable( $key );
						?>
						<tr>
							<td><?php echo esc_html( $label ); ?><?php if ( '' !== $why ) : ?><br /><span class="description" style="color:#b32d2e;"><?php echo esc_html( $why ); ?></span><?php endif; ?></td>
							<?php foreach ( array_keys( owc_gl_email_fields() ) as $field ) : ?>
								<td><input type="checkbox" name="sources[]" value="<?php echo esc_attr( $key . ':' . $field ); ?>" aria-label="<?php echo esc_attr( owc_gl_source_label( $key . ':' . $field ) ); ?>" <?php checked( in_array( $key . ':' . $field, $list['sources'], true ) ); ?> /></td>
							<?php endforeach; ?>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
				<p class="description">These read the emails filled in on the records, so everyone listed is included, with or without an owbn account. Private email reaches the person; a public email may be a group (a coordinator's public email is the office address).</p>
				</td></tr>
			<tr><th scope="row">Chronicles</th>
				<td>
					<label><input type="checkbox" name="probationary" value="1" <?php checked( $list['probationary'] ); ?> /> Include probationary chronicles</label><br />
					<label><input type="checkbox" name="satellites" value="1" <?php checked( $list['satellites'] ); ?> /> Include satellites</label><br />
					<label>Genres <input type="text" name="genres" class="regular-text" value="<?php echo esc_attr( $list['genres'] ); ?>" placeholder="blank = every genre" /></label>
					<p class="description">Only Active chronicles count.</p>
				</td></tr>
			<tr><th scope="row"><label for="owc-gl-patterns">Role patterns</label></th>
				<td><textarea id="owc-gl-patterns" name="patterns" rows="3" class="large-text code" placeholder="coordinator/sabbat/**"><?php echo esc_textarea( $list['patterns'] ); ?></textarea>
				<p class="description">One per line. <code>*</code> is one part of a role path, <code>**</code> any number. Role holders are accounts, by their account email.</p></td></tr>
			<tr><th scope="row"><label for="owc-gl-keep">Always keep</label></th>
				<td><textarea id="owc-gl-keep" name="keep" rows="3" class="large-text code"><?php echo esc_textarea( $list['keep'] ); ?></textarea>
				<p class="description">Addresses that stay on the list whatever the sources say. One per line. The list's owners and managers are never touched anyway.</p></td></tr>
			<tr><th scope="row"><label for="owc-gl-mode">Mode</label></th>
				<td><select id="owc-gl-mode" name="mode" onchange="if(this.value==='live'&&!confirm('Live: this list will be changed at the next run. Adds happen at once; a removal happens when someone is a removal two runs in a row. Go live?')){this.value='report';}">
					<option value="report" <?php selected( 'report', $list['mode'] ); ?>>Report only: change nothing, report what would change</option>
					<option value="live" <?php selected( 'live', $list['mode'] ); ?>>Live: change the list</option>
				</select></td></tr>
			<tr><th scope="row"><label for="owc-gl-drop">Drop stop</label></th>
				<td><input type="number" id="owc-gl-drop" name="drop_stop" min="0" max="100" class="small-text" value="<?php echo esc_attr( (string) $list['drop_stop'] ); ?>" />%
				<p class="description">A run changes nothing when fewer people should be on the list than this share of the last run that went through.</p></td></tr>
			<?php if ( ! owc_gl_uses_google() ) : ?>
			<tr><th scope="row"><label for="owc-gl-test">Test members</label></th>
				<td><textarea id="owc-gl-test" name="test_members" rows="5" class="large-text code" placeholder="someone@example.org&#10;listadmin@example.org,owner"><?php echo esc_textarea( $test ); ?></textarea>
				<p class="description">Stands in for the Google list on this site (no key file). One email per line; add <code>,owner</code> or <code>,manager</code> for list admins.</p></td></tr>
			<?php endif; ?>
		</table>
		<?php submit_button( $id ? 'Save list' : 'Add list' ); ?>
	</form>
	<?php if ( $id ) : ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('Delete this list? Its run log stays.');">
			<?php wp_nonce_field( 'owc_gl_delete_list' ); ?>
			<input type="hidden" name="action" value="owc_gl_delete_list" />
			<input type="hidden" name="id" value="<?php echo esc_attr( $id ); ?>" />
			<button class="button button-link-delete">Delete list</button>
		</form>
	<?php endif;
}

/**
 * The run log.
 *
 * @return void
 */
function owc_gl_render_runs() {
	$runs = owc_gl_recent_runs( '', 30 );
	if ( ! $runs ) {
		echo '<p>No runs yet.</p>';
		return;
	}
	echo '<table class="widefat striped owc-gl-runs"><thead><tr><th>When</th><th>List</th><th>Run</th><th>Result</th><th>Report</th><th></th></tr></thead><tbody>';
	foreach ( $runs as $run ) {
		$counts  = json_decode( (string) $run->counts, true );
		$entries = json_decode( (string) $run->entries, true );
		$entries = is_array( $entries ) ? $entries : array();
		$lines   = array();
		$removed = 0;
		foreach ( $entries as $e ) {
			$lines[] = owc_gl_report_line( $e['action'], $e['email'], (array) $e['label'] ) . ( ! empty( $e['error'] ) ? ' (' . $e['error'] . ')' : '' );
			if ( 'REMOVE' === $e['action'] ) {
				$removed++;
			}
		}
		$result = 'stopped' === $run->status ? 'Stopped: ' . $run->reason : ( 'undo' === $run->kind ? $run->reason : sprintf( '%d to add, %d to remove', isset( $counts['add'] ) ? $counts['add'] : 0, isset( $counts['remove'] ) ? $counts['remove'] : 0 ) );
		echo '<tr><td>' . esc_html( owc_gl_show_time( $run->run_at ) ) . '</td><td>' . esc_html( $run->address ) . '</td><td>' . esc_html( $run->kind . ', ' . ( 'live' === $run->mode ? 'live' : 'report only' ) ) . '</td><td>' . esc_html( $result ) . '</td><td>';
		if ( $lines ) {
			echo '<details><summary>' . count( $lines ) . ' lines</summary><pre style="white-space:pre-wrap;margin:6px 0 0;">' . esc_html( implode( "\n", $lines ) ) . '</pre></details>';
		} else {
			echo '&mdash;';
		}
		echo '</td><td>';
		if ( 'live' === $run->mode && 'done' === $run->status && 'undo' !== $run->kind && $removed && ! (int) $run->undone_by ) {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" onsubmit="return confirm(\'Put back the ' . (int) $removed . ' people this run removed?\');">';
			wp_nonce_field( 'owc_gl_undo' );
			echo '<input type="hidden" name="action" value="owc_gl_undo" /><input type="hidden" name="run" value="' . (int) $run->id . '" /><button class="button">Undo removals</button></form>';
		} elseif ( (int) $run->undone_by ) {
			echo 'Undone';
		}
		echo '</td></tr>';
	}
	echo '</tbody></table>';
}
