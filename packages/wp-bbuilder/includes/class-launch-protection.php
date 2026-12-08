<?php
if (!defined('ABSPATH')) exit;

final class WPBB_Launch_Protection {
    public function __construct() {
        if (!$this->password_hash()) {
            return;
        }

        if (!defined('DONOTCACHEPAGE')) {
            define('DONOTCACHEPAGE', true);
        }
        add_action('template_redirect', [$this, 'protect_frontend'], -100);
        add_action('admin_init', [$this, 'protect_public_admin_requests'], -100);
        add_filter('rest_authentication_errors', [$this, 'protect_rest'], 110);
    }

    private function password_hash(): string {
        return wpbb_get_option('launch_protection_enabled', 0)
            ? (string) wpbb_get_option('launch_password_hash', '')
            : '';
    }

    private function cookie_name(): string {
        return 'wpbb_preview_' . COOKIEHASH;
    }

    private function signature(int $expiry): string {
        return hash_hmac('sha256', $expiry . '|' . $this->password_hash(), wp_salt('auth'));
    }

    private function has_access(): bool {
        if (current_user_can('edit_posts') || current_user_can('edit_products')) {
            return true;
        }

        $cookie = $_COOKIE[$this->cookie_name()] ?? '';
        if (!is_string($cookie) || !preg_match('/^([0-9]+)\.([a-f0-9]{64})$/D', $cookie, $parts)) {
            return false;
        }
        $expiry = (int) $parts[1];

        return $expiry > time() && hash_equals($this->signature($expiry), $parts[2]);
    }

    public function protect_rest($result) {
        nocache_headers();
        if (is_wp_error($result) || $this->has_access()) {
            return $result;
        }

        return new WP_Error('wpbb_preview_required', __('Store preview password required.', 'wp-bbuilder'), ['status' => 401]);
    }

    public function protect_public_admin_requests() {
        global $pagenow;
        if (!wp_doing_ajax() && $pagenow !== 'admin-post.php') {
            return;
        }
        nocache_headers();
        if (!$this->has_access()) {
            wp_send_json_error(['message' => __('Store preview password required.', 'wp-bbuilder')], 401);
        }
    }

    public function protect_frontend() {
        nocache_headers();
        header('X-Robots-Tag: noindex, nofollow', true);
        if ($this->has_access()) {
            return;
        }

        $error = '';
        $status = 401;
        $submitted = $_POST['wpbb_preview_password'] ?? null;
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && is_string($submitted)) {
            $key = 'wpbb_preview_' . hash_hmac('sha256', (string) ($_SERVER['REMOTE_ADDR'] ?? ''), wp_salt('nonce'));
            $attempts = (int) get_transient($key);
            if ($attempts >= 10) {
                $error = 'limited';
                $status = 429;
                header('Retry-After: 300');
            } elseif (strlen($submitted) <= 512 && wp_check_password(wp_unslash($submitted), $this->password_hash())) {
                delete_transient($key);
                $expiry = time() + DAY_IN_SECONDS;
                setcookie($this->cookie_name(), $expiry . '.' . $this->signature($expiry), [
                    'expires' => $expiry,
                    'path' => COOKIEPATH ?: '/',
                    'secure' => is_ssl(),
                    'httponly' => true,
                    'samesite' => 'Lax',
                ]);
                wp_safe_redirect(wp_unslash($_SERVER['REQUEST_URI'] ?? '/'), 303);
                exit;
            } else {
                set_transient($key, $attempts + 1, 5 * MINUTE_IN_SECONDS);
                $error = 'invalid';
            }
        }

        status_header($status);
        $this->render_prompt($error);
        exit;
    }

    private function render_prompt(string $error) {
        $language = function_exists('pll_current_language') ? pll_current_language('slug') : false;
        $language = $language ?: strtolower(strtok(determine_locale(), '_-'));
        $copy = [
            'lv' => [
                'title' => 'Veikals drīzumā',
                'intro' => 'Ievadiet priekšskatījuma paroli, lai atvērtu veikalu.',
                'password' => 'Parole',
                'open' => 'Atvērt veikalu',
                'invalid' => 'Nepareiza parole.',
                'limited' => 'Pārāk daudz mēģinājumu. Mēģiniet vēlreiz pēc piecām minūtēm.',
            ],
            'ru' => [
                'title' => 'Магазин скоро откроется',
                'intro' => 'Введите пароль, чтобы открыть предварительную версию магазина.',
                'password' => 'Пароль',
                'open' => 'Открыть магазин',
                'invalid' => 'Неверный пароль.',
                'limited' => 'Слишком много попыток. Повторите через пять минут.',
            ],
            'en' => [
                'title' => __('Store opening soon', 'wp-bbuilder'),
                'intro' => __('Enter the preview password to open the store.', 'wp-bbuilder'),
                'password' => __('Password', 'wp-bbuilder'),
                'open' => __('Open store', 'wp-bbuilder'),
                'invalid' => __('Incorrect password.', 'wp-bbuilder'),
                'limited' => __('Too many attempts. Try again in five minutes.', 'wp-bbuilder'),
            ],
        ];
        $text = $copy[$language] ?? $copy['en'];
        ?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title><?php echo esc_html($text['title']); ?></title>
    <style>
        *{box-sizing:border-box}
        body{margin:0;min-height:100vh;display:grid;place-items:center;padding:24px;background:#fbf6f5;color:#252222;font:1rem/1.5 system-ui,sans-serif}
        main{width:min(100%,420px);padding:32px;background:#fff;border:1px solid #eadcdb;border-radius:12px}
        h1{margin:0;line-height:1.15}
        p{margin:12px 0 24px}
        label{display:block;margin-bottom:6px;font-weight:650}
        input,button{width:100%;min-height:44px;border-radius:6px;padding:8px 12px;font:inherit}
        input{border:1px solid #817777}
        button{margin-top:12px;border:0;background:#b41e2b;color:#fff;font-weight:700;cursor:pointer}
        :focus-visible{outline:3px solid #b41e2b;outline-offset:2px}
        .error{color:#a01523}
    </style>
</head>
<body>
    <main>
        <h1><?php echo esc_html($text['title']); ?></h1>
        <p><?php echo esc_html($text['intro']); ?></p>
        <?php if ($error !== '') : ?><p class="error" role="alert"><?php echo esc_html($text[$error]); ?></p><?php endif; ?>
        <form method="post">
            <label for="wpbb-preview-password"><?php echo esc_html($text['password']); ?></label>
            <input id="wpbb-preview-password" name="wpbb_preview_password" type="password" autocomplete="current-password" required>
            <button type="submit"><?php echo esc_html($text['open']); ?></button>
        </form>
    </main>
</body>
</html>
        <?php
    }
}
