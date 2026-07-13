<div class="wrap aicc-wrap">
    <div class="aicc-header">
        <h1><?php esc_html_e('Settings', 'ai-command-center'); ?></h1>
        <p><?php esc_html_e('Configure global settings for AI Command Center.', 'ai-command-center'); ?></p>
    </div>

    <div class="aicc-card">
        <form method="post" action="">
            <?php wp_nonce_field('aicc_settings'); ?>

            <div class="aicc-form-group">
                <label for="aicc-default-instance"><?php esc_html_e('Default AI Provider', 'ai-command-center'); ?></label>
                <select id="aicc-default-instance" name="aicc_default_instance">
                    <option value=""><?php esc_html_e('First available', 'ai-command-center'); ?></option>
                    <?php foreach ($instances as $id => $provider) : ?>
                        <option value="<?php echo esc_attr($id); ?>" <?php selected($default_instance, $id); ?>>
                            <?php echo esc_html($provider->config['label'] ?? $id); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <p class="description"><?php esc_html_e('Choose which provider to use by default for all AI operations.', 'ai-command-center'); ?></p>
            </div>

            <p><button type="submit" name="aicc_save_settings" class="aicc-button aicc-button-primary"><?php esc_html_e('Save Settings', 'ai-command-center'); ?></button></p>
        </form>
    </div>

    <div class="aicc-card">
        <h2><?php esc_html_e('About', 'ai-command-center'); ?></h2>
        <p><?php _e('AI Command Center v' . AICC_VERSION . ' — Multi-provider AI control center for WordPress.', 'ai-command-center'); ?></p>
        <p><?php esc_html_e('Supported providers: Google Gemini, OpenAI, Anthropic Claude, Perplexity, OpenRouter, Custom OpenAI-compatible.', 'ai-command-center'); ?></p>
    </div>
</div>
