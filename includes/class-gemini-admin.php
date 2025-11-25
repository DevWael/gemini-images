<?php
/**
 * Admin Settings
 *
 * @package Gemini_Images
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class Gemini_Admin
 */
class Gemini_Admin {
    
    /**
     * Instance
     *
     * @var Gemini_Admin
     */
    private static $instance = null;
    
    /**
     * Get instance
     *
     * @return Gemini_Admin
     */
    public static function get_instance(): Gemini_Admin {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Constructor
     */
    private function __construct() {
        $this->init_hooks();
    }
    
    /**
     * Initialize hooks
     *
     * @return void
     */
    private function init_hooks(): void {
        add_action('admin_menu', [$this, 'add_admin_menu']);
        add_action('admin_init', [$this, 'register_settings']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_assets']);
    }
    
    /**
     * Add admin menu
     *
     * @return void
     */
    public function add_admin_menu(): void {
        add_options_page(
            __('Gemini Images Settings', 'gemini-images'),
            __('Gemini Images', 'gemini-images'),
            'manage_options',
            'gemini-images',
            [$this, 'render_settings_page']
        );
    }
    
    /**
     * Register settings
     *
     * @return void
     */
    public function register_settings(): void {
        register_setting(
            'gemini_images_settings',
            'gemini_images_api_key',
            [
                'type' => 'string',
                'sanitize_callback' => 'sanitize_text_field',
                'default' => '',
            ]
        );
        
        register_setting(
            'gemini_images_settings',
            'gemini_images_system_prompt',
            [
                'type' => 'string',
                'sanitize_callback' => 'sanitize_textarea_field',
                'default' => '',
            ]
        );
        
        register_setting(
            'gemini_images_settings',
            'gemini_images_resolution',
            [
                'type' => 'string',
                'sanitize_callback' => 'sanitize_text_field',
                'default' => '1024x1024',
            ]
        );
        
        register_setting(
            'gemini_images_settings',
            'gemini_images_aspect_ratio',
            [
                'type' => 'string',
                'sanitize_callback' => 'sanitize_text_field',
                'default' => '1:1',
            ]
        );
        
        register_setting(
            'gemini_images_settings',
            'gemini_images_save_all',
            [
                'type' => 'boolean',
                'sanitize_callback' => 'rest_sanitize_boolean',
                'default' => false,
            ]
        );
        
        // Add settings sections
        add_settings_section(
            'gemini_images_main_section',
            __('API Configuration', 'gemini-images'),
            [$this, 'render_section_description'],
            'gemini-images'
        );
        
        // Add settings fields
        add_settings_field(
            'gemini_images_api_key',
            __('API Key', 'gemini-images'),
            [$this, 'render_api_key_field'],
            'gemini-images',
            'gemini_images_main_section'
        );
        
        add_settings_field(
            'gemini_images_system_prompt',
            __('System Prompt', 'gemini-images'),
            [$this, 'render_system_prompt_field'],
            'gemini-images',
            'gemini_images_main_section'
        );
        
        add_settings_field(
            'gemini_images_resolution',
            __('Default Resolution', 'gemini-images'),
            [$this, 'render_resolution_field'],
            'gemini-images',
            'gemini_images_main_section'
        );
        
        add_settings_field(
            'gemini_images_aspect_ratio',
            __('Default Aspect Ratio', 'gemini-images'),
            [$this, 'render_aspect_ratio_field'],
            'gemini-images',
            'gemini_images_main_section'
        );
        
        add_settings_field(
            'gemini_images_save_all',
            __('Save All Generated Images', 'gemini-images'),
            [$this, 'render_save_all_field'],
            'gemini-images',
            'gemini_images_main_section'
        );
    }
    
    /**
     * Render section description
     *
     * @return void
     */
    public function render_section_description(): void {
        echo '<p>' . esc_html__('Configure your Gemini API settings below.', 'gemini-images') . '</p>';
    }
    
    /**
     * Render API key field
     *
     * @return void
     */
    public function render_api_key_field(): void {
        $value = get_option('gemini_images_api_key', '');
        ?>
        <input
            type="password"
            id="gemini_images_api_key"
            name="gemini_images_api_key"
            value="<?php echo esc_attr($value); ?>"
            class="regular-text"
            placeholder="<?php esc_attr_e('Enter your Gemini API key', 'gemini-images'); ?>"
        />
        <p class="description">
            <?php esc_html_e('Get your API key from Google AI Studio.', 'gemini-images'); ?>
            <br>
            <strong><?php esc_html_e('Note:', 'gemini-images'); ?></strong>
            <?php esc_html_e('Image generation requires billing to be enabled in Google Cloud Console. Free tier has no quota (limit: 0) for image generation.', 'gemini-images'); ?>
        </p>
        <?php
    }
    
    /**
     * Render system prompt field
     *
     * @return void
     */
    public function render_system_prompt_field(): void {
        $value = get_option('gemini_images_system_prompt', '');
        ?>
        <textarea
            id="gemini_images_system_prompt"
            name="gemini_images_system_prompt"
            rows="4"
            class="large-text"
            placeholder="<?php esc_attr_e('Enter a system prompt that will be prepended to all image generation requests', 'gemini-images'); ?>"
        ><?php echo esc_textarea($value); ?></textarea>
        <p class="description">
            <?php esc_html_e('This prompt will be prepended to all image generation requests.', 'gemini-images'); ?>
        </p>
        <?php
    }
    
    /**
     * Render resolution field
     *
     * @return void
     */
    public function render_resolution_field(): void {
        $value = get_option('gemini_images_resolution', '1024x1024');
        $options = [
            '1024x1024' => '1024x1024 (Square)',
            '1024x768' => '1024x768 (Landscape)',
            '768x1024' => '768x1024 (Portrait)',
            '1536x1024' => '1536x1024 (Wide)',
            '1024x1536' => '1024x1536 (Tall)',
        ];
        ?>
        <select id="gemini_images_resolution" name="gemini_images_resolution">
            <?php foreach ($options as $option_value => $label) : ?>
                <option value="<?php echo esc_attr($option_value); ?>" <?php selected($value, $option_value); ?>>
                    <?php echo esc_html($label); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <p class="description">
            <?php esc_html_e('Default resolution for generated images.', 'gemini-images'); ?>
        </p>
        <?php
    }
    
    /**
     * Render aspect ratio field
     *
     * @return void
     */
    public function render_aspect_ratio_field(): void {
        $value = get_option('gemini_images_aspect_ratio', '1:1');
        $options = [
            '1:1' => '1:1 (Square)',
            '16:9' => '16:9 (Widescreen)',
            '9:16' => '9:16 (Portrait)',
            '4:3' => '4:3 (Standard)',
            '3:4' => '3:4 (Portrait)',
            '3:2' => '3:2 (Landscape)',
            '2:3' => '2:3 (Portrait)',
            '4:5' => '4:5 (Portrait)',
            '5:4' => '5:4 (Landscape)',
            '21:9' => '21:9 (Ultrawide)',
        ];
        ?>
        <select id="gemini_images_aspect_ratio" name="gemini_images_aspect_ratio">
            <?php foreach ($options as $option_value => $label) : ?>
                <option value="<?php echo esc_attr($option_value); ?>" <?php selected($value, $option_value); ?>>
                    <?php echo esc_html($label); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <p class="description">
            <?php esc_html_e('Default aspect ratio for generated images.', 'gemini-images'); ?>
        </p>
        <?php
    }
    
    /**
     * Render save all field
     *
     * @return void
     */
    public function render_save_all_field(): void {
        $value = get_option('gemini_images_save_all', false);
        ?>
        <label>
            <input
                type="checkbox"
                id="gemini_images_save_all"
                name="gemini_images_save_all"
                value="1"
                <?php checked($value, true); ?>
            />
            <?php esc_html_e('Save all generated images to media library even if not selected as featured image', 'gemini-images'); ?>
        </label>
        <?php
    }
    
    /**
     * Render settings page
     *
     * @return void
     */
    public function render_settings_page(): void {
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have sufficient permissions to access this page.', 'gemini-images'));
        }
        
        ?>
        <div class="wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
            <form action="options.php" method="post">
                <?php
                settings_fields('gemini_images_settings');
                do_settings_sections('gemini-images');
                submit_button();
                ?>
            </form>
        </div>
        <?php
    }
    
    /**
     * Enqueue admin assets
     *
     * @param string $hook Current admin page hook
     * @return void
     */
    public function enqueue_admin_assets(string $hook): void {
        if ('settings_page_gemini-images' !== $hook) {
            return;
        }
        
        wp_enqueue_style(
            'gemini-images-admin',
            GEMINI_IMAGES_PLUGIN_URL . 'assets/css/admin.css',
            [],
            GEMINI_IMAGES_VERSION
        );
    }
}

