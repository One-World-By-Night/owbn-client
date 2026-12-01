<?php
/**
 * OAT Registry — shared HTML shell + JS config.
 *
 * Called by both the Elementor widget and the WP admin template.
 * Outputs the Display Options, tabs, search, content container,
 * CSS, and the oatRegistryConfig JSON that oat-registry.js reads.
 */

defined( 'ABSPATH' ) || exit;

function owc_oat_render_registry_shell( $args = array() ) {
    $detail_base = $args['detail_base'] ?? admin_url( 'admin.php?page=owc-oat-registry-character&character_id=' );
    $first_scope = $args['first_scope'] ?? 'mine';
    $show_search = $args['show_search'] ?? true;
    $embedded    = $args['embedded'] ?? false;
    $tabs        = $args['tabs'] ?? array(
        'mine'           => __( 'My Characters', 'owbn-archivist' ),
        'chronicles'     => __( 'Chronicles', 'owbn-archivist' ),
        'coordinators'   => __( 'Coordinators', 'owbn-archivist' ),
        'decommissioned' => __( 'Decommissioned', 'owbn-archivist' ),
    );

    $ajax_url = admin_url( 'admin-ajax.php' );
    $nonce    = wp_create_nonce( 'owc_oat_nonce' );

    $saved_cols = get_user_meta( get_current_user_id(), 'owc_oat_registry_columns', true );
    if ( ! is_array( $saved_cols ) || empty( $saved_cols ) ) {
        $saved_cols = array( 'character', 'player', 'chronicle', 'status' );
    }

    // Column definitions — all i18n'd.
    $columns = array(
        array( 'key' => 'character',     'dataKey' => 'name',          'label' => __( 'Character', 'owbn-archivist' ),      'mandatory' => true,  'sortType' => 'string' ),
        array( 'key' => 'player',        'dataKey' => 'player',        'label' => __( 'Player Name', 'owbn-archivist' ),    'mandatory' => true,  'sortType' => 'string' ),
        array( 'key' => 'chronicle',     'dataKey' => 'chronicle',     'label' => __( 'Chronicle', 'owbn-archivist' ),      'mandatory' => true,  'sortType' => 'string' ),
        array( 'key' => 'type',          'dataKey' => 'type',          'label' => __( 'Type', 'owbn-archivist' ),           'mandatory' => false, 'sortType' => 'string' ),
        array( 'key' => 'pcnpc',         'dataKey' => 'pcnpc',         'label' => __( 'PC/NPC', 'owbn-archivist' ),        'mandatory' => false, 'sortType' => 'string' ),
        array( 'key' => 'status',        'dataKey' => 'status',        'label' => __( 'Status', 'owbn-archivist' ),         'mandatory' => true,  'sortType' => 'string' ),
        array( 'key' => 'entries',       'dataKey' => 'entries',       'label' => __( 'Entries', 'owbn-archivist' ),        'mandatory' => false, 'sortType' => 'number' ),
        array( 'key' => 'my_entries',    'dataKey' => 'my_entries',    'label' => __( 'My Entries', 'owbn-archivist' ),     'mandatory' => false, 'sortType' => 'number' ),
        array( 'key' => 'last_activity', 'dataKey' => 'last_activity', 'label' => __( 'Last Activity', 'owbn-archivist' ), 'mandatory' => false, 'sortType' => 'number' ),
    );

    $i18n = array(
        'loading'    => __( 'Loading...', 'owbn-archivist' ),
        'searching'  => __( 'Searching...', 'owbn-archivist' ),
        'noSections' => __( 'No sections found.', 'owbn-archivist' ),
        'noChars'    => __( 'No characters.', 'owbn-archivist' ),
        'noResults'  => __( 'No characters found.', 'owbn-archivist' ),
        'required'   => __( 'required', 'owbn-archivist' ),
        'filter'     => __( 'Filter...', 'owbn-archivist' ),
        'connected'      => __( 'Connected to an account', 'owbn-archivist' ),
        'notConnected'   => __( 'Not connected to an account', 'owbn-archivist' ),
    );

    // Enqueue the shared JS.
    $js_url = defined( 'OWC_ARCHIVIST_URL' ) ? OWC_ARCHIVIST_URL . 'includes/oat/assets/js/' : '';
    $version = defined( 'OWC_ARCHIVIST_VERSION' ) ? OWC_ARCHIVIST_VERSION : '1.0.0';
    wp_enqueue_script( 'oat-registry', $js_url . 'oat-registry.js', array(), $version, true );
    wp_enqueue_script( 'oat-claim', $js_url . 'oat-claim.js', array(), $version, true );
    owc_oat_enqueue_account_modal();

    ?>
    <style>
    .oat-registry-section-body.oat-collapsed { display: none; }
    .oat-registry-section-header { user-select: none; }
    .oat-registry-section-header::before { content: '\25B6'; margin-right: 8px; font-size: 0.8em; }
    .oat-registry-section-header.oat-expanded::before { content: '\25BC'; }
    .oat-registry-tab.active, .oat-registry-tab.nav-tab-active { font-weight: bold; }
    .oat-registry-tab { display: inline-block; padding: 8px 16px; border: 1px solid #ddd; border-bottom: none; margin-right: 2px; cursor: pointer; border-radius: 4px 4px 0 0; background: #f7f7f7; text-decoration: none; color: inherit; }
    .oat-registry-loading { padding: 20px; text-align: center; color: #666; }
    .oat-registry-table th[data-sort] { cursor: pointer; user-select: none; white-space: nowrap; }
    .oat-registry-table th[data-sort]:hover { opacity: 0.7; }
    .oat-registry-table th[data-sort]::after { content: ' \2195'; font-size: 0.7em; opacity: 0.4; }
    .oat-registry-table th[data-sort].sort-asc::after { content: ' \2191'; opacity: 1; }
    .oat-registry-table th[data-sort].sort-desc::after { content: ' \2193'; opacity: 1; }
    .oat-display-opts { border: 1px solid #ddd; border-radius: 4px; margin-bottom: 10px; }
    .oat-display-opts summary { padding: 8px 12px; cursor: pointer; font-size: 13px; font-weight: 600; }
    .oat-display-opts-inner { padding: 8px 12px; display: flex; flex-wrap: wrap; gap: 8px 16px; font-size: 13px; }
    .oat-col-mandatory { opacity: 0.6; }
    .oat-claim { border: 1px solid #ddd; border-radius: 4px; margin-bottom: 10px; }
    .oat-claim summary { padding: 8px 12px; cursor: pointer; font-size: 13px; font-weight: 600; }
    .oat-claim-body { padding: 8px 12px 12px; font-size: 13px; }
    .oat-claim-form { display: flex; flex-wrap: wrap; gap: 8px; margin: 8px 0; align-items: center; }
    .oat-claim-form input[type="text"] { flex: 1; min-width: 200px; max-width: 320px; }
    .oat-claim-results { list-style: none; margin: 0; padding: 0; }
    .oat-claim-results li { display: flex; flex-wrap: wrap; gap: 4px 12px; align-items: center; justify-content: space-between; padding: 6px 0; border-bottom: 1px solid #eee; }
    .oat-claim-message { margin: 8px 0 0; }
    .oat-claim-message.oat-claim-error { color: #b32d2e; }
    .oat-claim-message.oat-claim-ok { color: #1a7f37; }
    </style>

    <div class="oat-registry-widget">
        <details class="oat-display-opts">
            <summary><?php esc_html_e( 'Display Options', 'owbn-archivist' ); ?></summary>
            <div class="oat-display-opts-inner" id="oat-col-toggles"></div>
        </details>

        <div class="oat-registry-header">
            <?php if ( ! $embedded ) : ?>
                <h3><?php esc_html_e( 'Registry', 'owbn-archivist' ); ?></h3>
            <?php endif; ?>
            <?php if ( count( $tabs ) > 1 ) : ?>
                <nav class="oat-registry-tabs" style="margin:8px 0;border-bottom:1px solid #ddd;">
                    <?php foreach ( $tabs as $tab_key => $tab_label ) : ?>
                        <a href="#" class="oat-registry-tab" data-scope="<?php echo esc_attr( $tab_key ); ?>"><?php echo esc_html( $tab_label ); ?></a>
                    <?php endforeach; ?>
                </nav>
            <?php endif; ?>
            <div style="display:flex;gap:12px;flex-wrap:wrap;margin:8px 0;align-items:center;">
                <?php if ( $show_search ) : ?>
                    <input type="text" class="oat-registry-search" placeholder="<?php esc_attr_e( 'Search characters...', 'owbn-archivist' ); ?>" style="flex:1;min-width:200px;max-width:300px;">
                <?php endif; ?>
                <button type="button" class="oat-registry-clear" style="padding:4px 12px;cursor:pointer;border:1px solid #ccc;border-radius:4px;background:#fff;"><?php esc_html_e( 'Clear', 'owbn-archivist' ); ?></button>
            </div>
        </div>
        <details class="oat-claim">
            <summary><?php esc_html_e( 'Connect a character', 'owbn-archivist' ); ?></summary>
            <div class="oat-claim-body">
                <p><?php esc_html_e( "Missing one of your characters? Type part of its name. We email a link to the address on that character's sheet. Open it within 48 hours and press the button on the page to connect the character to your account.", 'owbn-archivist' ); ?></p>
                <div class="oat-claim-form">
                    <input type="text" class="oat-claim-term" autocomplete="off" aria-label="<?php esc_attr_e( 'Character name', 'owbn-archivist' ); ?>" placeholder="<?php esc_attr_e( 'Character name', 'owbn-archivist' ); ?>">
                    <button type="button" class="oat-claim-search button"><?php esc_html_e( 'Find', 'owbn-archivist' ); ?></button>
                </div>
                <ul class="oat-claim-results"></ul>
                <p class="oat-claim-message" aria-live="polite"></p>
            </div>
        </details>
        <div class="oat-registry-content"></div>
    </div>

    <script>
    window.oatClaimConfig = <?php echo wp_json_encode( array(
        'ajaxUrl' => $ajax_url,
        'nonce'   => $nonce,
        'i18n'    => array(
            'tooShort' => __( "Type at least 3 letters of the character's name.", 'owbn-archivist' ),
            'searching' => __( 'Searching...', 'owbn-archivist' ),
            'none'     => __( 'No character matches that name that can be connected this way. A character with no email on its sheet, or one whose email already belongs to an account, cannot be. Ask the Web Team.', 'owbn-archivist' ),
            'send'     => __( 'Email me the link', 'owbn-archivist' ),
            'sending'  => __( 'Sending...', 'owbn-archivist' ),
            'sent'     => __( "A link was sent to the email on that character's sheet. Open it within 48 hours and press the button. If you no longer have that email, ask the Web Team.", 'owbn-archivist' ),
            'failed'   => __( 'Something went wrong. Try again in a moment.', 'owbn-archivist' ),
        ),
    ) ); ?>;
    window.oatRegistryConfig = <?php echo wp_json_encode( array(
        'ajaxUrl'    => $ajax_url,
        'nonce'      => $nonce,
        'detailBase' => $detail_base,
        'firstScope' => $first_scope,
        'columns'    => $columns,
        'activeCols' => $saved_cols,
        'i18n'       => $i18n,
    ) ); ?>;
    </script>
    <?php
}

/**
 * The account a character is linked to, with search, "Use the Player Email" and Unlink.
 * Used by the wp-admin character screen and the front-end Registry Detail widget; the
 * behaviour is in assets/js/oat-account-link.js and the choice saves with the form.
 *
 * @param int    $wp_user_id Linked archivist account id, 0 when none.
 * @param string $label      "Name (email)" of the linked account, from the character payload.
 * @return void
 */
function owc_oat_render_account_link( $wp_user_id, $label ) {
	$wp_user_id = (int) $wp_user_id;
	wp_enqueue_script( 'owc-oat-account-link' );
	?>
	<div class="oat-account-link">
		<input type="hidden" name="wp_user_id" class="oat-account-id" value="<?php echo esc_attr( $wp_user_id ); ?>">
		<div class="oat-account-row">
			<strong><?php esc_html_e( 'Currently linked:', 'owbn-archivist' ); ?></strong>
			<span class="oat-account-current"><?php echo $wp_user_id ? esc_html( $label ) : '<em>' . esc_html__( 'Not linked', 'owbn-archivist' ) . '</em>'; ?></span>
			<button type="button" class="button button-small oat-account-unlink" style="margin-left:4px;<?php echo $wp_user_id ? '' : 'display:none;'; ?>"><?php esc_html_e( 'Unlink', 'owbn-archivist' ); ?></button>
		</div>
		<div class="oat-account-find" style="margin-top:6px;">
			<input type="text" class="regular-text oat-account-search" autocomplete="off" aria-label="<?php esc_attr_e( 'Find an account', 'owbn-archivist' ); ?>" placeholder="<?php esc_attr_e( 'Name, email, login or role path…', 'owbn-archivist' ); ?>">
			<button type="button" class="button button-small oat-account-by-email"><?php esc_html_e( 'Use the Player Email', 'owbn-archivist' ); ?></button>
		</div>
		<p class="oat-account-message description" aria-live="polite"></p>
		<p class="description"><?php esc_html_e( 'Links this character to an account, so it shows under My Characters for that person. Choosing an account fills in Player Name when it is empty, and Player Email too when you searched by the whole address.', 'owbn-archivist' ); ?></p>
	</div>
	<?php
}
