<?php
/** Storefront web app installation. */
defined('ABSPATH') || exit;

add_filter('wp_theme_pwa_enabled', '__return_true');
/**
 * Generate properly sized PWA icons from the storefront's ORIGINAL Garšu buķete logo.
 * Old files in assets/img contain a generic gift icon and must not be used.
 * Derived PNGs are cached in WordPress uploads; the source remains in the child theme.
 */
function garsu_bukete_pwa_icon_url(int $size): string {
    if (!in_array($size, [32, 180, 192, 512], true)) return '';
    $source = get_stylesheet_directory() . '/assets/brand/garsu-bukete-logo-transparent.png';
    $fallback = get_stylesheet_directory_uri() . '/assets/brand/garsu-bukete-logo-transparent.png';
    if (!is_readable($source)) return $fallback;

    $uploads = wp_upload_dir();
    if (!empty($uploads['error']) || empty($uploads['basedir']) || empty($uploads['baseurl']) || !function_exists('imagecreatefrompng')) {
        return $fallback;
    }
    $directory = trailingslashit($uploads['basedir']) . 'garsu-bukete-pwa';
    $file = $directory . '/logo-' . $size . '.png';
    $source_mtime = (int) filemtime($source);
    if (!is_file($file) || (int) filemtime($file) < $source_mtime) {
        if (!wp_mkdir_p($directory)) return $fallback;
        $original = @imagecreatefrompng($source);
        if (!$original) return $fallback;
        $width = imagesx($original);
        $height = imagesy($original);
        $canvas = imagecreatetruecolor($size, $size);
        if (!$canvas) { imagedestroy($original); return $fallback; }
        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefill($canvas, 0, 0, $white);
        // Keep a little padding, ensuring the round logo fits in the app icon.
        $scale = min(($size * .88) / max(1, $width), ($size * .88) / max(1, $height));
        $out_w = max(1, (int) round($width * $scale));
        $out_h = max(1, (int) round($height * $scale));
        imagecopyresampled($canvas, $original, (int)(($size - $out_w) / 2), (int)(($size - $out_h) / 2), 0, 0, $out_w, $out_h, $width, $height);
        $saved = @imagepng($canvas, $file, 6);
        imagedestroy($canvas);
        imagedestroy($original);
        if (!$saved) return $fallback;
    }
    return add_query_arg('v', $source_mtime, trailingslashit($uploads['baseurl']) . 'garsu-bukete-pwa/logo-' . $size . '.png');
}
add_filter('wp_theme_pwa_icon_url', static function (string $url, int $size): string {
    return garsu_bukete_pwa_icon_url($size) ?: $url;
}, 10, 2);
add_filter('wp_theme_project_theme_color', static function (string $color): string {
    return sanitize_hex_color(wpbbshop_get_theme_option('accent_color', '#ed3038')) ?: $color;
});

add_action('wp_enqueue_scripts', static function (): void {
    $path = '/assets/js/garsu-bukete-site.js';
    wp_enqueue_script('garsu-bukete-site', get_stylesheet_directory_uri() . $path, [], (string) filemtime(get_stylesheet_directory() . $path), true);
});

function garsu_bukete_install_controls(): void {
    ?>
    <section class="gb-footer-install" aria-labelledby="gb-install-heading">
        <h2 id="gb-install-heading"><?php echo esc_html(garsu_bukete_text('Instalējiet mūsu lietotni', 'Install our app', 'Установите наше приложение')); ?></h2>
        <div class="gb-install-links">
            <button type="button" data-gb-install="android" aria-haspopup="dialog">
                <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path fill="currentColor" d="M18 8.4 20 5l-1.2-.7-2.1 3.6a11 11 0 0 0-9.4 0L5.2 4.3 4 5l2 3.4A10 10 0 0 0 1 17h22a10 10 0 0 0-5-8.6ZM7 14a1 1 0 1 1 0-2 1 1 0 0 1 0 2Zm10 0a1 1 0 1 1 0-2 1 1 0 0 1 0 2Z"/></svg>
                <span class="gb-install-button-copy"><small><?php echo esc_html(garsu_bukete_text('Instalēt', 'Install', 'Установить')); ?></small><strong>Android</strong></span>
            </button>
            <button type="button" data-gb-install="apple" aria-haspopup="dialog">
                <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path fill="currentColor" d="M15.9 4.2a4.8 4.8 0 0 0 1.2-3.4 4.8 4.8 0 0 0-3.2 1.6 4.6 4.6 0 0 0-1.2 3.3 4 4 0 0 0 3.2-1.5Zm3.3 8.2a4.6 4.6 0 0 1 2.2-3.9 4.8 4.8 0 0 0-3.8-2c-1.7-.2-3.3 1-4.2 1s-2.2-1-3.7-1c-1.9 0-3.6 1.1-4.6 2.7-2 3.4-.5 8.4 1.4 11.2.9 1.4 2 2.9 3.5 2.8 1.4 0 2-.9 3.7-.9s2.2.9 3.7.9 2.5-1.4 3.4-2.8c1-1.5 1.4-3 1.5-3.1-2-.9-3.1-2.8-3.1-4.9Z"/></svg>
                <span class="gb-install-button-copy"><small><?php echo esc_html(garsu_bukete_text('Instalēt', 'Install', 'Установить')); ?></small><strong>iPhone / iPad</strong></span>
            </button>
        </div>
    </section>
    <dialog class="gb-install-dialog" id="gb-install-dialog" aria-labelledby="gb-install-dialog-title"
        data-worker="<?php echo esc_url(wp_theme_pwa_endpoint_url('service-worker')); ?>" data-scope="<?php echo esc_attr(wp_theme_pwa_scope()); ?>">
        <form method="dialog" class="gb-install-close">
            <button type="submit" autofocus aria-label="<?php echo esc_attr(garsu_bukete_text('Aizvērt', 'Close', 'Закрыть')); ?>">&times;</button>
        </form>
        <img src="<?php echo esc_url(wp_theme_pwa_icon_url(192)); ?>" width="52" height="52" alt="Garšu buķete" title="Garšu buķete" loading="lazy">
        <h2 id="gb-install-dialog-title"><?php echo esc_html(garsu_bukete_text('Pievienojiet Garšu buķeti sākuma ekrānam', 'Add Garšu buķete to your home screen', 'Добавьте Garšu buķete на главный экран')); ?></h2>
        <p class="gb-install-context" data-gb-install-hint></p>
        <ol data-gb-install-steps="android" hidden>
            <li><?php echo esc_html(garsu_bukete_text('Atveriet šo vietni Chrome pārlūkā Android ierīcē.', 'Open this site in Chrome on your Android device.', 'Откройте сайт в Chrome на устройстве Android.')); ?></li>
            <li><?php echo esc_html(garsu_bukete_text('Pārlūka izvēlnē izvēlieties “Instalēt lietotni” vai “Pievienot sākuma ekrānam”.', 'In the browser menu, choose Install app or Add to Home screen.', 'В меню браузера выберите «Установить приложение» или «Добавить на главный экран».')); ?></li>
        </ol>
        <ol data-gb-install-steps="apple" hidden>
            <li><?php echo esc_html(garsu_bukete_text('Atveriet šo vietni Safari pārlūkā iPhone vai iPad un nospiediet “Kopīgot”.', 'Open this site in Safari on iPhone or iPad and tap Share.', 'Откройте сайт в Safari на iPhone или iPad и нажмите «Поделиться».')); ?></li>
            <li><?php echo esc_html(garsu_bukete_text('Izvēlieties “Pievienot sākuma ekrānam”, ieslēdziet “Atvērt kā tīmekļa lietotni” un nospiediet “Pievienot”.', 'Choose Add to Home Screen, turn on Open as Web App, then tap Add.', 'Выберите «На экран Домой», включите «Открывать как веб-приложение» и нажмите «Добавить».')); ?></li>
        </ol>
        <p class="gb-install-note"><?php echo esc_html(garsu_bukete_text('Piezīme: instalēšana uz tālruņa prasa HTTPS vietni. Lokālo .localhost adresi nevar atvērt no tālruņa kā publisku vietni.', 'Note: mobile installation requires HTTPS. The local .localhost address is only for development.', 'Примечание: для установки на телефоне нужен HTTPS. Локальный адрес .localhost предназначен только для разработки.')); ?></p>
    </dialog>
    <?php
}
