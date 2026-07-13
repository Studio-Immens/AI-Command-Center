<div class="wrap aicc-wrap">
    <div class="aicc-header">
        <h1><?php esc_html_e('AI Assistant', 'ai-command-center'); ?></h1>
        <p><?php esc_html_e('Chat with your AI to get help with content, ideas, and WordPress tasks.', 'ai-command-center'); ?></p>
    </div>

    <?php if (empty($instances)) : ?>
        <div class="notice notice-warning">
            <p><?php _e('No AI providers configured. <a href="' . admin_url('admin.php?page=aicc-providers') . '">Configure one now</a>.', 'ai-command-center'); ?></p>
        </div>
    <?php else : ?>
        <div class="aicc-chat-container" id="aicc-chat-container">
            <div class="aicc-chat-controls">
                <select class="aicc-chat-instance" data-instances='<?php echo esc_attr(wp_json_encode(array())); ?>'>
                    <option value=""><?php esc_html_e('Default provider', 'ai-command-center'); ?></option>
                    <?php foreach ($instances as $id => $provider) : ?>
                        <option value="<?php echo esc_attr($id); ?>"><?php echo esc_html($provider->config['label'] ?? $id); ?></option>
                    <?php endforeach; ?>
                </select>
                <select class="aicc-chat-model">
                    <option value=""><?php esc_html_e('Default model', 'ai-command-center'); ?></option>
                </select>
                <button class="aicc-button aicc-chat-clear" style="margin-left:auto;"><?php esc_html_e('Clear', 'ai-command-center'); ?></button>
            </div>
            <div class="aicc-chat-messages"></div>
            <div class="aicc-chat-input-area">
                <textarea class="aicc-chat-textarea" placeholder="<?php esc_attr_e('Type your message...', 'ai-command-center'); ?>" rows="1"></textarea>
                <button class="aicc-chat-send"><?php esc_html_e('Send', 'ai-command-center'); ?></button>
            </div>
        </div>
    <?php endif; ?>
</div>
