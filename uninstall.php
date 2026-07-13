<?php
if (!defined('WP_UNINSTALL_PLUGIN')) exit;

delete_option('aicc_version');
delete_option('aicc_ai_instances');
delete_option('aicc_default_instance');
delete_option('aicc_usage_stats');
global $wpdb;
$custom_options = $wpdb->get_col($wpdb->prepare("SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s", 'aicc_custom_models_%'));
foreach ($custom_options as $opt) { delete_option($opt); }

delete_transient('aicc_openrouter_models');

wp_clear_scheduled_hook('aicc_daily_cleanup');
