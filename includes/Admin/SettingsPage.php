<?php

declare(strict_types=1);

namespace DTMG\WeatherPostsBlock\Admin;

final class SettingsPage
{
    public const OPTION_API_KEY = 'dtmg_openweathermap_api_key';

    public function register(): void
    {
        add_action('admin_menu', [$this, 'add_options_page']);
        add_action('admin_init', [$this, 'register_settings']);
    }

    public function add_options_page(): void
    {
        add_options_page(
            esc_html__('DTMG Weather Block', 'dtmg-weather-posts'),
            esc_html__('DTMG Weather Block', 'dtmg-weather-posts'),
            'manage_options',
            'dtmg-weather-block',
            [$this, 'render_page']
        );
    }

    public function register_settings(): void
    {
        register_setting(
            'dtmg_weather_block_settings',
            self::OPTION_API_KEY,
            [
                'type'              => 'string',
                'sanitize_callback' => [$this, 'sanitize_api_key'],
                'default'           => '',
            ]
        );

        add_settings_section(
            'dtmg_weather_api_section',
            esc_html__('OpenWeatherMap API', 'dtmg-weather-posts'),
            static function (): void {
                echo '<p>' . esc_html__('Add your OpenWeatherMap API key. The key is stored server-side and is not exposed to frontend JavaScript.', 'dtmg-weather-posts') . '</p>';
            },
            'dtmg-weather-block'
        );

        add_settings_field(
            self::OPTION_API_KEY,
            esc_html__('API key', 'dtmg-weather-posts'),
            [$this, 'render_api_key_field'],
            'dtmg-weather-block',
            'dtmg_weather_api_section'
        );
    }

    public function sanitize_api_key($value): string
    {
        return sanitize_text_field((string) $value);
    }

    public function render_api_key_field(): void
    {
        $value = (string) get_option(self::OPTION_API_KEY, '');
        ?>
        <input
            type="password"
            class="regular-text"
            name="<?php echo esc_attr(self::OPTION_API_KEY); ?>"
            value="<?php echo esc_attr($value); ?>"
            autocomplete="off"
        />
        <p class="description">
            <?php echo esc_html__('Used only on the server when requesting weather data.', 'dtmg-weather-posts'); ?>
        </p>
        <?php
    }

    public function render_page(): void
    {
        if (! current_user_can('manage_options')) {
            return;
        }
        ?>
        <div class="wrap">
            <h1><?php echo esc_html__('DTMG Weather Block Settings', 'dtmg-weather-posts'); ?></h1>
            <form method="post" action="options.php">
                <?php
                settings_fields('dtmg_weather_block_settings');
                do_settings_sections('dtmg-weather-block');
                submit_button();
                ?>
            </form>
        </div>
        <?php
    }
}
