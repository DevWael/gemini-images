/**
 * Gutenberg Editor Integration
 *
 * @package Gemini_Images
 */

(function() {
    'use strict';

    const { registerPlugin } = wp.plugins;
    const { PluginSidebar, PluginSidebarMoreMenuItem } = wp.editPost;
    const { PanelBody, TextareaControl, SelectControl, Button, Spinner } = wp.components;
    const { useState, useEffect } = wp.element;
    const { useSelect, useDispatch } = wp.data;
    const { __ } = wp.i18n;
    const apiFetch = wp.apiFetch;

    function GeminiImagesPanel() {
        const [prompt, setPrompt] = useState('');
        const [resolution, setResolution] = useState(geminiImages.defaultResolution);
        const [aspectRatio, setAspectRatio] = useState(geminiImages.defaultAspectRatio);
        const [generating, setGenerating] = useState(false);
        const [previewImage, setPreviewImage] = useState(null);
        const [caption, setCaption] = useState('');
        const [error, setError] = useState('');

        const postId = useSelect((select) => {
            return select('core/editor').getCurrentPostId();
        }, []);

        const { editPost } = useDispatch('core/editor');

        const generateImage = async () => {
            setGenerating(true);
            setError('');
            setPreviewImage(null);
            setCaption('');

            const formData = new FormData();
            formData.append('action', 'gemini_generate_image');
            formData.append('nonce', geminiImages.nonce);
            formData.append('post_id', postId);
            formData.append('prompt', prompt);
            formData.append('resolution', resolution);
            formData.append('aspect_ratio', aspectRatio);

            try {
                const response = await fetch(geminiImages.ajaxUrl, {
                    method: 'POST',
                    body: formData,
                });

                const data = await response.json();

                if (data.success) {
                    setPreviewImage(data.data.image_base64);
                    setCaption(data.data.caption || '');
                } else {
                    let errorMsg = data.data.message || geminiImages.i18n.error;
                    
                    // For quota errors, add a helpful link
                    if (data.data.code === 'quota_exceeded' && data.data.help_url) {
                        errorMsg = errorMsg.replace(
                            /https:\/\/ai\.dev\/usage\?tab=rate-limit/g,
                            '<a href="' + data.data.help_url + '" target="_blank" rel="noopener noreferrer">' + data.data.help_url + '</a>'
                        );
                    }
                    
                    setError(errorMsg);
                }
            } catch (err) {
                setError(geminiImages.i18n.error);
            } finally {
                setGenerating(false);
            }
        };

        const setFeaturedImage = async () => {
            if (!previewImage) {
                return;
            }

            setGenerating(true);
            setError('');

            const formData = new FormData();
            formData.append('action', 'gemini_set_featured_image');
            formData.append('nonce', geminiImages.setFeaturedNonce);
            formData.append('post_id', postId);
            formData.append('image_base64', previewImage);
            formData.append('caption', caption);

            try {
                const response = await fetch(geminiImages.ajaxUrl, {
                    method: 'POST',
                    body: formData,
                });

                const data = await response.json();

                if (data.success) {
                    // Update featured image in editor
                    editPost({
                        featured_media: data.data.attachment_id,
                    });

                    // Show success message
                    setError('');
                    setPreviewImage(null);
                    setCaption('');
                } else {
                    setError(data.data.message || geminiImages.i18n.error);
                }
            } catch (err) {
                setError(geminiImages.i18n.error);
            } finally {
                setGenerating(false);
            }
        };

        return (
            <PanelBody title={__('Generate Featured Image', 'gemini-images')} initialOpen={false}>
                <TextareaControl
                    label={__('Custom Prompt (optional)', 'gemini-images')}
                    value={prompt}
                    onChange={setPrompt}
                    placeholder={__('Leave empty to use post content', 'gemini-images')}
                    rows={3}
                />

                <SelectControl
                    label={__('Resolution', 'gemini-images')}
                    value={resolution}
                    options={[
                        { label: '1024x1024 (Square)', value: '1024x1024' },
                        { label: '1024x768 (Landscape)', value: '1024x768' },
                        { label: '768x1024 (Portrait)', value: '768x1024' },
                        { label: '1536x1024 (Wide)', value: '1536x1024' },
                        { label: '1024x1536 (Tall)', value: '1024x1536' },
                    ]}
                    onChange={setResolution}
                />

                <SelectControl
                    label={__('Aspect Ratio', 'gemini-images')}
                    value={aspectRatio}
                    options={[
                        { label: '1:1 (Square)', value: '1:1' },
                        { label: '16:9 (Widescreen)', value: '16:9' },
                        { label: '9:16 (Portrait)', value: '9:16' },
                        { label: '4:3 (Standard)', value: '4:3' },
                        { label: '3:4 (Portrait)', value: '3:4' },
                        { label: '3:2 (Landscape)', value: '3:2' },
                        { label: '2:3 (Portrait)', value: '2:3' },
                        { label: '4:5 (Portrait)', value: '4:5' },
                        { label: '5:4 (Landscape)', value: '5:4' },
                        { label: '21:9 (Ultrawide)', value: '21:9' },
                    ]}
                    onChange={setAspectRatio}
                />

                <Button
                    isPrimary
                    isLarge
                    onClick={generateImage}
                    disabled={generating}
                    style={{ width: '100%', marginTop: '10px' }}
                >
                    {generating ? (
                        <>
                            <Spinner />
                            {geminiImages.i18n.generating}
                        </>
                    ) : (
                        geminiImages.i18n.generateImage
                    )}
                </Button>

                {error && (
                    <div 
                        style={{ color: '#dc3232', marginTop: '10px' }}
                        dangerouslySetInnerHTML={{ __html: error }}
                    />
                )}

                {previewImage && (
                    <div style={{ marginTop: '15px' }}>
                        <img
                            src={`data:image/png;base64,${previewImage}`}
                            alt={caption}
                            style={{
                                maxWidth: '100%',
                                height: 'auto',
                                border: '1px solid #ddd',
                                padding: '5px',
                                background: '#fff',
                            }}
                        />
                        {caption && (
                            <p style={{ marginTop: '10px', fontStyle: 'italic', color: '#666' }}>
                                {caption}
                            </p>
                        )}
                        <Button
                            isSecondary
                            onClick={setFeaturedImage}
                            disabled={generating}
                            style={{ width: '100%', marginTop: '10px' }}
                        >
                            {generating ? (
                                <>
                                    <Spinner />
                                    {geminiImages.i18n.settingFeatured}
                                </>
                            ) : (
                                geminiImages.i18n.setAsFeatured
                            )}
                        </Button>
                    </div>
                )}
            </PanelBody>
        );
    }

    registerPlugin('gemini-images', {
        icon: 'format-image',
        render: () => (
            <>
                <PluginSidebarMoreMenuItem target="gemini-images">
                    {__('Gemini Images', 'gemini-images')}
                </PluginSidebarMoreMenuItem>
                <PluginSidebar
                    name="gemini-images"
                    title={__('Generate Featured Image', 'gemini-images')}
                >
                    <GeminiImagesPanel />
                </PluginSidebar>
            </>
        ),
    });
})();

