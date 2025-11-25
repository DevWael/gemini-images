<?php
/**
 * Plugin Name: Gemini Images
 * Plugin URI: https://www.bbioon.com
 * Description: Generate featured images using Google Gemini AI based on post content.
 * Version: 1.0.0
 * Author: Ahmad Wael
 * Author URI: https://www.bbioon.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: gemini-images
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 7.4
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('GEMINI_IMAGES_VERSION', '1.0.0');
define('GEMINI_IMAGES_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('GEMINI_IMAGES_PLUGIN_URL', plugin_dir_url(__FILE__));
define('GEMINI_IMAGES_PLUGIN_BASENAME', plugin_basename(__FILE__));

/**
 * Main plugin class
 */
final class Gemini_Images {
    
    /**
     * Plugin instance
     *
     * @var Gemini_Images
     */
    private static $instance = null;
    
    /**
     * Get plugin instance
     *
     * @return Gemini_Images
     */
    public static function get_instance(): Gemini_Images {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Constructor
     */
    private function __construct() {
        $this->init();
    }
    
    /**
     * Initialize plugin
     *
     * @return void
     */
    private function init(): void {
        // Load dependencies
        $this->load_dependencies();
        
        // Initialize hooks
        $this->init_hooks();
    }
    
    /**
     * Load plugin dependencies
     *
     * @return void
     */
    private function load_dependencies(): void {
        require_once GEMINI_IMAGES_PLUGIN_DIR . 'includes/class-gemini-api-client.php';
        require_once GEMINI_IMAGES_PLUGIN_DIR . 'includes/class-gemini-image-handler.php';
        require_once GEMINI_IMAGES_PLUGIN_DIR . 'includes/class-gemini-admin.php';
        require_once GEMINI_IMAGES_PLUGIN_DIR . 'includes/class-gemini-editor-integration.php';
        require_once GEMINI_IMAGES_PLUGIN_DIR . 'includes/class-gemini-ajax-handler.php';
    }
    
    /**
     * Initialize WordPress hooks
     *
     * @return void
     */
    private function init_hooks(): void {
        add_action('plugins_loaded', [$this, 'load_textdomain']);
        add_action('init', [$this, 'init_components']);
    }
    
    /**
     * Load plugin textdomain
     *
     * @return void
     */
    public function load_textdomain(): void {
        load_plugin_textdomain(
            'gemini-images',
            false,
            dirname(GEMINI_IMAGES_PLUGIN_BASENAME) . '/languages'
        );
    }
    
    /**
     * Initialize plugin components
     *
     * @return void
     */
    public function init_components(): void {
        // Initialize admin
        if (is_admin()) {
            Gemini_Admin::get_instance();
        }
        
        // Initialize editor integration
        Gemini_Editor_Integration::get_instance();
        
        // Initialize AJAX handler
        Gemini_Ajax_Handler::get_instance();
    }
}

/**
 * Initialize plugin
 *
 * @return Gemini_Images
 */
function gemini_images(): Gemini_Images {
    return Gemini_Images::get_instance();
}

// Start the plugin
gemini_images();

