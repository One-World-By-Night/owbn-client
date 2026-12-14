<?php

/**
 * OAT Client Module
 *
 * Provides OAT user-facing pages (Inbox, Submit, Entry Detail) in owbn-client.
 * Self-guarded by the enable_oat option.
 *
 */

defined( 'ABSPATH' ) || exit;

// Self-guard: only load if OAT module is enabled.
if ( ! get_option( owc_option_name( 'enable_oat' ), false ) ) {
    return;
}

// API layer (local/remote mode switching).
require_once __DIR__ . '/api.php';

// Form field renderer (render, sanitize, validate).
require_once __DIR__ . '/fields.php';

// The summary at the top of a request's page.
require_once __DIR__ . '/entry-summary.php';

// Admin menu and asset enqueue.
require_once __DIR__ . '/admin.php';

// AJAX handlers.
require_once __DIR__ . '/ajax.php';

// Alerts: waiting on you, watched requests changed this week, the email choice.
require_once __DIR__ . '/alerts.php';

// Request-page links to approved custom content open on ccHub for anyone who cannot open the request.
require_once __DIR__ . '/cchub-redirect.php';

// Registry shared shell (used by widget + backend template).
require_once __DIR__ . '/registry-shell.php';

// Help panel on every OAT screen.
require_once __DIR__ . '/help.php';

// Elementor widgets (only when Elementor is active).
if ( did_action( 'elementor/loaded' ) ) {
	require_once __DIR__ . '/elementor/loader.php';
} else {
	add_action( 'elementor/loaded', function() {
		require_once __DIR__ . '/elementor/loader.php';
	} );
}
