<?php

declare(strict_types=1);

namespace DTMG\WeatherPostsBlock\Blocks;

use WP_Post;

final class WeatherPostsBlock
{
    public function register(): void
    {
        add_action('init', [$this, 'register_block']);
        add_action('wp_enqueue_scripts', [$this, 'register_frontend_assets']);
        add_action('enqueue_block_assets', [$this, 'enqueue_fonts']);
    }

    public function enqueue_fonts(): void
    {
        wp_enqueue_style(
            'dtmg-weather-posts-fonts',
            'https://fonts.googleapis.com/css2?family=Archivo:wght@400;500;600;700&family=Archivo+Narrow:wght@600;700&display=swap',
            [],
            null
        );
    }

    public function register_frontend_assets(): void
    {
        wp_register_script(
            'dtmg-weather-widget',
            DTMG_WEATHER_POSTS_URL . 'assets/js/weather-widget.js',
            [],
            DTMG_WEATHER_POSTS_VERSION,
            true
        );

        wp_localize_script('dtmg-weather-widget', 'dtmgWeatherWidget', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce'   => wp_create_nonce('dtmg_weather_request'),
            'i18n'    => [
                'loading' => esc_html__('Loading weather...', 'dtmg-weather-posts'),
                'error'   => esc_html__('Weather data is currently unavailable.', 'dtmg-weather-posts'),
            ],
        ]);
    }

    public function register_block(): void
    {
        register_block_type(
            DTMG_WEATHER_POSTS_DIR . 'build/weather-posts',
            [
                'render_callback' => [$this, 'render'],
            ]
        );
    }

    public function render(array $attributes): string
    {
        $post_ids = isset($attributes['postIds']) && is_array($attributes['postIds']) ? array_slice(array_map('absint', $attributes['postIds']), 0, 2) : [];
        $lat      = isset($attributes['latitude']) ? (string) $attributes['latitude'] : '';
        $lon      = isset($attributes['longitude']) ? (string) $attributes['longitude'] : '';
        $fields   = isset($attributes['weatherFields']) && is_array($attributes['weatherFields']) ? $attributes['weatherFields'] : [];

        wp_enqueue_script('dtmg-weather-widget');

        $posts = [];
        foreach ($post_ids as $post_id) {
            $post = get_post($post_id);
            if ($post instanceof WP_Post && 'publish' === $post->post_status) {
                $posts[] = $post;
            }
        }

        $featured_post  = $posts[0] ?? null;
        $secondary_post = $posts[1] ?? null;

        ob_start();
        ?>
        <section <?php echo wp_kses_data(get_block_wrapper_attributes(['class' => 'dtmg-topic-module', 'aria-label' => esc_attr__('Featured stories and weather', 'dtmg-weather-posts')])); ?>>
            <div class="dtmg-topic-module__inner">
                <div class="dtmg-topic-module__primary">
                    <?php if ($featured_post instanceof WP_Post) : ?>
                        <?php $this->render_featured_post_card($featured_post); ?>
                    <?php else : ?>
                        <p class="dtmg-topic-module__notice">
                            <?php echo esc_html__('Select the first post to display the featured article.', 'dtmg-weather-posts'); ?>
                        </p>
                    <?php endif; ?>
                </div>

                <div class="dtmg-topic-module__rail">
                    <?php if ($secondary_post instanceof WP_Post) : ?>
                        <?php $this->render_compact_post_card($secondary_post); ?>
                    <?php else : ?>
                        <p class="dtmg-topic-module__notice dtmg-topic-module__notice--compact">
                            <?php echo esc_html__('Select the second post for the side card.', 'dtmg-weather-posts'); ?>
                        </p>
                    <?php endif; ?>

                    <?php $this->render_weather_card($lat, $lon, $fields); ?>
                </div>
            </div>
        </section>
        <?php

        return (string) ob_get_clean();
    }

    private function render_featured_post_card(WP_Post $post): void
    {
        $post_id   = (int) $post->ID;
        $permalink = get_permalink($post_id);
        $title     = get_the_title($post_id);
        $excerpt   = get_the_excerpt($post_id);
        $kicker    = $this->get_post_kicker($post_id);
        ?>
        <article class="dtmg-topic-card dtmg-topic-card--featured">
            <a class="dtmg-topic-card__image-link dtmg-topic-card__image-link--featured" href="<?php echo esc_url($permalink); ?>" aria-label="<?php echo esc_attr($title); ?>">
                <?php if (has_post_thumbnail($post_id)) : ?>
                    <?php echo get_the_post_thumbnail($post_id, 'large', ['class' => 'dtmg-topic-card__image dtmg-topic-card__image--featured']); ?>
                <?php else : ?>
                    <span class="dtmg-topic-card__image-placeholder dtmg-topic-card__image-placeholder--featured" aria-hidden="true"></span>
                <?php endif; ?>
            </a>
            <div class="dtmg-topic-card__content dtmg-topic-card__content--featured">
                <div class="dtmg-topic-card__kicker"><?php echo esc_html($kicker); ?></div>
                <h3 class="dtmg-topic-card__title dtmg-topic-card__title--featured">
                    <a href="<?php echo esc_url($permalink); ?>"><?php echo esc_html($title); ?></a>
                </h3>
                <?php if ('' !== $excerpt) : ?>
                    <p class="dtmg-topic-card__excerpt dtmg-topic-card__excerpt--featured"><?php echo esc_html(wp_trim_words($excerpt, 24)); ?></p>
                <?php endif; ?>
            </div>
        </article>
        <?php
    }

    private function render_compact_post_card(WP_Post $post): void
    {
        $post_id   = (int) $post->ID;
        $permalink = get_permalink($post_id);
        $title     = get_the_title($post_id);
        $excerpt   = get_the_excerpt($post_id);
        $kicker    = $this->get_post_kicker($post_id);
        ?>
        <article class="dtmg-topic-card dtmg-topic-card--compact">
            <a class="dtmg-topic-card__image-link dtmg-topic-card__image-link--compact" href="<?php echo esc_url($permalink); ?>" aria-label="<?php echo esc_attr($title); ?>">
                <?php if (has_post_thumbnail($post_id)) : ?>
                    <?php echo get_the_post_thumbnail($post_id, 'medium_large', ['class' => 'dtmg-topic-card__image dtmg-topic-card__image--compact']); ?>
                <?php else : ?>
                    <span class="dtmg-topic-card__image-placeholder dtmg-topic-card__image-placeholder--compact" aria-hidden="true"></span>
                <?php endif; ?>
            </a>
            <div class="dtmg-topic-card__content dtmg-topic-card__content--compact">
                <div class="dtmg-topic-card__kicker"><?php echo esc_html($kicker); ?></div>
                <h3 class="dtmg-topic-card__title dtmg-topic-card__title--compact">
                    <a href="<?php echo esc_url($permalink); ?>"><?php echo esc_html($title); ?></a>
                </h3>
                <?php if ('' !== $excerpt) : ?>
                    <p class="dtmg-topic-card__excerpt dtmg-topic-card__excerpt--compact"><?php echo esc_html(wp_trim_words($excerpt, 18)); ?></p>
                <?php endif; ?>
            </div>
        </article>
        <?php
    }

    private function render_weather_card(string $lat, string $lon, array $fields): void
    {
        ?>
        <aside
            class="dtmg-weather-card dtmg-weather-card--compact"
            data-weather-card
            data-latitude="<?php echo esc_attr($lat); ?>"
            data-longitude="<?php echo esc_attr($lon); ?>"
            data-fields="<?php echo esc_attr(wp_json_encode($fields)); ?>"
        >
            <div class="dtmg-weather-card__shell">
                <div class="dtmg-weather-card__eyebrow"><?php echo esc_html__('Weather update', 'dtmg-weather-posts'); ?></div>
                <div class="dtmg-weather-card__body" data-weather-content>
                    <p class="dtmg-weather-card__status"><?php echo esc_html__('Loading weather...', 'dtmg-weather-posts'); ?></p>
                </div>
            </div>
        </aside>
        <?php
    }

    private function get_post_kicker(int $post_id): string
    {
        $categories = get_the_category($post_id);

        if (is_array($categories) && ! empty($categories)) {
            return (string) $categories[0]->name;
        }

        return (string) __('Featured story', 'dtmg-weather-posts');
    }
}
