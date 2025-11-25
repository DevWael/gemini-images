<?php
/**
 * Editor Integration
 *
 * @package Gemini_Images
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class Gemini_Editor_Integration
 */
class Gemini_Editor_Integration {
    
    /**
     * Instance
     *
     * @var Gemini_Editor_Integration
     */
    private static $instance = null;
    
    /**
     * Get instance
     *
     * @return Gemini_Editor_Integration
     */
    public static function get_instance(): Gemini_Editor_Integration {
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
        // Gutenberg integration
        add_action('enqueue_block_editor_assets', [$this, 'enqueue_gutenberg_assets']);
        
        // Classic editor integration
        add_action('add_meta_boxes', [$this, 'add_meta_box']);
        
        // Enqueue scripts for both editors
        add_action('admin_enqueue_scripts', [$this, 'enqueue_editor_assets']);
    }
    
    /**
     * Enqueue Gutenberg assets
     *
     * @return void
     */
    public function enqueue_gutenberg_assets(): void {
        $screen = get_current_screen();
        
        if (!$screen || !$this->is_post_editor($screen)) {
            return;
        }
        
        wp_enqueue_script(
            'gemini-images-gutenberg',
            GEMINI_IMAGES_PLUGIN_URL . 'assets/js/gutenberg.js',
            ['wp-plugins', 'wp-edit-post', 'wp-element', 'wp-components', 'wp-data', 'wp-i18n'],
            GEMINI_IMAGES_VERSION,
            true
        );
        
        wp_localize_script(
            'gemini-images-gutenberg',
            'geminiImages',
            $this->get_localized_data()
        );
        
        wp_enqueue_style(
            'gemini-images-gutenberg',
            GEMINI_IMAGES_PLUGIN_URL . 'assets/css/gutenberg.css',
            [],
            GEMINI_IMAGES_VERSION
        );
    }
    
    /**
     * Add meta box for classic editor
     *
     * @return void
     */
    public function add_meta_box(): void {
        $post_types = $this->get_supported_post_types();
        
        foreach ($post_types as $post_type) {
            add_meta_box(
                'gemini-images-meta-box',
                __('Generate Featured Image with Gemini', 'gemini-images'),
                [$this, 'render_meta_box'],
                $post_type,
                'side',
                'high'
            );
        }
    }
    
    /**
     * Render meta box
     *
     * @param WP_Post $post Current post object
     * @return void
     */
    public function render_meta_box(WP_Post $post): void {
        wp_nonce_field('gemini_generate_image', 'gemini_nonce');
        ?>
        <div id="gemini-images-classic-editor">
            <p>
                <label for="gemini-prompt">
                    <strong><?php esc_html_e('Custom Prompt (optional):', 'gemini-images'); ?></strong>
                </label>
                <textarea
                    id="gemini-prompt"
                    class="widefat"
                    rows="3"
                    placeholder="<?php esc_attr_e('Leave empty to use post content', 'gemini-images'); ?>"
                ></textarea>
            </p>
            <p>
                <label for="gemini-resolution">
                    <strong><?php esc_html_e('Resolution:', 'gemini-images'); ?></strong>
                </label>
                <select id="gemini-resolution" class="widefat">
                    <option value="1024x1024">1024x1024 (Square)</option>
                    <option value="1024x768">1024x768 (Landscape)</option>
                    <option value="768x1024">768x1024 (Portrait)</option>
                    <option value="1536x1024">1536x1024 (Wide)</option>
                    <option value="1024x1536">1024x1536 (Tall)</option>
                </select>
            </p>
            <p>
                <label for="gemini-aspect-ratio">
                    <strong><?php esc_html_e('Aspect Ratio:', 'gemini-images'); ?></strong>
                </label>
                <select id="gemini-aspect-ratio" class="widefat">
                    <option value="1:1">1:1 (Square)</option>
                    <option value="16:9">16:9 (Widescreen)</option>
                    <option value="9:16">9:16 (Portrait)</option>
                    <option value="4:3">4:3 (Standard)</option>
                    <option value="3:4">3:4 (Portrait)</option>
                    <option value="3:2">3:2 (Landscape)</option>
                    <option value="2:3">2:3 (Portrait)</option>
                    <option value="4:5">4:5 (Portrait)</option>
                    <option value="5:4">5:4 (Landscape)</option>
                    <option value="21:9">21:9 (Ultrawide)</option>
                </select>
            </p>
            <p>
                <button
                    type="button"
                    id="gemini-generate-btn"
                    class="button button-primary button-large"
                    data-post-id="<?php echo esc_attr($post->ID); ?>"
                >
                    <?php esc_html_e('Generate Image', 'gemini-images'); ?>
                </button>
            </p>
            <div id="gemini-preview" style="display: none; margin-top: 15px;">
                <img id="gemini-preview-img" src="" alt="" style="max-width: 100%; height: auto; border: 1px solid #ddd; padding: 5px; background: #fff;" />
                <p id="gemini-caption" style="margin-top: 10px; font-style: italic; color: #666;"></p>
                <p>
                    <button
                        type="button"
                        id="gemini-set-featured-btn"
                        class="button button-secondary"
                        style="margin-top: 10px;"
                    >
                        <?php esc_html_e('Set as Featured Image', 'gemini-images'); ?>
                    </button>
                </p>
            </div>
            <div id="gemini-loading" style="display: none; margin-top: 15px;">
                <p><?php esc_html_e('Generating image...', 'gemini-images'); ?></p>
            </div>
            <div id="gemini-error" style="display: none; margin-top: 15px; color: #dc3232;"></div>
        </div>
        <?php
    }
    
    /**
     * Enqueue editor assets
     *
     * @param string $hook Current admin page hook
     * @return void
     */
    public function enqueue_editor_assets(string $hook): void {
        if (!in_array($hook, ['post.php', 'post-new.php'], true)) {
            return;
        }
        
        $screen = get_current_screen();
        
        if (!$screen || !$this->is_post_editor($screen)) {
            return;
        }
        
        wp_enqueue_script(
            'gemini-images-classic',
            GEMINI_IMAGES_PLUGIN_URL . 'assets/js/classic-editor.js',
            ['jquery'],
            GEMINI_IMAGES_VERSION,
            true
        );
        
        wp_localize_script(
            'gemini-images-classic',
            'geminiImages',
            $this->get_localized_data()
        );
        
        wp_enqueue_style(
            'gemini-images-classic',
            GEMINI_IMAGES_PLUGIN_URL . 'assets/css/classic-editor.css',
            [],
            GEMINI_IMAGES_VERSION
        );
    }
    
    /**
     * Get localized data for JavaScript
     *
     * @return array
     */
    private function get_localized_data(): array {
        global $post;
        
        return [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('gemini_generate_image'),
            'setFeaturedNonce' => wp_create_nonce('gemini_set_featured_image'),
            'postId' => $post ? $post->ID : 0,
            'defaultResolution' => get_option('gemini_images_resolution', '1024x1024'),
            'defaultAspectRatio' => get_option('gemini_images_aspect_ratio', '1:1'),
            'i18n' => [
                'generateImage' => __('Generate Image', 'gemini-images'),
                'generating' => __('Generating image...', 'gemini-images'),
                'setAsFeatured' => __('Set as Featured Image', 'gemini-images'),
                'settingFeatured' => __('Setting featured image...', 'gemini-images'),
                'success' => __('Image generated successfully!', 'gemini-images'),
                'error' => __('An error occurred. Please try again.', 'gemini-images'),
                'noContent' => __('No content found to generate image from.', 'gemini-images'),
            ],
        ];
    }
    
    /**
     * Check if screen is post editor
     *
     * @param WP_Screen $screen Current screen
     * @return bool
     */
    private function is_post_editor(WP_Screen $screen): bool {
        return in_array($screen->base, ['post', 'post-new'], true) &&
               in_array($screen->post_type, $this->get_supported_post_types(), true);
    }
    
    /**
     * Get supported post types
     *
     * @return array
     */
    private function get_supported_post_types(): array {
        $post_types = get_post_types(['public' => true], 'names');
        
        // Remove attachment post type
        unset($post_types['attachment']);
        
        return apply_filters('gemini_images_supported_post_types', array_values($post_types));
    }
}

