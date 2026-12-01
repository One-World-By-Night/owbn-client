<?php

/**
 * OAT Client - Entry Detail Page Controller
 *
 */

defined( 'ABSPATH' ) || exit;

/**
 * Render the OAT entry detail page.
 *
 * @return void
 */
function owc_oat_page_entry() {
    $entry_id = isset( $_GET['entry_id'] ) ? absint( $_GET['entry_id'] ) : 0;
    if ( ! $entry_id ) {
        echo '<div class="wrap"><h1>Entry Not Found</h1></div>';
        return;
    }

    // Show creation success message.
    $created = isset( $_GET['created'] ) && $_GET['created'] === '1';

    // Fetch full entry bundle (local or remote).
    $bundle = owc_oat_get_entry( $entry_id );
    if ( is_array( $bundle ) ) {
        owc_oat_readonly_lookups( $bundle );
    }

    if ( is_wp_error( $bundle ) ) {
        echo '<div class="wrap">';
        echo '<h1>Entry Detail</h1>';
        echo '<div class="notice notice-error"><p>' . esc_html( $bundle->get_error_message() ) . '</p></div>';
        echo '</div>';
        return;
    }

    // Unpack bundle for template.
    $entry             = isset( $bundle['entry'] ) ? $bundle['entry'] : array();
    $meta              = isset( $bundle['meta'] ) ? $bundle['meta'] : array();
    $assignees         = isset( $bundle['assignees'] ) ? $bundle['assignees'] : array();
    $timeline          = isset( $bundle['timeline'] ) ? $bundle['timeline'] : array();
    $changes_note      = isset( $bundle['changes_note'] ) && is_array( $bundle['changes_note'] ) ? $bundle['changes_note'] : null;
    $rules             = isset( $bundle['rules'] ) ? $bundle['rules'] : array();
    $timer             = isset( $bundle['timer'] ) ? $bundle['timer'] : null;
    $bbp_eligible      = isset( $bundle['bbp_eligible'] ) ? $bundle['bbp_eligible'] : false;
    $available_actions = isset( $bundle['available_actions'] ) ? $bundle['available_actions'] : array();
    $is_watching       = isset( $bundle['is_watching'] ) ? $bundle['is_watching'] : false;
    $domain_label      = isset( $bundle['domain_label'] ) ? $bundle['domain_label'] : '';
    $step_label        = isset( $bundle['step_label'] ) ? $bundle['step_label'] : '';
    $user_map          = isset( $bundle['user_map'] ) ? $bundle['user_map'] : array();
    $relationships     = isset( $bundle['relationships'] ) ? $bundle['relationships'] : array( 'children' => array(), 'parents' => array() );

    // Fetch form field definitions for rendering meta in read-only mode.
    $domain_slug   = isset( $entry['domain'] ) ? $entry['domain'] : '';
    $form_slug     = isset( $entry['form_slug'] ) && $entry['form_slug'] ? $entry['form_slug'] : $domain_slug;
    $domain_fields = $form_slug ? owc_oat_get_form_fields( $form_slug, 'submit' ) : array();
    // D2: Fetch review context fields for step-aware rendering in action cards.
    $review_fields = $domain_slug ? owc_oat_get_form_fields( $domain_slug, 'review' ) : array();
    $current_step  = isset( $entry['current_step'] ) ? $entry['current_step'] : '';
    // Details shows what older and imported entries keep on the entry row; Admin Edit keeps the stored meta only.
    $details_meta  = function_exists( 'owc_oat_hydrate_meta_from_entry' ) ? owc_oat_hydrate_meta_from_entry( $meta, $entry, $rules ) : $meta;

    include dirname( __DIR__ ) . '/templates/entry-detail.php';
}
