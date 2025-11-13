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
        add_action('admin_notices', [$this, 'display_admin_notices']);
    }

    /**
     * Display admin notices for settings updates.
     */
    public function display_admin_notices() {
        if (!isset($_GET['page']) || $_GET['page'] !== 'amj-whatsapp-chat') {
            return;
        }

        if (isset($_GET['settings-updated']) && $_GET['settings-updated'] === 'true') {
            ?>
            <div class="notice notice-success is-dismissible">
                <p><strong><?php esc_html_e('WhatsApp Chat settings saved successfully!', 'amj-whatsapp-chat'); ?></strong></p>
            </div>
            <?php
        }
    }

    /**
     * Adds a link to open the settings page from the plugins screen.
     */
    public function add_settings_link($links) {
        $links[] = '<a href="' . esc_url(admin_url('admin.php?page=amj-whatsapp-chat')) . '">' . esc_html__('Settings', 'amj-whatsapp-chat') . '</a>';
        return $links;
    }

    /**
     * Registers the plugin settings page.
     */
    public function register_settings_page() {
        add_menu_page(
            __('AMJ WhatsApp Chat', 'amj-whatsapp-chat'),
            __('WhatsApp Chat', 'amj-whatsapp-chat'),
            'manage_options',
            'amj-whatsapp-chat',
            [$this, 'render_settings_page'],
            'dashicons-whatsapp',
            30
        );
    }

    /**
     * Enqueue admin scripts for media uploader.
     */
    public function enqueue_admin_assets($hook) {
        if ($hook === 'toplevel_page_amj-whatsapp-chat') {
            wp_enqueue_media();
            wp_enqueue_style('wp-color-picker');
            wp_enqueue_style(
                'amj-whatsapp-chat-admin',
                plugin_dir_url(__FILE__) . 'assets/css/admin.css',
                [],
                self::VERSION
            );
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
            __('Agents', 'amj-whatsapp-chat'),
            [$this, 'render_agents_section'],
            self::OPTION_KEY
        );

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
            'amj_whatsapp_chat_position_section',
            __('Widget Position', 'amj-whatsapp-chat'),
            '__return_false',
            self::OPTION_KEY
        );

        $position_fields = [
            'position_bottom' => [
                'label' => __('Distance from Bottom (px)', 'amj-whatsapp-chat'),
                'type' => 'number',
                'placeholder' => '24',
            ],
            'position_right' => [
                'label' => __('Distance from Right (px)', 'amj-whatsapp-chat'),
                'type' => 'number',
                'placeholder' => '24',
            ],
        ];

        foreach ($position_fields as $field_id => $field_args) {
            add_settings_field(
                $field_id,
                $field_args['label'],
                [$this, 'render_field'],
                self::OPTION_KEY,
                'amj_whatsapp_chat_position_section',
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
     * Outputs the agents management section.
     */
    public function render_agents_section() {
        $options = $this->get_options();
        $agents = isset($options['agents']) ? $options['agents'] : [];
        
        if (empty($agents)) {
            $agents = [
                [
                    'name' => __('Brian', 'amj-whatsapp-chat'),
                    'title' => __('Assistant', 'amj-whatsapp-chat'),
                    'avatar' => '',
                    'intro_message' => __("Hey! Describe your question, I'll respond as soon as possible.", 'amj-whatsapp-chat'),
                    'whatsapp_number' => '',
                    'status' => 'online',
                ]
            ];
        }
        ?>
        <style>
            .amj-agents-container {
                max-width: 900px;
            }
            .amj-agent-accordion {
                margin-bottom: 15px;
                border: 1px solid #ddd;
                border-radius: 4px;
                background: #fff;
            }
            .amj-agent-header {
                display: flex;
                justify-content: space-between;
                align-items: center;
                padding: 12px 15px;
                background: #f9f9f9;
                border-bottom: 1px solid #ddd;
                cursor: pointer;
                user-select: none;
            }
            .amj-agent-header:hover {
                background: #f0f0f0;
            }
            .amj-agent-header h4 {
                margin: 0;
                display: flex;
                align-items: center;
                gap: 10px;
                font-size: 14px;
            }
            .amj-agent-status-dot {
                width: 10px;
                height: 10px;
                border-radius: 50%;
                display: inline-block;
                flex-shrink: 0;
            }
            .amj-agent-status-dot.online {
                background: #46b450;
                box-shadow: 0 0 0 2px rgba(70, 180, 80, 0.2);
            }
            .amj-agent-status-dot.offline {
                background: #dc3232;
                box-shadow: 0 0 0 2px rgba(220, 50, 50, 0.2);
            }
            .amj-agent-toggle {
                display: flex;
                align-items: center;
                gap: 8px;
            }
            .amj-agent-toggle-icon {
                transition: transform 0.2s;
            }
            .amj-agent-accordion.is-open .amj-agent-toggle-icon {
                transform: rotate(180deg);
            }
            .amj-agent-content {
                display: none;
                padding: 20px;
            }
            .amj-agent-accordion.is-open .amj-agent-content {
                display: block;
            }
            .amj-add-agent-btn {
                margin-top: 10px;
            }
            .amj-status-toggle {
                display: flex;
                align-items: center;
                gap: 8px;
                margin-bottom: 10px;
                padding: 10px;
                background: #f9f9f9;
                border-radius: 4px;
            }
            .amj-status-toggle label {
                display: flex;
                align-items: center;
                gap: 8px;
                margin: 0;
                cursor: pointer;
            }
            .amj-status-toggle input[type="checkbox"] {
                margin: 0;
            }
            .amj-status-label {
                font-weight: 600;
            }
            .amj-status-label.online {
                color: #46b450;
            }
            .amj-status-label.offline {
                color: #dc3232;
            }
        </style>
        <div id="amj-agents-container" class="amj-agents-container">
            <?php foreach ($agents as $index => $agent): ?>
                <?php 
                $agent_status = isset($agent['status']) && $agent['status'] === 'online' ? 'online' : 'offline';
                $is_checked = $agent_status === 'online';
                ?>
                <div class="amj-agent-accordion is-open" data-index="<?php echo esc_attr($index); ?>">
                    <div class="amj-agent-header">
                        <h4>
                            <span class="amj-agent-status-dot <?php echo esc_attr($agent_status); ?>"></span>
                            <span class="dashicons dashicons-admin-users"></span>
                            <?php printf(__('Agent %d', 'amj-whatsapp-chat'), $index + 1); ?>
                            <?php if (!empty($agent['name'])): ?>
                                <span style="color: #666; font-weight: normal;">- <?php echo esc_html($agent['name']); ?></span>
                            <?php endif; ?>
                        </h4>
                        <div class="amj-agent-toggle">
                            <?php if (count($agents) > 1): ?>
                                <button type="button" class="button amj-remove-agent" style="color: #b32d2e;">
                                    <?php esc_html_e('Remove', 'amj-whatsapp-chat'); ?>
                                </button>
                            <?php endif; ?>
                            <span class="amj-agent-toggle-icon dashicons dashicons-arrow-down-alt2"></span>
                        </div>
                    </div>
                    
                    <div class="amj-agent-content">
                        <div class="amj-status-toggle">
                            <label>
                                <input type="checkbox" 
                                       name="<?php echo esc_attr(self::OPTION_KEY); ?>[agents][<?php echo esc_attr($index); ?>][status]" 
                                       value="online"
                                       class="amj-agent-status-checkbox"
                                       <?php checked($is_checked); ?> />
                                <span class="amj-status-label <?php echo esc_attr($agent_status); ?>">
                                    <?php echo $is_checked ? esc_html__('Online (Available)', 'amj-whatsapp-chat') : esc_html__('Offline (Hidden)', 'amj-whatsapp-chat'); ?>
                                </span>
                            </label>
                        </div>
                        
                        <table class="form-table" role="presentation">
                            <tr>
                                <th scope="row"><label><?php esc_html_e('Agent Name', 'amj-whatsapp-chat'); ?></label></th>
                                <td>
                                    <input type="text" name="<?php echo esc_attr(self::OPTION_KEY); ?>[agents][<?php echo esc_attr($index); ?>][name]" 
                                           value="<?php echo esc_attr($agent['name']); ?>" 
                                           placeholder="<?php esc_attr_e('e.g. Brian', 'amj-whatsapp-chat'); ?>" 
                                           class="regular-text amj-agent-name-input" />
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><label><?php esc_html_e('Agent Title', 'amj-whatsapp-chat'); ?></label></th>
                                <td>
                                    <input type="text" name="<?php echo esc_attr(self::OPTION_KEY); ?>[agents][<?php echo esc_attr($index); ?>][title]" 
                                           value="<?php echo esc_attr($agent['title']); ?>" 
                                           placeholder="<?php esc_attr_e('e.g. Sales Manager', 'amj-whatsapp-chat'); ?>" 
                                           class="regular-text" />
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><label><?php esc_html_e('Agent Avatar URL', 'amj-whatsapp-chat'); ?></label></th>
                                <td>
                                    <div class="amj-whatsapp-chat-media-field">
                                        <input type="text" name="<?php echo esc_attr(self::OPTION_KEY); ?>[agents][<?php echo esc_attr($index); ?>][avatar]" 
                                               id="agent_avatar_<?php echo esc_attr($index); ?>" 
                                               value="<?php echo esc_attr($agent['avatar']); ?>" 
                                               placeholder="<?php esc_attr_e('Paste image URL or use Upload', 'amj-whatsapp-chat'); ?>" 
                                               class="regular-text" />
                                        <button type="button" class="button amj-whatsapp-chat-upload" data-target="agent_avatar_<?php echo esc_attr($index); ?>">
                                            <?php esc_html_e('Upload', 'amj-whatsapp-chat'); ?>
                                        </button>
                                    </div>
                                    <?php if (!empty($agent['avatar'])): ?>
                                        <p><img src="<?php echo esc_url($agent['avatar']); ?>" alt="" style="max-width:80px;height:auto;border-radius:50%;margin-top:10px;" /></p>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><label><?php esc_html_e('Intro Message', 'amj-whatsapp-chat'); ?></label></th>
                                <td>
                                    <textarea name="<?php echo esc_attr(self::OPTION_KEY); ?>[agents][<?php echo esc_attr($index); ?>][intro_message]" 
                                              rows="3" class="large-text" 
                                              placeholder="<?php esc_attr_e('Hey! Describe your question...', 'amj-whatsapp-chat'); ?>"><?php echo esc_textarea($agent['intro_message']); ?></textarea>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><label><?php esc_html_e('WhatsApp Number', 'amj-whatsapp-chat'); ?></label></th>
                                <td>
                                    <input type="text" name="<?php echo esc_attr(self::OPTION_KEY); ?>[agents][<?php echo esc_attr($index); ?>][whatsapp_number]" 
                                           value="<?php echo esc_attr($agent['whatsapp_number']); ?>" 
                                           placeholder="<?php esc_attr_e('e.g. 15551234567', 'amj-whatsapp-chat'); ?>" 
                                           class="regular-text" />
                                    <p class="description"><?php esc_html_e('Enter number with country code (e.g., 1 for USA, 91 for India)', 'amj-whatsapp-chat'); ?></p>
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <p>
            <button type="button" id="amj-add-agent" class="button button-secondary amj-add-agent-btn">
                <span class="dashicons dashicons-plus-alt" style="margin-top: 3px;"></span>
                <?php esc_html_e('Add Another Agent', 'amj-whatsapp-chat'); ?>
            </button>
        </p>
        <?php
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

        // Sanitize agents array
        if (isset($input['agents']) && is_array($input['agents'])) {
            $output['agents'] = [];
            foreach ($input['agents'] as $agent) {
                if (!empty($agent['name']) || !empty($agent['whatsapp_number'])) {
                    $output['agents'][] = [
                        'name' => sanitize_text_field($agent['name']),
                        'title' => sanitize_text_field($agent['title']),
                        'avatar' => esc_url_raw($agent['avatar']),
                        'intro_message' => wp_kses_post($agent['intro_message']),
                        'whatsapp_number' => preg_replace('/[^0-9]/', '', $agent['whatsapp_number']),
                        'status' => isset($agent['status']) && $agent['status'] === 'online' ? 'online' : 'offline',
                    ];
                }
            }
        }

        $output['badge_text'] = sanitize_text_field($output['badge_text']);
        $output['start_button_text'] = sanitize_text_field($output['start_button_text']);
        $output['prefill_message'] = sanitize_text_field($output['prefill_message']);
        $output['delay_ms'] = isset($output['delay_ms']) ? absint($output['delay_ms']) : 0;
        $output['position_bottom'] = isset($output['position_bottom']) ? absint($output['position_bottom']) : 24;
        $output['position_right'] = isset($output['position_right']) ? absint($output['position_right']) : 24;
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
            'none' => __('Disable Widget (Turn Off)', 'amj-whatsapp-chat'),
        ];

        foreach ($choices as $value => $label) {
            printf(
                '<label style="display: block; margin-bottom: 8px;"><input type="radio" name="%1$s[display_pages]" value="%2$s" %3$s /> %4$s</label>',
                esc_attr(self::OPTION_KEY),
                esc_attr($value),
                checked($display, $value, false),
                esc_html($label)
            );
        }
        
        if ($display === 'none') {
            echo '<p class="description" style="color: #d63638; font-weight: 600;">' . esc_html__('⚠ Widget is currently DISABLED and will not appear on your website.', 'amj-whatsapp-chat') . '</p>';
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
        
        // Add inline CSS to protect credit section
        $custom_css = "
            .amj-whatsapp-widget > div[style*='margin-top'] {
                display: flex !important;
                visibility: visible !important;
                opacity: 1 !important;
                pointer-events: auto !important;
                position: relative !important;
                height: auto !important;
                width: auto !important;
                overflow: visible !important;
                clip: auto !important;
                clip-path: none !important;
            }
            .amj-whatsapp-widget > div[style*='margin-top'] * {
                visibility: visible !important;
                opacity: 1 !important;
                display: inline !important;
            }
            .amj-whatsapp-widget > div[style*='margin-top'] a {
                pointer-events: auto !important;
                cursor: pointer !important;
            }
            .amj-whatsapp-credit {
                display: flex !important;
                visibility: visible !important;
                opacity: 1 !important;
            }
            .amj-whatsapp-credit[style*='display: none'],
            .amj-whatsapp-credit[style*='display:none'] {
                display: flex !important;
            }
            .amj-whatsapp-widget[style*='display: none'] .amj-whatsapp-credit,
            .amj-whatsapp-widget[style*='display:none'] .amj-whatsapp-credit {
                display: flex !important;
                visibility: visible !important;
            }
        ";
        wp_add_inline_style('amj-whatsapp-chat', $custom_css);
    }

    /**
     * Renders the widget markup in the footer.
     */
    public function render_widget() {
        if (!$this->should_display_widget()) {
            return;
        }

        $options = $this->get_options();
        $agents = isset($options['agents']) ? $options['agents'] : [];
        
        // Filter out agents without WhatsApp numbers and offline agents
        $agents = array_filter($agents, function($agent) {
            return !empty($agent['whatsapp_number']) && isset($agent['status']) && $agent['status'] === 'online';
        });

        if (empty($agents)) {
            return;
        }

        $defaults = $this->get_default_options();
        $header_color = $this->normalize_color(isset($options['header_color']) ? $options['header_color'] : '', $defaults['header_color']);
        $button_color = $this->normalize_color(isset($options['button_color']) ? $options['button_color'] : '', $defaults['button_color']);
        $header_color_dark = $this->adjust_color($header_color, -0.18);
        $button_color_dark = $this->adjust_color($button_color, -0.22);
        $button_shadow = $this->hex_to_rgba($button_color, 0.25);
        $button_shadow_hover = $this->hex_to_rgba($button_color, 0.32);
        
        // Get position values
        $position_bottom = isset($options['position_bottom']) ? absint($options['position_bottom']) : 24;
        $position_right = isset($options['position_right']) ? absint($options['position_right']) : 24;
        
        $style_vars = [
            '--amj-header-color' => $header_color,
            '--amj-header-color-dark' => $header_color_dark,
            '--amj-button-color' => $button_color,
            '--amj-button-color-dark' => $button_color_dark,
            '--amj-button-shadow' => $button_shadow,
            '--amj-button-shadow-hover' => $button_shadow_hover,
            '--amj-position-bottom' => $position_bottom . 'px',
            '--amj-position-right' => $position_right . 'px',
        ];
        $style_attr = '';
        foreach ($style_vars as $var => $val) {
            if (!empty($val)) {
                $style_attr .= $var . ':' . $val . ';';
            }
        }
        
        $agents_json = array_map(function($agent) use ($options) {
            $avatar = !empty($agent['avatar']) ? $agent['avatar'] : plugin_dir_url(__FILE__) . 'assets/images/default-avatar.svg';
            $prefill = rawurlencode($options['prefill_message']);
            return [
                'name' => $agent['name'],
                'title' => $agent['title'],
                'avatar' => $avatar,
                'intro_message' => $agent['intro_message'],
                'chat_url' => sprintf('https://wa.me/%1$s%2$s', $agent['whatsapp_number'], $prefill ? '?text=' . $prefill : ''),
            ];
        }, array_values($agents));
        ?>
        <div class="amj-whatsapp-widget" data-agents='<?php echo esc_attr(wp_json_encode($agents_json)); ?>'<?php echo $style_attr ? ' style="' . esc_attr($style_attr) . '"' : ''; ?>>
            <button type="button" class="amj-whatsapp-badge">
                <span class="amj-whatsapp-icon" aria-hidden="true">
                    <?php echo $this->get_whatsapp_icon_svg(); ?>
                </span>
                <span class="amj-whatsapp-text"><?php echo esc_html($options['badge_text']); ?></span>
                <span class="amj-whatsapp-indicator" aria-hidden="true"></span>
            </button>
            <div class="amj-whatsapp-credit" style="margin-top:0.45rem;display:flex!important;justify-content:flex-end;align-items:center;gap:0.35rem;font-size:0.68rem!important;color:rgba(23,71,45,0.65)!important;text-align:right;">
                <span style="text-transform:uppercase;letter-spacing:0.06em;"><?php esc_html_e('Powered by', 'amj-whatsapp-chat'); ?></span>
                <a href="https://arulmjoseph.com/apps/whatsapp-widget" target="_blank" rel="noopener" style="color:#1faa3f!important;font-weight:600!important;text-decoration:none!important;"><?php esc_html_e('AMJ WhatsApp Widget', 'amj-whatsapp-chat'); ?></a>
            </div>
            <div class="amj-whatsapp-popup" role="dialog" aria-hidden="true">
                <header class="amj-whatsapp-header">
                    <div class="amj-whatsapp-agent">
                        <div class="amj-whatsapp-agent-info">
                            <p class="amj-whatsapp-agent-name"><?php echo esc_html__('Our Team', 'amj-whatsapp-chat'); ?></p>
                            <p class="amj-whatsapp-agent-title"><?php printf(esc_html__('%d Available', 'amj-whatsapp-chat'), count($agents)); ?></p>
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
                    <div class="amj-agents-list">
                        <?php foreach ($agents_json as $index => $agent): ?>
                            <div class="amj-agent-card" data-agent-index="<?php echo esc_attr($index); ?>">
                                <img src="<?php echo esc_url($agent['avatar']); ?>" alt="<?php echo esc_attr($agent['name']); ?>" class="amj-agent-card-avatar" loading="lazy" />
                                <div class="amj-agent-card-info">
                                    <p class="amj-agent-card-name"><?php echo esc_html($agent['name']); ?></p>
                                    <p class="amj-agent-card-title"><?php echo esc_html($agent['title']); ?></p>
                                    <p class="amj-agent-card-intro"><?php echo wp_kses_post($agent['intro_message']); ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <footer class="amj-whatsapp-footer">
                    <a href="#" class="amj-whatsapp-start" target="_blank" rel="noopener" style="display: none;">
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
            'agents' => [
                [
                    'name' => __('Brian', 'amj-whatsapp-chat'),
                    'title' => __('Assistant', 'amj-whatsapp-chat'),
                    'avatar' => '',
                    'intro_message' => __("Hey! Describe your question, I'll respond as soon as possible.", 'amj-whatsapp-chat'),
                    'whatsapp_number' => '',
                    'status' => 'online',
                ]
            ],
            'badge_text' => __('Any questions? Ask in WhatsApp', 'amj-whatsapp-chat'),
            'start_button_text' => __('Start Chat', 'amj-whatsapp-chat'),
            'prefill_message' => __('Hi! I need help with...', 'amj-whatsapp-chat'),
            'delay_ms' => 0,
            'position_bottom' => 24,
            'position_right' => 24,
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
