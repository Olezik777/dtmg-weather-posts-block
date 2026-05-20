<?php

declare(strict_types=1);

namespace DTMG\WeatherPostsBlock\Ajax;

use DTMG\WeatherPostsBlock\Weather\OpenWeatherService;

final class WeatherController
{
    private OpenWeatherService $weather_service;

    public function __construct(OpenWeatherService $weather_service)
    {
        $this->weather_service = $weather_service;
    }

    public function register(): void
    {
        add_action('wp_ajax_dtmg_get_weather', [$this, 'handle_request']);
        add_action('wp_ajax_nopriv_dtmg_get_weather', [$this, 'handle_request']);
    }

    public function handle_request(): void
    {
        $nonce = isset($_REQUEST['nonce']) ? sanitize_text_field(wp_unslash($_REQUEST['nonce'])) : '';
        if (! wp_verify_nonce($nonce, 'dtmg_weather_request')) {
            wp_send_json_error([
                'message' => esc_html__('Security check failed.', 'dtmg-weather-posts'),
            ], 403);
        }

        $lat = isset($_REQUEST['lat']) ? (float) wp_unslash($_REQUEST['lat']) : 0.0;
        $lon = isset($_REQUEST['lon']) ? (float) wp_unslash($_REQUEST['lon']) : 0.0;

        if ($lat < -90 || $lat > 90 || $lon < -180 || $lon > 180) {
            wp_send_json_error([
                'message' => esc_html__('Invalid latitude or longitude.', 'dtmg-weather-posts'),
            ], 400);
        }

        $weather = $this->weather_service->get_weather($lat, $lon);
        if (is_wp_error($weather)) {
            wp_send_json_error([
                'message' => esc_html($weather->get_error_message()),
            ], 400);
        }

        wp_send_json_success($weather);
    }
}
