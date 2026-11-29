<?php

/**
 * Chronicle History: the Historian's read-only view of approved Chronicle Reports.
 *
 * Shows a report's chronicle, submitted date, dates of games played and the seven in-character sections, and nothing
 * else: no staff, submitter, attendance, disciplinary, plot-help or review fields. Read only; it offers no export and
 * changes no entry.
 *
 * Open to exec/historian/coordinator, the global report roles and site administrators.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Returns the in-character sections the Historian may read, as meta key => label. Every other report field stays out of this view.
 *
 * @return array<string,string>
 */
function owc_oat_history_fields() {
    return array(
        'major_plots'                => 'Major plots that happened in the chronicle',
        'ic_events_other_chronicles' => 'In-character (IC) events that may affect other chronicles or territory',
        'ic_events_attention'        => 'In-character events that may gain Regional or National attention',
        'political_changes'          => 'Major Political Changes within the Chronicle',
        'masquerade_breaches'        => 'Noticeable Masquerade/Veil breaches',
        'fame_actions'               => 'Fame x5 level actions',
        'prominent_deaths'           => 'Death or Administrative Removal of Prominent Characters within the Chronicle',
    );
}

/**
 * Whether the signed-in user may open Chronicle History: a site administrator, a global report role, or exec/historian/coordinator.
 *
 * @return bool
 */
function owc_oat_history_can_read() {
    if ( ! is_user_logged_in() ) {
        return false;
    }
    if ( current_user_can( 'manage_options' ) ) {
        return true;
    }
    $scope = owc_oat_reports_user_scope();
    if ( ! empty( $scope['is_global'] ) ) {
        return true;
    }
    $roles = function_exists( 'owc_oat_get_user_asc_roles' ) ? owc_oat_get_user_asc_roles( get_current_user_id() ) : array();
    foreach ( (array) $roles as $role ) {
        if ( preg_match( '#^exec/historian/coordinator$#i', (string) $role ) ) {
            return true;
        }
    }
    return false;
}

/**
 * Returns a report's dates of games played as plain text, one date per line.
 *
 * @param mixed $raw Stored game_dates value.
 * @return string
 */
function owc_oat_history_dates_text( $raw ) {
    $text = preg_replace( '#<br\s*/?>#i', "\n", (string) $raw );
    $text = str_replace( '\\n', "\n", wp_strip_all_tags( $text ) );
    return trim( preg_replace( '/\R+/', "\n", $text ) );
}

/**
 * Returns the approved Chronicle Reports, newest first, with their dates of games played and how many in-character sections have text.
 *
 * @param string $chronicle Chronicle slug to narrow to, or '' for every chronicle.
 * @return array Rows with id, chronicle_slug, created_at, game_dates, ic_filled.
 */
function owc_oat_history_rows( $chronicle = '' ) {
    global $wpdb;
    $prefix = $wpdb->prefix;
    $keys   = array_keys( owc_oat_history_fields() );
    $marks  = implode( ',', array_fill( 0, count( $keys ), '%s' ) );
    $args   = $keys;
    $only   = '';
    if ( '' !== $chronicle ) {
        $only   = ' AND e.chronicle_slug = %s';
        $args[] = $chronicle;
    }
    $sql    = "SELECT e.id, e.chronicle_slug, e.created_at, m_dates.meta_value AS game_dates,
                      (SELECT COUNT(*) FROM {$prefix}oat_entry_meta m_ic WHERE m_ic.entry_id = e.id AND m_ic.meta_key IN ({$marks}) AND TRIM(m_ic.meta_value) <> '') AS ic_filled
               FROM {$prefix}oat_entries e
               LEFT JOIN {$prefix}oat_entry_meta m_dates ON e.id = m_dates.entry_id AND m_dates.meta_key = 'game_dates'
               WHERE e.domain = 'chronicle_actions' AND e.form_slug = 'ca_reporting' AND e.status = 'approved'{$only}
               ORDER BY e.created_at DESC, e.id DESC";
    return $wpdb->get_results( $wpdb->prepare( $sql, $args ) );
}

/**
 * Returns one approved Chronicle Report's chronicle, date, games played and in-character sections, or null when there is no such approved report.
 *
 * @param int $id Entry id.
 * @return array|null Keys id, chronicle_slug, created_at, game_dates, sections (meta key => text, only those with text).
 */
function owc_oat_history_report( $id ) {
    global $wpdb;
    $prefix = $wpdb->prefix;
    $entry  = $wpdb->get_row( $wpdb->prepare(
        "SELECT id, chronicle_slug, created_at FROM {$prefix}oat_entries WHERE id = %d AND domain = 'chronicle_actions' AND form_slug = 'ca_reporting' AND status = 'approved'",
        (int) $id
    ) );
    if ( ! $entry ) {
        return null;
    }
    $keys  = array_merge( array( 'game_dates' ), array_keys( owc_oat_history_fields() ) );
    $marks = implode( ',', array_fill( 0, count( $keys ), '%s' ) );
    $metas = $wpdb->get_results( $wpdb->prepare(
        "SELECT meta_key, meta_value FROM {$prefix}oat_entry_meta WHERE entry_id = %d AND meta_key IN ({$marks})",
        array_merge( array( (int) $entry->id ), $keys )
    ) );
    $by_key = array();
    foreach ( (array) $metas as $m ) {
        $by_key[ $m->meta_key ] = (string) $m->meta_value;
    }
    $sections = array();
    foreach ( array_keys( owc_oat_history_fields() ) as $key ) {
        if ( isset( $by_key[ $key ] ) && '' !== trim( wp_strip_all_tags( $by_key[ $key ] ) ) ) {
            $sections[ $key ] = $by_key[ $key ];
        }
    }
    return array(
        'id'             => (int) $entry->id,
        'chronicle_slug' => (string) $entry->chronicle_slug,
        'created_at'     => $entry->created_at,
        'game_dates'     => isset( $by_key['game_dates'] ) ? $by_key['game_dates'] : '',
        'sections'       => $sections,
    );
}

/**
 * Link to Chronicle History: the list, or one report.
 *
 * @param int $id Entry id, or 0 for the list.
 * @return string
 */
function owc_oat_history_url( $id = 0 ) {
    $url = admin_url( 'admin.php?page=owc-oat-reports&report=chronicle_history' );
    return $id ? $url . '&report_id=' . (int) $id : $url;
}

/**
 * Prints Chronicle History: one report when report_id is given, otherwise the chronicles with their reports.
 *
 * @return void
 */
function owc_oat_history_render() {
    if ( ! owc_oat_history_can_read() ) {
        echo '<p>You do not have permission to read the chronicle history.</p>';
        return;
    }
    $report_id = isset( $_GET['report_id'] ) ? absint( $_GET['report_id'] ) : 0;
    if ( $report_id ) {
        owc_oat_history_render_report( $report_id );
        return;
    }
    owc_oat_history_render_list();
}

/**
 * Prints the approved reports grouped by chronicle, with a filter box.
 *
 * @return void
 */
function owc_oat_history_render_list() {
    echo '<h2>Chronicle History</h2>';
    echo '<p style="color:#666;font-size:13px;">Approved chronicle reports, read only. Each shows the games played and the in-character sections, nothing else. Click a chronicle to see its reports, newest first.</p>';
    $rows = owc_oat_history_rows();
    if ( empty( $rows ) ) {
        echo '<p>No approved chronicle reports.</p>';
        return;
    }
    $index  = owc_oat_chronicle_report_index();
    $groups = array();
    foreach ( $rows as $r ) {
        $groups[ (string) $r->chronicle_slug ][] = $r;
    }
    $ordered = array();
    foreach ( $groups as $slug => $reports_for ) {
        $ordered[] = array( 'slug' => $slug, 'meta' => owc_oat_chronicle_report_meta( $slug, $index ), 'rows' => $reports_for );
    }
    usort( $ordered, function ( $a, $b ) {
        if ( $a['meta']['known'] !== $b['meta']['known'] ) {
            return $a['meta']['known'] ? -1 : 1;
        }
        return strnatcasecmp( $a['meta']['label'], $b['meta']['label'] );
    } );
    $total = count( $ordered );
    echo '<p><input type="search" id="oat-ch-filter" placeholder="Filter chronicles…" style="width:320px;max-width:100%;" autocomplete="off"> ';
    echo '<span id="oat-ch-count" style="color:#666;white-space:nowrap;">' . esc_html( sprintf( _n( '%d chronicle', '%d chronicles', $total, 'owbn-archivist' ), $total ) ) . '</span></p>';
    echo '<div id="oat-ch-list">';
    foreach ( $ordered as $g ) {
        $count  = count( $g['rows'] );
        $latest = owc_oat_chronicle_report_date( $g['rows'][0]->created_at );
        echo '<details class="oat-ch-chronicle" data-search="' . esc_attr( $g['meta']['search'] ) . '" style="border:1px solid #dcdcde;border-radius:4px;margin:0 0 6px;background:#fff;">';
        echo '<summary style="cursor:pointer;padding:8px 12px;"><strong>' . esc_html( $g['meta']['label'] ) . '</strong>';
        echo ' <span style="color:#666;">— ' . esc_html( sprintf( _n( '%d report', '%d reports', $count, 'owbn-archivist' ), $count ) ) . ', latest ' . esc_html( $latest ) . '</span></summary>';
        echo '<table class="widefat striped" style="border:0;border-top:1px solid #dcdcde;"><thead><tr><th>Submitted</th><th>Games Played</th><th style="text-align:right;">In-character sections</th></tr></thead><tbody>';
        foreach ( $g['rows'] as $r ) {
            $dates = str_replace( "\n", ', ', owc_oat_history_dates_text( $r->game_dates ) );
            if ( strlen( $dates ) > 60 ) {
                $dates = substr( $dates, 0, 57 ) . '…';
            }
            echo '<tr>';
            echo '<td><a href="' . esc_url( owc_oat_history_url( (int) $r->id ) ) . '">' . esc_html( owc_oat_chronicle_report_date( $r->created_at ) ) . '</a></td>';
            echo '<td>' . esc_html( $dates ?: '—' ) . '</td>';
            echo '<td style="text-align:right;">' . esc_html( (int) $r->ic_filled . ' of ' . count( owc_oat_history_fields() ) ) . '</td>';
            echo '</tr>';
        }
        echo '</tbody></table></details>';
    }
    echo '</div>';
    echo '<p id="oat-ch-none" style="display:none;">No chronicles match that filter.</p>';
    ?>
    <script>
    (function () {
        var input = document.getElementById('oat-ch-filter');
        var items = document.querySelectorAll('#oat-ch-list .oat-ch-chronicle');
        var count = document.getElementById('oat-ch-count');
        var none = document.getElementById('oat-ch-none');
        input.addEventListener('input', function () {
            var words = input.value.toLowerCase().split(/\s+/).filter(Boolean);
            var shown = 0;
            items.forEach(function (el) {
                var text = el.getAttribute('data-search');
                var match = words.every(function (w) { return text.indexOf(w) !== -1; });
                el.style.display = match ? '' : 'none';
                if (match) { shown++; }
            });
            count.textContent = shown + (shown === 1 ? ' chronicle' : ' chronicles');
            none.style.display = shown ? 'none' : '';
        });
    })();
    </script>
    <?php
}

/**
 * Prints one approved report: chronicle, date, games played and its in-character sections.
 *
 * @param int $id Entry id.
 * @return void
 */
function owc_oat_history_render_report( $id ) {
    $report = owc_oat_history_report( $id );
    echo '<p><a href="' . esc_url( owc_oat_history_url() ) . '">&larr; All chronicles</a></p>';
    if ( ! $report ) {
        echo '<p>That report is not available.</p>';
        return;
    }
    $index = owc_oat_chronicle_report_index();
    $meta  = owc_oat_chronicle_report_meta( $report['chronicle_slug'], $index );
    echo '<h2>' . esc_html( $meta['label'] ) . '</h2>';
    echo '<p style="color:#666;">Report submitted ' . esc_html( owc_oat_chronicle_report_date( $report['created_at'] ) ) . '</p>';

    $dates = owc_oat_history_dates_text( $report['game_dates'] );
    echo '<h3>Dates of games played</h3>';
    echo '<p>' . ( '' !== $dates ? nl2br( esc_html( $dates ) ) : '—' ) . '</p>';

    if ( empty( $report['sections'] ) ) {
        echo '<p>This report has nothing in its in-character sections.</p>';
    }
    foreach ( owc_oat_history_fields() as $key => $label ) {
        if ( ! isset( $report['sections'][ $key ] ) ) {
            continue;
        }
        $value      = $report['sections'][ $key ];
        $has_blocks = preg_match( '/<(p|div|br|ul|ol|h[1-6])\b/i', $value );
        echo '<h3>' . esc_html( $label ) . '</h3>';
        echo '<div style="background:#fff;border:1px solid #dcdcde;border-radius:4px;padding:8px 14px;max-width:900px;">';
        echo $has_blocks ? wp_kses_post( $value ) : nl2br( wp_kses_post( $value ) );
        echo '</div>';
    }

    $siblings = owc_oat_history_rows( $report['chronicle_slug'] );
    if ( count( $siblings ) > 1 ) {
        echo '<h3>Other reports from this chronicle</h3><p>';
        $links = array();
        foreach ( $siblings as $r ) {
            $date = esc_html( $r->created_at ? wp_date( 'M j, Y', (int) $r->created_at ) : '—' );
            $links[] = (int) $r->id === $report['id'] ? '<strong>' . $date . '</strong>' : '<a href="' . esc_url( owc_oat_history_url( (int) $r->id ) ) . '">' . $date . '</a>';
        }
        echo implode( ' · ', $links ) . '</p>';
    }
}
