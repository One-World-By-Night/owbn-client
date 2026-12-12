<?php
/**
 * OWBN Core — Google Link: WP-CLI commands.
 *
 *   wp owbn google-link run [--now]          The daily run (the server cron calls it at 08:00 and 09:00 UTC).
 *   wp owbn google-link lists                The lists on this site.
 *   wp owbn google-link preview <address> [--counts]
 *   wp owbn google-link save --address=<a> [--sources=<role:field,...>] [--patterns=<p,...>] [--keep=<e,...>]
 *                            [--mode=report|live] [--drop-stop=<n>] [--[no-]probationary] [--[no-]satellites] [--genres=<g,...>]
 *                            [--test-members=<file>]
 *   wp owbn google-link delete <address>
 *
 * @package OWBNCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Keeps owbn.net Google Groups lists in step with this site's records.
 */
class OWC_Google_Link_CLI {

	/**
	 * The daily run: each list once per Eastern day, in the 4 AM Eastern hour.
	 *
	 * [--now]
	 * : Run every list now, whatever the time and whether it ran today.
	 */
	public function run( $args, $assoc ) {
		foreach ( owc_gl_run_scheduled( ! empty( $assoc['now'] ) ) as $line ) {
			WP_CLI::log( $line );
		}
	}

	/**
	 * The lists on this site.
	 */
	public function lists( $args, $assoc ) {
		if ( ! owc_gl_enabled() ) {
			WP_CLI::warning( 'Google Link is switched off on this site.' );
		}
		WP_CLI::log( owc_gl_uses_google() ? 'Google: key file set.' : 'Google: no key file, test data.' );
		if ( ! owc_gl_lists() ) {
			WP_CLI::log( 'No lists on this site.' );
		}
		foreach ( owc_gl_lists() as $list ) {
			$sources = array_map( 'owc_gl_source_label', owc_gl_clean_sources( $list['sources'] ) );
			foreach ( array_filter( explode( "\n", $list['patterns'] ) ) as $p ) {
				$sources[] = 'role ' . $p;
			}
			WP_CLI::log( sprintf( '%s [%s] drop stop %d%%: %s', $list['address'], $list['mode'], $list['drop_stop'], implode( '; ', $sources ) ) );
		}
	}

	/**
	 * What a run would do now; changes nothing.
	 *
	 * <address>
	 * : The list address.
	 *
	 * [--counts]
	 * : Counts only, no report lines.
	 */
	public function preview( $args, $assoc ) {
		$r = owc_gl_run_list( owc_gl_list_id( $args[0] ), 'preview' );
		if ( is_wp_error( $r ) ) {
			WP_CLI::error( $r->get_error_message() );
		}
		if ( 'stopped' === $r['status'] ) {
			WP_CLI::log( 'STOPPED: ' . $r['reason'] );
		} else {
			WP_CLI::log( sprintf( 'should be %d; on the list %d; add %d; remove %d; owners/managers left alone %d', $r['counts']['should'], $r['counts']['members'], $r['counts']['add'], $r['counts']['remove'], $r['counts']['admins'] ) );
		}
		foreach ( isset( $r['counts']['sources'] ) ? (array) $r['counts']['sources'] : array() as $k => $v ) {
			WP_CLI::log( '  ' . $k . ': ' . $v );
		}
		if ( empty( $assoc['counts'] ) ) {
			foreach ( $r['lines'] as $line ) {
				WP_CLI::log( $line );
			}
		}
	}

	/**
	 * Adds a list, or changes one: a change keeps every option not given.
	 *
	 * --address=<address>
	 * : The list address.
	 *
	 * [--sources=<sources>]
	 * : Comma-separated role:field, e.g. chronicle_hst:actual,chronicle_ast:actual,coordinator:display.
	 *
	 * [--patterns=<patterns>]
	 * : Comma-separated role patterns.
	 *
	 * [--keep=<emails>]
	 * : Comma-separated addresses always kept.
	 *
	 * [--mode=<mode>]
	 * : report (default) or live.
	 *
	 * [--drop-stop=<n>]
	 * : Percent, default 90.
	 *
	 * [--[no-]probationary]
	 * : Take in probationary chronicles (default) or leave them out.
	 *
	 * [--[no-]satellites]
	 * : Take in satellites (default) or leave them out.
	 *
	 * [--genres=<genres>]
	 * : Comma-separated genres; blank = all.
	 *
	 * [--test-members=<file>]
	 * : On a site with no key file: a file of test members, one "email[,owner|manager]" per line.
	 */
	public function save( $args, $assoc ) {
		$address = owc_gl_norm_email( isset( $assoc['address'] ) ? $assoc['address'] : '' );
		if ( '' === $address ) {
			WP_CLI::error( '--address is not an email.' );
		}
		$old  = owc_gl_get_list( owc_gl_list_id( $address ) );
		$base = $old ? $old : owc_gl_list_defaults( array( 'address' => $address ) );
		// A change starts from the saved list: only the options given are changed.
		$sources  = isset( $assoc['sources'] ) ? owc_gl_clean_sources( explode( ',', (string) $assoc['sources'] ) ) : owc_gl_clean_sources( (array) $base['sources'] );
		$patterns = isset( $assoc['patterns'] ) ? owc_asc_parse_patterns( (string) $assoc['patterns'] ) : array_values( array_filter( explode( "\n", (string) $base['patterns'] ) ) );
		if ( ! $sources && ! $patterns ) {
			WP_CLI::error( 'Give --sources or --patterns.' );
		}
		$keep = array_values( array_filter( explode( "\n", (string) $base['keep'] ) ) );
		if ( isset( $assoc['keep'] ) ) {
			$keep = array();
			foreach ( explode( ',', (string) $assoc['keep'] ) as $e ) {
				if ( '' !== owc_gl_norm_email( $e ) ) {
					$keep[] = owc_gl_norm_email( $e );
				}
			}
		}
		$raw = null;
		if ( isset( $assoc['test-members'] ) ) {
			if ( owc_gl_uses_google() ) {
				WP_CLI::error( 'This site has a Google key file; test members are not used here.' );
			}
			$file = (string) $assoc['test-members'];
			$raw  = is_readable( $file ) ? file_get_contents( $file ) : false;
			if ( false === $raw ) {
				WP_CLI::error( 'Cannot read the test members file.' );
			}
		}
		$mode = isset( $assoc['mode'] ) ? (string) $assoc['mode'] : $base['mode'];
		owc_gl_save_list( array(
			'address'      => $address,
			'sources'      => $sources,
			'probationary' => isset( $assoc['probationary'] ) ? false !== $assoc['probationary'] : (bool) $base['probationary'],
			'satellites'   => isset( $assoc['satellites'] ) ? false !== $assoc['satellites'] : (bool) $base['satellites'],
			'genres'       => isset( $assoc['genres'] ) ? sanitize_text_field( $assoc['genres'] ) : $base['genres'],
			'patterns'     => implode( "\n", $patterns ),
			'keep'         => implode( "\n", $keep ),
			'mode'         => 'live' === $mode ? 'live' : 'report',
			'drop_stop'    => isset( $assoc['drop-stop'] ) ? max( 0, min( 100, (int) $assoc['drop-stop'] ) ) : (int) $base['drop_stop'],
		) );
		if ( null !== $raw ) {
			$all             = get_option( owc_option_name( 'google_link_test_members' ), array() );
			$all             = is_array( $all ) ? $all : array();
			$all[ $address ] = sanitize_textarea_field( $raw );
			update_option( owc_option_name( 'google_link_test_members' ), $all, false );
		}
		WP_CLI::success( 'Saved ' . $address . ( $old ? ' (changed)' : ' (new)' ) . '.' );
	}

	/**
	 * Deletes a list (its run log stays).
	 *
	 * <address>
	 * : The list address.
	 */
	public function delete( $args, $assoc ) {
		$id = owc_gl_list_id( $args[0] );
		if ( ! owc_gl_get_list( $id ) ) {
			WP_CLI::error( 'No such list.' );
		}
		owc_gl_delete_list( $id );
		WP_CLI::success( 'Deleted.' );
	}
}

WP_CLI::add_command( 'owbn google-link', 'OWC_Google_Link_CLI' );
