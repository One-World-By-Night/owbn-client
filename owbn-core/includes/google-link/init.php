<?php
/**
 * OWBN Core — Google Link: keeps owbn.net Google Groups lists in step with this site's records.
 *
 * Switched off by default (OWBN Core > Settings > General). Lists are defined on the site that runs them, from what that site
 * can see. A server cron runs `wp owbn google-link run` at 08:00 and 09:00 UTC; WP-cron is not used.
 *
 * @package OWBNCore
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/logic.php';
require_once __DIR__ . '/store.php';
require_once __DIR__ . '/google.php';
require_once __DIR__ . '/sources.php';
require_once __DIR__ . '/run.php';

if ( is_admin() ) {
	require_once __DIR__ . '/admin.php';
}
if ( defined( 'WP_CLI' ) && WP_CLI ) {
	require_once __DIR__ . '/cli.php';
}
