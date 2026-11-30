<?php
/**
 * Plugin Name: AI Command Center
 * Plugin URI: https://wordpress.org/plugins/ai-command-center
 * Description: Multi-provider AI control center for WordPress. Chat with AI, generate content, manage providers.
 * Version: 1.0.1
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * Author: Studio Immens
 * Author URI: https://studioimmens.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: ai-command-center
 * Domain Path: /languages
 */

defined('ABSPATH') or exit;
if (defined('AICC_LOADED')) return;
define('AICC_LOADED', true);

define('AICC_VERSION', '1.0.0');
define('AICC_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('AICC_PLUGIN_URL', plugin_dir_url(__FILE__));

require_once AICC_PLUGIN_DIR . 'includes/class-helpers.php';
require_once AICC_PLUGIN_DIR . 'includes/abstract-ai-provider.php';
require_once AICC_PLUGIN_DIR . 'includes/class-ai-manager.php';
require_once AICC_PLUGIN_DIR . 'includes/class-model-registry.php';
require_once AICC_PLUGIN_DIR . 'includes/class-content-generator.php';
require_once AICC_PLUGIN_DIR . 'includes/class-ai-assistant.php';
require_once AICC_PLUGIN_DIR . 'includes/providers/class-gemini.php';
require_once AICC_PLUGIN_DIR . 'includes/providers/class-openai.php';
require_once AICC_PLUGIN_DIR . 'includes/providers/class-claude.php';
require_once AICC_PLUGIN_DIR . 'includes/providers/class-perplexity.php';
require_once AICC_PLUGIN_DIR . 'includes/providers/class-openrouter.php';
require_once AICC_PLUGIN_DIR . 'includes/providers/class-custom-openai.php';
require_once AICC_PLUGIN_DIR . 'admin/class-admin.php';

register_activation_hook(__FILE__, 'aicc_activate');
register_deactivation_hook(__FILE__, 'aicc_deactivation');

function aicc_activate() {
    add_option('aicc_version', AICC_VERSION);
    aicc_register_ai_providers();
    wp_schedule_event(time(), 'daily', 'aicc_daily_cleanup');
}

function aicc_deactivation() {
    wp_clear_scheduled_hook('aicc_daily_cleanup');
}

add_action('plugins_loaded', 'aicc_init');
function aicc_init() {
    load_plugin_textdomain('ai-command-center', false, dirname(plugin_basename(__FILE__)) . '/languages');
    aicc_register_ai_providers();
    AICC_Admin::get_instance()->init();
}

function aicc_register_ai_providers() {
    $manager = AICC_AI_Manager::get_instance();

    $providers = array(
        'gemini'       => 'AICC_Gemini',
        'openai'       => 'AICC_OpenAI',
        'claude'       => 'AICC_Claude',
        'perplexity'   => 'AICC_Perplexity',
        'openrouter'   => 'AICC_OpenRouter',
        'custom_openai' => 'AICC_Custom_OpenAI',
    );

    $providers = apply_filters('aicc_register_providers', $providers);

    foreach ($providers as $id => $class_name) {
        $manager->register_provider($id, $class_name);
    }
}
