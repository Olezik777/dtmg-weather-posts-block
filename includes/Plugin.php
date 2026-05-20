<?php

declare(strict_types=1);

namespace DTMG\WeatherPostsBlock;

use DTMG\WeatherPostsBlock\Admin\SettingsPage;
use DTMG\WeatherPostsBlock\Ajax\WeatherController;
use DTMG\WeatherPostsBlock\Blocks\WeatherPostsBlock;
use DTMG\WeatherPostsBlock\CLI\WeatherCacheCommand;
use DTMG\WeatherPostsBlock\Weather\OpenWeatherService;

final class Plugin
{
    private static ?Plugin $instance = null;

    public static function instance(): Plugin
    {
        if (null === self::$instance) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    public function boot(): void
    {
        load_plugin_textdomain('dtmg-weather-posts', false, dirname(plugin_basename(DTMG_WEATHER_POSTS_FILE)) . '/languages');

        $weather_service = new OpenWeatherService();

        (new SettingsPage())->register();
        (new WeatherController($weather_service))->register();
        (new WeatherPostsBlock())->register();

        if (defined('WP_CLI') && WP_CLI) {
            WeatherCacheCommand::register();
        }
    }
}
