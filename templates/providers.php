<div class="wrap aicc-wrap">
    <div class="aicc-header">
        <div class="aicc-header-top">
            <div>
                <h1><?php esc_html_e('AI Providers', 'ai-command-center'); ?></h1>
                <p><?php esc_html_e('Configure and manage your AI provider instances. Drag to reorder — order determines fallback priority.', 'ai-command-center'); ?></p>
            </div>
            <button type="button" class="aicc-button aicc-button-primary aicc-add-provider-btn" id="aicc-add-provider-btn">
                <span class="dashicons dashicons-plus-alt2"></span>
                <?php esc_html_e('Add New Provider', 'ai-command-center'); ?>
            </button>
        </div>
    </div>

    <div id="aicc-providers-app">
        <div id="aicc-provider-list" class="aicc-provider-cards">
            <div class="aicc-loading-state">
                <span class="aicc-spinner"></span>
                <?php esc_html_e('Loading providers...', 'ai-command-center'); ?>
            </div>
        </div>
    </div>

    <div id="aicc-slideout" class="aicc-slideout aicc-hidden">
        <div class="aicc-slideout-overlay" id="aicc-slideout-overlay"></div>
        <div class="aicc-slideout-panel">
            <div class="aicc-slideout-header">
                <h2 id="aicc-slideout-title"><?php esc_html_e('Add Provider', 'ai-command-center'); ?></h2>
                <button type="button" class="aicc-slideout-close" id="aicc-slideout-close">
                    <span class="dashicons dashicons-no-alt"></span>
                </button>
            </div>
            <div class="aicc-slideout-body">
                <form id="aicc-provider-form">
                    <input type="hidden" name="instance_id" id="aicc-instance-id" value="">

                    <div class="aicc-form-group">
                        <label for="aicc-provider-label"><?php esc_html_e('Instance Name', 'ai-command-center'); ?></label>
                        <input type="text" id="aicc-provider-label" name="label" class="regular-text" placeholder="e.g., My OpenAI">
                        <span class="aicc-field-error" id="aicc-label-error"></span>
                    </div>

                    <div class="aicc-form-group">
                        <label for="aicc-provider-type"><?php esc_html_e('Provider Type', 'ai-command-center'); ?></label>
                        <select id="aicc-provider-type" name="type" required>
                            <option value=""><?php esc_html_e('Select a provider...', 'ai-command-center'); ?></option>
                            <?php foreach ($provider_types_data as $pt) : ?>
                                <option value="<?php echo esc_attr($pt['id']); ?>"
                                    data-capabilities="<?php echo esc_attr(wp_json_encode($pt['capabilities'])); ?>">
                                    <?php echo esc_html($pt['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="aicc-form-group">
                        <label for="aicc-provider-key"><?php esc_html_e('API Key', 'ai-command-center'); ?></label>
                        <div class="aicc-input-with-toggle">
                            <input type="password" id="aicc-provider-key" name="api_key" class="regular-text" placeholder="<?php esc_attr_e('Enter your API key', 'ai-command-center'); ?>">
                            <button type="button" class="aicc-toggle-pw" id="aicc-toggle-pw" title="<?php esc_attr_e('Toggle visibility', 'ai-command-center'); ?>">
                                <span class="dashicons dashicons-visibility"></span>
                            </button>
                        </div>
                        <span class="aicc-field-error" id="aicc-key-error"></span>
                    </div>

                    <div class="aicc-form-group aicc-endpoint-group aicc-hidden">
                        <label for="aicc-provider-endpoint"><?php esc_html_e('API Endpoint URL', 'ai-command-center'); ?></label>
                        <input type="url" id="aicc-provider-endpoint" name="endpoint" class="regular-text" placeholder="https://your-api.com/v1">
                        <span class="aicc-field-error" id="aicc-endpoint-error"></span>
                    </div>

                    <div class="aicc-form-group">
                        <label for="aicc-default-model">
                            <?php esc_html_e('Default Model', 'ai-command-center'); ?>
                            <button type="button" class="aicc-btn-icon aicc-refresh-models" id="aicc-refresh-models" title="<?php esc_attr_e('Refresh models', 'ai-command-center'); ?>">
                                <span class="dashicons dashicons-update"></span>
                            </button>
                        </label>
                        <select id="aicc-default-model" name="default_model">
                            <option value=""><?php esc_html_e('Select a provider type first...', 'ai-command-center'); ?></option>
                        </select>
                        <span class="aicc-field-error" id="aicc-model-error"></span>
                    </div>

                    <div class="aicc-form-group">
                        <label class="aicc-toggle-label">
                            <span class="aicc-toggle">
                                <input type="checkbox" name="enabled" value="1" checked id="aicc-provider-enabled">
                                <span class="aicc-toggle-slider"></span>
                            </span>
                            <?php esc_html_e('Enable this provider', 'ai-command-center'); ?>
                        </label>
                    </div>

                    <div class="aicc-slideout-actions">
                        <button type="button" class="aicc-button aicc-button-secondary" id="aicc-test-connection-btn">
                            <span class="dashicons dashicons-plug-checked"></span>
                            <?php esc_html_e('Test Connection', 'ai-command-center'); ?>
                        </button>
                        <div class="aicc-slideout-actions-right">
                            <button type="button" class="aicc-button" id="aicc-slideout-cancel"><?php esc_html_e('Cancel', 'ai-command-center'); ?></button>
                            <button type="submit" class="aicc-button aicc-button-primary">
                                <span class="dashicons dashicons-saved"></span>
                                <?php esc_html_e('Save Provider', 'ai-command-center'); ?>
                            </button>
                        </div>
                    </div>

                    <div id="aicc-connection-test-result" class="aicc-hidden"></div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete confirmation modal -->
    <div id="aicc-delete-modal" class="aicc-modal aicc-hidden">
        <div class="aicc-modal-overlay" id="aicc-modal-overlay"></div>
        <div class="aicc-modal-box">
            <h3><?php esc_html_e('Delete Provider', 'ai-command-center'); ?></h3>
            <p><?php esc_html_e('Are you sure you want to delete this provider? This action cannot be undone.', 'ai-command-center'); ?></p>
            <div class="aicc-modal-actions">
                <button type="button" class="aicc-button" id="aicc-modal-cancel"><?php esc_html_e('Cancel', 'ai-command-center'); ?></button>
                <button type="button" class="aicc-button aicc-button-danger" id="aicc-modal-confirm"><?php esc_html_e('Delete', 'ai-command-center'); ?></button>
            </div>
        </div>
    </div>
</div>

<script>
window.aiccProviderData = <?php echo wp_json_encode(array(
    'provider_types' => $provider_types_data,
    'instances'      => $instances_data,
    'default_instance' => $default_instance,
)); ?>;
</script>