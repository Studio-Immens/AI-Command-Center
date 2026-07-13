<?php
defined('ABSPATH') or exit;

class AICC_Admin {
    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function init() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_assets'));
        add_action('wp_ajax_aicc_chat', array($this, 'ajax_chat'));
        add_action('wp_ajax_aicc_generate_articles', array($this, 'ajax_generate_articles'));
        add_action('wp_ajax_aicc_generate_single_post', array($this, 'ajax_generate_single_post'));
        add_action('wp_ajax_aicc_save_provider', array($this, 'ajax_save_provider'));
        add_action('wp_ajax_aicc_delete_provider', array($this, 'ajax_delete_provider'));
        add_action('wp_ajax_aicc_test_connection', array($this, 'ajax_test_connection'));
        add_action('wp_ajax_aicc_get_providers', array($this, 'ajax_get_providers'));
        add_action('wp_ajax_aicc_get_usage_stats', array($this, 'ajax_get_usage_stats'));
        add_action('wp_ajax_aicc_get_categories', array($this, 'ajax_get_categories'));
    }

    public function add_admin_menu() {
        add_menu_page(
            __('AI Command Center', 'ai-command-center'),
            __('AI Command Center', 'ai-command-center'),
            'manage_options',
            'ai-command-center',
            array($this, 'render_dashboard'),
            'dashicons-cloud',
            25
        );

        add_submenu_page(
            'ai-command-center',
            __('Assistant', 'ai-command-center'),
            __('Assistant', 'ai-command-center'),
            'manage_options',
            'aicc-assistant',
            array($this, 'render_assistant')
        );

        add_submenu_page(
            'ai-command-center',
            __('Content Generator', 'ai-command-center'),
            __('Content Generator', 'ai-command-center'),
            'manage_options',
            'aicc-generator',
            array($this, 'render_generator')
        );

        add_submenu_page(
            'ai-command-center',
            __('AI Providers', 'ai-command-center'),
            __('AI Providers', 'ai-command-center'),
            'manage_options',
            'aicc-providers',
            array($this, 'render_providers')
        );

        add_submenu_page(
            'ai-command-center',
            __('Settings', 'ai-command-center'),
            __('Settings', 'ai-command-center'),
            'manage_options',
            'aicc-settings',
            array($this, 'render_settings')
        );
    }

    public function enqueue_assets($hook) {
        if (strpos($hook, 'ai-command-center') === false && strpos($hook, 'aicc-') === false) return;

        wp_enqueue_style('aicc-admin', AICC_PLUGIN_URL . 'admin/css/admin.css', array(), AICC_VERSION);
        wp_enqueue_script('aicc-admin', AICC_PLUGIN_URL . 'admin/js/admin.js', array('jquery'), AICC_VERSION, true);

        wp_localize_script('aicc-admin', 'aicc_ajax', array(
            'nonce' => wp_create_nonce('aicc_ajax_nonce'),
            'ajax_url' => admin_url('admin-ajax.php'),
        ));
    }

    public function render_dashboard() {
        $usage = get_option('aicc_usage_stats', array(
            'total_calls' => 0, 'total_prompt_tokens' => 0, 'total_response_tokens' => 0,
            'by_provider' => array(), 'daily' => array(),
        ));
        $instance_count = count(AICC_Helpers::get_providers_options());
        include AICC_PLUGIN_DIR . 'templates/dashboard.php';
    }

    public function render_assistant() {
        $manager = AICC_AI_Manager::get_instance();
        $instances = $manager->get_enabled_instances();
        include AICC_PLUGIN_DIR . 'templates/assistant.php';
    }

    public function render_generator() {
        $manager = AICC_AI_Manager::get_instance();
        $instances = $manager->get_enabled_instances();
        $categories = get_categories(array('hide_empty' => false));
        include AICC_PLUGIN_DIR . 'templates/generator.php';
    }

    public function render_providers() {
        $manager = AICC_AI_Manager::get_instance();
        $provider_types = $manager->get_all_provider_types();
        $instances = $manager->get_instances();
        include AICC_PLUGIN_DIR . 'templates/providers.php';
    }

    public function render_settings() {
        $default_instance = get_option('aicc_default_instance', '');
        $manager = AICC_AI_Manager::get_instance();
        $instances = $manager->get_enabled_instances();

        if (isset($_POST['aicc_save_settings']) && wp_verify_nonce($_POST['_wpnonce'], 'aicc_settings')) {
            update_option('aicc_default_instance', sanitize_text_field($_POST['aicc_default_instance']));
            echo '<div class="notice notice-success"><p>' . __('Settings saved.', 'ai-command-center') . '</p></div>';
        }

        include AICC_PLUGIN_DIR . 'templates/settings.php';
    }

    public function ajax_generate_articles() {
        check_ajax_referer('aicc_ajax_nonce', 'nonce');

        $params = array(
            'topic' => sanitize_text_field($_POST['topic']),
            'count' => absint($_POST['count']),
            'tone' => sanitize_text_field($_POST['tone']),
            'category' => absint($_POST['category']),
            'status' => sanitize_text_field($_POST['status']),
            'instance_id' => sanitize_text_field($_POST['instance_id']),
            'model' => sanitize_text_field($_POST['model']),
            'keywords' => sanitize_textarea_field($_POST['keywords']),
        );

        $generator = AICC_Content_Generator::get_instance();
        $results = $generator->generate_articles($params);
        wp_send_json_success($results);
    }

    public function ajax_generate_single_post() {
        check_ajax_referer('aicc_ajax_nonce', 'nonce');

        $params = array(
            'topic' => sanitize_text_field($_POST['topic']),
            'title' => sanitize_text_field($_POST['title']),
            'tone' => sanitize_text_field($_POST['tone']),
            'category' => absint($_POST['category']),
            'status' => sanitize_text_field($_POST['status']),
            'instance_id' => sanitize_text_field($_POST['instance_id']),
            'model' => sanitize_text_field($_POST['model']),
            'keywords' => sanitize_textarea_field($_POST['keywords']),
        );

        $generator = AICC_Content_Generator::get_instance();
        $result = $generator->generate_single_post($params);
        if ($result['success']) {
            wp_send_json_success($result);
        } else {
            wp_send_json_error($result);
        }
    }

    public function ajax_save_provider() {
        check_ajax_referer('aicc_ajax_nonce', 'nonce');

        $id = sanitize_text_field($_POST['instance_id']);
        $type = sanitize_text_field($_POST['type']);
        $label = sanitize_text_field($_POST['label']);
        $api_key = sanitize_text_field($_POST['api_key']);
        $endpoint = esc_url_raw($_POST['endpoint']);
        $default_model = sanitize_text_field($_POST['default_model']);
        $enabled = !empty($_POST['enabled']);

        $data = array(
            'type' => $type,
            'label' => $label,
            'api_key' => $api_key,
            'endpoint' => $endpoint,
            'default_model' => $default_model,
            'enabled' => $enabled,
        );

        $manager = AICC_AI_Manager::get_instance();
        $manager->save_instance($id, $data);

        wp_send_json_success(array('message' => __('Provider saved successfully.', 'ai-command-center')));
    }

    public function ajax_delete_provider() {
        check_ajax_referer('aicc_ajax_nonce', 'nonce');

        $id = sanitize_text_field($_POST['instance_id']);
        $manager = AICC_AI_Manager::get_instance();
        $manager->delete_instance($id);

        wp_send_json_success(array('message' => __('Provider deleted.', 'ai-command-center')));
    }

    public function ajax_test_connection() {
        check_ajax_referer('aicc_ajax_nonce', 'nonce');

        $instance_id = sanitize_text_field($_POST['instance_id']);
        $manager = AICC_AI_Manager::get_instance();
        $provider = $manager->get_instance($instance_id);

        if (!$provider) {
            wp_send_json_error(array('message' => __('Provider not found.', 'ai-command-center')));
        }

        try {
            $response = $provider->call_ai(__('Say "OK" if you are working.', 'ai-command-center'), '', false, 50);
            wp_send_json_success(array('message' => __('Connection successful!', 'ai-command-center'), 'response' => $response['text']));
        } catch (Exception $e) {
            wp_send_json_error(array('message' => $e->getMessage()));
        }
    }

    public function ajax_get_providers() {
        check_ajax_referer('aicc_ajax_nonce', 'nonce');

        $manager = AICC_AI_Manager::get_instance();
        $instances = AICC_Helpers::get_providers_options();
        $provider_types = $manager->get_all_provider_types();

        $data = array();
        foreach ($instances as $id => $config) {
            $type = isset($config['type']) ? $config['type'] : '';
            $type_name = '';
            if (isset($provider_types[$type])) {
                $class = $provider_types[$type];
                if (class_exists($class)) {
                    $p = new $class();
                    $type_name = $p->get_name();
                }
            }
            $data[] = array(
                'id' => $id,
                'type' => $type,
                'type_name' => $type_name,
                'label' => isset($config['label']) ? $config['label'] : $id,
                'enabled' => !empty($config['enabled']),
                'default_model' => isset($config['default_model']) ? $config['default_model'] : '',
            );
        }

        wp_send_json_success($data);
    }

    public function ajax_get_usage_stats() {
        check_ajax_referer('aicc_ajax_nonce', 'nonce');
        $usage = get_option('aicc_usage_stats', array(
            'total_calls' => 0, 'total_prompt_tokens' => 0, 'total_response_tokens' => 0,
            'by_provider' => array(), 'daily' => array(),
        ));
        wp_send_json_success($usage);
    }

    public function ajax_chat() {
        AICC_AI_Assistant::get_instance()->handle_chat_request();
    }

    public function ajax_get_categories() {
        check_ajax_referer('aicc_ajax_nonce', 'nonce');
        $categories = get_categories(array('hide_empty' => false));
        $data = array();
        foreach ($categories as $cat) {
            $data[] = array('id' => $cat->term_id, 'name' => $cat->name);
        }
        wp_send_json_success($data);
    }
}
