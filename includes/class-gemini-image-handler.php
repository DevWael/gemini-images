<?php
/**
 * Image Handler
 *
 * @package Gemini_Images
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class Gemini_Image_Handler
 */
class Gemini_Image_Handler {
    
    /**
     * Upload image to WordPress media library
     *
     * @param string $image_base64 Base64 encoded image data
     * @param string $filename     Filename for the image
     * @param string $caption      Image caption
     * @param int    $post_id      Post ID to attach image to
     * @return int|WP_Error Attachment ID or error
     */
    public function upload_to_media_library(
        string $image_base64,
        string $filename,
        string $caption = '',
        int $post_id = 0
    ): int|WP_Error {
        // Decode base64 image
        $image_data = base64_decode($image_base64, true);
        
        if (false === $image_data) {
            return new WP_Error(
                'invalid_image',
                __('Failed to decode image data.', 'gemini-images')
            );
        }
        
        // Get upload directory
        $upload_dir = wp_upload_dir();
        
        if ($upload_dir['error']) {
            return new WP_Error(
                'upload_error',
                $upload_dir['error']
            );
        }
        
        // Generate unique filename
        $filename = sanitize_file_name($filename);
        $filename = wp_unique_filename($upload_dir['path'], $filename);
        $file_path = $upload_dir['path'] . '/' . $filename;
        
        // Save image file
        $saved = file_put_contents($file_path, $image_data);
        
        if (false === $saved) {
            return new WP_Error(
                'save_error',
                __('Failed to save image file.', 'gemini-images')
            );
        }
        
        // Prepare attachment data
        $attachment = [
            'post_mime_type' => $this->get_mime_type($file_path),
            'post_title' => sanitize_file_name(pathinfo($filename, PATHINFO_FILENAME)),
            'post_content' => '',
            'post_status' => 'inherit',
        ];
        
        // Add caption if provided
        if (!empty($caption)) {
            $attachment['post_excerpt'] = sanitize_text_field($caption);
        }
        
        // Insert attachment
        $attachment_id = wp_insert_attachment($attachment, $file_path, $post_id);
        
        if (is_wp_error($attachment_id)) {
            @unlink($file_path);
            return $attachment_id;
        }
        
        // Generate attachment metadata
        require_once ABSPATH . 'wp-admin/includes/image.php';
        $attachment_data = wp_generate_attachment_metadata($attachment_id, $file_path);
        wp_update_attachment_metadata($attachment_id, $attachment_data);
        
        // Update alt text with caption for SEO
        if (!empty($caption)) {
            update_post_meta($attachment_id, '_wp_attachment_image_alt', sanitize_text_field($caption));
        }
        
        return $attachment_id;
    }
    
    /**
     * Get MIME type from file
     *
     * @param string $file_path File path
     * @return string MIME type
     */
    private function get_mime_type(string $file_path): string {
        $file_type = wp_check_filetype($file_path);
        
        if (!empty($file_type['type'])) {
            return $file_type['type'];
        }
        
        // Default to image/png if detection fails
        return 'image/png';
    }
    
    /**
     * Set featured image for post
     *
     * @param int $post_id       Post ID
     * @param int $attachment_id Attachment ID
     * @return bool|WP_Error
     */
    public function set_featured_image(int $post_id, int $attachment_id): bool|WP_Error {
        $result = set_post_thumbnail($post_id, $attachment_id);
        
        if (false === $result) {
            return new WP_Error(
                'set_thumbnail_error',
                __('Failed to set featured image.', 'gemini-images')
            );
        }
        
        return true;
    }
}

