/**
 * Classic Editor Integration
 *
 * @package Gemini_Images
 */

(function($) {
    'use strict';

    $(document).ready(function() {
        const $container = $('#gemini-images-classic-editor');
        
        if (!$container.length) {
            return;
        }

        const $generateBtn = $('#gemini-generate-btn');
        const $setFeaturedBtn = $('#gemini-set-featured-btn');
        const $preview = $('#gemini-preview');
        const $previewImg = $('#gemini-preview-img');
        const $caption = $('#gemini-caption');
        const $loading = $('#gemini-loading');
        const $error = $('#gemini-error');
        const $prompt = $('#gemini-prompt');
        const $resolution = $('#gemini-resolution');
        const $aspectRatio = $('#gemini-aspect-ratio');

        let currentImageBase64 = null;
        let currentCaption = '';

        // Set default values
        if (geminiImages.defaultResolution) {
            $resolution.val(geminiImages.defaultResolution);
        }
        if (geminiImages.defaultAspectRatio) {
            $aspectRatio.val(geminiImages.defaultAspectRatio);
        }

        $generateBtn.on('click', function() {
            const postId = $(this).data('post-id');
            const prompt = $prompt.val().trim();
            const resolution = $resolution.val();
            const aspectRatio = $aspectRatio.val();

            // Reset UI
            $preview.hide();
            $error.hide().text('');
            $loading.show();
            $generateBtn.prop('disabled', true);
            currentImageBase64 = null;
            currentCaption = '';

            const formData = new FormData();
            formData.append('action', 'gemini_generate_image');
            formData.append('nonce', geminiImages.nonce);
            formData.append('post_id', postId);
            formData.append('prompt', prompt);
            formData.append('resolution', resolution);
            formData.append('aspect_ratio', aspectRatio);

            $.ajax({
                url: geminiImages.ajaxUrl,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    $loading.hide();
                    $generateBtn.prop('disabled', false);

                    if (response.success) {
                        currentImageBase64 = response.data.image_base64;
                        currentCaption = response.data.caption || '';

                        // Show preview
                        $previewImg.attr('src', 'data:image/png;base64,' + currentImageBase64);
                        $previewImg.attr('alt', currentCaption);
                        
                        if (currentCaption) {
                            $caption.text(currentCaption).show();
                        } else {
                            $caption.hide();
                        }

                        $preview.show();
                    } else {
                        let errorMsg = response.data.message || geminiImages.i18n.error;
                        
                        // For quota errors, make the link clickable
                        if (response.data.code === 'quota_exceeded' && response.data.help_url) {
                            errorMsg = errorMsg.replace(
                                /https:\/\/ai\.dev\/usage\?tab=rate-limit/g,
                                '<a href="' + response.data.help_url + '" target="_blank" rel="noopener noreferrer">' + response.data.help_url + '</a>'
                            );
                        }
                        
                        $error.html(errorMsg).show();
                    }
                },
                error: function() {
                    $loading.hide();
                    $generateBtn.prop('disabled', false);
                    $error.text(geminiImages.i18n.error).show();
                }
            });
        });

        $setFeaturedBtn.on('click', function() {
            if (!currentImageBase64) {
                return;
            }

            const postId = $generateBtn.data('post-id');

            $setFeaturedBtn.prop('disabled', true).text(geminiImages.i18n.settingFeatured);
            $error.hide().text('');

            const formData = new FormData();
            formData.append('action', 'gemini_set_featured_image');
            formData.append('nonce', geminiImages.setFeaturedNonce);
            formData.append('post_id', postId);
            formData.append('image_base64', currentImageBase64);
            formData.append('caption', currentCaption);

            $.ajax({
                url: geminiImages.ajaxUrl,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    $setFeaturedBtn.prop('disabled', false).text(geminiImages.i18n.setAsFeatured);

                    if (response.success) {
                        // Reload the page to show the new featured image
                        location.reload();
                    } else {
                        $error.text(response.data.message || geminiImages.i18n.error).show();
                    }
                },
                error: function() {
                    $setFeaturedBtn.prop('disabled', false).text(geminiImages.i18n.setAsFeatured);
                    $error.text(geminiImages.i18n.error).show();
                }
            });
        });
    });
})(jQuery);

