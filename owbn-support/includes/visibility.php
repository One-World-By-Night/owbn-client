<?php
/**
 * OWBN Support — ticket list visibility
 *
 * Awesome Support limits an agent's wp-admin ticket list to tickets assigned to them, except on the Trash view,
 * which it leaves unfiltered. This applies the same assigned-only filter there.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'pre_get_posts', 'owbn_support_hide_others_trashed_tickets', 11 );

function owbn_support_hide_others_trashed_tickets( $query ) {
    if ( ! is_admin() || ! $query->is_main_query() ) {
        return;
    }
    if ( ! function_exists( 'wpas_ticket_listing_assignee_meta_query_args' ) ) {
        return;
    }

    $post_type   = isset( $_GET['post_type'] ) ? sanitize_text_field( wp_unslash( $_GET['post_type'] ) ) : '';
    $post_status = isset( $_GET['post_status'] ) ? sanitize_text_field( wp_unslash( $_GET['post_status'] ) ) : '';
    if ( 'ticket' !== $post_type || 'trash' !== $post_status ) {
        return;
    }

    $assigned_only = wpas_ticket_listing_assignee_meta_query_args( get_current_user_id() );
    if ( empty( $assigned_only ) ) {
        return;
    }

    $meta_query = $query->get( 'meta_query' );
    if ( ! is_array( $meta_query ) ) {
        $meta_query = array_filter( (array) $meta_query );
    }
    $meta_query[] = $assigned_only;
    $query->set( 'meta_query', $meta_query );
}
