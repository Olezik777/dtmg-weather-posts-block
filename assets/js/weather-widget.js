(function () {
    'use strict';

    function createRow(label, value) {
        var row = document.createElement('div');
        var term = document.createElement('dt');
        var description = document.createElement('dd');

        row.className = 'dtmg-weather-card__fact';
        term.textContent = label;
        description.textContent = value;

        row.appendChild(term);
        row.appendChild(description);

        return row;
    }

    function formatTemperature(value) {
        if (value === null || typeof value === 'undefined') {
            return '';
        }

        return Math.round(Number(value)) + '°C';
    }

    function renderWeather(card, weather, fields) {
        var content = card.querySelector('[data-weather-content]');
        var facts = document.createElement('dl');
        var labels = {
            feelsLike: 'Feels like',
            humidity: 'Humidity',
            pressure: 'Pressure',
            windSpeed: 'Wind',
            sunrise: 'Sunrise',
            sunset: 'Sunset'
        };

        if (!content) {
            return;
        }

        content.innerHTML = '';

        if (fields.location !== false && weather.location) {
            var place = document.createElement('p');
            place.className = 'dtmg-weather-card__place';
            place.textContent = weather.location;
            content.appendChild(place);
        }

        if (fields.temperature !== false && weather.temperature !== null) {
            var temperature = document.createElement('p');
            temperature.className = 'dtmg-weather-card__temperature';
            temperature.innerHTML = '<span>' + Math.round(Number(weather.temperature)) + '</span><span class="dtmg-weather-card__degree">°C</span>';
            content.appendChild(temperature);
        }

        if (fields.condition !== false && weather.condition) {
            var condition = document.createElement('p');
            condition.className = 'dtmg-weather-card__condition';
            condition.textContent = weather.condition;
            content.appendChild(condition);
        }

        facts.className = 'dtmg-weather-card__facts';

        if (fields.feelsLike !== false && weather.feels_like !== null) {
            facts.appendChild(createRow(labels.feelsLike, formatTemperature(weather.feels_like)));
        }
        if (fields.humidity !== false && weather.humidity !== null) {
            facts.appendChild(createRow(labels.humidity, weather.humidity + '%'));
        }
        if (fields.pressure !== false && weather.pressure !== null) {
            facts.appendChild(createRow(labels.pressure, weather.pressure + ' hPa'));
        }
        if (fields.windSpeed !== false && weather.wind_speed !== null) {
            facts.appendChild(createRow(labels.windSpeed, weather.wind_speed + ' m/s'));
        }
        if (fields.sunrise !== false && weather.sunrise) {
            facts.appendChild(createRow(labels.sunrise, weather.sunrise));
        }
        if (fields.sunset !== false && weather.sunset) {
            facts.appendChild(createRow(labels.sunset, weather.sunset));
        }

        if (facts.children.length) {
            content.appendChild(facts);
        }
    }

    function showError(card) {
        var content = card.querySelector('[data-weather-content]');
        if (!content) {
            return;
        }

        content.innerHTML = '<p class="dtmg-weather-card__status">' + window.dtmgWeatherWidget.i18n.error + '</p>';
    }

    function requestWeather(card) {
        var lat = card.getAttribute('data-latitude');
        var lon = card.getAttribute('data-longitude');
        var fields = {};
        var formData = new FormData();

        try {
            fields = JSON.parse(card.getAttribute('data-fields') || '{}');
        } catch (error) {
            fields = {};
        }

        if (!lat || !lon || !window.dtmgWeatherWidget) {
            showError(card);
            return;
        }

        formData.append('action', 'dtmg_get_weather');
        formData.append('nonce', window.dtmgWeatherWidget.nonce);
        formData.append('lat', lat);
        formData.append('lon', lon);

        fetch(window.dtmgWeatherWidget.ajaxUrl, {
            method: 'POST',
            credentials: 'same-origin',
            body: formData
        })
            .then(function (response) {
                return response.json();
            })
            .then(function (payload) {
                if (!payload || !payload.success) {
                    showError(card);
                    return;
                }

                renderWeather(card, payload.data, fields);
            })
            .catch(function () {
                showError(card);
            });
    }

    document.addEventListener('DOMContentLoaded', function () {
        var cards = document.querySelectorAll('[data-weather-card]');
        cards.forEach(requestWeather);
    });
})();
