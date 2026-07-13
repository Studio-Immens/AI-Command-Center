<div class="wrap aicc-wrap">
    <div class="aicc-header">
        <h1><?php esc_html_e('AI Providers', 'ai-command-center'); ?></h1>
        <p><?php esc_html_e('Configure your AI provider instances. You can add multiple providers and switch between them.', 'ai-command-center'); ?></p>
    </div>

    <div class="aicc-provider-form" id="aicc-provider-form">
        <h3><?php esc_html_e('Add New Provider', 'ai-command-center'); ?></h3>
        <div class="aicc-form-group">
            <label for="aicc-provider-label"><?php esc_html_e('Instance Name', 'ai-command-center'); ?></label>
            <input type="text" id="aicc-provider-label" name="label" class="regular-text" placeholder="e.g., My OpenAI" required>
        </div>
        <div class="aicc-form-group">
            <label for="aicc-provider-type"><?php esc_html_e('Provider Type', 'ai-command-center'); ?></label>
            <select id="aicc-provider-type" name="type" class="aicc-provider-type" required>
                <option value=""><?php esc_html_e('Select a provider...', 'ai-command-center'); ?></option>
                <?php foreach ($provider_types as $id => $class) : ?>
                    <?php if (class_exists($class)) : $p = new $class(); ?>
                        <option value="<?php echo esc_attr($id); ?>"><?php echo esc_html($p->get_name()); ?></option>
                    <?php endif; ?>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="aicc-form-group">
            <label for="aicc-provider-key"><?php esc_html_e('API Key', 'ai-command-center'); ?></label>
            <input type="password" id="aicc-provider-key" name="api_key" class="regular-text" required>
        </div>
        <div class="aicc-form-group aicc-endpoint-group aicc-hidden">
            <label for="aicc-provider-endpoint"><?php esc_html_e('API Endpoint URL', 'ai-command-center'); ?></label>
            <input type="url" id="aicc-provider-endpoint" name="endpoint" class="regular-text" placeholder="https://your-api.com">
        </div>
        <div class="aicc-form-group aicc-models-group">
            <label for="aicc-default-model"><?php esc_html_e('Default Model', 'ai-command-center'); ?></label>
            <select id="aicc-default-model" name="default_model" class="aicc-default-model">
                <option value=""><?php esc_html_e('Select a model...', 'ai-command-center'); ?></option>
            </select>
        </div>
        <div class="aicc-form-group">
            <label>
                <input type="checkbox" name="enabled" value="1" checked>
                <?php esc_html_e('Enable this provider', 'ai-command-center'); ?>
            </label>
        </div>
        <input type="hidden" name="instance_id" value="<?php echo esc_attr('inst_' . uniqid()); ?>">
        <p><button type="submit" class="aicc-button aicc-button-primary"><?php esc_html_e('Save Provider', 'ai-command-center'); ?></button></p>
    </div>

    <div class="aicc-card">
        <h2><?php esc_html_e('Configured Providers', 'ai-command-center'); ?></h2>
        <div class="aicc-provider-list" id="aicc-provider-list">
            <p><?php esc_html_e('Loading...', 'ai-command-center'); ?></p>
        </div>
    </div>
</div>
