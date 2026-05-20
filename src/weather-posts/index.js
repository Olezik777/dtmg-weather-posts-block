import { registerBlockType } from '@wordpress/blocks';
import { InspectorControls } from '@wordpress/block-editor';
import { PanelBody, TextControl, ToggleControl, SelectControl, Notice } from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import ServerSideRender from '@wordpress/server-side-render';
import { __ } from '@wordpress/i18n';
import './editor.scss';
import './style.scss';
import metadata from './block.json';

const WEATHER_FIELD_LABELS = {
    location: __('Location name', 'dtmg-weather-posts'),
    temperature: __('Temperature', 'dtmg-weather-posts'),
    feelsLike: __('Feels-like temperature', 'dtmg-weather-posts'),
    condition: __('Weather condition', 'dtmg-weather-posts'),
    humidity: __('Humidity', 'dtmg-weather-posts'),
    pressure: __('Pressure', 'dtmg-weather-posts'),
    windSpeed: __('Wind speed', 'dtmg-weather-posts'),
    sunrise: __('Sunrise', 'dtmg-weather-posts'),
    sunset: __('Sunset', 'dtmg-weather-posts'),
};

const stripTitle = (post) => post?.title?.rendered?.replace(/<[^>]*>/g, '') || __('Untitled', 'dtmg-weather-posts');

registerBlockType(metadata.name, {
    edit({ attributes, setAttributes }) {
        const postIds = attributes.postIds || [];
        const weatherFields = attributes.weatherFields || {};

        const posts = useSelect((select) => select('core').getEntityRecords('postType', 'post', {
            per_page: 50,
            status: 'publish',
            orderby: 'date',
            order: 'desc',
            _fields: 'id,title',
        }), []);

        const postOptions = [
            { label: __('Select a post', 'dtmg-weather-posts'), value: '' },
            ...(Array.isArray(posts) ? posts.map((post) => ({
                label: `${stripTitle(post)} (#${post.id})`,
                value: String(post.id),
            })) : []),
        ];

        const updatePostId = (index, value) => {
            const nextIds = [...postIds];
            const numericValue = parseInt(value, 10);

            nextIds[index] = Number.isNaN(numericValue) ? 0 : numericValue;
            setAttributes({ postIds: nextIds.filter(Boolean).slice(0, 2) });
        };

        const updateWeatherField = (fieldName, value) => {
            setAttributes({
                weatherFields: {
                    ...weatherFields,
                    [fieldName]: value,
                },
            });
        };

        return (
            <>
                <InspectorControls>
                    <PanelBody title={__('Content settings', 'dtmg-weather-posts')} initialOpen>
                        <SelectControl
                            label={__('Featured post', 'dtmg-weather-posts')}
                            value={String(postIds[0] || '')}
                            options={postOptions}
                            onChange={(value) => updatePostId(0, value)}
                        />
                        <SelectControl
                            label={__('Side post', 'dtmg-weather-posts')}
                            value={String(postIds[1] || '')}
                            options={postOptions}
                            onChange={(value) => updatePostId(1, value)}
                        />
                        {postIds.length !== 2 && (
                            <Notice status="warning" isDismissible={false}>
                                {__('Please select two posts for the final layout.', 'dtmg-weather-posts')}
                            </Notice>
                        )}
                    </PanelBody>

                    <PanelBody title={__('Weather coordinates', 'dtmg-weather-posts')} initialOpen>
                        <TextControl
                            label={__('Latitude', 'dtmg-weather-posts')}
                            value={attributes.latitude || ''}
                            onChange={(latitude) => setAttributes({ latitude })}
                        />
                        <TextControl
                            label={__('Longitude', 'dtmg-weather-posts')}
                            value={attributes.longitude || ''}
                            onChange={(longitude) => setAttributes({ longitude })}
                        />
                    </PanelBody>

                    <PanelBody title={__('Visible weather fields', 'dtmg-weather-posts')} initialOpen={false}>
                        {Object.entries(WEATHER_FIELD_LABELS).map(([fieldName, label]) => (
                            <ToggleControl
                                key={fieldName}
                                label={label}
                                checked={weatherFields[fieldName] !== false}
                                onChange={(value) => updateWeatherField(fieldName, value)}
                            />
                        ))}
                    </PanelBody>
                </InspectorControls>

                <div className="dtmg-weather-posts-editor-preview">
                    <ServerSideRender block={metadata.name} attributes={attributes} />
                </div>
            </>
        );
    },
    save() {
        return null;
    },
});
