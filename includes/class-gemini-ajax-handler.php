<?php
/**
 * AJAX Handler
 *
 * @package Gemini_Images
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class Gemini_Ajax_Handler
 */
class Gemini_Ajax_Handler {
    
    /**
     * Instance
     *
     * @var Gemini_Ajax_Handler
     */
    private static $instance = null;
    
    /**
     * Get instance
     *
     * @return Gemini_Ajax_Handler
     */
    public static function get_instance(): Gemini_Ajax_Handler {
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
        add_action('wp_ajax_gemini_generate_image', [$this, 'handle_generate_image']);
        add_action('wp_ajax_gemini_set_featured_image', [$this, 'handle_set_featured_image']);
    }
    
    /**
     * Handle generate image AJAX request
     *
     * @return void
     */
    public function handle_generate_image(): void {
        // Verify nonce
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'gemini_generate_image')) {
            wp_send_json_error([
                'message' => __('Security check failed.', 'gemini-images'),
            ]);
        }
        
        // Check user capabilities
        if (!current_user_can('edit_posts')) {
            wp_send_json_error([
                'message' => __('You do not have permission to perform this action.', 'gemini-images'),
            ]);
        }
        
        // Get post ID
        $post_id = isset($_POST['post_id']) ? (int) $_POST['post_id'] : 0;
        
        if ($post_id <= 0) {
            wp_send_json_error([
                'message' => __('Invalid post ID.', 'gemini-images'),
            ]);
        }
        
        // Verify user can edit this post
        if (!current_user_can('edit_post', $post_id)) {
            wp_send_json_error([
                'message' => __('You do not have permission to edit this post.', 'gemini-images'),
            ]);
        }
        
        // Get post content
        $post = get_post($post_id);
        if (!$post) {
            wp_send_json_error([
                'message' => __('Post not found.', 'gemini-images'),
            ]);
        }
        
        // Get prompt from post content
        $prompt = isset($_POST['prompt']) ? sanitize_text_field($_POST['prompt']) : '';
        
        if (empty($prompt)) {
            // Use post content as prompt
            $prompt = wp_strip_all_tags($post->post_content);
            $prompt = wp_trim_words($prompt, 50);
        }
        
        if (empty($prompt)) {
            wp_send_json_error([
                'message' => __('No content found to generate image from.', 'gemini-images'),
            ]);
        }
        
        // Get generation options
        $options = [
            'resolution' => isset($_POST['resolution']) ? sanitize_text_field($_POST['resolution']) : get_option('gemini_images_resolution', '1024x1024'),
            'aspect_ratio' => isset($_POST['aspect_ratio']) ? sanitize_text_field($_POST['aspect_ratio']) : get_option('gemini_images_aspect_ratio', '1:1'),
        ];
        
        // Generate image
        $api_client = new Gemini_API_Client();
        $result = $api_client->generate_image($prompt, $options);
        
        if (is_wp_error($result)) {
            $error_code = $result->get_error_code();
            $error_message = $result->get_error_message();
            
            // For quota errors, provide additional context
            if ('quota_exceeded' === $error_code) {
                $error_data = $result->get_error_data();
                wp_send_json_error([
                    'message' => $error_message,
                    'code' => $error_code,
                    'help_url' => $error_data['help_url'] ?? 'https://ai.dev/usage?tab=rate-limit',
                ]);
            }
            
            wp_send_json_error([
                'message' => $error_message,
                'code' => $error_code,
            ]);
        }
        
        // Save to media library if option is enabled
        $save_all = get_option('gemini_images_save_all', false);
        $attachment_id = null;
        
        if ($save_all || isset($_POST['save_to_library']) && $_POST['save_to_library'] === 'true') {
            $image_handler = new Gemini_Image_Handler();
            $filename = 'gemini-' . $post_id . '-' . time() . '.png';
            $attachment_id = $image_handler->upload_to_media_library(
                $result['image_base64'],
                $filename,
                $result['caption'],
                $post_id
            );
            
            if (is_wp_error($attachment_id)) {
                wp_send_json_error([
                    'message' => $attachment_id->get_error_message(),
                ]);
            }
        }
        
        // Return image data
        wp_send_json_success([
            'image_base64' => $result['image_base64'],
            'caption' => $result['caption'],
            'attachment_id' => $attachment_id,
            'image_url' => $attachment_id ? wp_get_attachment_image_url($attachment_id, 'full') : null,
        ]);
    }
    
    /**
     * Handle set featured image AJAX request
     *
     * @return void
     */
    public function handle_set_featured_image(): void {
        // Verify nonce
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'gemini_set_featured_image')) {
            wp_send_json_error([
                'message' => __('Security check failed.', 'gemini-images'),
            ]);
        }
        
        // Check user capabilities
        if (!current_user_can('edit_posts')) {
            wp_send_json_error([
                'message' => __('You do not have permission to perform this action.', 'gemini-images'),
            ]);
        }
        
        // Get post ID
        $post_id = isset($_POST['post_id']) ? (int) $_POST['post_id'] : 0;
        
        if ($post_id <= 0) {
            wp_send_json_error([
                'message' => __('Invalid post ID.', 'gemini-images'),
            ]);
        }
        
        // Verify user can edit this post
        if (!current_user_can('edit_post', $post_id)) {
            wp_send_json_error([
                'message' => __('You do not have permission to edit this post.', 'gemini-images'),
            ]);
        }
        
        // Get image data
        $image_base64 = isset($_POST['image_base64']) ? sanitize_text_field($_POST['image_base64']) : '';
        $caption = isset($_POST['caption']) ? sanitize_text_field($_POST['caption']) : '';
        
        if (empty($image_base64)) {
            wp_send_json_error([
                'message' => __('No image data provided.', 'gemini-images'),
            ]);
        }
        
        // Upload image to media library
        $image_handler = new Gemini_Image_Handler();
        $filename = 'gemini-featured-' . $post_id . '-' . time() . '.png';
        $attachment_id = $image_handler->upload_to_media_library(
            $image_base64,
            $filename,
            $caption,
            $post_id
        );
        
        if (is_wp_error($attachment_id)) {
            wp_send_json_error([
                'message' => $attachment_id->get_error_message(),
            ]);
        }
        
        // Set as featured image
        $result = $image_handler->set_featured_image($post_id, $attachment_id);
        
        if (is_wp_error($result)) {
            wp_send_json_error([
                'message' => $result->get_error_message(),
            ]);
        }
        
        // Return success
        wp_send_json_success([
            'attachment_id' => $attachment_id,
            'image_url' => wp_get_attachment_image_url($attachment_id, 'full'),
            'thumbnail_url' => wp_get_attachment_image_url($attachment_id, 'thumbnail'),
        ]);
    }
}

