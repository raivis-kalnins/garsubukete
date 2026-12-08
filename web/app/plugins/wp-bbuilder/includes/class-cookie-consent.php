<?php
if (!defined('ABSPATH')) exit;

final class WPBB_Cookie_Consent {
    private static $instance = null;

    public static function instance() {
        if (self::$instance === null) self::$instance = new self();
        return self::$instance;
    }

    private function __construct() {
        add_action('wp_head', [$this, 'maybe_output_google_analytics'], 1);
        add_action('wp_footer', [$this, 'render_banner'], 100);
        add_action('wp_enqueue_scripts', [$this, 'assets']);
    }

    public function assets() {
        if (wpbb_get_option('cookie_consent_enabled', 0)) {
            $stylesheet = 'assets/cookie-consent.css';
            wp_enqueue_style('wpbb-cookie-consent', WPBB_PLUGIN_URL . $stylesheet, [], (string) filemtime(WPBB_PLUGIN_DIR . $stylesheet));
        }

        $script = WPBB_PLUGIN_DIR . 'assets/cookie-consent.js';
        wp_enqueue_script('wpbb-cookie-consent', WPBB_PLUGIN_URL . 'assets/cookie-consent.js', [], (string) filemtime($script), true);
        wp_add_inline_script('wpbb-cookie-consent', 'window.wpbbCookieConsent = ' . wp_json_encode([
            'enabled' => (bool) wpbb_get_option('cookie_consent_enabled', 0),
        ]) . ';', 'before');
    }

    public function maybe_output_google_analytics() {
        if (!wpbb_get_option('google_analytics_enabled', 0)) return;
        $code = trim((string) wpbb_get_option('google_analytics_head', ''));
        if (!$code) return;
        if (wpbb_get_option('cookie_consent_enabled', 0)) {
            $encoded_code = wp_json_encode($code, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
            if (!is_string($encoded_code)) {
                error_log('BBuilder: Unable to encode consent-gated analytics code.');
                return;
            }
            echo '<script id="wpbb-analytics-code" type="application/json">' . $encoded_code . '</script>';
            return;
        }
        echo $code; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }

    public static function translation_fields(): array {
        return [
            'cookie_consent_text' => __('Banner text', 'wp-bbuilder'),
            'cookie_accept_text' => __('Accept button text', 'wp-bbuilder'),
            'cookie_reject_text' => __('Reject button text', 'wp-bbuilder'),
            'cookie_policy_label' => __('Policy link text', 'wp-bbuilder'),
        ];
    }

    private function banner_text(string $key, string $fallback): string {
        $language = function_exists('pll_current_language') ? pll_current_language('slug') : false;
        $translations = wpbb_get_option('cookie_translations', []);
        $translated = $language ? ($translations[$language][$key] ?? '') : '';

        return $translated !== '' ? $translated : apply_filters('wpbb_' . $key, wpbb_get_option($key, $fallback));
    }

    public function render_banner() {
        if (!wpbb_get_option('cookie_consent_enabled', 0)) return;

        $text = $this->banner_text('cookie_consent_text', 'We use cookies to improve your experience.');
        $accept = $this->banner_text('cookie_accept_text', 'Accept');
        $reject = $this->banner_text('cookie_reject_text', 'Reject');
        $policy = apply_filters('wpbb_cookie_policy_url', wpbb_get_option('cookie_policy_url', ''));
        $policy_label = $this->banner_text('cookie_policy_label', __('Policy', 'wp-bbuilder'));
        $position = wpbb_get_option('cookie_position', 'bottom') === 'top' ? 'top' : 'bottom';
        $pos_style = 'left:0;right:0;margin-inline:auto;width:var(--wpbb-cookie-width, calc(100% - 40px));' . $position . ':var(--wpbb-cookie-edge-offset, 20px);';

        $bg = wpbb_get_option('cookie_bg', '#111827');
        $text_color = wpbb_get_option('cookie_text_color', '#ffffff');
        $btn_bg = wpbb_get_option('cookie_button_bg', '#15803d');
        $btn_text = wpbb_get_option('cookie_button_text', '#ffffff');

        echo '<div class="wpbb-cookie-consent" data-wpbb-cookie-banner="1" data-position="' . esc_attr($position) . '" style="' . esc_attr($pos_style) . 'background:' . esc_attr($bg) . ';color:' . esc_attr($text_color) . ';">';
        echo '<div class="wpbb-cookie-consent__text">' . esc_html($text) . '</div>';
        echo '<div class="wpbb-cookie-consent__actions">';
        if ($policy) {
            echo '<a class="wpbb-cookie-consent__link" href="' . esc_url($policy) . '">' . esc_html($policy_label) . '</a>';
        }
        echo '<button type="button" class="wpbb-cookie-consent__btn wpbb-cookie-consent__btn--reject" data-wpbb-cookie-reject="1">' . esc_html($reject) . '</button>';
        echo '<button type="button" class="wpbb-cookie-consent__btn wpbb-cookie-consent__btn--accept" data-wpbb-cookie-accept="1" style="background:' . esc_attr($btn_bg) . ';color:' . esc_attr($btn_text) . ';">' . esc_html($accept) . '</button>';
        echo '</div></div>';
    }
}
