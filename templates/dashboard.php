<div class="wrap aicc-wrap">
    <div class="aicc-header">
        <h1><?php esc_html_e('AI Command Center', 'ai-command-center'); ?></h1>
        <p><?php esc_html_e('Your central hub for AI-powered content creation and management.', 'ai-command-center'); ?></p>
    </div>

    <div class="aicc-grid" id="aicc-dashboard-stats">
        <div class="aicc-card">
            <h2><?php esc_html_e('Usage Overview', 'ai-command-center'); ?></h2>
            <div class="aicc-grid" style="grid-template-columns: 1fr 1fr;">
                <div class="aicc-stat">
                    <span class="aicc-stat-number aicc-total-calls"><?php echo esc_html($usage['total_calls']); ?></span>
                    <span class="aicc-stat-label"><?php esc_html_e('Total API Calls', 'ai-command-center'); ?></span>
                </div>
                <div class="aicc-stat">
                    <span class="aicc-stat-number aicc-total-tokens"><?php echo esc_html($usage['total_prompt_tokens'] + $usage['total_response_tokens']); ?></span>
                    <span class="aicc-stat-label"><?php esc_html_e('Total Tokens Used', 'ai-command-center'); ?></span>
                </div>
            </div>
            <div class="aicc-provider-breakdown" style="margin-top: 12px;">
                <?php foreach ($usage['by_provider'] as $provider => $data) : ?>
                    <div class="aicc-flex">
                        <strong><?php echo esc_html($provider); ?>:</strong>
                        <?php echo esc_html($data['calls']); ?> calls, <?php echo esc_html($data['tokens']); ?> tokens
                    </div>
                <?php endforeach; ?>
                <?php if (empty($usage['by_provider'])) : ?>
                    <p class="aicc-text-light"><?php esc_html_e('No usage data yet.', 'ai-command-center'); ?></p>
                <?php endif; ?>
            </div>
        </div>

        <div class="aicc-card">
            <h2><?php esc_html_e('Quick Actions', 'ai-command-center'); ?></h2>
            <p><a href="<?php echo admin_url('admin.php?page=aicc-assistant'); ?>" class="aicc-button aicc-button-primary" style="text-decoration:none;display:block;text-align:center;margin-bottom:8px;"><?php esc_html_e('Open AI Assistant', 'ai-command-center'); ?></a></p>
            <p><a href="<?php echo admin_url('admin.php?page=aicc-generator'); ?>" class="aicc-button aicc-button-primary" style="text-decoration:none;display:block;text-align:center;margin-bottom:8px;"><?php esc_html_e('Generate Content', 'ai-command-center'); ?></a></p>
            <p><a href="<?php echo admin_url('admin.php?page=aicc-providers'); ?>" class="aicc-button" style="text-decoration:none;display:block;text-align:center;"><?php esc_html_e('Configure Providers', 'ai-command-center'); ?></a></p>
        </div>

        <div class="aicc-card">
            <h2><?php esc_html_e('Configured Providers', 'ai-command-center'); ?></h2>
            <p class="aicc-stat-number" style="font-size:28px;text-align:center;"><?php echo esc_html($instance_count); ?></p>
            <p style="text-align:center;color:var(--aicc-text-light);">
                <?php echo $instance_count > 0 ? esc_html__('Providers active and ready.', 'ai-command-center') : esc_html__('No providers configured yet.', 'ai-command-center'); ?>
            </p>
        </div>
    </div>
</div>
