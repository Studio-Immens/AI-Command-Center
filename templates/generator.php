<div class="wrap aicc-wrap">
    <div class="aicc-header">
        <h1><?php esc_html_e('Content Generator', 'ai-command-center'); ?></h1>
        <p><?php esc_html_e('Generate WordPress articles using AI. Choose single or bulk generation.', 'ai-command-center'); ?></p>
    </div>

    <?php if (empty($instances)) : ?>
        <div class="notice notice-warning">
            <p><?php _e('No AI providers configured. <a href="' . admin_url('admin.php?page=aicc-providers') . '">Configure one now</a>.', 'ai-command-center'); ?></p>
        </div>
    <?php else : ?>
        <div class="aicc-card">
            <form id="aicc-generator-form">
                <div class="aicc-form-group">
                    <label><?php esc_html_e('Generation Mode', 'ai-command-center'); ?></label>
                    <label style="display:inline;margin-right:16px;font-weight:normal;">
                        <input type="radio" name="mode" value="single" checked> <?php esc_html_e('Single Article', 'ai-command-center'); ?>
                    </label>
                    <label style="display:inline;font-weight:normal;">
                        <input type="radio" name="mode" value="bulk"> <?php esc_html_e('Bulk Generation', 'ai-command-center'); ?>
                    </label>
                </div>

                <div class="aicc-single-fields">
                    <div class="aicc-form-group">
                        <label for="aicc-title"><?php esc_html_e('Article Title', 'ai-command-center'); ?></label>
                        <input type="text" id="aicc-title" name="title" class="regular-text" required>
                    </div>
                </div>

                <div class="aicc-bulk-fields aicc-hidden">
                    <div class="aicc-form-group">
                        <label for="aicc-topic"><?php esc_html_e('Topic / Theme', 'ai-command-center'); ?></label>
                        <input type="text" id="aicc-topic" name="topic" class="regular-text" placeholder="e.g., Artificial Intelligence in Healthcare" required>
                    </div>
                    <div class="aicc-form-group">
                        <label for="aicc-count"><?php esc_html_e('Number of Articles', 'ai-command-center'); ?></label>
                        <input type="number" id="aicc-count" name="count" min="1" max="10" value="3">
                    </div>
                </div>

                <div class="aicc-form-row">
                    <div class="aicc-form-group">
                        <label for="aicc-tone"><?php esc_html_e('Tone', 'ai-command-center'); ?></label>
                        <select id="aicc-tone" name="tone">
                            <option value="professional"><?php esc_html_e('Professional', 'ai-command-center'); ?></option>
                            <option value="conversational"><?php esc_html_e('Conversational', 'ai-command-center'); ?></option>
                            <option value="formal"><?php esc_html_e('Formal', 'ai-command-center'); ?></option>
                            <option value="informal"><?php esc_html_e('Informal', 'ai-command-center'); ?></option>
                            <option value="persuasive"><?php esc_html_e('Persuasive', 'ai-command-center'); ?></option>
                            <option value="informative"><?php esc_html_e('Informative', 'ai-command-center'); ?></option>
                        </select>
                    </div>
                    <div class="aicc-form-group">
                        <label for="aicc-category"><?php esc_html_e('Category', 'ai-command-center'); ?></label>
                        <select id="aicc-category" name="category">
                            <?php foreach ($categories as $cat) : ?>
                                <option value="<?php echo esc_attr($cat->term_id); ?>"><?php echo esc_html($cat->name); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="aicc-form-row">
                    <div class="aicc-form-group">
                        <label for="aicc-instance"><?php esc_html_e('AI Provider', 'ai-command-center'); ?></label>
                        <select id="aicc-instance" name="instance_id">
                            <option value=""><?php esc_html_e('Default', 'ai-command-center'); ?></option>
                            <?php foreach ($instances as $id => $provider) : ?>
                                <option value="<?php echo esc_attr($id); ?>"><?php echo esc_html($provider->config['label'] ?? $id); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="aicc-form-group">
                        <label for="aicc-model"><?php esc_html_e('Model', 'ai-command-center'); ?></label>
                        <select id="aicc-model" name="model">
                            <option value=""><?php esc_html_e('Default model', 'ai-command-center'); ?></option>
                        </select>
                    </div>
                </div>

                <div class="aicc-form-group">
                    <label for="aicc-keywords"><?php esc_html_e('Keywords (optional)', 'ai-command-center'); ?></label>
                    <textarea id="aicc-keywords" name="keywords" rows="2" class="regular-text" placeholder="Enter keywords separated by commas"></textarea>
                </div>

                <div class="aicc-form-group">
                    <label><?php esc_html_e('Status', 'ai-command-center'); ?></label>
                    <label style="display:inline;margin-right:16px;font-weight:normal;">
                        <input type="radio" name="status" value="draft" checked> <?php esc_html_e('Draft', 'ai-command-center'); ?>
                    </label>
                    <label style="display:inline;font-weight:normal;">
                        <input type="radio" name="status" value="publish"> <?php esc_html_e('Publish', 'ai-command-center'); ?>
                    </label>
                </div>

                <p>
                    <button type="submit" class="aicc-button aicc-button-primary"><?php esc_html_e('Generate', 'ai-command-center'); ?></button>
                </p>
            </form>
        </div>

        <div id="aicc-generator-results" class="aicc-results"></div>
    <?php endif; ?>
</div>
