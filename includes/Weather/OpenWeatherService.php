<?php

declare(strict_types=1);

namespace DTMG\WeatherPostsBlock\Weather;

use DTMG\WeatherPostsBlock\Admin\SettingsPage;
use WP_Error;

final class OpenWeatherService
{
    private const API_URL = 'https://api.openweathermap.org/data/2.5/weather';
    private const CACHE_PREFIX = 'dtmg_weather_data_';

        public function get_weather(float $lat, float $lon, bool $force_refresh = false)
    {
        $cache_key = $this->get_cache_key($lat, $lon);

        if (! $force_refresh) {
            $cached = get_transient($cache_key);
            if (is_array($cached)) {
                return $cached;
            }
        }

        $api_key = (string) get_option(SettingsPage::OPTION_API_KEY, '');
        if ('' === $api_key) {
            return new WP_Error('missing_api_key', __('OpenWeatherMap API key is not configured.', 'dtmg-weather-posts'), ['status' => 400]);
        }

        $request_url = add_query_arg(
            [
                'lat'   => $lat,
                'lon'   => $lon,
                'appid' => $api_key,
                'units' => 'metric',
            ],
            self::API_URL
        );

        $response = wp_remote_get($request_url, [
            'timeout'     => 12,
            'redirection' => 3,
            'headers'     => [
                'Accept' => 'application/json',
            ],
        ]);

        if (is_wp_error($response)) {
            return $response;
        }

        $status_code = (int) wp_remote_retrieve_response_code($response);
        $body        = (string) wp_remote_retrieve_body($response);
        $decoded     = json_decode($body, true);

        if ($status_code < 200 || $status_code >= 300 || ! is_array($decoded)) {
            return new WP_Error('weather_api_error', __('Unable to fetch weather data.', 'dtmg-weather-posts'), ['status' => $status_code]);
        }

        $weather = $this->normalize_response($decoded);
        set_transient($cache_key, $weather, HOUR_IN_SECONDS);

        return $weather;
    }

    public function get_cache_key(float $lat, float $lon): string
    {
        $lat = round($lat, 4);
        $lon = round($lon, 4);

        return self::CACHE_PREFIX . md5($lat . ':' . $lon);
    }

    public static function get_cache_prefix(): string
    {
        return self::CACHE_PREFIX;
    }

        private function normalize_response(array $data): array
    {
        $main    = isset($data['main']) && is_array($data['main']) ? $data['main'] : [];
        $wind    = isset($data['wind']) && is_array($data['wind']) ? $data['wind'] : [];
        $sys     = isset($data['sys']) && is_array($data['sys']) ? $data['sys'] : [];
        $weather = isset($data['weather'][0]) && is_array($data['weather'][0]) ? $data['weather'][0] : [];

        return [
            'location'    => isset($data['name']) ? sanitize_text_field((string) $data['name']) : '',
            'temperature' => isset($main['temp']) ? round((float) $main['temp'], 1) : null,
            'feels_like'  => isset($main['feels_like']) ? round((float) $main['feels_like'], 1) : null,
            'condition'   => isset($weather['description']) ? sanitize_text_field(ucfirst((string) $weather['description'])) : '',
            'humidity'    => isset($main['humidity']) ? (int) $main['humidity'] : null,
            'pressure'    => isset($main['pressure']) ? (int) $main['pressure'] : null,
            'wind_speed'  => isset($wind['speed']) ? round((float) $wind['speed'], 1) : null,
            'sunrise'     => isset($sys['sunrise']) ? gmdate('H:i', (int) $sys['sunrise']) : '',
            'sunset'      => isset($sys['sunset']) ? gmdate('H:i', (int) $sys['sunset']) : '',
            'fetched_at'  => time(),
        ];
    }
}
