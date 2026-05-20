<?php

declare(strict_types=1);

namespace DTMG\WeatherPostsBlock\CLI;

use DTMG\WeatherPostsBlock\Weather\OpenWeatherService;
use WP_CLI;

final class WeatherCacheCommand
{
    public static function register(): void
    {
        WP_CLI::add_command('dtmg-weather clear-cache', [self::class, 'clear_cache']);
    }

        public static function clear_cache(): void
    {
        global $wpdb;

        $prefix = OpenWeatherService::get_cache_prefix();
        $like_a = $wpdb->esc_like('_transient_' . $prefix) . '%';
        $like_b = $wpdb->esc_like('_transient_timeout_' . $prefix) . '%';

        $deleted = $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
                $like_a,
                $like_b
            )
        );

        WP_CLI::success(sprintf('Weather cache cleared. Deleted option rows: %d', (int) $deleted));
    }
}
