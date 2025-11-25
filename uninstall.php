<?php
/**
 * Uninstall script
 *
 * @package Gemini_Images
 */

declare(strict_types=1);

// If uninstall not called from WordPress, then exit.
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Delete plugin options
delete_option('gemini_images_api_key');
delete_option('gemini_images_system_prompt');
delete_option('gemini_images_resolution');
delete_option('gemini_images_aspect_ratio');
delete_option('gemini_images_save_all');

