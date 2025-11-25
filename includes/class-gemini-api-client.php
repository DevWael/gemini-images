<?php
/**
 * Gemini API Client
 *
 * @package Gemini_Images
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class Gemini_API_Client
 */
class Gemini_API_Client {
    
    /**
     * API endpoint base URL
     *
     * @var string
     */
    private const API_BASE_URL = 'https://generativelanguage.googleapis.com/v1beta/models/';
    
    /**
     * Model name for image generation
     * Using Gemini 2.5 Flash Image (Nano Banana) for optimized image generation
     *
     * @var string
     */
    private const IMAGE_MODEL = 'gemini-2.5-flash-image:generateContent';
    
    /**
     * Get API key from options
     *
     * @return string
     */
    private function get_api_key(): string {
        return get_option('gemini_images_api_key', '');
    }
    
    /**
     * Generate image using Gemini API
     *
     * @param string $prompt The prompt for image generation
     * @param array  $options Generation options (resolution, aspect_ratio)
     * @return array|WP_Error Response data or error
     */
    public function generate_image(string $prompt, array $options = []): array|WP_Error {
        $api_key = $this->get_api_key();
        
        if (empty($api_key)) {
            return new WP_Error(
                'missing_api_key',
                __('API key is not configured.', 'gemini-images')
            );
        }
        
        // Get system prompt from settings
        $system_prompt = get_option('gemini_images_system_prompt', '');
        if (!empty($system_prompt)) {
            $prompt = $system_prompt . ' ' . $prompt;
        }
        
        // Prepare the prompt with image generation parameters
        // For gemini-2.5-flash-image, parameters may need to be included in the prompt
        $enhanced_prompt = sanitize_text_field($prompt);
        
        // Add aspect ratio and resolution instructions to the prompt if specified
        $prompt_additions = [];
        
        if (!empty($options['aspect_ratio'])) {
            $prompt_additions[] = sprintf(
                __('Aspect ratio: %s', 'gemini-images'),
                $options['aspect_ratio']
            );
        } elseif (!empty($options['resolution'])) {
            $aspect_ratio = $this->get_aspect_ratio($options['resolution']);
            $prompt_additions[] = sprintf(
                __('Aspect ratio: %s', 'gemini-images'),
                $aspect_ratio
            );
        }
        
        if (!empty($options['resolution'])) {
            $prompt_additions[] = sprintf(
                __('Resolution: %s', 'gemini-images'),
                $options['resolution']
            );
        }
        
        if (!empty($prompt_additions)) {
            $enhanced_prompt .= '. ' . implode('. ', $prompt_additions);
        }
        
        // Prepare request body - simple structure without imageGenerationConfig
        $body = [
            'contents' => [
                [
                    'parts' => [
                        [
                            'text' => $enhanced_prompt,
                        ],
                    ],
                ],
            ],
        ];
        
        // Build API URL
        $url = self::API_BASE_URL . self::IMAGE_MODEL . '?key=' . urlencode($api_key);
        
        // Make API request
        $response = wp_remote_post(
            $url,
            [
                'headers' => [
                    'Content-Type' => 'application/json',
                ],
                'body' => wp_json_encode($body),
                'timeout' => 60,
            ]
        );
        
        if (is_wp_error($response)) {
            return $response;
        }
        
        $response_code = wp_remote_retrieve_response_code($response);
        $response_body = wp_remote_retrieve_body($response);
        
        if ($response_code !== 200) {
            $error_data = json_decode($response_body, true);
            $error_message = $error_data['error']['message'] ?? __('Unknown error occurred.', 'gemini-images');
            
            // Check for quota/billing errors and provide helpful message
            $error_code = $error_data['error']['code'] ?? '';
            $is_quota_error = false !== strpos(strtolower($error_message), 'quota') ||
                            false !== strpos(strtolower($error_message), 'billing') ||
                            false !== strpos(strtolower($error_message), 'exceeded');
            
            if ($is_quota_error) {
                $help_url = 'https://ai.dev/usage?tab=rate-limit';
                
                // Check if it's a "limit: 0" error which indicates no quota allocated
                $is_zero_quota = false !== strpos($error_message, 'limit: 0');
                
                if ($is_zero_quota) {
                    $helpful_message = sprintf(
                        __('Image generation requires billing to be enabled. Your current quota is 0 (free tier has no quota for image generation). Please enable billing in Google Cloud Console for your project. Visit %s for more information.', 'gemini-images'),
                        $help_url
                    );
                } else {
                    $helpful_message = sprintf(
                        __('Quota exceeded: %s. Please check your Google AI Studio billing and quota limits. Visit %s to monitor your usage.', 'gemini-images'),
                        $error_message,
                        $help_url
                    );
                }
                
                return new WP_Error(
                    'quota_exceeded',
                    $helpful_message,
                    [
                        'status' => $response_code,
                        'original_message' => $error_message,
                        'help_url' => $help_url,
                        'is_zero_quota' => $is_zero_quota,
                    ]
                );
            }
            
            return new WP_Error(
                'api_error',
                sprintf(__('API Error: %s', 'gemini-images'), $error_message),
                ['status' => $response_code]
            );
        }
        
        $data = json_decode($response_body, true);
        
        // Check for image in response (Gemini API structure)
        $image_base64 = null;
        $caption = '';
        
        // Try different response structures for gemini-2.5-flash-image
        // Structure 1: inlineData in parts
        if (!empty($data['candidates'][0]['content']['parts'])) {
            foreach ($data['candidates'][0]['content']['parts'] as $part) {
                // Check for inlineData (image)
                if (!empty($part['inlineData']['data'])) {
                    $image_base64 = $part['inlineData']['data'];
                    // Remove data URL prefix if present
                    $image_base64 = preg_replace('/^data:image\/[^;]+;base64,/', '', $image_base64);
                }
                // Check for text (caption)
                if (!empty($part['text']) && empty($caption)) {
                    $caption = $part['text'];
                }
            }
        }
        
        // Structure 2: Alternative format with generatedImages
        if (empty($image_base64) && !empty($data['generatedImages'][0]['imageBase64'])) {
            $image_base64 = $data['generatedImages'][0]['imageBase64'];
        }
        
        // Structure 3: Direct image field
        if (empty($image_base64) && !empty($data['image'])) {
            $image_base64 = $data['image'];
            // Remove data URL prefix if present
            $image_base64 = preg_replace('/^data:image\/[^;]+;base64,/', '', $image_base64);
        }
        
        // Extract caption from alternative locations
        if (empty($caption)) {
            if (!empty($data['generatedImages'][0]['caption'])) {
                $caption = $data['generatedImages'][0]['caption'];
            } elseif (!empty($data['caption'])) {
                $caption = $data['caption'];
            }
        }
        
        if (empty($image_base64)) {
            // Log the response for debugging (only in debug mode)
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('Gemini Images API Response: ' . wp_json_encode($data));
            }
            
            return new WP_Error(
                'no_image',
                __('No image was generated. Please check your API key and try again.', 'gemini-images'),
                ['response' => $data]
            );
        }
        
        return [
            'image_base64' => $image_base64,
            'caption' => sanitize_text_field($caption),
        ];
    }
    
    /**
     * Get aspect ratio from resolution
     *
     * @param string $resolution Resolution string (e.g., '1024x1024')
     * @return string Aspect ratio
     */
    private function get_aspect_ratio(string $resolution): string {
        $parts = explode('x', $resolution);
        if (count($parts) !== 2) {
            return '1:1';
        }
        
        $width = (int) $parts[0];
        $height = (int) $parts[1];
        
        // Calculate aspect ratio
        $gcd = $this->gcd($width, $height);
        $ratio_w = $width / $gcd;
        $ratio_h = $height / $gcd;
        
        return $ratio_w . ':' . $ratio_h;
    }
    
    /**
     * Calculate greatest common divisor
     *
     * @param int $a First number
     * @param int $b Second number
     * @return int GCD
     */
    private function gcd(int $a, int $b): int {
        return $b === 0 ? $a : $this->gcd($b, $a % $b);
    }
}

