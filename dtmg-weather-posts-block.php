<?php
/**
 * Plugin Name: DTMG Weather Posts Block
 * Description: Gutenberg block that displays two selected posts and a cached OpenWeatherMap snippet.
 * Version: 1.0.3
 * Author: Oleh Pyrkha
 * Text Domain: dtmg-weather-posts
 * Requires at least: 6.3
 * Requires PHP: 7.4
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

define('DTMG_WEATHER_POSTS_VERSION', '1.0.3');
define('DTMG_WEATHER_POSTS_FILE', __FILE__);
define('DTMG_WEATHER_POSTS_DIR', plugin_dir_path(__FILE__));
define('DTMG_WEATHER_POSTS_URL', plugin_dir_url(__FILE__));

$composer_autoload = DTMG_WEATHER_POSTS_DIR . 'vendor/autoload.php';

if (file_exists($composer_autoload)) {
    require_once $composer_autoload;
} else {
    spl_autoload_register(static function ($class): void {
        $prefix = 'DTMG\\WeatherPostsBlock\\';

        if (0 !== strpos($class, $prefix)) {
            return;
        }

        $relative_class = substr($class, strlen($prefix));
        $file = DTMG_WEATHER_POSTS_DIR . 'includes/' . str_replace('\\', '/', $relative_class) . '.php';

        if (file_exists($file)) {
            require_once $file;
        }
    });
}

add_action('plugins_loaded', static function (): void {
    DTMG\WeatherPostsBlock\Plugin::instance()->boot();
});
