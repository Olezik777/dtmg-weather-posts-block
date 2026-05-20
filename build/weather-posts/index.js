(function (blocks, blockEditor, components, data, element, i18n, serverSideRender) {
    var __ = i18n.__;
    var createElement = element.createElement;
    var Fragment = element.Fragment;
    var InspectorControls = blockEditor.InspectorControls;
    var useSelect = data.useSelect;
    var ServerSideRender = serverSideRender;
    var PanelBody = components.PanelBody;
    var TextControl = components.TextControl;
    var ToggleControl = components.ToggleControl;
    var SelectControl = components.SelectControl;
    var Notice = components.Notice;

    var WEATHER_FIELD_LABELS = {
        location: __('Location name', 'dtmg-weather-posts'),
        temperature: __('Temperature', 'dtmg-weather-posts'),
        feelsLike: __('Feels-like temperature', 'dtmg-weather-posts'),
        condition: __('Weather condition', 'dtmg-weather-posts'),
        humidity: __('Humidity', 'dtmg-weather-posts'),
        pressure: __('Pressure', 'dtmg-weather-posts'),
        windSpeed: __('Wind speed', 'dtmg-weather-posts'),
        sunrise: __('Sunrise', 'dtmg-weather-posts'),
        sunset: __('Sunset', 'dtmg-weather-posts')
    };

    function stripTitle(post) {
        return post && post.title && post.title.rendered ? post.title.rendered.replace(/<[^>]*>/g, '') : __('Untitled', 'dtmg-weather-posts');
    }

    blocks.registerBlockType('dtmg/weather-posts', {
        edit: function (props) {
            var attributes = props.attributes;
            var setAttributes = props.setAttributes;
            var postIds = attributes.postIds || [];
            var weatherFields = attributes.weatherFields || {};

            var posts = useSelect(function (select) {
                return select('core').getEntityRecords('postType', 'post', {
                    per_page: 50,
                    status: 'publish',
                    orderby: 'date',
                    order: 'desc',
                    _fields: 'id,title'
                });
            }, []);

            var postOptions = [{ label: __('Select a post', 'dtmg-weather-posts'), value: '' }].concat(
                Array.isArray(posts) ? posts.map(function (post) {
                    return {
                        label: stripTitle(post) + ' (#' + post.id + ')',
                        value: String(post.id)
                    };
                }) : []
            );

            function updatePostId(index, value) {
                var nextIds = postIds.slice();
                var numericValue = parseInt(value, 10);

                nextIds[index] = Number.isNaN(numericValue) ? 0 : numericValue;
                setAttributes({ postIds: nextIds.filter(Boolean).slice(0, 2) });
            }

            function updateWeatherField(fieldName, value) {
                var nextFields = Object.assign({}, weatherFields);
                nextFields[fieldName] = value;
                setAttributes({ weatherFields: nextFields });
            }

            return createElement(Fragment, null,
                createElement(InspectorControls, null,
                    createElement(PanelBody, { title: __('Content settings', 'dtmg-weather-posts'), initialOpen: true },
                        createElement(SelectControl, {
                            label: __('Featured post', 'dtmg-weather-posts'),
                            value: String(postIds[0] || ''),
                            options: postOptions,
                            onChange: function (value) { return updatePostId(0, value); }
                        }),
                        createElement(SelectControl, {
                            label: __('Side post', 'dtmg-weather-posts'),
                            value: String(postIds[1] || ''),
                            options: postOptions,
                            onChange: function (value) { return updatePostId(1, value); }
                        }),
                        postIds.length !== 2 && createElement(Notice, { status: 'warning', isDismissible: false },
                            __('Please select two posts for the final layout.', 'dtmg-weather-posts')
                        )
                    ),
                    createElement(PanelBody, { title: __('Weather coordinates', 'dtmg-weather-posts'), initialOpen: true },
                        createElement(TextControl, {
                            label: __('Latitude', 'dtmg-weather-posts'),
                            value: attributes.latitude || '',
                            onChange: function (latitude) { return setAttributes({ latitude: latitude }); }
                        }),
                        createElement(TextControl, {
                            label: __('Longitude', 'dtmg-weather-posts'),
                            value: attributes.longitude || '',
                            onChange: function (longitude) { return setAttributes({ longitude: longitude }); }
                        })
                    ),
                    createElement(PanelBody, { title: __('Visible weather fields', 'dtmg-weather-posts'), initialOpen: false },
                        Object.keys(WEATHER_FIELD_LABELS).map(function (fieldName) {
                            return createElement(ToggleControl, {
                                key: fieldName,
                                label: WEATHER_FIELD_LABELS[fieldName],
                                checked: weatherFields[fieldName] !== false,
                                onChange: function (value) { return updateWeatherField(fieldName, value); }
                            });
                        })
                    )
                ),
                createElement('div', { className: 'dtmg-weather-posts-editor-preview' },
                    createElement(ServerSideRender, { block: 'dtmg/weather-posts', attributes: attributes })
                )
            );
        },
        save: function () {
            return null;
        }
    });
})(window.wp.blocks, window.wp.blockEditor, window.wp.components, window.wp.data, window.wp.element, window.wp.i18n, window.wp.serverSideRender);
