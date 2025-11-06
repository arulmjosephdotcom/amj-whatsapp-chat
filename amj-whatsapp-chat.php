<?php
/**
 * Plugin Name: AMJ WhatsApp Chat
 * Plugin URI: https://arulmjoseph.com/apps/whatsapp-widget
 * Description: Floating WhatsApp chat widget with customizable agent content.
 * Version: 1.0.0
 * Author: Arul M Joseph
 * Author URI: https://arulmjoseph.com
 * Text Domain: amj-whatsapp-chat
 * Domain Path: /languages
 */

if (!defined('ABSPATH')) {
    exit;
}

final class AMJ_WhatsApp_Chat {
    const OPTION_KEY = 'amj_whatsapp_chat_options';
    const VERSION = '1.0.0';

    /**
     * Bootstraps hooks.
     */
    public function __construct() {
        add_action('admin_menu', [$this, 'register_settings_page']);
        add_action('admin_init', [$this, 'register_settings']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_assets']);
        add_action('wp_enqueue_scripts', [$this, 'enqueue_public_assets']);
        add_action('wp_footer', [$this, 'render_widget']);
        add_filter('plugin_action_links_' . plugin_basename(__FILE__), [$this, 'add_settings_link']);
    }

    /**
     * Adds a link to open the settings page from the plugins screen.
     */
    public function add_settings_link($links) {
        $links[] = '<a href="' . esc_url(admin_url('options-general.php?page=amj-whatsapp-chat')) . '">' . esc_html__('Settings', 'amj-whatsapp-chat') . '</a>';
        return $links;
    }

    /**
     * Registers the plugin settings page.
     */
    public function register_settings_page() {
        add_options_page(
            __('AMJ WhatsApp Chat', 'amj-whatsapp-chat'),
            __('WhatsApp Chat', 'amj-whatsapp-chat'),
            'manage_options',
            'amj-whatsapp-chat',
            [$this, 'render_settings_page']
        );
    }

    /**
     * Enqueue admin scripts for media uploader.
     */
    public function enqueue_admin_assets($hook) {
        if ($hook === 'settings_page_amj-whatsapp-chat') {
            wp_enqueue_media();
            wp_enqueue_style('wp-color-picker');
            wp_enqueue_script(
                'amj-whatsapp-chat-admin',
                plugin_dir_url(__FILE__) . 'assets/js/admin.js',
                ['jquery', 'wp-color-picker'],
                self::VERSION,
                true
            );
        }
    }

    /**
     * Register plugin settings and fields.
     */
    public function register_settings() {
        register_setting(self::OPTION_KEY, self::OPTION_KEY, [$this, 'sanitize_options']);

        add_settings_section(
            'amj_whatsapp_chat_agent_section',
            __('Agent Details', 'amj-whatsapp-chat'),
            '__return_false',
            self::OPTION_KEY
        );

        $fields = [
            'agent_name' => [
                'label' => __('Agent Name', 'amj-whatsapp-chat'),
                'type' => 'text',
                'placeholder' => __('e.g. Brian', 'amj-whatsapp-chat'),
            ],
            'agent_title' => [
                'label' => __('Agent Title', 'amj-whatsapp-chat'),
                'type' => 'text',
                'placeholder' => __('e.g. Assistant', 'amj-whatsapp-chat'),
            ],
            'agent_avatar' => [
                'label' => __('Agent Avatar URL', 'amj-whatsapp-chat'),
                'type' => 'media',
                'placeholder' => __('Paste image URL or use Upload', 'amj-whatsapp-chat'),
            ],
            'intro_message' => [
                'label' => __('Intro Message', 'amj-whatsapp-chat'),
                'type' => 'textarea',
                'placeholder' => __('Hey! Describe your question...', 'amj-whatsapp-chat'),
            ],
        ];

        foreach ($fields as $field_id => $field_args) {
            add_settings_field(
                $field_id,
                $field_args['label'],
                [$this, 'render_field'],
                self::OPTION_KEY,
                'amj_whatsapp_chat_agent_section',
                array_merge(['id' => $field_id], $field_args)
            );
        }

        add_settings_section(
            'amj_whatsapp_chat_behavior_section',
            __('Widget Content', 'amj-whatsapp-chat'),
            '__return_false',
            self::OPTION_KEY
        );

        $widget_fields = [
            'badge_text' => [
                'label' => __('Badge Text', 'amj-whatsapp-chat'),
                'type' => 'text',
                'placeholder' => __('Any questions? Ask in WhatsApp', 'amj-whatsapp-chat'),
            ],
            'start_button_text' => [
                'label' => __('Start Button Text', 'amj-whatsapp-chat'),
                'type' => 'text',
                'placeholder' => __('Start Chat', 'amj-whatsapp-chat'),
            ],
            'whatsapp_number' => [
                'label' => __('WhatsApp Number', 'amj-whatsapp-chat'),
                'type' => 'text',
                'placeholder' => __('e.g. 15551234567', 'amj-whatsapp-chat'),
            ],
            'prefill_message' => [
                'label' => __('Prefill Message', 'amj-whatsapp-chat'),
                'type' => 'text',
                'placeholder' => __('Hi! I need help with...', 'amj-whatsapp-chat'),
            ],
            'delay_ms' => [
                'label' => __('Auto-open Delay (ms)', 'amj-whatsapp-chat'),
                'type' => 'number',
                'placeholder' => '0',
            ],
            'header_color' => [
                'label' => __('Popup Header Color', 'amj-whatsapp-chat'),
                'type' => 'color',
                'placeholder' => '#3ad46b',
            ],
            'button_color' => [
                'label' => __('Start Button Color', 'amj-whatsapp-chat'),
                'type' => 'color',
                'placeholder' => '#34d859',
            ],
        ];

        foreach ($widget_fields as $field_id => $field_args) {
            add_settings_field(
                $field_id,
                $field_args['label'],
                [$this, 'render_field'],
                self::OPTION_KEY,
                'amj_whatsapp_chat_behavior_section',
                array_merge(['id' => $field_id], $field_args)
            );
        }

        add_settings_section(
            'amj_whatsapp_chat_display_section',
            __('Display Settings', 'amj-whatsapp-chat'),
            '__return_false',
            self::OPTION_KEY
        );

        add_settings_field(
            'display_pages',
            __('Display On', 'amj-whatsapp-chat'),
            [$this, 'render_display_pages_field'],
            self::OPTION_KEY,
            'amj_whatsapp_chat_display_section'
        );

        add_settings_section(
            'amj_whatsapp_chat_support_section',
            __('Credits', 'amj-whatsapp-chat'),
            [$this, 'render_credits_section'],
            self::OPTION_KEY
        );
    }

    /**
     * Outputs credit information in the settings page.
     */
    public function render_credits_section() {
        printf(
            '<p>%1$s <a href="%2$s" target="_blank" rel="noopener">%3$s</a>.</p>',
            esc_html__('This WhatsApp widget is crafted by', 'amj-whatsapp-chat'),
            esc_url('https://arulmjoseph.com/apps/whatsapp-widget'),
            esc_html__('Arul M Joseph', 'amj-whatsapp-chat')
        );
    }

    /**
     * Sanitizes option values before saving.
     */
    public function sanitize_options($input) {
        $defaults = $this->get_default_options();
        $output = wp_parse_args($input, $defaults);

        $output['agent_name'] = sanitize_text_field($output['agent_name']);
        $output['agent_title'] = sanitize_text_field($output['agent_title']);
        $output['agent_avatar'] = esc_url_raw($output['agent_avatar']);
        $output['intro_message'] = wp_kses_post($output['intro_message']);
        $output['badge_text'] = sanitize_text_field($output['badge_text']);
        $output['start_button_text'] = sanitize_text_field($output['start_button_text']);
        $output['whatsapp_number'] = preg_replace('/[^0-9]/', '', $output['whatsapp_number']);
        $output['prefill_message'] = sanitize_text_field($output['prefill_message']);
        $output['delay_ms'] = isset($output['delay_ms']) ? absint($output['delay_ms']) : 0;
        $output['header_color'] = $this->normalize_color(isset($input['header_color']) ? $input['header_color'] : '', $defaults['header_color']);
        $output['button_color'] = $this->normalize_color(isset($input['button_color']) ? $input['button_color'] : '', $defaults['button_color']);
        $display = isset($input['display_pages']) ? sanitize_text_field($input['display_pages']) : 'all';
        $output['display_pages'] = in_array($display, ['all', 'home', 'none'], true) ? $display : 'all';

        return $output;
    }

    /**
     * Renders text, number, textarea, and media fields.
     */
    public function render_field($args) {
        $options = $this->get_options();
        $value = isset($options[$args['id']]) ? $options[$args['id']] : '';
        $placeholder = isset($args['placeholder']) ? $args['placeholder'] : '';

        switch ($args['type']) {
            case 'textarea':
                printf(
                    '<textarea name="%1$s[%2$s]" id="%2$s" rows="3" class="large-text" placeholder="%3$s">%4$s</textarea>',
                    esc_attr(self::OPTION_KEY),
                    esc_attr($args['id']),
                    esc_attr($placeholder),
                    esc_textarea($value)
                );
                break;
            case 'number':
                printf(
                    '<input type="number" name="%1$s[%2$s]" id="%2$s" value="%3$s" placeholder="%4$s" class="small-text" />',
                    esc_attr(self::OPTION_KEY),
                    esc_attr($args['id']),
                    esc_attr($value),
                    esc_attr($placeholder)
                );
                break;
            case 'media':
                printf(
                    '<div class="amj-whatsapp-chat-media-field"><input type="text" name="%1$s[%2$s]" id="%2$s" value="%3$s" placeholder="%4$s" class="regular-text" /><button type="button" class="button amj-whatsapp-chat-upload" data-target="%2$s">%5$s</button></div>',
                    esc_attr(self::OPTION_KEY),
                    esc_attr($args['id']),
                    esc_attr($value),
                    esc_attr($placeholder),
                    esc_html__('Upload', 'amj-whatsapp-chat')
                );
                if (!empty($value)) {
                    printf('<p><img src="%1$s" alt="" style="max-width:80px;height:auto;border-radius:50%%;" /></p>', esc_url($value));
                }
                break;
            case 'color':
                $defaults = $this->get_default_options();
                $default_color = isset($defaults[$args['id']]) ? $defaults[$args['id']] : '#34d859';
                printf(
                    '<input type="text" name="%1$s[%2$s]" id="%2$s" value="%3$s" class="amj-color-field" data-default-color="%4$s" />',
                    esc_attr(self::OPTION_KEY),
                    esc_attr($args['id']),
                    esc_attr($value),
                    esc_attr($default_color)
                );
                break;
            default:
                printf(
                    '<input type="%5$s" name="%1$s[%2$s]" id="%2$s" value="%3$s" placeholder="%4$s" class="regular-text" />',
                    esc_attr(self::OPTION_KEY),
                    esc_attr($args['id']),
                    esc_attr($value),
                    esc_attr($placeholder),
                    esc_attr($args['type'])
                );
        }
    }

    /**
     * Allows selecting where the widget appears.
     */
    public function render_display_pages_field() {
        $options = $this->get_options();
        $display = isset($options['display_pages']) ? $options['display_pages'] : 'all';
        $choices = [
            'all' => __('All Pages', 'amj-whatsapp-chat'),
            'home' => __('Homepage Only', 'amj-whatsapp-chat'),
            'none' => __('Disable Widget', 'amj-whatsapp-chat'),
        ];

        foreach ($choices as $value => $label) {
            printf(
                '<label><input type="radio" name="%1$s[display_pages]" value="%2$s" %3$s /> %4$s</label><br>',
                esc_attr(self::OPTION_KEY),
                esc_attr($value),
                checked($display, $value, false),
                esc_html($label)
            );
        }
    }

    /**
     * Outputs the settings page markup.
     */
    public function render_settings_page() {
        if (!current_user_can('manage_options')) {
            return;
        }
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('AMJ WhatsApp Chat', 'amj-whatsapp-chat'); ?></h1>
            <form method="post" action="options.php">
                <?php
                settings_fields(self::OPTION_KEY);
                do_settings_sections(self::OPTION_KEY);
                submit_button(__('Save Settings', 'amj-whatsapp-chat'));
                ?>
            </form>
        </div>
        <?php
    }

    /**
     * Enqueues styles and scripts on the front-end.
     */
    public function enqueue_public_assets() {
        if (!$this->should_display_widget()) {
            return;
        }

        wp_enqueue_style(
            'amj-whatsapp-chat',
            plugin_dir_url(__FILE__) . 'assets/css/widget.css',
            [],
            self::VERSION
        );

        wp_enqueue_script(
            'amj-whatsapp-chat',
            plugin_dir_url(__FILE__) . 'assets/js/widget.js',
            [],
            self::VERSION,
            true
        );

        wp_localize_script('amj-whatsapp-chat', 'AMJWhatsAppChat', [
            'delay' => $this->get_options()['delay_ms'],
            'creditLabel' => esc_html__('Powered by', 'amj-whatsapp-chat'),
        ]);
    }

    /**
     * Renders the widget markup in the footer.
     */
    public function render_widget() {
        if (!$this->should_display_widget()) {
            return;
        }

        $options = $this->get_options();
        if (empty($options['whatsapp_number'])) {
            return;
        }

        $avatar = !empty($options['agent_avatar']) ? $options['agent_avatar'] : plugin_dir_url(__FILE__) . 'assets/images/default-avatar.svg';
        $prefill = rawurlencode($options['prefill_message']);
        $chat_url = sprintf('https://wa.me/%1$s%2$s', $options['whatsapp_number'], $prefill ? '?text=' . $prefill : '');
        $defaults = $this->get_default_options();
        $header_color = $this->normalize_color(isset($options['header_color']) ? $options['header_color'] : '', $defaults['header_color']);
        $button_color = $this->normalize_color(isset($options['button_color']) ? $options['button_color'] : '', $defaults['button_color']);
        $header_color_dark = $this->adjust_color($header_color, -0.18);
        $button_color_dark = $this->adjust_color($button_color, -0.22);
        $button_shadow = $this->hex_to_rgba($button_color, 0.25);
        $button_shadow_hover = $this->hex_to_rgba($button_color, 0.32);
        $style_vars = [
            '--amj-header-color' => $header_color,
            '--amj-header-color-dark' => $header_color_dark,
            '--amj-button-color' => $button_color,
            '--amj-button-color-dark' => $button_color_dark,
            '--amj-button-shadow' => $button_shadow,
            '--amj-button-shadow-hover' => $button_shadow_hover,
        ];
        $style_attr = '';
        foreach ($style_vars as $var => $val) {
            if (!empty($val)) {
                $style_attr .= $var . ':' . $val . ';';
            }
        }
        ?>
        <div class="amj-whatsapp-widget" data-chat-url="<?php echo esc_url($chat_url); ?>"<?php echo $style_attr ? ' style="' . esc_attr($style_attr) . '"' : ''; ?>>
            <button type="button" class="amj-whatsapp-badge">
                <span class="amj-whatsapp-icon" aria-hidden="true">
                    <?php echo $this->get_whatsapp_icon_svg(); ?>
                </span>
                <span class="amj-whatsapp-text"><?php echo esc_html($options['badge_text']); ?></span>
                <span class="amj-whatsapp-indicator" aria-hidden="true"></span>
            </button>
            <div style="margin-top:0.45rem;display:flex!important;justify-content:flex-end;align-items:center;gap:0.35rem;font-size:0.68rem!important;color:rgba(23,71,45,0.65)!important;text-align:right;">
                <span style="text-transform:uppercase;letter-spacing:0.06em;"><?php esc_html_e('Powered by', 'amj-whatsapp-chat'); ?></span>
                <a href="https://arulmjoseph.com/apps/whatsapp-widget" target="_blank" rel="noopener" style="color:#1faa3f!important;font-weight:600!important;text-decoration:none!important;"><?php esc_html_e('AMJ WhatsApp Widget', 'amj-whatsapp-chat'); ?></a>
            </div>
            <div class="amj-whatsapp-popup" role="dialog" aria-hidden="true">
                <header class="amj-whatsapp-header">
                    <div class="amj-whatsapp-agent">
                        <img src="<?php echo esc_url($avatar); ?>" alt="<?php echo esc_attr($options['agent_name']); ?>" class="amj-whatsapp-avatar" loading="lazy" />
                        <div>
                            <p class="amj-whatsapp-agent-name"><?php echo esc_html($options['agent_name']); ?></p>
                            <p class="amj-whatsapp-agent-title"><?php echo esc_html($options['agent_title']); ?></p>
                        </div>
                    </div>
                    <button type="button" class="amj-whatsapp-close" aria-label="<?php esc_attr_e('Close chat', 'amj-whatsapp-chat'); ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="#30bf39" aria-hidden="true" focusable="false">
                            <path fill="#ffffff" d="M19 6.41 17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"/>
                            <path d="M0 0h24v24H0z" fill="none"/>
                        </svg>
                    </button>
                </header>
                <div class="amj-whatsapp-body">
                    <div class="amj-whatsapp-message">
                        <p><?php echo wp_kses_post($options['intro_message']); ?></p>
                        <time><?php echo esc_html__('Just now', 'amj-whatsapp-chat'); ?></time>
                    </div>
                </div>
                <footer class="amj-whatsapp-footer">
                    <a href="<?php echo esc_url($chat_url); ?>" class="amj-whatsapp-start" target="_blank" rel="noopener">
                        <span class="amj-whatsapp-label"><?php echo esc_html($options['start_button_text']); ?></span>
                        <span class="amj-whatsapp-start-icon" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
                                <path d="M3.293 2.293a1 1 0 0 1 1.414 0l5 5a1 1 0 0 1 0 1.414l-5 5a1 1 0 0 1-1.414-1.414L7.586 8 3.293 3.707a1 1 0 0 1 0-1.414z" fill="currentColor"/>
                            </svg>
                        </span>
                    </a>
                </footer>
            </div>
        </div>
        <?php
    }

    /**
     * Determines whether the widget should be rendered on the current request.
     */
    private function should_display_widget() {
        $options = $this->get_options();
        $display = isset($options['display_pages']) ? $options['display_pages'] : 'all';

        if ($display === 'none') {
            return false;
        }

        if ($display === 'home' && !is_front_page()) {
            return false;
        }

        return true;
    }

    /**
     * Return saved options merged with defaults.
     */
    private function get_options() {
        $saved = get_option(self::OPTION_KEY, []);
        return wp_parse_args($saved, $this->get_default_options());
    }

    /**
     * Default option values for new installs.
     */
    private function get_default_options() {
        return [
            'agent_name' => __('Brian', 'amj-whatsapp-chat'),
            'agent_title' => __('Assistant', 'amj-whatsapp-chat'),
            'agent_avatar' => '',
            'intro_message' => __("Hey! Describe your question, I'll respond as soon as possible.", 'amj-whatsapp-chat'),
            'badge_text' => __('Any questions? Ask in WhatsApp', 'amj-whatsapp-chat'),
            'start_button_text' => __('Start Chat', 'amj-whatsapp-chat'),
            'whatsapp_number' => '',
            'prefill_message' => __('Hi! I need help with...', 'amj-whatsapp-chat'),
            'delay_ms' => 0,
            'header_color' => '#3ad46b',
            'button_color' => '#34d859',
            'display_pages' => 'all',
        ];
    }

    /**
     * Returns the WhatsApp SVG icon markup.
     */
    private function get_whatsapp_icon_svg() {
        return '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true" focusable="false"><path d="M13.601 2.326A7.85 7.85 0 0 0 7.994 0C3.627 0 .068 3.558.064 7.926c0 1.399.366 2.76 1.057 3.965L0 16l4.204-1.102a7.9 7.9 0 0 0 3.79.965h.004c4.368 0 7.926-3.558 7.93-7.93A7.9 7.9 0 0 0 13.6 2.326zM7.994 14.521a6.6 6.6 0 0 1-3.356-.92l-.24-.144-2.494.654.666-2.433-.156-.251a6.56 6.56 0 0 1-1.007-3.505c0-3.626 2.957-6.584 6.591-6.584a6.56 6.56 0 0 1 4.66 1.931 6.56 6.56 0 0 1 1.928 4.66c-.004 3.639-2.961 6.592-6.592 6.592m3.615-4.934c-.197-.099-1.17-.578-1.353-.646-.182-.065-.315-.099-.445.099-.133.197-.513.646-.627.775-.114.133-.232.148-.43.05-.197-.1-.836-.308-1.592-.985-.59-.525-.985-1.175-1.103-1.372-.114-.198-.011-.304.088-.403.087-.088.197-.232.296-.346.1-.114.133-.198.198-.33.065-.134.034-.248-.015-.347-.05-.099-.445-1.076-.612-1.47-.16-.389-.323-.335-.445-.34-.114-.007-.247-.007-.38-.007a.73.73 0 0 0-.529.247c-.182.198-.691.677-.691 1.654s.71 1.916.81 2.049c.098.133 1.394 2.132 3.383 2.992.47.205.84.326 1.129.418.475.152.904.129 1.246.08.38-.058 1.171-.48 1.338-.943.164-.464.164-.86.114-.943-.049-.084-.182-.133-.38-.232"/></svg>';
    }

    /**
     * Ensures colors are valid hex values, returning a fallback when invalid.
     */
    private function normalize_color($color, $default) {
        $sanitized = sanitize_hex_color($color);
        if (!$sanitized) {
            $sanitized = sanitize_hex_color($default);
        }
        return $sanitized ? $sanitized : '#34d859';
    }

    /**
     * Adjusts a hex color by a percentage to create lighter/darker variants.
     */
    private function adjust_color($hex, $percent) {
        $base = sanitize_hex_color($hex);
        if (!$base) {
            return '#1faa3f';
        }
        $percent = max(-1, min(1, (float) $percent));
        $hex_value = ltrim($base, '#');
        if (strlen($hex_value) === 3) {
            $hex_value = $hex_value[0] . $hex_value[0] . $hex_value[1] . $hex_value[1] . $hex_value[2] . $hex_value[2];
        }
        $rgb = [
            hexdec(substr($hex_value, 0, 2)),
            hexdec(substr($hex_value, 2, 2)),
            hexdec(substr($hex_value, 4, 2)),
        ];
        foreach ($rgb as &$component) {
            $component = (int) round($component + ($percent * 255));
            $component = max(0, min(255, $component));
        }
        return sprintf('#%02x%02x%02x', $rgb[0], $rgb[1], $rgb[2]);
    }

    /**
     * Converts a hex color to an rgba() string with the supplied alpha channel.
     */
    private function hex_to_rgba($hex, $alpha) {
        $base = sanitize_hex_color($hex);
        if (!$base) {
            $base = '#1faa3f';
        }
        $hex_value = ltrim($base, '#');
        if (strlen($hex_value) === 3) {
            $hex_value = $hex_value[0] . $hex_value[0] . $hex_value[1] . $hex_value[1] . $hex_value[2] . $hex_value[2];
        }
        $r = hexdec(substr($hex_value, 0, 2));
        $g = hexdec(substr($hex_value, 2, 2));
        $b = hexdec(substr($hex_value, 4, 2));
        $alpha = max(0, min(1, (float) $alpha));
        return sprintf('rgba(%d, %d, %d, %.2f)', $r, $g, $b, $alpha);
    }
}

new AMJ_WhatsApp_Chat();
