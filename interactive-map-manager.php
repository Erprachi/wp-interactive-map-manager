<?php
/**
 * Plugin Name: Interactive Map Manager
 * Description: Interactive maps with map points, region polygons, location search, custom colours, popups, cards, and automatic single-page zoom.
 * Version: 1.0.1
 * Author: Prachi Jha
 * Author URI: https://github.com/Erprachi
 * License: GPLv2 or later
 * Text Domain: interactive-map-manager
 */

if (!defined('ABSPATH')) {
    exit;
}

define('IMM_MAP_VERSION', '1.0.1');
define('IMM_MAP_FILE', __FILE__);
define('IMM_MAP_PATH', plugin_dir_path(__FILE__));
define('IMM_MAP_URL', plugin_dir_url(__FILE__));

/**
 * Register the post types only if another plugin/theme has not already
 * registered them. This preserves existing CPT UI registrations.
 */
function imm_map_register_post_types() {
    if (!post_type_exists('map-point')) {
        register_post_type('map-point', array(
            'labels' => array(
                'name'               => __('Map Points', 'interactive-map-manager'),
                'singular_name'      => __('Map Point', 'interactive-map-manager'),
                'add_new_item'       => __('Add New Map Point', 'interactive-map-manager'),
                'edit_item'          => __('Edit Map Point', 'interactive-map-manager'),
                'new_item'           => __('New Map Point', 'interactive-map-manager'),
                'view_item'          => __('View Map Point', 'interactive-map-manager'),
                'search_items'       => __('Search Map Points', 'interactive-map-manager'),
                'not_found'          => __('No map points found', 'interactive-map-manager'),
                'menu_name'          => __('Map Points', 'interactive-map-manager'),
            ),
            'public'              => true,
            'show_in_rest'        => true,
            'has_archive'         => false,
            'rewrite'             => array('slug' => 'map-point', 'with_front' => false),
            'menu_icon'           => 'dashicons-location-alt',
            'supports'            => array('title', 'editor', 'thumbnail', 'excerpt'),
            'publicly_queryable'  => true,
        ));
    }

    if (!post_type_exists('region')) {
        register_post_type('region', array(
            'labels' => array(
                'name'               => __('Regions', 'interactive-map-manager'),
                'singular_name'      => __('Region', 'interactive-map-manager'),
                'add_new_item'       => __('Add New Region', 'interactive-map-manager'),
                'edit_item'          => __('Edit Region', 'interactive-map-manager'),
                'new_item'           => __('New Region', 'interactive-map-manager'),
                'view_item'          => __('View Region', 'interactive-map-manager'),
                'search_items'       => __('Search Regions', 'interactive-map-manager'),
                'not_found'          => __('No regions found', 'interactive-map-manager'),
                'menu_name'          => __('Regions', 'interactive-map-manager'),
            ),
            'public'              => true,
            'show_in_rest'        => true,
            'has_archive'         => false,
            'rewrite'             => array('slug' => 'region', 'with_front' => false),
            'menu_icon'           => 'dashicons-admin-site-alt3',
            'supports'            => array('title', 'editor', 'thumbnail'),
            'publicly_queryable'  => true,
        ));
    }
}
add_action('init', 'imm_map_register_post_types', 20);

/**
 * Helper: check if an ACF field name is already registered.
 */
function imm_map_acf_field_names($fields, &$names) {
    if (!is_array($fields)) {
        return;
    }
    foreach ($fields as $field) {
        if (!empty($field['name'])) {
            $names[$field['name']] = true;
        }
        if (!empty($field['sub_fields']) && is_array($field['sub_fields'])) {
            imm_map_acf_field_names($field['sub_fields'], $names);
        }
    }
}

/**
 * Add only ACF fields that do not already exist. This prevents duplicate
 * field controls on installations which already have the Interactive Map Manager ACF groups.
 */
function imm_map_register_missing_acf_fields() {
    if (!function_exists('acf_add_local_field_group')) {
        return;
    }

    $existing = array();
    if (function_exists('acf_get_field_groups') && function_exists('acf_get_fields')) {
        $groups = acf_get_field_groups();
        if (is_array($groups)) {
            foreach ($groups as $group) {
                if (!empty($group['key'])) {
                    imm_map_acf_field_names(acf_get_fields($group['key']), $existing);
                }
            }
        }
    }

    $point_fields = array(
        array('key' => 'field_imm_map_location', 'label' => 'Map Location', 'name' => 'map_location', 'type' => 'text', 'instructions' => 'Enter a place name or address, then use Find Coordinates below.', 'required' => 0),
        array('key' => 'field_imm_map_latitude', 'label' => 'Map Latitude', 'name' => 'map_latitude', 'type' => 'number', 'step' => 'any', 'required' => 0),
        array('key' => 'field_imm_map_longitude', 'label' => 'Map Longitude', 'name' => 'map_longitude', 'type' => 'number', 'step' => 'any', 'required' => 0),
        array('key' => 'field_imm_map_link', 'label' => 'Map Link', 'name' => 'map_link', 'type' => 'link', 'return_format' => 'array', 'required' => 0),
        array('key' => 'field_imm_map_popup', 'label' => 'Map Popup', 'name' => 'map_popup', 'type' => 'textarea', 'rows' => 4, 'new_lines' => 'br', 'required' => 0),
        array('key' => 'field_imm_point_colour', 'label' => 'Point Colour', 'name' => 'point_colour', 'type' => 'color_picker', 'default_value' => '#f5c542', 'enable_opacity' => 0, 'required' => 0),
        array('key' => 'field_imm_map_show', 'label' => 'Map Show', 'name' => 'map_show', 'type' => 'checkbox', 'choices' => array('show' => 'Show on map'), 'default_value' => array('show'), 'layout' => 'horizontal', 'return_format' => 'value', 'required' => 0),
    );

    $missing_point_fields = array();
    foreach ($point_fields as $field) {
        if (empty($existing[$field['name']])) {
            $missing_point_fields[] = $field;
        }
    }

    if (!empty($missing_point_fields)) {
        acf_add_local_field_group(array(
            'key' => 'group_imm_plugin_map_point_fields',
            'title' => __('Map Point Details (Interactive Map Manager)', 'interactive-map-manager'),
            'fields' => $missing_point_fields,
            'location' => array(array(array('param' => 'post_type', 'operator' => '==', 'value' => 'map-point'))),
            'position' => 'normal',
            'style' => 'default',
            'label_placement' => 'top',
            'active' => true,
        ));
    }

    $region_fields = array(
        array('key' => 'field_imm_map_polygon', 'label' => 'Map Polygon', 'name' => 'map_polygon', 'type' => 'textarea', 'instructions' => 'Draw or edit the region boundary on the map editor below. GeoJSON is stored in this field.', 'rows' => 6, 'required' => 0),
        array('key' => 'field_imm_region_colour', 'label' => 'Region Colour', 'name' => 'region_colour', 'type' => 'color_picker', 'default_value' => '#203f61', 'enable_opacity' => 0, 'required' => 0),
    );

    $missing_region_fields = array();
    foreach ($region_fields as $field) {
        if (empty($existing[$field['name']])) {
            $missing_region_fields[] = $field;
        }
    }

    if (!empty($missing_region_fields)) {
        acf_add_local_field_group(array(
            'key' => 'group_imm_plugin_region_fields',
            'title' => __('Region Details (Interactive Map Manager)', 'interactive-map-manager'),
            'fields' => $missing_region_fields,
            'location' => array(array(array('param' => 'post_type', 'operator' => '==', 'value' => 'region'))),
            'position' => 'normal',
            'style' => 'default',
            'label_placement' => 'top',
            'active' => true,
        ));
    }
}
add_action('acf/init', 'imm_map_register_missing_acf_fields', 20);

/**
 * Generic metadata reader. ACF get_field() is used when available so Link and
 * Checkbox fields retain their ACF return formats; otherwise raw post meta is used.
 */
function imm_map_get_field($field_name, $post_id) {
    if (function_exists('get_field')) {
        $value = get_field($field_name, $post_id);
        if ($value !== null && $value !== false) {
            return $value;
        }
    }
    return get_post_meta($post_id, $field_name, true);
}

function imm_map_get_link_url($value) {
    if (is_array($value) && !empty($value['url'])) {
        return esc_url_raw($value['url']);
    }
    if (is_string($value) && trim($value) !== '') {
        return esc_url_raw(trim($value));
    }
    return '';
}

function imm_map_is_point_visible($value) {
    if (is_array($value)) {
        return in_array('show', $value, true) || in_array('1', $value, true) || in_array(1, $value, true);
    }
    if (is_string($value)) {
        $unserialized = maybe_unserialize($value);
        if (is_array($unserialized)) {
            return in_array('show', $unserialized, true) || in_array('1', $unserialized, true) || in_array(1, $unserialized, true);
        }
        return in_array(strtolower(trim($value)), array('show', '1', 'yes', 'true', 'on'), true);
    }
    return (bool) $value;
}

function imm_map_valid_hex($value, $fallback) {
    $sanitized = sanitize_hex_color(is_string($value) ? $value : '');
    return $sanitized ? $sanitized : $fallback;
}

/**
 * Build public map data shared by the REST API and shortcode frontend.
 */
function imm_map_get_data() {
    $points = array();
    $regions = array();

    $point_posts = get_posts(array(
        'post_type'      => 'map-point',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'orderby'        => 'title',
        'order'          => 'ASC',
        'suppress_filters' => false,
    ));

    foreach ($point_posts as $post) {
        $show = imm_map_get_field('map_show', $post->ID);
        if (!imm_map_is_point_visible($show)) {
            continue;
        }

        $lat_raw = imm_map_get_field('map_latitude', $post->ID);
        $lng_raw = imm_map_get_field('map_longitude', $post->ID);
        if ($lat_raw === '' || $lng_raw === '' || !is_numeric($lat_raw) || !is_numeric($lng_raw)) {
            continue;
        }

        $lat = (float) $lat_raw;
        $lng = (float) $lng_raw;
        if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
            continue;
        }

        $link = imm_map_get_link_url(imm_map_get_field('map_link', $post->ID));
        if (!$link) {
            $link = get_permalink($post->ID);
        }

        $popup = imm_map_get_field('map_popup', $post->ID);
        $image = get_the_post_thumbnail_url($post->ID, 'medium');
        $point_colour = imm_map_valid_hex(imm_map_get_field('point_colour', $post->ID), '#f5c542');

        $points[] = array(
            'id'    => (int) $post->ID,
            'name'  => html_entity_decode(get_the_title($post->ID), ENT_QUOTES | ENT_HTML5, get_bloginfo('charset') ?: 'UTF-8'),
            'lat'   => $lat,
            'lng'   => $lng,
            'link'  => $link ? esc_url_raw($link) : '',
            'popup' => $popup ? wp_kses_post($popup) : '',
            'image' => $image ? esc_url_raw($image) : '',
            'location' => sanitize_text_field((string) imm_map_get_field('map_location', $post->ID)),
            'color' => $point_colour,
        );
    }

    $region_posts = get_posts(array(
        'post_type'      => 'region',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'orderby'        => 'title',
        'order'          => 'ASC',
        'suppress_filters' => false,
    ));

    foreach ($region_posts as $post) {
        $polygon = imm_map_get_field('map_polygon', $post->ID);
        if (empty($polygon)) {
            continue;
        }

        if (is_string($polygon)) {
            $polygon_data = json_decode($polygon, true);
        } elseif (is_array($polygon)) {
            $polygon_data = $polygon;
        } else {
            continue;
        }

        if (!is_array($polygon_data) || empty($polygon_data)) {
            continue;
        }

        $region_colour = imm_map_valid_hex(imm_map_get_field('region_colour', $post->ID), '#203f61');

        $regions[] = array(
            'id'      => (int) $post->ID,
            'name'    => html_entity_decode(get_the_title($post->ID), ENT_QUOTES | ENT_HTML5, get_bloginfo('charset') ?: 'UTF-8'),
            'polygon' => $polygon_data,
            'link'    => esc_url_raw(get_permalink($post->ID)),
            'color'   => $region_colour,
        );
    }

    return array('points' => $points, 'regions' => $regions);
}

/** Public REST API: /wp-json/interactive-map-manager/v1/map-data */
function imm_map_register_rest_routes() {
    $route_args = array(
        'methods'             => WP_REST_Server::READABLE,
        'callback'            => function () {
            return rest_ensure_response(imm_map_get_data());
        },
        'permission_callback' => '__return_true',
    );

    // Keep the original route for existing Interactive Map Manager templates/integrations.
    register_rest_route('interactive-map-manager/v1', '/map-data', $route_args);

    // Generic route for new Interactive Map Manager installations.
    register_rest_route('interactive-map-manager/v1', '/map-data', $route_args);
}
add_action('rest_api_init', 'imm_map_register_rest_routes');

/**
 * Register generic shortcode [interactive_map_manager] and legacy [interactive_map_manager].
 */
function imm_map_shortcode($atts = array()) {
    $atts = shortcode_atts(array(
        'height'      => '650',
        'zoom'        => '6',
        'open_popup'  => '0',
        'show_points' => '1',
        'show_regions'=> '1',
        'show_cards'  => '1',
        'focus_point' => '',
    ), $atts, 'interactive_map_manager');

    $height = absint($atts['height']);
    if ($height < 300 || $height > 1200) {
        $height = 650;
    }

    wp_enqueue_style('imm-leaflet', 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css', array(), '1.9.4');
    wp_enqueue_style('imm-map-frontend', IMM_MAP_URL . 'assets/css/frontend.css', array('imm-leaflet'), IMM_MAP_VERSION);
    wp_enqueue_script('imm-leaflet', 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js', array(), '1.9.4', true);
    wp_enqueue_script('imm-map-frontend', IMM_MAP_URL . 'assets/js/frontend.js', array('imm-leaflet'), IMM_MAP_VERSION, true);

    $post_id = get_queried_object_id();
    $post_type = $post_id ? get_post_type($post_id) : '';
    $focus_point_id = absint($atts['focus_point']);

    if ($post_type === 'map-point') {
        $focus_point_id = $post_id;
    } elseif (!$focus_point_id && $post_id && in_array($post_type, imm_map_resource_post_types(), true)) {
        $focus_point_id = absint(get_post_meta($post_id, '_imm_map_focus_point_id', true));
    }

    $instance_id = 'imm-map-' . wp_unique_id();
    $data = array(
        'apiUrl'       => esc_url_raw(rest_url('interactive-map-manager/v1/map-data')),
        'postId'       => absint($post_id),
        'postType'     => sanitize_key($post_type),
        'focusPointId' => $focus_point_id,
        'openPopup'    => ($atts['open_popup'] === '1' || $atts['open_popup'] === 'true'),
        'showPoints'   => ($atts['show_points'] !== '0'),
        'showRegions'  => ($atts['show_regions'] !== '0'),
        'showCards'    => ($atts['show_cards'] !== '0'),
        'defaultZoom'  => max(3, min(10, absint($atts['zoom']))),
    );

    return sprintf(
        '<div class="imm-map-wrap"><div id="%1$s" class="imm-map-canvas" style="height:%2$dpx" data-map-config="%3$s"><div class="imm-map-loading">%4$s</div></div><div class="imm-map-point-cards" aria-label="%5$s"></div></div>',
        esc_attr($instance_id),
        $height,
        esc_attr(wp_json_encode($data)),
        esc_html__('Loading interactive map…', 'interactive-map-manager'),
        esc_attr__('Map point cards', 'interactive-map-manager')
    );
}
add_shortcode('interactive_map_manager', 'imm_map_shortcode'); // Backward-compatible shortcode.
add_shortcode('interactive_map_manager', 'imm_map_shortcode'); // Generic plugin shortcode.

/** Resource-like post types can be extended with the filter. */
function imm_map_resource_post_types() {
    $types = array('resource', 'resources');
    return apply_filters('imm_map_resource_post_types', $types);
}

/**
 * Resource editor selector: choose which Map Point a Resource page should focus.
 * The map itself is inserted with [interactive_map_manager] (or legacy [interactive_map_manager]) or via the auto-insert setting.
 */
function imm_map_add_resource_metaboxes() {
    foreach (imm_map_resource_post_types() as $type) {
        if (post_type_exists($type)) {
            add_meta_box(
                'imm-resource-map-focus',
                __('Map Focus', 'interactive-map-manager'),
                'imm_map_resource_focus_metabox',
                $type,
                'side',
                'default'
            );
        }
    }
}
add_action('add_meta_boxes', 'imm_map_add_resource_metaboxes');

function imm_map_resource_focus_metabox($post) {
    wp_nonce_field('imm_save_resource_map_focus', 'imm_resource_map_focus_nonce');
    $selected = absint(get_post_meta($post->ID, '_imm_map_focus_point_id', true));
    $points = get_posts(array('post_type' => 'map-point', 'post_status' => array('publish', 'draft'), 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC'));
    echo '<p>' . esc_html__('Choose a Map Point to center the map on this Resource page. Leave empty to show the full map.', 'interactive-map-manager') . '</p>';
    echo '<select name="imm_map_focus_point_id" style="width:100%">';
    echo '<option value="0">' . esc_html__('— No specific point —', 'interactive-map-manager') . '</option>';
    foreach ($points as $point) {
        printf('<option value="%1$d" %2$s>%3$s</option>', (int) $point->ID, selected($selected, $point->ID, false), esc_html($point->post_title));
    }
    echo '</select>';
}

function imm_map_save_resource_focus($post_id) {
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    if (wp_is_post_revision($post_id)) {
        return;
    }
    if (empty($_POST['imm_resource_map_focus_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['imm_resource_map_focus_nonce'])), 'imm_save_resource_map_focus')) {
        return;
    }
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }
    $point_id = isset($_POST['imm_map_focus_point_id']) ? absint($_POST['imm_map_focus_point_id']) : 0;
    if ($point_id && get_post_type($point_id) === 'map-point') {
        update_post_meta($post_id, '_imm_map_focus_point_id', $point_id);
    } else {
        delete_post_meta($post_id, '_imm_map_focus_point_id');
    }
}
add_action('save_post', 'imm_map_save_resource_focus');

/** Optional automatic map insertion on selected singular post types. */
function imm_map_auto_insert_content($content) {
    if (is_admin() || !is_singular() || !in_the_loop() || !is_main_query()) {
        return $content;
    }
    $enabled = get_option('imm_map_auto_insert_types', array());
    if (!is_array($enabled) || empty($enabled)) {
        return $content;
    }
    $post_type = get_post_type(get_queried_object_id());
    if (!in_array($post_type, $enabled, true)) {
        return $content;
    }
    if (has_shortcode($content, 'interactive_map_manager') || has_shortcode($content, 'interactive_map_manager')) {
        return $content;
    }
    return $content . do_shortcode('[interactive_map_manager]');
}
add_filter('the_content', 'imm_map_auto_insert_content', 99);

/** Settings page. */
function imm_map_register_settings() {
    register_setting('imm_map_settings', 'imm_map_auto_insert_types', array('sanitize_callback' => function ($value) {
        if (!is_array($value)) return array();
        $allowed = array('map-point', 'region');
        foreach (imm_map_resource_post_types() as $type) $allowed[] = $type;
        return array_values(array_intersect(array_map('sanitize_key', $value), $allowed));
    }));
    register_setting('imm_map_settings', 'imm_map_geocoder_endpoint', array('sanitize_callback' => 'esc_url_raw'));
}
add_action('admin_init', 'imm_map_register_settings');

function imm_map_add_settings_page() {
    add_options_page(
        __('Interactive Map Manager Settings', 'interactive-map-manager'),
        __('Interactive Map Manager', 'interactive-map-manager'),
        'manage_options',
        'imm-map-settings',
        'imm_map_render_settings_page'
    );
}
add_action('admin_menu', 'imm_map_add_settings_page');

function imm_map_render_settings_page() {
    if (!current_user_can('manage_options')) return;
    $available_types = array('map-point' => __('Map Point', 'interactive-map-manager'), 'region' => __('Region', 'interactive-map-manager'));
    foreach (imm_map_resource_post_types() as $type) {
        if (post_type_exists($type)) {
            $obj = get_post_type_object($type);
            $available_types[$type] = $obj ? $obj->labels->singular_name : $type;
        }
    }
    $selected = get_option('imm_map_auto_insert_types', array());
    $endpoint = get_option('imm_map_geocoder_endpoint', 'https://nominatim.openstreetmap.org/search');
    ?>
    <div class="wrap">
        <h1><?php esc_html_e('Interactive Map Manager', 'interactive-map-manager'); ?></h1>
        <p><?php esc_html_e('Use the shortcode [interactive_map_manager] in Beaver Builder, Elementor, Gutenberg, or a Themer template. The legacy [interactive_map_manager] shortcode is also supported. The map automatically detects Region and Map Point single pages.', 'interactive-map-manager'); ?></p>
        <form method="post" action="options.php">
            <?php settings_fields('imm_map_settings'); ?>
            <h2><?php esc_html_e('Automatic map insertion', 'interactive-map-manager'); ?></h2>
            <p><?php esc_html_e('Optional: append a map to the content of selected single pages. Leave unchecked if you place the shortcode yourself in a template.', 'interactive-map-manager'); ?></p>
            <?php foreach ($available_types as $type => $label) : ?>
                <label style="display:block;margin:8px 0">
                    <input type="checkbox" name="imm_map_auto_insert_types[]" value="<?php echo esc_attr($type); ?>" <?php checked(in_array($type, (array) $selected, true)); ?>>
                    <?php echo esc_html(sprintf(__('Automatically add map to %s pages', 'interactive-map-manager'), $label)); ?>
                </label>
            <?php endforeach; ?>
            <h2><?php esc_html_e('Location search provider', 'interactive-map-manager'); ?></h2>
            <p><?php esc_html_e('Default is the OpenStreetMap Nominatim search endpoint. You can replace it with a compatible endpoint if needed.', 'interactive-map-manager'); ?></p>
            <input type="url" class="regular-text" name="imm_map_geocoder_endpoint" value="<?php echo esc_attr($endpoint); ?>">
            <p class="description"><?php esc_html_e('Public Nominatim is limited-use: searches must be user-triggered, cached, identified, and no faster than one request per second. Do not use it for autocomplete.', 'interactive-map-manager'); ?></p>
            <?php submit_button(); ?>
        </form>
        <hr>
        <h2><?php esc_html_e('Shortcode examples', 'interactive-map-manager'); ?></h2>
        <p><code>[interactive_map_manager]</code> — <?php esc_html_e('standard map; automatically focuses the current Region or Map Point single page.', 'interactive-map-manager'); ?></p>
        <p><code>[interactive_map_manager height="550" open_popup="1"]</code> — <?php esc_html_e('custom height and open the focused point popup.', 'interactive-map-manager'); ?></p>
        <p><code>[interactive_map_manager focus_point="5322"]</code> — <?php esc_html_e('focus a specific Map Point (useful for Resource pages).', 'interactive-map-manager'); ?></p>
        <p><code>[interactive_map_manager show_cards="0"]</code> — <?php esc_html_e('hide the clickable Map Point cards below the map.', 'interactive-map-manager'); ?></p>
    </div>
    <?php
}

/**
 * Admin assets and ACF/native editing UI.
 */
function imm_map_admin_assets($hook) {
    if (!in_array($hook, array('post.php', 'post-new.php'), true)) {
        return;
    }
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if (!$screen) return;
    $type = $screen->post_type;
    $is_resource = in_array($type, imm_map_resource_post_types(), true);
    if (!in_array($type, array('map-point', 'region'), true) && !$is_resource) {
        return;
    }

    wp_enqueue_style('imm-admin-leaflet', 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css', array(), '1.9.4');
    wp_enqueue_script('imm-admin-leaflet', 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js', array(), '1.9.4', true);

    if ($type === 'region') {
        wp_enqueue_style('imm-leaflet-draw', 'https://cdnjs.cloudflare.com/ajax/libs/leaflet.draw/1.0.4/leaflet.draw.css', array('imm-admin-leaflet'), '1.0.4');
        wp_enqueue_script('imm-leaflet-draw', 'https://cdnjs.cloudflare.com/ajax/libs/leaflet.draw/1.0.4/leaflet.draw.js', array('imm-admin-leaflet'), '1.0.4', true);
    }

    wp_enqueue_style('wp-color-picker');
    wp_enqueue_script('wp-color-picker');
    wp_enqueue_style('imm-map-admin', IMM_MAP_URL . 'assets/css/admin.css', array('imm-admin-leaflet', 'wp-color-picker'), IMM_MAP_VERSION);
    wp_enqueue_script('imm-map-admin', IMM_MAP_URL . 'assets/js/admin.js', array('jquery', 'imm-admin-leaflet'), IMM_MAP_VERSION, true);
    wp_localize_script('imm-map-admin', 'IMMMapAdmin', array(
        'ajaxUrl' => admin_url('admin-ajax.php'),
        'nonce'   => wp_create_nonce('imm_map_admin_nonce'),
        'postId'  => isset($_GET['post']) ? absint($_GET['post']) : 0,
        'strings' => array(
            'searching' => __('Searching…', 'interactive-map-manager'),
            'find' => __('Find Coordinates', 'interactive-map-manager'),
            'choose' => __('Select this location', 'interactive-map-manager'),
            'noResults' => __('No locations found. Try a more specific place or address.', 'interactive-map-manager'),
            'searchError' => __('Location search failed. Please try again later.', 'interactive-map-manager'),
            'selected' => __('Location selected. Latitude and longitude have been filled in.', 'interactive-map-manager'),
            'attribution' => __('Search powered by OpenStreetMap contributors.', 'interactive-map-manager'),
        ),
    ));
}
add_action('admin_enqueue_scripts', 'imm_map_admin_assets');

/** Native meta boxes used only when ACF is not active. */
function imm_map_add_fallback_metaboxes() {
    if (function_exists('acf_add_local_field_group')) {
        return;
    }
    add_meta_box('imm-map-point-fields', __('Map Point Details', 'interactive-map-manager'), 'imm_map_point_fallback_metabox', 'map-point', 'normal', 'high');
    add_meta_box('imm-region-fields', __('Region Details', 'interactive-map-manager'), 'imm_map_region_fallback_metabox', 'region', 'normal', 'high');
}
add_action('add_meta_boxes', 'imm_map_add_fallback_metaboxes');

function imm_map_fallback_field($post_id, $key) {
    return get_post_meta($post_id, $key, true);
}

function imm_map_point_fallback_metabox($post) {
    wp_nonce_field('imm_save_map_fields', 'imm_map_fields_nonce');
    $location = imm_map_fallback_field($post->ID, 'map_location');
    $lat = imm_map_fallback_field($post->ID, 'map_latitude');
    $lng = imm_map_fallback_field($post->ID, 'map_longitude');
    $link = imm_map_get_link_url(imm_map_fallback_field($post->ID, 'map_link'));
    $popup = imm_map_fallback_field($post->ID, 'map_popup');
    $color = imm_map_valid_hex(imm_map_fallback_field($post->ID, 'point_colour'), '#f5c542');
    $show = imm_map_is_point_visible(imm_map_fallback_field($post->ID, 'map_show'));
    ?>
    <div class="imm-admin-fields">
        <p><label for="imm_map_location"><strong><?php esc_html_e('Map Location', 'interactive-map-manager'); ?></strong></label><input type="text" id="imm_map_location" name="imm_map_location" value="<?php echo esc_attr($location); ?>" class="widefat"></p>
        <div class="imm-admin-search-row"><button type="button" class="button button-primary" id="imm-find-coordinates"><?php esc_html_e('Find Coordinates', 'interactive-map-manager'); ?></button><span class="imm-admin-search-note"><?php esc_html_e('Enter a place name/address, then search. This is not autocomplete.', 'interactive-map-manager'); ?></span></div>
        <div id="imm-location-results" class="imm-location-results"></div>
        <div id="imm-location-status" class="imm-location-status"></div>
        <div class="imm-admin-grid">
            <p><label for="imm_map_latitude"><strong><?php esc_html_e('Map Latitude', 'interactive-map-manager'); ?></strong></label><input type="number" step="any" id="imm_map_latitude" name="imm_map_latitude" value="<?php echo esc_attr($lat); ?>" class="widefat"></p>
            <p><label for="imm_map_longitude"><strong><?php esc_html_e('Map Longitude', 'interactive-map-manager'); ?></strong></label><input type="number" step="any" id="imm_map_longitude" name="imm_map_longitude" value="<?php echo esc_attr($lng); ?>" class="widefat"></p>
        </div>
        <div id="imm-point-picker-map" class="imm-admin-map"></div>
        <p class="description"><?php esc_html_e('You can drag the marker or click the map to adjust the coordinates. © OpenStreetMap contributors.', 'interactive-map-manager'); ?></p>
        <p><label for="imm_map_link"><strong><?php esc_html_e('Map Link (optional)', 'interactive-map-manager'); ?></strong></label><input type="url" id="imm_map_link" name="imm_map_link" value="<?php echo esc_attr($link); ?>" class="widefat"></p>
        <p><label for="imm_map_popup"><strong><?php esc_html_e('Map Popup', 'interactive-map-manager'); ?></strong></label><textarea id="imm_map_popup" name="imm_map_popup" rows="4" class="widefat"><?php echo esc_textarea($popup); ?></textarea></p>
        <p><label for="imm_point_colour"><strong><?php esc_html_e('Point Colour', 'interactive-map-manager'); ?></strong></label><input type="text" class="imm-color-field" id="imm_point_colour" name="imm_point_colour" value="<?php echo esc_attr($color); ?>"></p>
        <p><label><input type="checkbox" name="imm_map_show" value="show" <?php checked($show); ?>> <?php esc_html_e('Show this point on the map', 'interactive-map-manager'); ?></label></p>
    </div>
    <?php
}

function imm_map_region_fallback_metabox($post) {
    wp_nonce_field('imm_save_map_fields', 'imm_map_fields_nonce');
    $polygon = imm_map_fallback_field($post->ID, 'map_polygon');
    if (is_array($polygon)) $polygon = wp_json_encode($polygon);
    $color = imm_map_valid_hex(imm_map_fallback_field($post->ID, 'region_colour'), '#203f61');
    ?>
    <div class="imm-admin-fields">
        <p><?php esc_html_e('Draw or edit the region boundary below. Save the post to store the polygon.', 'interactive-map-manager'); ?></p>
        <div id="imm-region-editor-map" class="imm-admin-map imm-region-editor-map"></div>
        <p><label for="imm_map_polygon"><strong><?php esc_html_e('Map Polygon (GeoJSON)', 'interactive-map-manager'); ?></strong></label><textarea id="imm_map_polygon" name="imm_map_polygon" rows="7" class="widefat"><?php echo esc_textarea($polygon); ?></textarea></p>
        <p><label for="imm_region_colour"><strong><?php esc_html_e('Region Colour', 'interactive-map-manager'); ?></strong></label><input type="text" class="imm-color-field" id="imm_region_colour" name="imm_region_colour" value="<?php echo esc_attr($color); ?>"></p>
    </div>
    <?php
}

function imm_map_save_fallback_fields($post_id) {
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (wp_is_post_revision($post_id)) return;
    if (empty($_POST['imm_map_fields_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['imm_map_fields_nonce'])), 'imm_save_map_fields')) return;
    if (!current_user_can('edit_post', $post_id)) return;

    $type = get_post_type($post_id);
    if ($type === 'map-point') {
        $text_fields = array('map_location' => 'imm_map_location', 'map_link' => 'imm_map_link', 'map_popup' => 'imm_map_popup');
        foreach ($text_fields as $meta_key => $input_key) {
            if (isset($_POST[$input_key])) {
                $value = wp_unslash($_POST[$input_key]);
                if ($meta_key === 'map_link') $value = esc_url_raw($value);
                elseif ($meta_key === 'map_popup') $value = wp_kses_post($value);
                else $value = sanitize_text_field($value);
                update_post_meta($post_id, $meta_key, $value);
            }
        }
        foreach (array('map_latitude' => 'imm_map_latitude', 'map_longitude' => 'imm_map_longitude') as $meta_key => $input_key) {
            if (isset($_POST[$input_key]) && is_numeric($_POST[$input_key])) {
                update_post_meta($post_id, $meta_key, (string) (float) wp_unslash($_POST[$input_key]));
            }
        }
        $color = isset($_POST['imm_point_colour']) ? sanitize_hex_color(wp_unslash($_POST['imm_point_colour'])) : '';
        update_post_meta($post_id, 'point_colour', $color ?: '#f5c542');
        update_post_meta($post_id, 'map_show', isset($_POST['imm_map_show']) ? 'show' : '');
    } elseif ($type === 'region') {
        if (isset($_POST['imm_map_polygon'])) {
            $polygon = wp_unslash($_POST['imm_map_polygon']);
            $decoded = json_decode($polygon, true);
            if (is_array($decoded)) update_post_meta($post_id, 'map_polygon', wp_json_encode($decoded));
        }
        $color = isset($_POST['imm_region_colour']) ? sanitize_hex_color(wp_unslash($_POST['imm_region_colour'])) : '';
        update_post_meta($post_id, 'region_colour', $color ?: '#203f61');
    }
}
add_action('save_post', 'imm_map_save_fallback_fields');

/** AJAX geocoder: deliberate search button only, with cache + one-request-per-second guard. */
function imm_map_ajax_geocode() {
    check_ajax_referer('imm_map_admin_nonce', 'nonce');

    $post_id = isset($_POST['post_id']) ? absint($_POST['post_id']) : 0;
    if ($post_id) {
        $can_edit = current_user_can('edit_post', $post_id) && get_post_type($post_id) === 'map-point';
    } else {
        // Allow searches while creating a new Map Point before its first save.
        $can_edit = current_user_can('edit_posts');
    }
    if (!$can_edit) {
        wp_send_json_error(array('message' => __('You do not have permission to edit this Map Point.', 'interactive-map-manager')), 403);
    }

    if ($post_id && get_post_type($post_id) !== 'map-point') {
        wp_send_json_error(array('message' => __('Location search is available for Map Points only.', 'interactive-map-manager')), 400);
    }

    $query = isset($_POST['query']) ? sanitize_text_field(wp_unslash($_POST['query'])) : '';
    if (strlen($query) < 3) {
        wp_send_json_error(array('message' => __('Enter at least 3 characters.', 'interactive-map-manager')), 400);
    }

    $cache_key = 'imm_geo_' . md5(strtolower(trim($query)));
    $cached = get_transient($cache_key);
    if (is_array($cached)) {
        wp_send_json_success($cached);
    }

    $lock_key = 'imm_geocode_last_request';
    if (get_transient($lock_key)) {
        wp_send_json_error(array('message' => __('Please wait a moment before searching again. The public geocoding service allows at most one request per second.', 'interactive-map-manager')), 429);
    }
    set_transient($lock_key, 1, 2);

    $endpoint = get_option('imm_map_geocoder_endpoint', 'https://nominatim.openstreetmap.org/search');
    $endpoint = apply_filters('imm_map_geocoder_endpoint', $endpoint);
    $url = add_query_arg(array(
        'q' => $query,
        'format' => 'jsonv2',
        'limit' => 5,
        'addressdetails' => 1,
    ), $endpoint);

    $admin_email = sanitize_email(get_option('admin_email'));
    $response = wp_remote_get($url, array(
        'timeout' => 15,
        'redirection' => 2,
        'headers' => array(
            'User-Agent' => 'Interactive-Map-Manager/' . IMM_MAP_VERSION . ' (' . home_url('/') . '; ' . $admin_email . ')',
            'Referer' => home_url('/'),
            'Accept' => 'application/json',
        ),
    ));

    if (is_wp_error($response)) {
        wp_send_json_error(array('message' => __('Could not connect to the location search service. Please try again later.', 'interactive-map-manager')), 502);
    }

    $status = wp_remote_retrieve_response_code($response);
    if ($status !== 200) {
        $message = $status === 429 ? __('The location service is temporarily rate-limiting searches. Please wait and try again.', 'interactive-map-manager') : __('The location service returned an error. Please try again later.', 'interactive-map-manager');
        wp_send_json_error(array('message' => $message), $status);
    }

    $results = json_decode(wp_remote_retrieve_body($response), true);
    if (!is_array($results) || empty($results)) {
        wp_send_json_error(array('message' => __('No locations found. Try including the town, region, and country.', 'interactive-map-manager')), 404);
    }

    $clean_results = array();
    foreach ($results as $result) {
        if (!isset($result['lat'], $result['lon']) || !is_numeric($result['lat']) || !is_numeric($result['lon'])) continue;
        $lat = (float) $result['lat'];
        $lng = (float) $result['lon'];
        if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) continue;
        $clean_results[] = array(
            'display_name' => isset($result['display_name']) ? sanitize_text_field($result['display_name']) : $query,
            'lat' => $lat,
            'lng' => $lng,
        );
    }

    if (empty($clean_results)) {
        wp_send_json_error(array('message' => __('No valid coordinates were returned for this search.', 'interactive-map-manager')), 404);
    }

    set_transient($cache_key, $clean_results, 30 * DAY_IN_SECONDS);
    wp_send_json_success($clean_results);
}
add_action('wp_ajax_imm_map_geocode', 'imm_map_ajax_geocode');

/** Admin notice if ACF is missing; plugin still operates through fallback fields. */
function imm_map_admin_notice() {
    if (!current_user_can('manage_options')) return;
    if (!function_exists('acf_add_local_field_group')) {
        echo '<div class="notice notice-info"><p><strong>Interactive Map Manager:</strong> ' . esc_html__('ACF is not active. The plugin is using its built-in Map Point and Region field panels instead.', 'interactive-map-manager') . '</p></div>';
    }
}
add_action('admin_notices', 'imm_map_admin_notice');

/** Flush rewrite rules on activation/deactivation. */
function imm_map_activate() {
    imm_map_register_post_types();
    flush_rewrite_rules();
}
register_activation_hook(__FILE__, 'imm_map_activate');

function imm_map_deactivate() {
    flush_rewrite_rules();
}
register_deactivation_hook(__FILE__, 'imm_map_deactivate');
