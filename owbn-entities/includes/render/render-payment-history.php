<?php

/**
 * Payment History on the chronicle detail page of a site that reads its chronicles from another site. That site's
 * chronicle manager draws the section (gateway route chronicles/{slug}/payment-history) and it is printed here after
 * the vote history. Where chronicles are local the chronicle manager adds the section itself, so nothing is added here.
 */

defined('ABSPATH') || exit;

add_filter('owc_chronicle_detail_bottom', 'owc_render_remote_payment_history', 10, 2);
add_filter('style_loader_tag', 'owc_payment_history_dark_tag', 10, 2);

/**
 * Loads the stylesheet that keeps the status colours in dark mode, printed at once when the page head is already out.
 */
function owc_enqueue_payment_history_dark_style(): void
{
    if (!wp_style_is('owc-payment-history-dark', 'registered')) {
        $css = defined('OWC_ENTITIES_CSS_URL') ? OWC_ENTITIES_CSS_URL : '';
        if ('' === $css) {
            return;
        }
        wp_register_style('owc-payment-history-dark', $css . 'owc-payment-history-dark.css', array(), defined('OWC_ENTITIES_VERSION') ? OWC_ENTITIES_VERSION : false);
    }
    wp_enqueue_style('owc-payment-history-dark');
    if (did_action('wp_head')) {
        wp_print_styles('owc-payment-history-dark');
    }
}

/**
 * Marks the dark-mode stylesheet's link with the class wp-dark-mode-ignore, so WP Dark Mode does not rewrite it.
 *
 * @param string $tag    The link tag.
 * @param string $handle The stylesheet handle.
 * @return string
 */
function owc_payment_history_dark_tag($tag, $handle)
{
    if ('owc-payment-history-dark' !== $handle || false !== strpos((string) $tag, 'wp-dark-mode-ignore')) {
        return $tag;
    }
    return preg_replace('/<link /', '<link class="wp-dark-mode-ignore" ', (string) $tag, 1);
}

/**
 * Appends the chronicles site's Payment History section to a chronicle's detail page.
 *
 * @param string $html      Sections added before this one.
 * @param array  $chronicle The chronicle being shown.
 * @return string
 */
function owc_render_remote_payment_history($html, $chronicle): string
{
    $html = (string) $html;
    $slug = is_array($chronicle) ? sanitize_title((string) ($chronicle['slug'] ?? '')) : '';
    if ('' === $slug || !function_exists('owc_get_mode') || 'local' === owc_get_mode('chronicles')) {
        return $html;
    }

    $section = owc_get_remote_payment_history($slug);
    if ('' === $section) {
        return $html;
    }

    owc_enqueue_vote_history_style();
    owc_enqueue_payment_history_dark_style();
    return $html . wp_kses_post($section);
}

/**
 * The Payment History section the chronicles site draws for one chronicle, kept five minutes. '' when it sends none or
 * can't be reached, and that is kept a minute.
 *
 * @param string $slug Chronicle slug.
 * @return string
 */
function owc_get_remote_payment_history(string $slug): string
{
    $cache_key = 'owc_payment_history_' . sanitize_key($slug);
    $cached    = get_transient($cache_key);
    if (false !== $cached) {
        return (string) $cached;
    }

    $data = owc_remote_request(
        owc_get_remote_base('chronicles') . 'chronicles/' . rawurlencode($slug) . '/payment-history',
        owc_get_remote_key('chronicles')
    );
    if (is_wp_error($data) || !isset($data['html']) || !is_string($data['html'])) {
        set_transient($cache_key, '', MINUTE_IN_SECONDS);
        return '';
    }

    set_transient($cache_key, $data['html'], 5 * MINUTE_IN_SECONDS);
    return $data['html'];
}
